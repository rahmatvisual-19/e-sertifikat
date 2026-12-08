<?php

namespace Database\Seeders;

use App\Models\CertificateTemplate;
use App\Models\EventParticipant;
use App\Models\EventRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $sampleImagePath = $this->ensureSampleTemplateImage();

        $template = CertificateTemplate::firstOrCreate(
            ['title' => 'Template Sertifikat Utama (A4 Landscape)'],
            [
                'image_path' => $sampleImagePath,
                'name_x' => 50.000,
                'name_y' => 52.000,
                'name_font_size' => 42,
                'name_color' => '#1e293b',
                'number_x' => 50.000,
                'number_y' => 38.000,
                'number_font_size' => 16,
                'number_color' => '#475569',
            ]
        );

        $rolesConfig = [
            [
                'name' => 'Pengurus',
                'code_prefix' => 'PGR',
                'certificate_template_id' => $template->id,
                'is_active' => true,
            ],
            [
                'name' => 'Panitia',
                'code_prefix' => 'PAN',
                'certificate_template_id' => $template->id,
                'is_active' => true,
            ],
            [
                'name' => 'Peserta',
                'code_prefix' => 'PST',
                'certificate_template_id' => $template->id,
                'is_active' => true,
            ],
            [
                'name' => 'Pembicara',
                'code_prefix' => 'PBC',
                'certificate_template_id' => $template->id,
                'is_active' => true,
            ],
            [
                'name' => 'Moderator',
                'code_prefix' => 'MOD',
                'certificate_template_id' => null,
                'is_active' => true,
            ],
        ];

        $roleMap = [];
        foreach ($rolesConfig as $roleData) {
            $role = EventRole::firstOrCreate(
                ['code_prefix' => $roleData['code_prefix']],
                $roleData
            );
            $roleMap[$roleData['code_prefix']] = $role;
        }

        $sampleParticipants = [
            'PGR' => [
                ['name' => 'Hendra Wijaya, M.Kom.', 'notes' => 'Ketua Umum'],
                ['name' => "Siti Ma'rifah, S.Pd.", 'notes' => 'Sekretaris Jenderal'],
                ['name' => 'Bagus Prasetyo Nugroho', 'notes' => 'Bendahara Umum'],
            ],
            'PAN' => [
                ['name' => 'Dr. Ir. Raden Mas Suryonegoro Prawirodirjo Kusumaatmadja, M.Sc.', 'notes' => 'Ketua Pelaksana'],
                ['name' => 'Nadia Putri Ramadhani', 'notes' => 'Divisi Acara'],
                ['name' => 'Fajar Rizky Ramadhan', 'notes' => 'Divisi Perlengkapan'],
                ['name' => 'Aulia Zahra Permatasari', 'notes' => 'Divisi Humas & Publikasi'],
                ['name' => 'Dimas Aditya Saputra', 'notes' => 'Divisi Dokumentasi'],
            ],
            'PST' => [
                ['name' => 'Andi Pratama', 'notes' => 'Universitas Indonesia'],
                ['name' => 'Budi Santoso', 'notes' => 'Institut Teknologi Bandung'],
                ['name' => 'Citra Dewi Anggraini', 'notes' => 'Universitas Gadjah Mada'],
                ['name' => 'Dian Purnamasari', 'notes' => 'Universitas Airlangga'],
                ['name' => 'Eko Wahyudi', 'notes' => 'Institut Teknologi Sepuluh Nopember'],
                ['name' => 'Fitriani Nur Hidayah', 'notes' => 'Universitas Brawijaya'],
                ['name' => 'Gilang Ramadhan', 'notes' => 'Universitas Diponegoro'],
                ['name' => 'Rénata Putri Mahendra', 'notes' => 'Universitas Padjadjaran'],
            ],
        ];

        foreach ($sampleParticipants as $prefix => $participants) {
            $role = $roleMap[$prefix] ?? null;
            if (! $role) {
                continue;
            }

            foreach ($participants as $participant) {
                EventParticipant::firstOrCreate(
                    [
                        'event_role_id' => $role->id,
                        'name' => $participant['name'],
                    ],
                    [
                        'notes' => $participant['notes'],
                    ]
                );
            }
        }
    }

    private function ensureSampleTemplateImage(): string
    {
        $relativePath = 'templates/default-certificate.png';

        if (Storage::disk('public')->exists($relativePath)) {
            return $relativePath;
        }

        $width = 1754;
        $height = 1240;
        $img = imagecreatetruecolor($width, $height);

        $bg = imagecolorallocate($img, 252, 250, 245);
        $navy = imagecolorallocate($img, 23, 37, 84);
        $gold = imagecolorallocate($img, 180, 138, 60);
        $slate = imagecolorallocate($img, 71, 85, 105);
        $lightGold = imagecolorallocate($img, 226, 203, 152);

        imagefilledrectangle($img, 0, 0, $width, $height, $bg);

        imagesetthickness($img, 14);
        imagerectangle($img, 48, 48, $width - 48, $height - 48, $navy);

        imagesetthickness($img, 4);
        imagerectangle($img, 74, 74, $width - 74, $height - 74, $gold);

        imagesetthickness($img, 2);
        imagerectangle($img, 90, 90, $width - 90, $height - 90, $lightGold);

        imagefilledrectangle($img, 580, 720, $width - 580, 723, $gold);

        $boldFont = resource_path('fonts/Poppins-Bold.ttf');
        $regularFont = resource_path('fonts/Poppins-Regular.ttf');

        if (function_exists('imagettftext') && file_exists($boldFont) && file_exists($regularFont)) {
            $drawCentered = function (string $text, float $size, int $y, int $color, string $font) use ($img, $width) {
                $bbox = imagettfbbox($size, 0, $font, $text);
                $textWidth = $bbox[2] - $bbox[0];
                $x = (int) (($width - $textWidth) / 2);
                imagettftext($img, $size, 0, $x, $y, $color, $font, $text);
            };

            $drawCentered('SERTIFIKAT PENGHARGAAN', 48, 250, $navy, $boldFont);
            $drawCentered('DIBERIKAN KEPADA', 20, 340, $gold, $boldFont);
            $drawCentered('Atas partisipasi dan kontribusi aktif dalam penyelenggaraan acara', 20, 800, $slate, $regularFont);
            $drawCentered('Diselenggarakan secara resmi oleh Panitia Pelaksana Event', 18, 845, $slate, $regularFont);
            $drawCentered('Ketua Pelaksana', 18, 1060, $navy, $boldFont);
            imagefilledrectangle($img, 740, 1020, $width - 740, 1022, $navy);
        }

        ob_start();
        imagepng($img);
        $pngBinary = ob_get_clean();
        imagedestroy($img);

        Storage::disk('public')->put($relativePath, $pngBinary);

        return $relativePath;
    }
}
