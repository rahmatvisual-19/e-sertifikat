<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            Riwayat Sertifikat
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Filter Bar --}}
            <form method="GET" action="{{ route('admin.certificates.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div class="sm:col-span-2">
                        <label for="q" class="sr-only">Cari</label>
                        <input
                            id="q"
                            name="q"
                            type="text"
                            value="{{ $q }}"
                            placeholder="Cari nama, email, atau nomor sertifikat..."
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900"
                        >
                    </div>

                    <div>
                        <label for="role" class="sr-only">Filter Role</label>
                        <select id="role" name="role" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900">
                            <option value="">Semua Role</option>
                            @foreach ($roles as $r)
                                <option value="{{ $r->id }}" @selected((string) $roleId === (string) $r->id)>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status" class="sr-only">Filter Status</label>
                        <select id="status" name="status" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900">
                            <option value="">Semua Status</option>
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}" @selected($status === $st->value)>{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-end gap-2">
                    @if ($q !== '' || $roleId || $status)
                        <a href="{{ route('admin.certificates.index') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                        Terapkan Filter
                    </button>
                </div>
            </form>

            {{-- Tabel Riwayat --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                @if ($certificates->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-500">
                        Tidak ada data sertifikat yang sesuai filter.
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
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Terbit</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Terkirim</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($certificates as $cert)
                                    <tr x-data="{ showError: false }" class="hover:bg-slate-50">
                                        <td class="px-4 py-3 font-mono text-xs text-slate-700 whitespace-nowrap">{{ $cert->certificate_number }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-slate-900">{{ $cert->participant_name }}</div>
                                            <div class="text-xs text-slate-500">{{ $cert->participant_email }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $cert->eventRole?->name ?? '-' }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                <span
                                                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $cert->status_badge_class }}"
                                                    @if ($cert->email_error) title="{{ $cert->email_error }}" @endif
                                                >
                                                    {{ $cert->status_label }}
                                                </span>
                                                @if ($cert->email_status === \App\Enums\EmailStatus::Failed && $cert->email_error)
                                                    <button
                                                        type="button"
                                                        @click="showError = !showError"
                                                        class="text-xs text-rose-600 hover:text-rose-800 underline"
                                                    >
                                                        Detail
                                                    </button>
                                                @endif
                                            </div>
                                            @if ($cert->email_status === \App\Enums\EmailStatus::Failed && $cert->email_error)
                                                <div x-show="showError" x-cloak class="mt-2 max-w-xs whitespace-normal rounded-lg border border-rose-200 bg-rose-50 p-2 text-xs text-rose-700">
                                                    {{ $cert->email_error }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
                                            {{ $cert->created_at->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
                                            {{ $cert->sent_at ? $cert->sent_at->format('d/m/Y H:i') : '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                            <a
                                                href="{{ route('admin.certificates.download', $cert) }}"
                                                class="inline-flex items-center rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                            >
                                                Download PDF
                                            </a>
                                            <form method="POST" action="{{ route('admin.certificates.resend', $cert) }}" class="inline">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center rounded-md bg-slate-900 px-2.5 py-1 text-xs font-medium text-white hover:bg-slate-800"
                                                >
                                                    Kirim Ulang
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($certificates->hasPages())
                        <div class="px-4 py-3 border-t border-slate-200">
                            {{ $certificates->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
