<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Edit Peserta: {{ $participant->name }}
            </h2>
            <a href="{{ route('admin.participants.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if ($participant->is_claimed)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Peserta ini sudah mengklaim sertifikat (<span class="font-mono font-semibold">{{ $participant->certificate->certificate_number }}</span>).
                    Nama dan role dikunci untuk menjaga konsistensi sertifikat yang sudah terbit. Bila ingin mengganti nama, lakukan <strong>Cabut Klaim</strong> terlebih dahulu di halaman daftar peserta.
                </div>
            @endif

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <form method="POST" action="{{ route('admin.participants.update', $participant) }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="event_role_id" class="block text-sm font-medium text-slate-700 mb-1">
                            Role Event <span class="text-rose-600">*</span>
                        </label>
                        @if ($participant->is_claimed)
                            <input type="hidden" name="event_role_id" value="{{ $participant->event_role_id }}">
                            <select id="event_role_id" disabled class="w-full rounded-lg border-slate-200 bg-slate-100 text-slate-600 cursor-not-allowed">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" @selected($participant->event_role_id === $role->id)>
                                        {{ $role->name }} ({{ $role->code_prefix }}){{ $role->certificateTemplate ? ' — ' . $role->certificateTemplate->title : '' }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <select id="event_role_id" name="event_role_id" required class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" @selected((string) old('event_role_id', $participant->event_role_id) === (string) $role->id)>
                                        {{ $role->name }} ({{ $role->code_prefix }}){{ $role->certificateTemplate ? ' — ' . $role->certificateTemplate->title : '' }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                        @error('event_role_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                            Nama Lengkap <span class="text-rose-600">*</span>
                        </label>
                        @if ($participant->is_claimed)
                            <input type="hidden" name="name" value="{{ $participant->name }}">
                            <input id="name" type="text" value="{{ $participant->name }}" readonly disabled class="w-full rounded-lg border-slate-200 bg-slate-100 text-slate-600 cursor-not-allowed">
                            <p class="mt-1 text-xs text-amber-700">Field nama dikunci karena sertifikat sudah diklaim.</p>
                        @else
                            <input id="name" name="name" type="text" value="{{ old('name', $participant->name) }}" required minlength="3" maxlength="100" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                        @endif
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                            Email (Opsional — Hanya Catatan Admin)
                        </label>
                        <input id="email" name="email" type="email" value="{{ old('email', $participant->email) }}" maxlength="150" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                        @error('email')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">
                            Catatan / Divisi / Instansi (Opsional)
                        </label>
                        <input id="notes" name="notes" type="text" value="{{ old('notes', $participant->notes) }}" maxlength="255" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                        @error('notes')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
                        <a href="{{ route('admin.participants.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
