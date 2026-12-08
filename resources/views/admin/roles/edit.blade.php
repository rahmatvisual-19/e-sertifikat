<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Edit Role Event: {{ $role->name }}
            </h2>
            <a href="{{ route('admin.roles.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Nama Role <span class="text-rose-600">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $role->name) }}" required class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="code_prefix" class="block text-sm font-medium text-slate-700 mb-1">Kode Prefix <span class="text-rose-600">*</span></label>
                        <input id="code_prefix" name="code_prefix" type="text" value="{{ old('code_prefix', $role->code_prefix) }}" required maxlength="10" oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')" class="w-full rounded-lg border-slate-300 font-mono uppercase shadow-sm focus:border-slate-900 focus:ring-slate-900">
                        <p class="mt-1 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                            Catatan: Perubahan kode prefix tidak mengubah nomor sertifikat yang sudah terbit sebelumnya.
                        </p>
                        @error('code_prefix')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Urut Terakhir (Counter)</label>
                        <input type="text" value="{{ $role->last_sequence }}" readonly disabled class="w-full rounded-lg border-slate-200 bg-slate-100 font-mono text-slate-600 cursor-not-allowed">
                        <p class="mt-1 text-xs text-slate-500">Dikelola otomatis oleh sistem dan tidak dapat diubah secara manual.</p>
                    </div>

                    <div>
                        <label for="certificate_template_id" class="block text-sm font-medium text-slate-700 mb-1">Template Sertifikat</label>
                        <select id="certificate_template_id" name="certificate_template_id" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900">
                            <option value="">-- Belum dipilih --</option>
                            @foreach ($templates as $template)
                                <option value="{{ $template->id }}" @selected((string) old('certificate_template_id', $role->certificate_template_id) === (string) $template->id)>
                                    {{ $template->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('certificate_template_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-2">
                        <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $role->is_active)) class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                        <label for="is_active" class="text-sm font-medium text-slate-700">Aktifkan role ini untuk klaim publik</label>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
                        <a href="{{ route('admin.roles.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
