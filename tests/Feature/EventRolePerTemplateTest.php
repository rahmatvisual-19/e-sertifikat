<?php

namespace Tests\Feature;

use App\Enums\EmailStatus;
use App\Mail\CertificateMail;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\EventParticipant;
use App\Models\EventRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventRolePerTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function makeTemplate(string $title): CertificateTemplate
    {
        Storage::fake('public');

        return CertificateTemplate::create([
            'title' => $title,
            'image_path' => 'templates/sample.png',
        ]);
    }

    public function test_different_templates_can_have_same_role_name_and_prefix_independently(): void
    {
        $admin = User::factory()->create();
        $tplA = $this->makeTemplate('Sertifikat IAEI 2026');
        $tplB = $this->makeTemplate('Workshop Fintech 2026');

        // Buat Peserta (PST) untuk Event A
        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'Peserta',
                'code_prefix' => 'PST',
                'certificate_template_id' => $tplA->id,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.roles.index', ['template' => $tplA->id]));

        // Buat Peserta (PST) untuk Event B -> harus berhasil (terpisah per template!)
        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'Peserta',
                'code_prefix' => 'PST',
                'certificate_template_id' => $tplB->id,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.roles.index', ['template' => $tplB->id]));

        $this->assertSame(2, EventRole::where('name', 'Peserta')->count());

        // Duplikat di template yang SAMA tetap ditolak
        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'Peserta',
                'code_prefix' => 'PST',
                'certificate_template_id' => $tplA->id,
                'is_active' => true,
            ])
            ->assertSessionHasErrors(['name', 'code_prefix']);
    }

    public function test_public_template_claim_url_only_displays_roles_for_that_template(): void
    {
        $tplA = $this->makeTemplate('Sertifikat IAEI 2026');
        $tplB = $this->makeTemplate('Workshop Fintech 2026');

        $roleA = EventRole::create([
            'name' => 'Pengurus IAEI',
            'code_prefix' => 'PGR',
            'certificate_template_id' => $tplA->id,
            'is_active' => true,
        ]);
        EventParticipant::create(['event_role_id' => $roleA->id, 'name' => 'Andi IAEI']);

        $roleB = EventRole::create([
            'name' => 'Peserta Fintech',
            'code_prefix' => 'PST',
            'certificate_template_id' => $tplB->id,
            'is_active' => true,
        ]);
        EventParticipant::create(['event_role_id' => $roleB->id, 'name' => 'Budi Fintech']);

        $this->get(route('claim.template', $tplA->slug))
            ->assertOk()
            ->assertSee('Sertifikat IAEI 2026')
            ->assertSee('Pengurus IAEI')
            ->assertDontSee('Peserta Fintech');

        $this->get(route('claim.template', $tplB->slug))
            ->assertOk()
            ->assertSee('Workshop Fintech 2026')
            ->assertSee('Peserta Fintech')
            ->assertDontSee('Pengurus IAEI');
    }

    public function test_role_can_have_custom_email_subject_and_message_with_placeholders(): void
    {
        $admin = User::factory()->create();
        $tpl = $this->makeTemplate('Konferensi IAEI 2026');

        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'Narasumber',
                'code_prefix' => 'NRS',
                'certificate_template_id' => $tpl->id,
                'is_active' => true,
                'email_subject' => 'Terima Kasih {role} {nama} ({nomor})',
                'email_message' => "Yth. {nama},\nApresiasi setinggi-tingginya sebagai {role} pada {event} dengan nomor {nomor}.",
            ])
            ->assertRedirect(route('admin.roles.index', ['template' => $tpl->id]));

        $role = EventRole::where('code_prefix', 'NRS')->firstOrFail();
        $this->assertSame('Terima Kasih {role} {nama} ({nomor})', $role->email_subject);

        $certificate = Certificate::create([
            'event_role_id' => $role->id,
            'certificate_number' => '001/NRS/EVENT/2026',
            'participant_name' => 'Dr. Siti Aminah',
            'participant_email' => 'siti@example.com',
            'email_status' => EmailStatus::Pending,
        ]);

        $mailable = new CertificateMail($certificate);
        $mailable->assertHasSubject('Terima Kasih Narasumber Dr. Siti Aminah (001/NRS/EVENT/2026)');
        $mailable->assertSeeInHtml('Yth. Dr. Siti Aminah,');
        $mailable->assertSeeInHtml('Apresiasi setinggi-tingginya sebagai Narasumber pada Konferensi IAEI 2026 dengan nomor 001/NRS/EVENT/2026.');
        $mailable->assertSeeInText('Apresiasi setinggi-tingginya sebagai Narasumber pada Konferensi IAEI 2026 dengan nomor 001/NRS/EVENT/2026.');
    }

    public function test_role_without_custom_email_uses_default_subject_and_message(): void
    {
        $tpl = $this->makeTemplate('Seminar Ekonomi 2026');
        $role = EventRole::create([
            'name' => 'Peserta',
            'code_prefix' => 'PST',
            'certificate_template_id' => $tpl->id,
            'is_active' => true,
        ]);

        $certificate = Certificate::create([
            'event_role_id' => $role->id,
            'certificate_number' => '002/PST/EVENT/2026',
            'participant_name' => 'Budi Santoso',
            'participant_email' => 'budi@example.com',
            'email_status' => EmailStatus::Pending,
        ]);

        $mailable = new CertificateMail($certificate);
        $mailable->assertHasSubject('E-Sertifikat Peserta - 002/PST/EVENT/2026');
        $mailable->assertSeeInHtml('Terima kasih telah menjadi bagian dari');
        $mailable->assertSeeInHtml('Seminar Ekonomi 2026');
    }
}
