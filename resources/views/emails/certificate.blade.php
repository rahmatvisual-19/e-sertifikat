<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selamat! Sertifikatmu Telah Terbit</title>
</head>
<body style="margin:0; padding:0; background-color:#edf4ee; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, Helvetica, sans-serif; color:#143d29;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#edf4ee; padding: 24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;">

                    {{-- KARTU 1: HERO DARK FOREST GREEN + PREVIEW SERTIFIKAT --}}
                    <tr>
                        <td style="background-color:#143d29; border-radius:16px; padding:24px 24px 22px; overflow:hidden;">
                            {{-- Top Bar: Organisasi & Badge --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-bottom:1px solid #24573e; padding-bottom:16px; margin-bottom:24px;">
                                <tr>
                                    <td align="left" style="color:#ffffff; font-size:13px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;">
                                        {{ config('app.name', 'SISTEM E-SERTIFIKAT') }}
                                    </td>
                                    <td align="right">
                                        <span style="display:inline-block; background-color:#1c5237; color:#6ee7b7; border:1px solid #286a49; border-radius:999px; padding:4px 12px; font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;">
                                            CERTIFICATE
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            {{-- Heading Selamat --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td align="center" style="padding-bottom:6px; color:#86efac; font-size:11px; font-weight:700; letter-spacing:0.14em; text-transform:uppercase;">
                                        A MOMENT WORTH CELEBRATING
                                    </td>
                                </tr>
                                <tr>
                                    <td align="center" style="padding-bottom:8px; color:#ffffff; font-size:28px; font-weight:800; letter-spacing:0.03em; line-height:1.2;">
                                        SELAMAT!
                                    </td>
                                </tr>
                                <tr>
                                    <td align="center" style="padding-bottom:22px; color:#d1fae5; font-size:15px; line-height:1.5;">
                                        Sertifikatmu telah terbit.
                                    </td>
                                </tr>

                                {{-- Pratinjau Gambar Sertifikat (CID Embedded file fisik agar tampil di Gmail) --}}
                                @if (! empty($previewImagePath) && is_file($previewImagePath) && isset($message))
                                    <tr>
                                        <td align="center">
                                            <img
                                                src="{{ $message->embed($previewImagePath) }}"
                                                width="552"
                                                alt="Pratinjau {{ $eventTitle }}"
                                                style="display:block; width:100%; max-width:552px; height:auto; border-radius:10px; border:1px solid #286a49;"
                                            >
                                        </td>
                                    </tr>
                                @endif
                            </table>
                        </td>
                    </tr>

                    <tr><td style="height:14px; font-size:14px; line-height:14px;">&nbsp;</td></tr>

                    {{-- KARTU 2: SAPAAN, NOMOR SERTIFIKAT & TOMBOL UNDUH --}}
                    <tr>
                        <td style="background-color:#ffffff; border-radius:16px; padding:28px 24px; border:1px solid #dce8de;">
                            <h2 style="margin:0 0 10px; font-size:22px; font-weight:700; color:#143d29; line-height:1.3;">
                                Halo, {{ $certificate->participant_name }}!
                            </h2>
                            <p style="margin:0 0 22px; font-size:14px; line-height:1.65; color:#475569;">
                                @if (! empty($customMessage))
                                    {!! nl2br(e($customMessage)) !!}
                                @else
                                    Terima kasih telah menjadi bagian dari <strong style="color:#143d29;">{{ $eventTitle }}</strong> sebagai <strong style="color:#143d29;">{{ $roleName }}</strong>. Kami mengapresiasi partisipasi dan pencapaianmu.
                                @endif
                            </p>

                            {{-- Kotak Nomor Sertifikat --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f2f7f3; border-radius:12px; margin-bottom:22px;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <div style="font-size:11px; font-weight:700; color:#64748b; letter-spacing:0.08em; text-transform:uppercase;">
                                            CERTIFICATE NUMBER
                                        </div>
                                        <div style="margin-top:6px; font-size:17px; font-weight:800; color:#143d29; font-family: 'Courier New', Courier, monospace; word-break:break-all;">
                                            {{ $certificate->certificate_number }}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            {{-- Tombol Unduh Sertifikat --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td align="center">
                                        <a
                                            href="{{ $downloadUrl }}"
                                            style="display:block; width:100%; box-sizing:border-box; background-color:#1f6f46; color:#ffffff; text-decoration:none; font-size:14px; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; padding:15px 20px; border-radius:10px; text-align:center;"
                                        >
                                            &darr; UNDUH SERTIFIKAT
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td align="center" style="padding-top:12px; font-size:12px; color:#64748b;">
                                        Sertifikat PDF juga tersedia sebagai lampiran email.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr><td style="height:14px; font-size:14px; line-height:14px;">&nbsp;</td></tr>

                    {{-- KARTU 3: WHAT'S NEXT? --}}
                    <tr>
                        <td style="background-color:#143d29; border-radius:16px; padding:24px;">
                            <div style="font-size:18px; font-weight:700; color:#ffffff; margin-bottom:18px;">
                                What's Next?
                            </div>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td valign="top" width="36" style="padding-bottom:16px; font-size:15px; font-weight:800; color:#6ee7b7; font-family: 'Courier New', Courier, monospace;">
                                        01
                                    </td>
                                    <td valign="top" style="padding-bottom:16px;">
                                        <div style="font-size:14px; font-weight:700; color:#ffffff;">Unduh</div>
                                        <div style="margin-top:2px; font-size:13px; color:#a7f3d0;">Simpan sertifikat dalam format PDF.</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td valign="top" width="36" style="padding-bottom:16px; font-size:15px; font-weight:800; color:#6ee7b7; font-family: 'Courier New', Courier, monospace;">
                                        02
                                    </td>
                                    <td valign="top" style="padding-bottom:16px;">
                                        <div style="font-size:14px; font-weight:700; color:#ffffff;">Cetak</div>
                                        <div style="margin-top:2px; font-size:13px; color:#a7f3d0;">Gunakan kertas A4 berkualitas.</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td valign="top" width="36" style="font-size:15px; font-weight:800; color:#6ee7b7; font-family: 'Courier New', Courier, monospace;">
                                        03
                                    </td>
                                    <td valign="top">
                                        <div style="font-size:14px; font-weight:700; color:#ffffff;">Bagikan</div>
                                        <div style="margin-top:2px; font-size:13px; color:#a7f3d0;">Rayakan pencapaianmu di media sosial.</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td align="center" style="padding:18px 12px 4px; font-size:11px; color:#64748b;">
                            &copy; {{ date('Y') }} {{ config('app.name', 'Sistem E-Sertifikat') }}. Semua hak dilindungi.
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
