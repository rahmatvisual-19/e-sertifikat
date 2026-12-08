<?php

namespace App\Services;

use App\Enums\EmailStatus;
use App\Exceptions\ParticipantAlreadyClaimedException;
use App\Jobs\SendCertificateEmailJob;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\EventParticipant;
use App\Models\EventRole;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;
use ZipArchive;

class CertificateGeneratorService
{
    /**
     * Klaim sertifikat berdasarkan peserta terdaftar (nama selalu dari database).
     * Urutan lock konsisten: event_participants -> event_roles untuk mencegah deadlock.
     *
     * @return array{certificate: Certificate, already_claimed: bool, resent: bool}
     */
    public function claim(int $eventRoleId, int $eventParticipantId, string $participantEmail): array
    {
        $cleanEmail = $this->normalizeEmail($participantEmail);
        $generatedPdfPath = null;

        try {
            $result = DB::transaction(function () use ($eventRoleId, $eventParticipantId, $cleanEmail, &$generatedPdfPath) {
                $participant = EventParticipant::query()
                    ->lockForUpdate()
                    ->find($eventParticipantId);

                if (! $participant || $participant->event_role_id !== $eventRoleId) {
                    throw ValidationException::withMessages([
                        'event_participant_id' => 'Nama peserta tidak ditemukan pada role yang dipilih.',
                    ]);
                }

                $existing = Certificate::query()
                    ->where('event_participant_id', $participant->id)
                    ->first();

                if ($existing) {
                    // Selalu perbarui PDF dengan desain template & nomor terbaru saat klaim ulang
                    $role = EventRole::query()
                        ->with('certificateTemplate')
                        ->find($existing->event_role_id);

                    $certNumber = $existing->certificate_number;
                    if (
                        ! empty($participant->assigned_certificate_number)
                        && trim((string) $participant->assigned_certificate_number) !== $certNumber
                        && ! Certificate::query()
                            ->where('certificate_number', trim((string) $participant->assigned_certificate_number))
                            ->where('id', '!=', $existing->id)
                            ->exists()
                    ) {
                        $certNumber = trim((string) $participant->assigned_certificate_number);
                    }

                    if ($role && $role->certificateTemplate) {
                        $freshPdf = $this->buildPdf(
                            $role->certificateTemplate,
                            $participant->name,
                            $certNumber,
                            $role->name,
                            is_array($participant->custom_fields) ? $participant->custom_fields : []
                        )->output();

                        $pdfPath = $existing->pdf_path ?: ('certificates/' . Str::uuid()->toString() . '.pdf');
                        Storage::disk('private')->put($pdfPath, $freshPdf);

                        $existing->update([
                            'certificate_number' => $certNumber,
                            'participant_email' => $cleanEmail,
                            'pdf_path' => $pdfPath,
                            'email_status' => EmailStatus::Pending,
                            'email_error' => null,
                        ]);
                    }

                    return [
                        'certificate' => $existing->fresh(['eventRole', 'eventParticipant']),
                        'already_claimed' => true,
                        'resent' => true,
                    ];
                }

                $role = EventRole::query()
                    ->with('certificateTemplate')
                    ->lockForUpdate()
                    ->findOrFail($eventRoleId);

                if (! $role->is_active || ! $role->certificateTemplate) {
                    throw ValidationException::withMessages([
                        'event_role_id' => 'Role yang dipilih tidak aktif atau belum memiliki template sertifikat.',
                    ]);
                }

                if (! empty($participant->assigned_certificate_number)) {
                    $certificateNumber = trim((string) $participant->assigned_certificate_number);
                } else {
                    $nextSequence = $role->last_sequence + 1;
                    $role->last_sequence = $nextSequence;
                    $role->save();

                    $certificateNumber = $this->formatCertificateNumber(
                        $nextSequence,
                        $role->code_prefix,
                        $role->certificateTemplate->number_format
                    );
                }

                // Jika dua template berbeda memakai format & prefix sama persis, pastikan tetap unik
                if (Certificate::query()->where('certificate_number', $certificateNumber)->exists()) {
                    $certificateNumber .= '-E' . $role->certificate_template_id;
                }
                $officialName = $participant->name;

                $certificate = Certificate::create([
                    'event_role_id' => $role->id,
                    'event_participant_id' => $participant->id,
                    'certificate_number' => $certificateNumber,
                    'participant_name' => $officialName,
                    'participant_email' => $cleanEmail,
                    'email_status' => EmailStatus::Pending,
                ]);

                $pdfBinary = $this->buildPdf(
                    $role->certificateTemplate,
                    $officialName,
                    $certificateNumber,
                    $role->name,
                    is_array($participant->custom_fields) ? $participant->custom_fields : []
                )->output();

                $pdfPath = 'certificates/' . Str::uuid()->toString() . '.pdf';
                $stored = Storage::disk('private')->put($pdfPath, $pdfBinary);

                if (! $stored) {
                    throw new RuntimeException('Gagal menyimpan file PDF sertifikat ke penyimpanan.');
                }

                $generatedPdfPath = $pdfPath;

                $certificate->update([
                    'pdf_path' => $pdfPath,
                ]);

                return [
                    'certificate' => $certificate->fresh(['eventRole', 'eventParticipant']),
                    'already_claimed' => false,
                    'resent' => true,
                ];
            });
        } catch (Throwable $e) {
            if ($generatedPdfPath && Storage::disk('private')->exists($generatedPdfPath)) {
                Storage::disk('private')->delete($generatedPdfPath);
            }

            throw $e;
        }

        // Dispatch pengiriman email setelah transaksi commit; bila SMTP gagal pada mode sync,
        // catat status gagal tanpa menggagalkan unduhan PDF peserta.
        $this->safeDispatchEmail($result['certificate']->id);

        return $result;
    }

