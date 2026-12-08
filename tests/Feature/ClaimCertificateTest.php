<?php

namespace Tests\Feature;

use App\Enums\EmailStatus;
use App\Jobs\SendCertificateEmailJob;
use App\Mail\CertificateMail;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\EventParticipant;
use App\Models\EventRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClaimCertificateTest extends TestCase
{
    use RefreshDatabase;

    private function createTemplateWithFakeImage(string $title = 'Template Uji'): CertificateTemplate
    {
        Storage::fake('public');
        Storage::fake('private');

        $img = imagecreatetruecolor(1754, 1240);
        $bg = imagecolorallocate($img, 255, 255, 255);
        imagefilledrectangle($img, 0, 0, 1754, 1240, $bg);
        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        $path = 'templates/test-template.png';
        Storage::disk('public')->put($path, $png);

        return CertificateTemplate::create([
            'title' => $title,
            'image_path' => $path,
            'name_x' => 50,
            'name_y' => 50,
            'name_font_size' => 32,
            'name_color' => '#000000',
            'number_x' => 50,
            'number_y' => 40,
            'number_font_size' => 16,
            'number_color' => '#333333',
        ]);
    }

    public function test_public_form_only_shows_active_roles_with_template_and_participants(): void
    {
        $template = $this->createTemplateWithFakeImage();

        $validRole = EventRole::create([
            'name' => 'Panitia Valid',
            'code_prefix' => 'PAN',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);
        EventParticipant::create([
            'event_role_id' => $validRole->id,
            'name' => 'Andi Pratama',
        ]);

        // Role aktif + template, tetapi tanpa peserta
        EventRole::create([
            'name' => 'Role Tanpa Peserta',
            'code_prefix' => 'EMPTY',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);

        // Role aktif + peserta, tetapi tanpa template
        $noTemplateRole = EventRole::create([
            'name' => 'Role Tanpa Template',
            'code_prefix' => 'NOTPL',
            'certificate_template_id' => null,
            'is_active' => true,
        ]);
        EventParticipant::create([
            'event_role_id' => $noTemplateRole->id,
            'name' => 'Budi Tanpa Template',
        ]);

        // Role nonaktif + template + peserta
        $inactiveRole = EventRole::create([
            'name' => 'Role Nonaktif',
            'code_prefix' => 'OFF',
            'certificate_template_id' => $template->id,
            'is_active' => false,
        ]);
        EventParticipant::create([
            'event_role_id' => $inactiveRole->id,
            'name' => 'Citra Nonaktif',
        ]);

        $response = $this->get(route('claim.form'));

        $response->assertOk();
        $response->assertSee('Panitia Valid');
        $response->assertDontSee('Role Tanpa Peserta');
        $response->assertDontSee('Role Tanpa Template');
        $response->assertDontSee('Role Nonaktif');

        // Juga ditolak validasi bila dipaksa POST ke role non-claimable
        $this->post(route('claim.store'), [
            'event_role_id' => $inactiveRole->id,
            'event_participant_id' => $inactiveRole->eventParticipants()->first()->id,
            'participant_email' => 'citra@gmail.com',
        ])->assertSessionHasErrors('event_role_id');
    }

    public function test_participant_can_claim_certificate_using_official_database_name(): void
    {
        Queue::fake();

        $template = $this->createTemplateWithFakeImage();
        $role = EventRole::create([
            'name' => 'Panitia',
            'code_prefix' => 'PAN',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);
        $participant = EventParticipant::create([
            'event_role_id' => $role->id,
            'name' => 'Budi Santoso',
        ]);

        // Kirim juga participant_name palsu dari klien -> wajib diabaikan
        $response = $this->post(route('claim.store'), [
            'event_role_id' => $role->id,
            'event_participant_id' => $participant->id,
            'participant_name' => 'Nama Palsu Dari Klien',
            'participant_email' => 'BUDI.Santoso@Gmail.COM ',
            'website' => '',
        ]);

        $expectedNumber = sprintf('001/PAN/%s/%s', config('certificate.event_code'), date('Y'));

        $response->assertRedirect(route('claim.success'));

        $certificate = Certificate::first();
        $this->assertNotNull($certificate);
        $this->assertSame($participant->id, $certificate->event_participant_id);
        $this->assertSame($expectedNumber, $certificate->certificate_number);
        $this->assertSame('Budi Santoso', $certificate->participant_name);
        $this->assertSame('budi.santoso@gmail.com', $certificate->participant_email);
        $this->assertSame(EmailStatus::Pending, $certificate->email_status);
        $this->assertNotNull($certificate->pdf_path);
        Storage::disk('private')->assertExists($certificate->pdf_path);
        $this->assertSame(1, $role->fresh()->last_sequence);

        Queue::assertPushed(SendCertificateEmailJob::class, function ($job) use ($certificate) {
            return $job->certificateId === $certificate->id;
        });

        $success = $this->followRedirects($response);
        $success->assertOk();
        $success->assertSee($expectedNumber);
        $success->assertSee('Budi Santoso');

        // Peserta dapat langsung mengunduh PDF tanpa kirim email
        $download = $this->get(route('claim.download'));
        $download->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $download->headers->get('content-type'));
    }

    public function test_participant_from_different_role_is_rejected(): void
    {
        Queue::fake();

        $template = $this->createTemplateWithFakeImage();
        $roleA = EventRole::create([
            'name' => 'Panitia',
            'code_prefix' => 'PAN',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);
        $roleB = EventRole::create([
            'name' => 'Peserta',
            'code_prefix' => 'PST',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);

        EventParticipant::create(['event_role_id' => $roleA->id, 'name' => 'Nama Role A']);
        $participantB = EventParticipant::create(['event_role_id' => $roleB->id, 'name' => 'Nama Role B']);

        $response = $this->post(route('claim.store'), [
            'event_role_id' => $roleA->id,
            'event_participant_id' => $participantB->id,
            'participant_email' => 'user@gmail.com',
        ]);

        $response->assertSessionHasErrors('event_participant_id');
        $this->assertSame(0, Certificate::count());
    }

    public function test_two_different_participants_in_same_role_get_sequential_numbers(): void
    {
        Queue::fake();

        $template = $this->createTemplateWithFakeImage();
        $role = EventRole::create([
            'name' => 'Peserta',
            'code_prefix' => 'PST',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);

        $p1 = EventParticipant::create(['event_role_id' => $role->id, 'name' => 'Peserta Satu']);
        $p2 = EventParticipant::create(['event_role_id' => $role->id, 'name' => 'Peserta Dua']);

        $this->post(route('claim.store'), [
            'event_role_id' => $role->id,
            'event_participant_id' => $p1->id,
            'participant_email' => 'satu@gmail.com',
        ])->assertRedirect(route('claim.success'));

        $this->post(route('claim.store'), [
            'event_role_id' => $role->id,
            'event_participant_id' => $p2->id,
            'participant_email' => 'dua@gmail.com',
        ])->assertRedirect(route('claim.success'));

        $eventCode = config('certificate.event_code');
        $year = date('Y');

        $this->assertSame("001/PST/{$eventCode}/{$year}", $p1->fresh()->certificate->certificate_number);
        $this->assertSame("002/PST/{$eventCode}/{$year}", $p2->fresh()->certificate->certificate_number);
        $this->assertSame(2, $role->fresh()->last_sequence);
    }

    public function test_duplicate_claim_same_or_different_email_reuses_certificate_without_new_number(): void
    {
        Queue::fake();

        $template = $this->createTemplateWithFakeImage();
        $role = EventRole::create([
            'name' => 'Peserta',
            'code_prefix' => 'PST',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);
        $participant = EventParticipant::create([
            'event_role_id' => $role->id,
            'name' => 'Siti Aminah',
        ]);

        $this->post(route('claim.store'), [
            'event_role_id' => $role->id,
            'event_participant_id' => $participant->id,
            'participant_email' => 'siti@gmail.com',
        ])->assertRedirect(route('claim.success'));

        $first = Certificate::firstOrFail();

        // Klaim ulang dengan email berbeda tetap diperbolehkan, tidak membuat nomor baru
        $this->post(route('claim.store'), [
            'event_role_id' => $role->id,
            'event_participant_id' => $participant->id,
            'participant_email' => 'email.lain@gmail.com',
        ])->assertRedirect(route('claim.success'));

        $this->assertSame(1, Certificate::count());
        $this->assertSame(1, $role->fresh()->last_sequence);
        $this->assertSame($first->certificate_number, Certificate::first()->certificate_number);
        Queue::assertPushed(SendCertificateEmailJob::class, 2);

        $this->get(route('claim.download'))->assertOk();
    }

    public function test_honeypot_blocks_bot_submission(): void
    {
        $template = $this->createTemplateWithFakeImage();
        $role = EventRole::create([
            'name' => 'Peserta',
            'code_prefix' => 'PST',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);
        $participant = EventParticipant::create([
            'event_role_id' => $role->id,
            'name' => 'Bot Target',
        ]);

        $response = $this->post(route('claim.store'), [
            'event_role_id' => $role->id,
            'event_participant_id' => $participant->id,
            'participant_email' => 'bot@gmail.com',
            'website' => 'http://spam.example',
        ]);

        $response->assertSessionHasErrors('website');
        $this->assertSame(0, Certificate::count());
    }

    public function test_success_page_redirects_to_form_without_flash(): void
    {
        $this->get(route('claim.success'))
            ->assertRedirect(route('claim.form'));
    }

    public function test_public_registration_route_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_manual_resend_email_job_sends_mail_with_attachment(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $template = $this->createTemplateWithFakeImage();
        $role = EventRole::create([
            'name' => 'Pembicara',
            'code_prefix' => 'PBC',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);
        $participant = EventParticipant::create([
            'event_role_id' => $role->id,
            'name' => 'Dr. Andi Wijaya',
        ]);

        $this->post(route('claim.store'), [
            'event_role_id' => $role->id,
            'event_participant_id' => $participant->id,
            'participant_email' => 'andi@gmail.com',
        ])->assertRedirect(route('claim.success'));

        $certificate = Certificate::firstOrFail();

        // Admin masih dapat mengirim email manual dari halaman riwayat jika diperlukan
        $this->actingAs($admin)
            ->post(route('admin.certificates.resend', $certificate))
            ->assertRedirect();

        Mail::assertSent(CertificateMail::class, function (CertificateMail $mail) use ($certificate) {
            return $mail->hasTo('andi@gmail.com')
                && $mail->certificate->id === $certificate->id
                && count($mail->attachments()) === 1;
        });

        $certificate->refresh();
        $this->assertSame(EmailStatus::Sent, $certificate->email_status);
        $this->assertNotNull($certificate->sent_at);
        $this->assertNull($certificate->email_error);
    }

    public function test_admin_cannot_delete_role_with_certificates_and_can_delete_template(): void
    {
        Queue::fake();
        $admin = User::factory()->create();
        $template = $this->createTemplateWithFakeImage();
        $role = EventRole::create([
            'name' => 'Panitia',
            'code_prefix' => 'PAN',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);
        $participant = EventParticipant::create([
            'event_role_id' => $role->id,
            'name' => 'Dewi Lestari',
        ]);

        $this->post(route('claim.store'), [
            'event_role_id' => $role->id,
            'event_participant_id' => $participant->id,
            'participant_email' => 'dewi@gmail.com',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index', ['template' => $template->id]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('event_roles', ['id' => $role->id]);

        $imagePath = $template->image_path;
        $this->actingAs($admin)
            ->delete(route('admin.templates.destroy', $template))
            ->assertRedirect(route('admin.templates.index'))
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing($imagePath);
        $this->assertNull($role->fresh()->certificate_template_id);
    }

    public function test_admin_preview_pdf_does_not_increment_sequence_or_store_certificate(): void
    {
        $admin = User::factory()->create();
        $template = $this->createTemplateWithFakeImage();
        $role = EventRole::create([
            'name' => 'Panitia',
            'code_prefix' => 'PAN',
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.templates.preview'), [
                'template_id' => $template->id,
                'name_x' => 50,
                'name_y' => 55,
                'name_font_size' => 36,
                'name_color' => '#112233',
                'number_x' => 50,
                'number_y' => 38,
                'number_font_size' => 16,
                'number_color' => '#445566',
            ]);

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertSame(0, $role->fresh()->last_sequence);
        $this->assertSame(0, Certificate::count());
    }
}
