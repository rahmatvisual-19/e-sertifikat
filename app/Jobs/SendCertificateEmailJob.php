<?php

namespace App\Jobs;

use App\Enums\EmailStatus;
use App\Mail\CertificateMail;
use App\Models\Certificate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SendCertificateEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public int $certificateId
    ) {}

    public function handle(): void
    {
        $certificate = Certificate::with('eventRole')->find($this->certificateId);

        if (! $certificate) {
            return;
        }

        if (! $certificate->pdf_path || ! Storage::disk('private')->exists($certificate->pdf_path)) {
            throw new RuntimeException('File PDF sertifikat tidak ditemukan di penyimpanan private.');
        }

        Mail::to($certificate->participant_email)->send(new CertificateMail($certificate));

        $certificate->update([
            'email_status' => EmailStatus::Sent,
            'email_error' => null,
            'sent_at' => now(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Certificate::whereKey($this->certificateId)->update([
            'email_status' => EmailStatus::Failed->value,
            'email_error' => $exception
                ? Str::limit($exception->getMessage(), 1000)
                : 'Pengiriman email gagal tanpa pesan error.',
        ]);
    }
}
