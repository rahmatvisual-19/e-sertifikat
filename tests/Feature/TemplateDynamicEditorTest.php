<?php

namespace Tests\Feature;

use App\Models\CertificateTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class TemplateDynamicEditorTest extends TestCase
{
    use RefreshDatabase;

    private function createTemplate(): CertificateTemplate
    {
        Storage::fake('public');

        $img = imagecreatetruecolor(1754, 1240);
        $bg = imagecolorallocate($img, 255, 255, 255);
        imagefilledrectangle($img, 0, 0, 1754, 1240, $bg);
        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        $path = 'templates/dynamic-test.png';
        Storage::disk('public')->put($path, $png);

        return CertificateTemplate::create([
            'title' => 'Template Dinamis',
            'image_path' => $path,
        ]);
    }

    public function test_admin_can_save_dynamic_text_layers_including_times_new_roman_and_alignment(): void
    {
        $admin = User::factory()->create();
        $template = $this->createTemplate();

        $layers = [
            [
                'id' => 'layer_number',
                'key' => 'number',
                'label' => 'No. Sertifikat',
                'sample' => '001/PAN/EVENT/2026',
                'x' => 50,
                'y' => 35,
                'font_size' => 16,
                'color' => '#333333',
                'font_family' => 'poppins',
                'font_weight' => 'normal',
                'font_style' => 'normal',
                'text_align' => 'center',
            ],
            [
                'id' => 'layer_name',
                'key' => 'name',
                'label' => 'Nama',
                'sample' => 'Andi Pratama',
                'x' => 48.5,
                'y' => 52.25,
                'font_size' => 36,
                'color' => '#112233',
                'font_family' => 'times_new_roman',
                'font_weight' => 'bold',
                'font_style' => 'italic',
                'text_align' => 'left',
            ],
            [
                'id' => 'layer_role',
                'key' => 'role',
                'label' => 'Peran',
                'sample' => 'PEMBICARA',
                'x' => 55,
                'y' => 65,
                'font_size' => 20,
                'color' => '#0f172a',
                'font_family' => 'pt_serif',
                'font_weight' => 'bold',
                'font_style' => 'normal',
                'text_align' => 'right',
            ],
        ];

        $this->actingAs($admin)
            ->put(route('admin.templates.update', $template), [
                'title' => 'Template Dinamis Updated',
                'text_layers_json' => json_encode($layers),
            ])
            ->assertRedirect(route('admin.templates.index'))
            ->assertSessionHas('success');

        $template->refresh();
        $this->assertCount(3, $template->text_layers);
        $this->assertSame('times_new_roman', $template->name_font_family);
        $this->assertSame(48.5, $template->name_x);
        $this->assertSame(52.25, $template->name_y);
        $this->assertSame('italic', $template->name_font_style);
    }

    public function test_admin_can_preview_single_row_and_download_batch_zip_grouped_by_role(): void
    {
        $admin = User::factory()->create();
        $template = $this->createTemplate();

        $layers = [
            [
                'id' => 'l1',
                'key' => 'number',
                'label' => 'No. Sertifikat',
                'sample' => '001/PST/EVENT/2026',
                'x' => 50,
                'y' => 38,
                'font_size' => 16,
                'color' => '#333333',
                'font_family' => 'poppins',
                'font_weight' => 'normal',
                'font_style' => 'normal',
                'text_align' => 'center',
            ],
            [
                'id' => 'l2',
                'key' => 'name',
                'label' => 'Nama',
                'sample' => 'Contoh Nama',
                'x' => 50,
                'y' => 52,
                'font_size' => 34,
                'color' => '#000000',
                'font_family' => 'times_new_roman',
                'font_weight' => 'bold',
                'font_style' => 'normal',
                'text_align' => 'center',
            ],
            [
                'id' => 'l3',
                'key' => '',
                'label' => 'Peran',
                'sample' => 'PESERTA',
                'x' => 50,
                'y' => 64,
                'font_size' => 20,
                'color' => '#1e293b',
                'font_family' => 'lato',
                'font_weight' => 'normal',
                'font_style' => 'normal',
                'text_align' => 'center',
            ],
        ];

        // 1. Pratinjau PDF untuk 1 baris peserta
        $previewResponse = $this->actingAs($admin)
            ->post(route('admin.templates.preview'), [
                'template_id' => $template->id,
                'text_layers_json' => json_encode($layers),
                'row_values_json' => json_encode(['001/PST/EVENT/2026', 'Budi Santoso', 'PESERTA']),
            ]);

        $previewResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $previewResponse->getContent());

        // 2. Unduh ZIP berisi 2 sertifikat berbeda Role
        $rows = [
            ['values' => ['001/PST/EVENT/2026', 'Budi Santoso', 'PESERTA'], 'role' => 'Peserta'],
            ['values' => ['002/PAN/EVENT/2026', 'Siti Aminah', 'PANITIA'], 'role' => 'Panitia'],
        ];

        $zipResponse = $this->actingAs($admin)
            ->post(route('admin.templates.batch-zip', $template), [
                'text_layers_json' => json_encode($layers),
                'rows_json' => json_encode($rows),
            ]);

        $zipResponse->assertOk();
        $zipPath = $zipResponse->getFile()->getPathname();

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertSame(2, $zip->numFiles);

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entries[] = $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertContains('Peserta/Peserta_001_Budi_Santoso.pdf', $entries);
        $this->assertContains('Panitia/Panitia_002_Siti_Aminah.pdf', $entries);
    }
}