    private function safeDispatchEmail(int $certificateId): void
    {
        try {
            SendCertificateEmailJob::dispatch($certificateId)->afterCommit();
        } catch (Throwable $e) {
            Certificate::whereKey($certificateId)->update([
                'email_status' => EmailStatus::Failed->value,
                'email_error' => Str::limit($e->getMessage(), 1000),
            ]);
        }
    }

    /**
     * Cabut klaim sertifikat peserta (menghapus record & file PDF; last_sequence tidak dikurangi).
     */
    public function revokeClaim(EventParticipant $participant): bool
    {
        $pdfPathToDelete = null;

        $revoked = DB::transaction(function () use ($participant, &$pdfPathToDelete) {
            $lockedParticipant = EventParticipant::query()
                ->lockForUpdate()
                ->findOrFail($participant->id);

            $certificate = Certificate::query()
                ->where('event_participant_id', $lockedParticipant->id)
                ->first();

            if (! $certificate) {
                return false;
            }

            $pdfPathToDelete = $certificate->pdf_path;
            $certificate->delete();

            return true;
        });

        if ($revoked && $pdfPathToDelete && Storage::disk('private')->exists($pdfPathToDelete)) {
            Storage::disk('private')->delete($pdfPathToDelete);
        }

        return $revoked;
    }

    /**
     * Buat PDF preview dari konfigurasi editor yang belum disimpan (tidak menyentuh DB/sequence).
     *
     * @param  array<string, mixed>  $overrides
     */
    public function buildPreviewPdf(CertificateTemplate $template, array $overrides = []): DomPdfWrapper
    {
        if (! empty($overrides['layers']) && is_array($overrides['layers'])) {
            $rowValues = is_array($overrides['row_values'] ?? null) ? $overrides['row_values'] : [];

            return $this->buildPdfFromLayers($template, $overrides['layers'], $rowValues);
        }

        $previewTemplate = clone $template;
        $previewTemplate->text_layers = null;
        $previewTemplate->fill([
            'name_x' => $overrides['name_x'] ?? $template->name_x,
            'name_y' => $overrides['name_y'] ?? $template->name_y,
            'name_font_size' => $overrides['name_font_size'] ?? $template->name_font_size,
            'name_color' => $overrides['name_color'] ?? $template->name_color,
            'name_font_family' => $overrides['name_font_family'] ?? $template->name_font_family ?? 'poppins',
            'name_font_weight' => $overrides['name_font_weight'] ?? $template->name_font_weight ?? 'bold',
            'name_font_style' => $overrides['name_font_style'] ?? $template->name_font_style ?? 'normal',
            'number_x' => $overrides['number_x'] ?? $template->number_x,
            'number_y' => $overrides['number_y'] ?? $template->number_y,
            'number_font_size' => $overrides['number_font_size'] ?? $template->number_font_size,
            'number_color' => $overrides['number_color'] ?? $template->number_color,
            'number_font_family' => $overrides['number_font_family'] ?? $template->number_font_family ?? 'poppins',
            'number_font_weight' => $overrides['number_font_weight'] ?? $template->number_font_weight ?? 'normal',
            'number_font_style' => $overrides['number_font_style'] ?? $template->number_font_style ?? 'normal',
        ]);

        $dummyNumber = $this->formatCertificateNumber(1, 'PAN');

        return $this->buildPdf($previewTemplate, 'CONTOH NAMA PESERTA', $dummyNumber, 'Panitia');
    }

