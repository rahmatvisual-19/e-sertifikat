<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Manajemen Peserta Event
            </h2>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.participants.create') }}" class="inline-flex items-center rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition">
                    + Tambah Peserta
                </a>
                <a href="{{ route('admin.participants.bulk') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    + Tambah Banyak (Bulk)
                </a>
                <a href="{{ route('admin.participants.import.template') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Unduh Contoh CSV
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            {{-- Peringatan privasi publik --}}
            <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900 flex items-start gap-2.5">
                <svg class="w-5 h-5 text-sky-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                </svg>
                <span>
                    <strong>Perhatian Privasi:</strong> Nama pada daftar ini akan tampil di form publik (dropdown pencarian peserta). Kolom email dan catatan hanya terlihat oleh admin dan tidak pernah ditampilkan ke publik.
                </span>
            </div>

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

            @if ($errors->has('csv_file'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ $errors->first('csv_file') }}
                </div>
            @endif

            {{-- Detail hasil impor CSV --}}
            @if (session('import_summary'))
                @php($imp = session('import_summary'))
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm text-sm space-y-2">
                    <div class="font-semibold text-slate-900">
                        Ringkasan Impor CSV:
                        <span class="text-emerald-700">{{ $imp['added'] }} berhasil</span>,
                        <span class="text-amber-700">{{ $imp['skipped'] }} duplikat dilewati</span>,
                        <span class="text-rose-700">{{ $imp['failed'] }} gagal</span>.
                    </div>
                    @if (! empty($imp['errors']))
                        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800 max-h-48 overflow-y-auto">
                            <div class="font-semibold mb-1">Detail Baris Gagal:</div>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($imp['errors'] as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Ringkasan + Form Impor CSV --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
                <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wider text-slate-500">
                            Ringkasan {{ $roleId ? '(Role Terpilih)' : '(Semua Role)' }}
                        </div>
                        <div class="mt-1.5 text-sm text-slate-700">
                            Terdaftar <strong class="text-slate-900">{{ number_format($summary['registered']) }}</strong>,
                            Sudah klaim <strong class="text-emerald-700">{{ number_format($summary['claimed']) }}</strong>,
                            Belum klaim <strong class="text-amber-700">{{ number_format($summary['unclaimed']) }}</strong>
                        </div>
                    </div>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.participants.import') }}"
                    enctype="multipart/form-data"
                    class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3"
                >
                    @csrf
                    <div class="flex-1 min-w-[200px]">
                        <label for="csv_file" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Impor CSV (kolom: role, name, email, notes — maks 2 MB)
                        </label>
                        <input
                            id="csv_file"
                            name="csv_file"
                            type="file"
                            accept=".csv,.txt,text/csv,text/plain"
                            required
                            class="block w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200"
                        >
                    </div>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition shrink-0">
                        Impor CSV
                    </button>
                </form>
            </div>

            {{-- Filter Bar --}}
            <form method="GET" action="{{ route('admin.participants.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div class="sm:col-span-2">
                        <label for="q" class="sr-only">Cari peserta</label>
                        <input
                            id="q"
                            name="q"
                            type="text"
                            value="{{ $q }}"
                            placeholder="Cari nama, email, atau catatan..."
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900"
                        >
                    </div>

                    <div>
                        <label for="role" class="sr-only">Filter Role</label>
                        <select id="role" name="role" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900">
                            <option value="">Semua Role</option>
                            @foreach ($roles as $r)
                                <option value="{{ $r->id }}" @selected((string) $roleId === (string) $r->id)>
                                    {{ $r->name }} ({{ $r->code_prefix }}){{ $r->certificateTemplate ? ' — ' . \Illuminate\Support\Str::limit($r->certificateTemplate->title, 28) : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status" class="sr-only">Filter Status Klaim</label>
                        <select id="status" name="status" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900">
                            <option value="">Semua Status</option>
                            <option value="unclaimed" @selected($status === 'unclaimed')>Belum Klaim</option>
                            <option value="claimed" @selected($status === 'claimed')>Sudah Klaim</option>
                        </select>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-end gap-2">
                    @if ($q !== '' || $roleId || $status)
                        <a href="{{ route('admin.participants.index') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                        Terapkan Filter
                    </button>
                </div>
            </form>

            {{-- Tabel Peserta --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                @if ($participants->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-500">
                        Belum ada peserta yang sesuai filter.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Role</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Email (Catatan)</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($participants as $participant)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $participant->name }}</td>
                                        <td class="px-4 py-3 text-slate-700 whitespace-nowrap">
                                            {{ $participant->eventRole?->name ?? '-' }}
                                            @if ($participant->eventRole)
                                                <span class="font-mono text-xs text-slate-400">({{ $participant->eventRole->code_prefix }})</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-500">{{ $participant->email ?? '-' }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ $participant->notes ?? '-' }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            @if ($participant->is_claimed)
                                                <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800">
                                                    Sudah klaim
                                                </span>
                                                <div class="mt-1 font-mono text-[11px] text-slate-500">
                                                    {{ $participant->certificate->certificate_number }}
                                                </div>
                                            @else
                                                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                                    Belum klaim
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                            <a href="{{ route('admin.participants.edit', $participant) }}" class="text-xs font-semibold text-slate-700 hover:text-slate-900 underline">
                                                Edit
                                            </a>

                                            @if ($participant->is_claimed)
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.participants.revoke', $participant) }}"
                                                    class="inline"
                                                    onsubmit="return confirm('Cabut klaim sertifikat {{ $participant->certificate->certificate_number }} atas nama {{ addslashes($participant->name) }}?\n\nRecord sertifikat dan file PDF akan dihapus agar peserta dapat mengklaim ulang. Nomor urut (last_sequence) TIDAK akan dikurangi dan nomor lama tidak dipakai ulang.')"
                                                >
                                                    @csrf
                                                    <button type="submit" class="text-xs font-semibold text-amber-700 hover:text-amber-900 underline">
                                                        Cabut Klaim
                                                    </button>
                                                </form>
                                            @else
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.participants.destroy', $participant) }}"
                                                    class="inline"
                                                    onsubmit="return confirm('Hapus peserta {{ addslashes($participant->name) }} dari daftar?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800 underline">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($participants->hasPages())
                        <div class="px-4 py-3 border-t border-slate-200">
                            {{ $participants->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
