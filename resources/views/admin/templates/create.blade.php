<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Upload Template Sertifikat
            </h2>
            <a href="{{ route('admin.templates.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <form method="POST" action="{{ route('admin.templates.store') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <div>
                        <label for="title" class="block text-sm font-medium text-slate-700 mb-1">
                            Judul Template <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="title"
                            name="title"
                            type="text"
                            value="{{ old('title') }}"
                            required
                            maxlength="150"
                            placeholder="Contoh: Sertifikat Seminar Nasional 2026"
                            class="w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900"
                        >
                        @error('title')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="image" class="block text-sm font-medium text-slate-700 mb-1">
                            Gambar Background Sertifikat (PNG/JPG) <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="image"
                            name="image"
                            type="file"
                            accept="image/png,image/jpeg"
                            required
                            class="block w-full text-sm text-slate-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-900 file:text-white hover:file:bg-slate-800"
                        >
                        <p class="mt-2 text-xs text-slate-500">
                            Maksimal 5 MB (PNG/JPG). Disarankan rasio <strong>A4 Landscape (1.414)</strong> dengan resolusi minimal <strong>1754×1240 px</strong> agar hasil PDF tajam dan tidak terpotong.
                        </p>
                        @error('image')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="ratio-warning" class="hidden rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800"></div>

                    <div id="preview-wrap" class="hidden">
                        <div class="text-xs font-medium text-slate-500 mb-1.5">Pratinjau Gambar:</div>
                        <img id="preview-img" src="" alt="Preview" class="w-full rounded-lg border border-slate-200">
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
                        <a href="{{ route('admin.templates.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                            Upload & Atur Posisi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const input = document.getElementById('image');
            const previewWrap = document.getElementById('preview-wrap');
            const previewImg = document.getElementById('preview-img');
            const ratioWarning = document.getElementById('ratio-warning');
            const A4_RATIO = 297 / 210;

            if (!input) return;

            input.addEventListener('change', function () {
                const file = input.files && input.files[0];
                if (!file) {
                    previewWrap.classList.add('hidden');
                    ratioWarning.classList.add('hidden');
                    return;
                }

                const url = URL.createObjectURL(file);
                previewImg.onload = function () {
                    const w = previewImg.naturalWidth;
                    const h = previewImg.naturalHeight;
                    const ratio = w / h;
                    const dev = Math.abs(ratio - A4_RATIO) / A4_RATIO;

                    if (dev > 0.03) {
                        ratioWarning.textContent = `Peringatan: dimensi ${w}×${h} px (rasio ${ratio.toFixed(3)}) menyimpang ${(dev * 100).toFixed(1)}% dari A4 landscape (1.414). Posisi teks di PDF bisa terlihat bergeser/terpotong.`;
                        ratioWarning.classList.remove('hidden');
                    } else {
                        ratioWarning.classList.add('hidden');
                    }
                    URL.revokeObjectURL(url);
                };
                previewImg.src = url;
                previewWrap.classList.remove('hidden');
            });
        })();
    </script>
</x-app-layout>