    /**
     * Render DomPDF object untuk klaim sertifikat standar.
     */
    public function buildPdf(
        CertificateTemplate $template,
        string $participantName,
        string $certificateNumber,
        ?string $roleName = null,
        array $customFields = []
    ): DomPdfWrapper {
        $layers = $template->resolved_text_layers;
        $values = [];

        foreach ($layers as $idx => $layer) {
            $key = (string) ($layer['key'] ?? '');
            $label = (string) ($layer['label'] ?? '');
            $labelLower = mb_strtolower($label);

            if ($key === 'name' || ($key === '' && str_contains($labelLower, 'nama'))) {
                $values[$idx] = $participantName;
            } elseif ($key === 'number' || ($key === '' && (str_contains($labelLower, 'nomor') || str_contains($labelLower, 'no.')))) {
                $values[$idx] = $certificateNumber;
            } elseif (array_key_exists($label, $customFields) && trim((string) $customFields[$label]) !== '') {
                $values[$idx] = (string) $customFields[$label];
            } elseif ($roleName !== null && ($key === 'role' || str_contains($labelLower, 'peran') || str_contains($labelLower, 'role'))) {
                $values[$idx] = $roleName;
            } else {
                $values[$idx] = (string) ($layer['sample'] ?? '');
            }
        }

        return $this->buildPdfFromLayers($template, $layers, $values, $certificateNumber);
    }

    /**
     * Render DomPDF dari daftar layer teks dinamis beserta nilainya.
     *
     * @param  array<int, array<string, mixed>>  $layers
     * @param  array<int, string>  $valuesByIndex
     */
    public function buildPdfFromLayers(
        CertificateTemplate $template,
        array $layers,
        array $valuesByIndex = [],
        string $documentTitle = 'Sertifikat'
    ): DomPdfWrapper {
        $imageDataUri = $this->encodeTemplateImage($template->image_path);
        $fontFaces = [];
        $renderedLayers = [];

        foreach (array_values($layers) as $idx => $layer) {
            $fontKey = (string) ($layer['font_family'] ?? 'poppins');
            $fontCss = $this->registerFontForPdf($template, $fontKey, $fontFaces);
            $align = in_array($layer['text_align'] ?? 'center', ['left', 'center', 'right'], true)
                ? (string) $layer['text_align']
                : 'center';

            $layout = $this->computeTextLayout(
                xPercent: (float) ($layer['x'] ?? 50),
                yPercent: (float) ($layer['y'] ?? 50),
                fontSizePx: (int) ($layer['font_size'] ?? 24),
                color: (string) ($layer['color'] ?? '#000000'),
                textAlign: $align,
            );

            $textValue = array_key_exists($idx, $valuesByIndex)
                ? (string) $valuesByIndex[$idx]
                : (string) ($layer['sample'] ?? '');

            $renderedLayers[] = [
                ...$layout,
                'text' => $textValue,
                'font_family' => $fontCss,
                'font_weight' => (($layer['font_weight'] ?? 'normal') === 'bold') ? '700' : '400',
                'font_style' => (($layer['font_style'] ?? 'normal') === 'italic') ? 'italic' : 'normal',
            ];
        }

        return Pdf::loadView('pdf.certificate', [
            'documentTitle' => $documentTitle,
            'imageDataUri' => $imageDataUri,
            'renderedLayers' => $renderedLayers,
            'fontFaces' => array_values($fontFaces),
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('dpi', 96)
            ->setOption('enable_remote', false)
            ->setOption('enable_html5_parser', true);
    }

    /**
     * Generate file ZIP sementara berisi sertifikat PDF untuk setiap baris data, dikelompokkan per Role.
     *
     * @param  array<int, array<string, mixed>>  $layers
     * @param  array<int, array{values: array<int, string>, role: string}>  $rows
     */
    public function generateBatchZip(CertificateTemplate $template, array $layers, array $rows): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia di server.');
        }

        $tempDir = storage_path('app/private/tmp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $zipPath = $tempDir . DIRECTORY_SEPARATOR . 'batch-' . Str::uuid()->toString() . '.zip';
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat file arsip ZIP sementara.');
        }

        $usedNames = [];

        try {
            foreach (array_values($rows) as $idx => $row) {
                $values = is_array($row['values'] ?? null) ? array_values($row['values']) : [];
                $roleRaw = trim((string) ($row['role'] ?? ''));
                $roleFolder = $this->sanitizeFilenameSegment($roleRaw !== '' ? $roleRaw : 'Umum');

                // Pilih teks paling representatif untuk nama file (utamakan kolom Nama, fallback kolom pertama non-kosong)
                $primaryLabel = '';
                foreach ($layers as $lIdx => $layer) {
                    $lbl = mb_strtolower((string) ($layer['label'] ?? ''));
                    if ((($layer['key'] ?? '') === 'name' || str_contains($lbl, 'nama')) && ! empty($values[$lIdx])) {
                        $primaryLabel = trim((string) $values[$lIdx]);
                        break;
                    }
                }
                if ($primaryLabel === '') {
                    foreach ($values as $v) {
                        if (trim((string) $v) !== '') {
                            $primaryLabel = trim((string) $v);
                            break;
                        }
                    }
                }

                $safeLabel = $this->sanitizeFilenameSegment($primaryLabel !== '' ? $primaryLabel : 'Sertifikat');
                $seq = str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
                $baseEntry = "{$roleFolder}/{$roleFolder}_{$seq}_{$safeLabel}.pdf";

                // Pastikan tidak ada tabrakan nama file di dalam ZIP
                $entryName = $baseEntry;
                $dup = 2;
                while (isset($usedNames[$entryName])) {
                    $entryName = "{$roleFolder}/{$roleFolder}_{$seq}_{$safeLabel}_{$dup}.pdf";
                    $dup++;
                }
                $usedNames[$entryName] = true;

                $pdfBinary = $this->buildPdfFromLayers(
                    $template,
                    $layers,
                    $values,
                    $primaryLabel ?: "Sertifikat {$seq}"
                )->output();

                $zip->addFromString($entryName, $pdfBinary);
            }

            $zip->close();
        } catch (Throwable $e) {
            $zip->close();
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
            throw $e;
        }

        return $zipPath;
    }

