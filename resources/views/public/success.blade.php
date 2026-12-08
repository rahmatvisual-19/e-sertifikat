<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sertifikat Siap Diunduh — {{ config('app.name', 'Sistem E-Sertifikat') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col justify-between">
    <header class="w-full border-b border-slate-200 bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ $result['return_url'] ?? route('claim.form') }}" class="font-semibold text-slate-900 tracking-tight">
                {{ config('app.name', 'Sistem E-Sertifikat') }}
            </a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-8 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </div>

            <h1 class="mt-5 text-xl font-bold text-slate-900">
                @if (! empty($result['already_claimed']))
                    Sertifikat Siap Diunduh Ulang
                @else
                    Sertifikat Berhasil Diterbitkan
                @endif
            </h1>

            <div class="mt-5 rounded-xl bg-slate-100 border border-slate-200 px-4 py-4">
                <div class="text-xs font-medium uppercase tracking-wider text-slate-500">
                    Nomor Sertifikat
                </div>
                <div class="mt-1 font-mono text-lg font-bold text-slate-900 break-all">
                    {{ $result['certificate_number'] }}
                </div>
                @if (! empty($result['participant_name']))
                    <div class="mt-2 text-xs text-slate-600">
                        Atas nama: <span class="font-semibold text-slate-800">{{ $result['participant_name'] }}</span>
                        @if (! empty($result['role_name']))
                            ({{ $result['role_name'] }})
                        @endif
                    </div>
                @endif
            </div>

            <p class="mt-5 text-sm text-slate-600 leading-relaxed">
                File PDF sertifikat Anda sedang diunduh secara otomatis dan salinannya juga sedang dikirim ke
                <span class="font-semibold text-slate-900">{{ $result['masked_email'] }}</span>
                (cek inbox atau folder spam).
            </p>

            <div class="mt-6 space-y-2.5">
                <a
                    id="auto-download-link"
                    href="{{ route('claim.download') }}"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-800 transition"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Unduh Sertifikat (PDF)</span>
                </a>

                <a
                    href="{{ $result['return_url'] ?? route('claim.form') }}"
                    class="inline-flex w-full items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    Kembali
                </a>
            </div>
        </div>
    </main>

    <footer class="py-5 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} {{ config('app.name', 'Sistem E-Sertifikat') }}
    </footer>

    <script>
        window.addEventListener('DOMContentLoaded', function () {
            setTimeout(function () {
                window.location.href = @json(route('claim.download'));
            }, 350);
        });
    </script>
</body>
</html>
