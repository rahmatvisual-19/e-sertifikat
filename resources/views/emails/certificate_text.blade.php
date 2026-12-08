Halo {{ $certificate->participant_name }},

Terima kasih atas partisipasi Anda sebagai {{ $roleName }}.
E-Sertifikat Anda telah diterbitkan dan terlampir pada email ini dalam format PDF.

Nomor Sertifikat: {{ $certificate->certificate_number }}

Silakan unduh lampiran PDF pada email ini untuk menyimpan sertifikat Anda.

Hormat kami,
{{ config('app.name', 'Sistem E-Sertifikat') }}