    /**
     * Hitung posisi teks absolut tanpa CSS transform agar identik di DomPDF.
     *
     * @return array{left_percent: float, top_px: float, font_size: int, color: string, text_align: string}
     */
    public function computeTextLayout(
        float $xPercent,
        float $yPercent,
        int $fontSizePx,
        string $color,
        string $textAlign = 'center'
    ): array {
        $pageHeightPx = (float) config('certificate.page_height_px', 793.7);

        $leftPercent = match ($textAlign) {
            'left' => round($xPercent, 3),
            'right' => round($xPercent - 100.0, 3),
            default => round($xPercent - 50.0, 3),
        };

        $topPx = round(($yPercent / 100.0) * $pageHeightPx - ($fontSizePx * 0.55), 2);

        return [
            'left_percent' => $leftPercent,
            'top_px' => $topPx,
            'font_size' => $fontSizePx,
            'color' => $color,
            'text_align' => $textAlign,
        ];
    }

    public function formatCertificateNumber(
        int $sequence,
        string $codePrefix,
        ?string $format = null
    ): string {
        $pattern = ($format !== null && trim($format) !== '')
            ? trim($format)
            : '{SEQ3}/{PREFIX}/{EVENT}/{YEAR}';

        $romans = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $monthNum = (int) date('n');

        return strtr($pattern, [
            '{SEQ}' => (string) $sequence,
            '{SEQ3}' => sprintf('%03d', $sequence),
            '{SEQ4}' => sprintf('%04d', $sequence),
            '{PREFIX}' => strtoupper($codePrefix),
            '{EVENT}' => (string) config('certificate.event_code', 'EVENT'),
            '{YEAR}' => date('Y'),
            '{MONTH}' => date('m'),
            '{MONTH_ROMAN}' => $romans[$monthNum] ?? date('m'),
        ]);
    }

    /**
     * Kirim ulang email dari admin (tanpa cooldown).
     */
    public function forceResend(Certificate $certificate): void
    {
        $certificate->update([
            'email_status' => EmailStatus::Pending,
            'email_error' => null,
        ]);

        $this->safeDispatchEmail($certificate->id);
    }

