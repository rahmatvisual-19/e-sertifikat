<?php

namespace Tests\Feature;

use App\Enums\EmailStatus;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\EventParticipant;
use App\Models\EventRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ParticipantTest extends TestCase
{
    use RefreshDatabase;

    private function createTemplateAndRole(string $name = 'Panitia', string $prefix = 'PAN'): array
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

        $path = 'templates/test-participant.png';
        Storage::disk('public')->put($path, $png);

        $template = CertificateTemplate::create([
            'title' => 'Template Uji',
            'image_path' => $path,
        ]);

        $role = EventRole::create([
            'name' => $name,
            'code_prefix' => $prefix,
            'certificate_template_id' => $template->id,
            'is_active' => true,
        ]);

        return [$template, $role];
    }

    public function test_public_json_endpoint_returns_only_role_participants_without_sensitive_fields(): void
    {
        [, $roleA] = $this->createTemplateAndRole('Panitia', 'PAN');
        $roleB = EventRole::create([
            'name' => 'Peserta',
            'code_prefix' => 'PST',
            'certificate_template_id' => $roleA->certificate_template_id,
            'is_active' => true,
        ]);

        $claimed = EventParticipant::create([
            'event_role_id' => $roleA->id,
            'name' => 'Alya Claimed',
            'email' => 'rahasia@example.com',
            'notes' => 'Catatan rahasia admin',
        ]);
        $unclaimedZ = EventParticipant::create([
            'event_role_id' => $roleA->id,
            'name' => 'Zaki Unclaimed',
        ]);
        $unclaimedB = EventParticipant::create([
            'event_role_id' => $roleA->id,
            'name' => 'Budi Unclaimed',
        ]);

        EventParticipant::create([
            'event_role_id' => $roleB->id,
            'name' => 'Orang Role Lain',
        ]);

        Certificate::create([
            'event_role_id' => $roleA->id,
            'event_participant_id' => $claimed->id,
            'certificate_number' => '001/PAN/EVENT/2026',
            'participant_name' => $claimed->name,
            'participant_email' => 'alya@gmail.com',
            'email_status' => EmailStatus::Sent,
        ]);

        $response = $this->getJson(route('claim.participants', ['role' => $roleA->id]));

        $response->assertOk();
        $data = $response->json();

        $this->assertCount(3, $data);

        // Urutan: belum klaim lebih dulu (alfabet), lalu sudah klaim
        $this->assertSame($unclaimedB->id, $data[0]['id']);
        $this->assertFalse($data[0]['claimed']);
        $this->assertSame($unclaimedZ->id, $data[1]['id']);
        $this->assertFalse($data[1]['claimed']);
        $this->assertSame($claimed->id, $data[2]['id']);
        $this->assertTrue($data[2]['claimed']);

        // Pastikan tidak ada field sensitif
        foreach ($data as $item) {
            $this->assertSame(['id', 'name', 'claimed'], array_keys($item));
        }
    }

    public function test_public_json_endpoint_rejects_invalid_or_unclaimable_role(): void
    {
        $this->getJson(route('claim.participants', ['role' => 'abc']))
            ->assertStatus(422);

        $this->getJson(route('claim.participants', ['role' => 9999]))
            ->assertNotFound();
    }

    public function test_guest_is_redirected_to_login_for_all_admin_participant_routes(): void
    {
        [, $role] = $this->createTemplateAndRole();
        $participant = EventParticipant::create([
            'event_role_id' => $role->id,
            'name' => 'Andi Pratama',
        ]);

        $this->get(route('admin.participants.index'))->assertRedirect(route('login'));
        $this->get(route('admin.participants.create'))->assertRedirect(route('login'));
        $this->post(route('admin.participants.store'), [])->assertRedirect(route('login'));
        $this->get(route('admin.participants.edit', $participant))->assertRedirect(route('login'));
        $this->put(route('admin.participants.update', $participant), [])->assertRedirect(route('login'));
        $this->delete(route('admin.participants.destroy', $participant))->assertRedirect(route('login'));
        $this->get(route('admin.participants.bulk'))->assertRedirect(route('login'));
        $this->post(route('admin.participants.bulk.store'), [])->assertRedirect(route('login'));
        $this->post(route('admin.participants.import'), [])->assertRedirect(route('login'));
        $this->get(route('admin.participants.import.template'))->assertRedirect(route('login'));
        $this->post(route('admin.participants.revoke', $participant))->assertRedirect(route('login'));
    }

    public function test_admin_can_create_single_and_bulk_participants_skipping_duplicates(): void
    {
        $admin = User::factory()->create();
        [, $role] = $this->createTemplateAndRole('Panitia', 'PAN');

        // Tambah satu peserta
        $this->actingAs($admin)
            ->post(route('admin.participants.store'), [
                'event_role_id' => $role->id,
                'name' => '  Andi   Pratama  ',
                'email' => 'andi@example.com',
                'notes' => 'Divisi Acara',
            ])
            ->assertRedirect(route('admin.participants.index'));

        $this->assertDatabaseHas('event_participants', [
            'event_role_id' => $role->id,
            'name' => 'Andi Pratama',
            'email' => 'andi@example.com',
            'notes' => 'Divisi Acara',
        ]);

        // Tambah bulk dengan duplikat case-insensitive + baris kosong
        $bulkResponse = $this->actingAs($admin)
            ->post(route('admin.participants.bulk.store'), [
                'event_role_id' => $role->id,
                'names' => "andi pratama\n\nBudi   Santoso\nbudi santoso\nCitra Dewi",
            ]);

        $bulkResponse->assertRedirect(route('admin.participants.bulk'));
        $bulkResponse->assertSessionHas('bulk_summary', function (array $summary) {
            return $summary['added'] === 2 && $summary['skipped'] === 2;
        });

        $this->assertSame(3, EventParticipant::where('event_role_id', $role->id)->count());
    }

    public function test_admin_can_import_csv_with_semicolon_bom_and_reports_invalid_rows(): void
    {
        $admin = User::factory()->create();
        [, $role] = $this->createTemplateAndRole('Panitia', 'PAN');

        EventParticipant::create([
            'event_role_id' => $role->id,
            'name' => 'Sudah Ada',
        ]);

        $csvContent = "\xEF\xBB\xBFrole;name;email;notes\n"
            . "Panitia;Nadia Putri;nadia@example.com;Divisi Acara\n"
            . "PAN;=FormulaName;fajar@example.com;+Divisi\n"
            . "Panitia;Sudah Ada;;Duplikat\n"
            . "RoleSalah;Orang Asing;;Role tidak ada\n"
            . "Panitia;Ab;;Nama terlalu pendek\n";

        $file = UploadedFile::fake()->createWithContent('peserta.csv', $csvContent);

        $response = $this->actingAs($admin)
            ->post(route('admin.participants.import'), [
                'csv_file' => $file,
            ]);

        $response->assertRedirect(route('admin.participants.index'));
        $response->assertSessionHas('import_summary', function (array $summary) {
            return $summary['added'] === 2
                && $summary['skipped'] === 1
                && $summary['failed'] === 2
                && count($summary['errors']) === 2;
        });

        $this->assertDatabaseHas('event_participants', [
            'event_role_id' => $role->id,
            'name' => 'Nadia Putri',
        ]);
        // Pastikan prefix = dan + dibersihkan (anti CSV injection)
        $this->assertDatabaseHas('event_participants', [
            'event_role_id' => $role->id,
            'name' => 'FormulaName',
            'notes' => 'Divisi',
        ]);
    }

    public function test_claimed_participant_cannot_be_deleted_or_renamed_until_revoked(): void
    {
        Queue::fake();
        $admin = User::factory()->create();
        [, $role] = $this->createTemplateAndRole('Panitia', 'PAN');

        $participant = EventParticipant::create([
            'event_role_id' => $role->id,
            'name' => 'Dewi Lestari',
        ]);

        // Klaim sertifikat
        $this->post(route('claim.store'), [
            'event_role_id' => $role->id,
            'event_participant_id' => $participant->id,
            'participant_email' => 'dewi@gmail.com',
        ])->assertRedirect(route('claim.success'));

        $cert = Certificate::firstOrFail();
        $pdfPath = $cert->pdf_path;
        Storage::disk('private')->assertExists($pdfPath);
        $this->assertSame(1, $role->fresh()->last_sequence);

        // Hapus peserta ditolak
        $this->actingAs($admin)
            ->delete(route('admin.participants.destroy', $participant))
            ->assertRedirect(route('admin.participants.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('event_participants', ['id' => $participant->id]);

        // Edit nama peserta ditolak
        $this->actingAs($admin)
            ->put(route('admin.participants.update', $participant), [
                'event_role_id' => $role->id,
                'name' => 'Nama Baru Ditolak',
                'email' => null,
                'notes' => null,
            ])
            ->assertSessionHasErrors('name');
        $this->assertSame('Dewi Lestari', $participant->fresh()->name);

        // Cabut Klaim menghapus sertifikat & PDF, tetapi last_sequence tetap 1
        $this->actingAs($admin)
            ->post(route('admin.participants.revoke', $participant))
            ->assertRedirect(route('admin.participants.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('certificates', ['id' => $cert->id]);
        Storage::disk('private')->assertMissing($pdfPath);
        $this->assertSame(1, $role->fresh()->last_sequence);

        // Peserta bisa klaim ulang dan mendapat nomor urut berikutnya (002)
        $this->post(route('claim.store'), [
            'event_role_id' => $role->id,
            'event_participant_id' => $participant->id,
            'participant_email' => 'dewi.baru@gmail.com',
        ])->assertRedirect(route('claim.success'));

        $newCert = Certificate::firstOrFail();
        $this->assertSame(2, $role->fresh()->last_sequence);
        $this->assertStringStartsWith('002/PAN/', $newCert->certificate_number);
    }

    public function test_backfill_command_links_legacy_certificates_idempotently_and_reports_conflicts(): void
    {
        [, $role] = $this->createTemplateAndRole('Peserta', 'PST');

        $legacy1 = Certificate::create([
            'event_role_id' => $role->id,
            'event_participant_id' => null,
            'certificate_number' => '001/PST/EVENT/2026',
            'participant_name' => 'Andi Lama',
            'participant_email' => 'andi1@gmail.com',
            'email_status' => EmailStatus::Sent,
        ]);

        // Sertifikat lama kedua dengan nama sama pada role sama -> konflik
        $legacyConflict = Certificate::create([
            'event_role_id' => $role->id,
            'event_participant_id' => null,
            'certificate_number' => '002/PST/EVENT/2026',
            'participant_name' => 'Andi Lama',
            'participant_email' => 'andi2@gmail.com',
            'email_status' => EmailStatus::Sent,
        ]);

        $this->artisan('participants:backfill')
            ->expectsOutputToContain('1 peserta baru dibuat, 1 sertifikat ditautkan, 1 konflik')
            ->assertExitCode(0);

        $this->assertNotNull($legacy1->fresh()->event_participant_id);
        $this->assertNull($legacyConflict->fresh()->event_participant_id);

        // Jalankan ulang: tetap aman & tidak merusak data
        $this->artisan('participants:backfill')
            ->expectsOutputToContain('0 peserta baru dibuat, 0 sertifikat ditautkan, 1 konflik')
            ->assertExitCode(0);
    }
}
