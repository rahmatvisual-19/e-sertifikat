<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Tambah Peserta Event
            </h2>
            <a href="{{ route('admin.participants.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <form method="POST" action="{{ route('admin.participants.store') }}" class="space-y-5">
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
                        <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                            Nama Lengkap <span class="text-rose-600">*</span>
                        </label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required minlength="3" maxlength="100" placeholder="Contoh: Budi Santoso (Divisi Acara)" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                        <p class="mt-1 text-xs text-slate-500">Nama ini akan tampil di dropdown publik dan dicetak langsung pada sertifikat PDF.</p>
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                            Email (Opsional — Hanya Catatan Admin)
                        </label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="150" placeholder="catatan@email.com" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                        <p class="mt-1 text-xs text-slate-500">Tidak ditampilkan ke publik dan tidak dipakai otomatis saat klaim.</p>
                        @error('email')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">
                            Catatan / Divisi / Instansi (Opsional)
                        </label>
                        <input id="notes" name="notes" type="text" value="{{ old('notes') }}" maxlength="255" placeholder="Contoh: Divisi Acara / Universitas Indonesia" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                        @error('notes')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
                        <a href="{{ route('admin.participants.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Simpan Peserta</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