    /**
     * Daftarkan @font-face untuk DomPDF berdasarkan kunci font atau font kustom template.
     *
     * @param  array<string, array{family: string, weight: int, path: string}>  $fontFaces
     */
    private function registerFontForPdf(CertificateTemplate $template, string $fontKey, array &$fontFaces): string
    {
        if (
            $fontKey === 'custom'
            && $template->custom_font_path
            && Storage::disk('public')->exists($template->custom_font_path)
        ) {
            $customPath = $this->normalizePath(Storage::disk('public')->path($template->custom_font_path));
            $fontFaces['custom_400'] = ['family' => 'CustomTemplateFont', 'weight' => 400, 'path' => $customPath];
            $fontFaces['custom_700'] = ['family' => 'CustomTemplateFont', 'weight' => 700, 'path' => $customPath];

            return "'CustomTemplateFont', 'DejaVu Sans', sans-serif";
        }

        $fonts = config('certificate.fonts', []);
        $selected = $fonts[$fontKey] ?? $fonts['poppins'] ?? [
            'css_family' => 'Poppins',
            'css_stack' => "'Poppins', sans-serif",
            'regular' => 'fonts/Poppins-Regular.ttf',
            'bold' => 'fonts/Poppins-Bold.ttf',
            'builtin' => false,
        ];

        if (! empty($selected['builtin'])) {
            return (string) ($selected['css_stack'] ?? "'Times New Roman', Times, serif");
        }

        $family = (string) $selected['css_family'];
        $regularPath = $this->normalizePath(resource_path((string) $selected['regular']));
        $boldPath = $this->normalizePath(resource_path((string) ($selected['bold'] ?? $selected['regular'])));

        $fontFaces["{$family}_400"] = ['family' => $family, 'weight' => 400, 'path' => $regularPath];
        $fontFaces["{$family}_700"] = ['family' => $family, 'weight' => 700, 'path' => $boldPath];

        return "'{$family}', 'DejaVu Sans', sans-serif";
    }

    /**
     * @return array{certificate: Certificate, already_claimed: bool, resent: bool}
     */
    private function handleDuplicateClaim(Certificate $existing): array
    {
        $cooldownSeconds = (int) config('certificate.resend_cooldown', 300);
        $canResend = $existing->updated_at === null
            || $existing->updated_at->lte(now()->subSeconds($cooldownSeconds));

        if ($canResend) {
            $existing->update([
                'email_status' => EmailStatus::Pending,
                'email_error' => null,
            ]);

            SendCertificateEmailJob::dispatch($existing->id)->afterCommit();
        }

        return [
            'certificate' => $existing->fresh(['eventRole', 'eventParticipant']),
            'already_claimed' => true,
            'resent' => $canResend,
        ];
    }

    private function encodeTemplateImage(string $imagePath): string
    {
        if (! Storage::disk('public')->exists($imagePath)) {
            throw new RuntimeException("File gambar template tidak ditemukan: {$imagePath}");
        }

        $absolutePath = Storage::disk('public')->path($imagePath);
        $binary = file_get_contents($absolutePath);

        if ($binary === false) {
            throw new RuntimeException("Gagal membaca file gambar template: {$imagePath}");
        }

        $mime = Storage::disk('public')->mimeType($imagePath) ?: 'image/png';

        // Flatten PNG (terutama PNG RGBA/ber-alpha) ke JPEG kualitas tinggi (98)
        // agar backend CPDF DomPDF tidak memunculkan bercak hitam/artefak alpha mask.
        if ($mime === 'image/png' && function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring($binary);
            if ($src !== false) {
                $width = imagesx($src);
                $height = imagesy($src);

                $canvas = imagecreatetruecolor($width, $height);
                imagealphablending($canvas, true);
                $white = imagecolorallocate($canvas, 255, 255, 255);
                imagefilledrectangle($canvas, 0, 0, $width, $height, $white);
                imagecopy($canvas, $src, 0, 0, 0, 0, $width, $height);

                ob_start();
                imagejpeg($canvas, null, 98);
                $jpegBinary = ob_get_clean();

                imagedestroy($src);
                imagedestroy($canvas);

                if (is_string($jpegBinary) && $jpegBinary !== '') {
                    return 'data:image/jpeg;base64,' . base64_encode($jpegBinary);
                }
            }
        }

        return 'data:' . $mime . ';base64,' . base64_encode($binary);
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private function normalizePath(string $path): string
    {
        return str_replace('\\', '/', $path);
    }

    private function sanitizeFilenameSegment(string $text): string
    {
        $clean = preg_replace('/[^A-Za-z0-9\-_]+/', '_', trim($text));
        $clean = trim((string) $clean, '_');

        return Str::limit($clean !== '' ? $clean : 'Item', 60, '');
    }
}
