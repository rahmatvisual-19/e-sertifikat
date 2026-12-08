<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Dashboard E-Sertifikat
            </h2>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.participants.index') }}" class="inline-flex items-center rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition">
                    Kelola Peserta
                </a>
                <a href="{{ route('admin.templates.create') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    + Upload Template
                </a>
                <a href="{{ route('admin.roles.create') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    + Tambah Role
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Kartu Ringkasan --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                    <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Peserta Terdaftar</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($stats['participants_total']) }}</div>
                </div>
                <div class="bg-white rounded-xl border border-sky-200 p-5 shadow-sm">
                    <div class="text-xs font-medium uppercase tracking-wider text-sky-700">Belum Klaim</div>
                    <div class="mt-2 text-2xl font-bold text-sky-800">{{ number_format($stats['participants_unclaimed']) }}</div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                    <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Sertifikat</div>
                    <div class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($stats['total']) }}</div>
                </div>
                <div class="bg-white rounded-xl border border-emerald-200 p-5 shadow-sm">
                    <div class="text-xs font-medium uppercase tracking-wider text-emerald-600">Terkirim</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-700">{{ number_format($stats['sent']) }}</div>
                </div>
                <div class="bg-white rounded-xl border border-amber-200 p-5 shadow-sm">
                    <div class="text-xs font-medium uppercase tracking-wider text-amber-600">Pending</div>
                    <div class="mt-2 text-2xl font-bold text-amber-700">{{ number_format($stats['pending']) }}</div>
                </div>
                <div class="bg-white rounded-xl border border-rose-200 p-5 shadow-sm">
                    <div class="text-xs font-medium uppercase tracking-wider text-rose-600">Gagal</div>
                    <div class="mt-2 text-2xl font-bold text-rose-700">{{ number_format($stats['failed']) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Distribusi per Role --}}
                <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-semibold text-slate-900">Terdaftar / Sudah Klaim per Role</h3>
                        <a href="{{ route('admin.roles.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-900">Kelola &rarr;</a>
                    </div>

                    @if ($roleStats->isEmpty())
                        <p class="text-sm text-slate-500">Belum ada role event terdaftar.</p>
                    @else
                        <div class="space-y-4">
                            @foreach ($roleStats as $role)
                                @php
                                    $pct = $role->event_participants_count > 0
                                        ? min(100, round(($role->claimed_participants_count / $role->event_participants_count) * 100))
                                        : 0;
                                @endphp
                                <div>
                                    <div class="flex items-center justify-between text-sm mb-1 gap-2">
                                        <span class="font-medium text-slate-800 truncate">
                                            {{ $role->name }}
                                            <span class="text-xs font-mono text-slate-400">({{ $role->code_prefix }})</span>
                                        </span>
                                        <span class="text-xs font-semibold text-slate-700 whitespace-nowrap">
                                            {{ number_format($role->event_participants_count) }} /
                                            <span class="text-emerald-700">{{ number_format($role->claimed_participants_count) }}</span>
                                        </span>
                                    </div>
                                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-emerald-600 rounded-full transition-all" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- 10 Sertifikat Terbaru --}}
                <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-base font-semibold text-slate-900">10 Sertifikat Terbaru</h3>
                        <a href="{{ route('admin.certificates.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-900">Lihat semua &rarr;</a>
                    </div>

                    @if ($recentCertificates->isEmpty())
                        <div class="p-6 text-sm text-slate-500 text-center">
                            Belum ada sertifikat yang diterbitkan.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nomor</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Peserta</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Role</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Waktu</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($recentCertificates as $cert)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-3 font-mono text-xs text-slate-700 whitespace-nowrap">{{ $cert->certificate_number }}</td>
                                            <td class="px-4 py-3">
                                                <div class="font-medium text-slate-900">{{ $cert->participant_name }}</div>
                                                <div class="text-xs text-slate-500">{{ $cert->participant_email }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $cert->eventRole?->name ?? '-' }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $cert->status_badge_class }}">
                                                    {{ $cert->status_label }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
                                                {{ $cert->created_at->format('d/m/Y H:i') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
