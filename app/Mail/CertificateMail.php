<?php

namespace App\Mail;

use App\Models\Certificate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class CertificateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Certificate $certificate
    ) {}

    public function envelope(): Envelope
    {
        $roleName = $this->certificate->eventRole?->name ?? 'Event';
        $fromAddress = (string) config('mail.from.address', 'e.certificat3@gmail.com');
        $fromName = (string) config('mail.from.name', config('app.name', 'Sistem E-Sertifikat'));

        return new Envelope(
            replyTo: [new Address($fromAddress, $fromName)],
            subject: "E-Sertifikat {$roleName} - {$this->certificate->certificate_number}",
        );
    }

    public function content(): Content
    {
        $this->certificate->loadMissing('eventRole.certificateTemplate');

        $template = $this->certificate->eventRole?->certificateTemplate;
        $eventTitle = $template?->title ?? config('app.name', 'Event');
        $downloadUrl = URL::signedRoute('claim.email-download', ['certificate' => $this->certificate->id]);
        $previewImagePath = $this->ensureEventBannerJpegPath();

        return new Content(
            view: 'emails.certificate',
            text: 'emails.certificate_text',
            with: [
                'certificate' => $this->certificate,
                'roleName' => $this->certificate->eventRole?->name ?? 'Peserta',
                'eventTitle' => $eventTitle,
                'downloadUrl' => $downloadUrl,
                'previewImagePath' => $previewImagePath,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! $this->certificate->pdf_path || ! Storage::disk('private')->exists($this->certificate->pdf_path)) {
            return [];
        }

        $safeName = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $this->certificate->participant_name);
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $this->certificate->certificate_number);
        $safeFilename = trim($safeName, '_') . '_' . trim($safeNumber, '_') . '.pdf';

        return [
            Attachment::fromStorageDisk('private', $this->certificate->pdf_path)
                ->as($safeFilename)
                ->withMime('application/pdf'),
        ];
    }

    /**
     * Buat & cache banner ilustrasi event (lebar maks 800px) agar $message->embed() ringan & 100% stabil di Gmail.
     */
    private function ensureEventBannerJpegPath(): ?string
    {
        $sourcePath = resource_path('images/email-event-banner.jpg');
        if (! is_file($sourcePath)) {
            return null;
        }

        $cacheDir = storage_path('app/private/email_previews');
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }

        $hash = md5($sourcePath . '|' . @filemtime($sourcePath));
        $cachedPath = $cacheDir . DIRECTORY_SEPARATOR . "event_banner_{$hash}.jpg";

        if (is_file($cachedPath) && filesize($cachedPath) > 0) {
            return $cachedPath;
        }

        $binary = @file_get_contents($sourcePath);
        if ($binary === false || ! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return $sourcePath;
        }

        $src = @imagecreatefromstring($binary);
        if ($src === false) {
            return $sourcePath;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        $targetW = min(800, $origW);
        $targetH = max(1, (int) round($origH * ($targetW / max(1, $origW))));

        $canvas = imagecreatetruecolor($targetW, $targetH);
        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
        imagejpeg($canvas, $cachedPath, 86);

        imagedestroy($src);
        imagedestroy($canvas);

        return is_file($cachedPath) ? $cachedPath : $sourcePath;
    }
}
