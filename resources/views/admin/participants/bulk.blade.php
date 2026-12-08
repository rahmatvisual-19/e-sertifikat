<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Tambah Banyak Peserta Sekaligus (Bulk)
            </h2>
            <a href="{{ route('admin.participants.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('bulk_summary'))
                @php($sum = session('bulk_summary'))
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-3 text-sm">
                    <div class="font-semibold text-slate-900">
                        Hasil Penambahan Bulk:
                        <span class="text-emerald-700">{{ $sum['added'] }} ditambahkan</span>,
                        <span class="text-amber-700">{{ $sum['skipped'] }} dilewati karena sudah ada</span>.
                    </div>

                    @if (! empty($sum['skipped_names']))
                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 max-h-44 overflow-y-auto">
                            <div class="font-semibold mb-1">Nama yang dilewati (duplikat):</div>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($sum['skipped_names'] as $skipped)
                                    <li>{{ $skipped }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (! empty($sum['invalid_names']))
                        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800 max-h-44 overflow-y-auto">
                            <div class="font-semibold mb-1">Baris tidak valid:</div>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach ($sum['invalid_names'] as $invalid)
                                    <li>{{ $invalid }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <form method="POST" action="{{ route('admin.participants.bulk.store') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="event_role_id" class="block text-sm font-medium text-slate-700 mb-1">
                            Role Event <span class="text-rose-600">*</span>
                        </label>
                        <select id="event_role_id" name="event_role_id" required class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                            <option value="">-- Pilih Role --</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected((string) old('event_role_id') === (string) $role->id)>
                                    {{ $role->name }} ({{ $role->code_prefix }}){{ $role->certificateTemplate ? ' — ' . $role->certificateTemplate->title : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('event_role_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="names" class="block text-sm font-medium text-slate-700 mb-1">
                            Daftar Nama (Satu Nama per Baris, Maks. 500 Baris) <span class="text-rose-600">*</span>
                        </label>
                        <textarea
                            id="names"
                            name="names"
                            rows="12"
                            required
                            placeholder="Andi Pratama&#10;Budi Santoso&#10;Citra Dewi Anggraini"
                            class="w-full rounded-lg border-slate-300 font-mono text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900"
                        >{{ old('names') }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">
                            Baris kosong dan spasi ganda dibersihkan otomatis. Nama duplikat dalam input atau yang sudah ada di role ini akan dilewati.
                        </p>
                        @error('names')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
                        <a href="{{ route('admin.participants.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Simpan Daftar Nama</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
