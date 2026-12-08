<x-app-layout>
    @if ($template->custom_font_url)
        <style>
            @font-face {
                font-family: 'CustomTemplateFont';
                font-style: normal;
                font-weight: 400;
                font-display: swap;
                src: url("{{ $template->custom_font_url }}") format('truetype');
            }
            @font-face {
                font-family: 'CustomTemplateFont';
                font-style: normal;
                font-weight: 700;
                font-display: swap;
                src: url("{{ $template->custom_font_url }}") format('truetype');
            }
        </style>
    @endif

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                    Editor Posisi, Font &amp; Generator Sertifikat
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Klik dan geser teks langsung di atas gambar, tambah layer teks bebas, lalu tempel data Excel/Sheets untuk membuat sertifikat massal.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span id="autosave-status" class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                    ✓ Semua perubahan tersimpan
                </span>
                <a href="{{ route('admin.templates.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Daftar Template</a>
            </div>
        </div>
    </x-slot>

    @php
        $fontCssMap = [];
        foreach ($availableFonts as $key => $meta) {
            $fontCssMap[$key] = $meta['css_stack'] ?? ("'" . $meta['css_family'] . "', sans-serif");
        }
        $fontCssMap['custom'] = "'CustomTemplateFont', sans-serif";
    @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('warning') || $aspectWarning)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    {{ session('warning') ?? $aspectWarning }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- BAGIAN 1: EDITOR CANVAS + PANEL KONTROL --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Kolom Kiri: Kanvas Editor --}}
                <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                        <span>Klik teks lalu seret atau gunakan tombol panah keyboard (← ↑ ↓ →, tahan Shift untuk geser cepat)</span>
                        <div class="flex items-center gap-3">
                            <button
                                id="btn-replace-image"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                            >
                                <span>Ganti Gambar Sertifikat</span>
                            </button>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer select-none text-slate-700 font-medium">
                                <input id="snap-center-toggle" type="checkbox" checked class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                                <span>Snap ke tengah (50%)</span>
                            </label>
                        </div>
                    </div>

                    {{-- Banner saat pratinjau baris peserta aktif --}}
                    <div id="preview-row-banner" class="hidden rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-900 flex items-center justify-between gap-2">
                        <span id="preview-row-label">Sedang pratinjau data peserta</span>
                        <button id="btn-exit-row-preview" type="button" class="font-semibold underline hover:text-sky-700">
                            Kembali ke Teks Contoh
                        </button>
                    </div>

                    <div
                        id="certificate-stage"
                        tabindex="0"
                        style="position: relative; width: 100%; max-width: 1000px; margin: 0 auto; overflow: hidden; touch-action: none;"
                        class="rounded-lg border border-slate-300 bg-slate-100 select-none focus:outline-none focus:ring-2 focus:ring-sky-500/40"
                    >
                        <img
                            id="template-image"
                            src="{{ $template->image_url }}"
                            alt="{{ $template->title }}"
                            draggable="false"
                            style="display: block; width: 100%; height: auto; user-select: none; -webkit-user-drag: none; pointer-events: none;"
                        >

                        {{-- Garis bantu tengah --}}
                        <div
                            id="guide-v"
                            class="pointer-events-none hidden"
                            style="position: absolute; top: 0; bottom: 0; left: 50%; width: 1px; border-left: 1px dashed #ef4444; z-index: 20;"
                        ></div>
                        <div
                            id="guide-h"
                            class="pointer-events-none hidden"
                            style="position: absolute; left: 0; right: 0; top: 50%; height: 1px; border-top: 1px dashed #ef4444; z-index: 20;"
                        ></div>

                        {{-- Container dinamis untuk seluruh layer teks --}}
                        <div id="layers-overlay" style="position: absolute; inset: 0; z-index: 30;"></div>
                    </div>
                </div>

                {{-- Kolom Kanan: Panel Kontrol --}}
                <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                    <form id="template-editor-form" method="POST" action="{{ route('admin.templates.update', $template) }}" enctype="multipart/form-data" class="space-y-5">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="text_layers_json" id="text_layers_json">
                        <input type="hidden" name="number_format" id="number_format_hidden" value="{{ old('number_format', $template->number_format ?? '{SEQ3}/{PREFIX}/{EVENT}/{YEAR}') }}">
                        <input id="replace-image-input" name="image" type="file" accept="image/png,image/jpeg" class="hidden">

                        <div>
                            <label for="title" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Judul Template
                            </label>
                            <input
                                id="title"
                                name="title"
                                type="text"
                                value="{{ old('title', $template->title) }}"
                                required
                                class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-slate-900 focus:ring-slate-900"
                            >
                        </div>

                        {{-- Daftar Layer Teks + Tombol Tambah Teks --}}
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Layer Teks (<span id="layer-count">0</span>)</span>
                                <button
                                    id="btn-add-layer"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-slate-800 transition"
                                >
                                    + Tambah Teks
                                </button>
                            </div>

                            <div id="layer-list" class="space-y-1.5 max-h-44 overflow-y-auto pr-1"></div>
                        </div>

                        {{-- Inspector Properti Layer Terpilih (Real-time) --}}
                        <div id="layer-inspector" class="rounded-xl border border-sky-200 bg-sky-50/40 p-3.5 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-sky-900">Properti Teks Terpilih</span>
                                <button id="btn-center-x" type="button" class="text-xs text-sky-700 hover:underline">Tengahkan X</button>
                            </div>

                            <div>
                                <label for="prop_label" class="block text-xs text-slate-600 mb-0.5">Label / Nama Kolom</label>
                                <input id="prop_label" type="text" maxlength="60" placeholder="Contoh: Nama, No. Sertifikat, Peran" class="w-full rounded-lg border-slate-300 text-sm focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label for="prop_sample" class="block text-xs text-slate-600 mb-0.5">Teks Pratinjau di Canvas</label>
                                <input id="prop_sample" type="text" maxlength="200" placeholder="Ketik teks pratinjau..." class="w-full rounded-lg border-slate-300 text-sm focus:border-slate-900 focus:ring-slate-900">
                            </div>

                            <div>
                                <label for="prop_font_family" class="block text-xs text-slate-600 mb-0.5">Jenis Font</label>
                                <select id="prop_font_family" class="w-full rounded-lg border-slate-300 text-sm focus:border-slate-900 focus:ring-slate-900">
                                    @foreach ($availableFonts as $fontKey => $fontMeta)
                                        <option value="{{ $fontKey }}">{{ $fontMeta['label'] }}</option>
                                    @endforeach
                                    @if ($template->custom_font_path)
                                        <option value="custom">Font Kustom: {{ $template->custom_font_name ?? 'Upload (.ttf)' }}</option>
                                    @endif
                                </select>
                            </div>

                            {{-- Bold, Italic, dan Rata Teks --}}
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <span class="block text-xs text-slate-600 mb-1">Gaya Teks</span>
                                    <div class="inline-flex rounded-lg border border-slate-300 bg-white overflow-hidden">
                                        <button id="btn-bold" type="button" class="px-3 py-1.5 text-xs font-bold border-r border-slate-200 transition" title="Tebal (Bold)">B</button>
                                        <button id="btn-italic" type="button" class="px-3 py-1.5 text-xs italic transition" title="Miring (Italic)">I</button>
                                    </div>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-600 mb-1">Rata Teks</span>
                                    <div class="inline-flex rounded-lg border border-slate-300 bg-white overflow-hidden">
                                        <button type="button" data-align="left" class="px-2.5 py-1.5 text-xs border-r border-slate-200 transition" title="Rata Kiri">Kiri</button>
                                        <button type="button" data-align="center" class="px-2.5 py-1.5 text-xs border-r border-slate-200 transition" title="Rata Tengah">Tengah</button>
                                        <button type="button" data-align="right" class="px-2.5 py-1.5 text-xs transition" title="Rata Kanan">Kanan</button>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between text-xs text-slate-600 mb-1">
                                    <label for="prop_font_size">Ukuran Font (px)</label>
                                    <span id="prop_font_size_label" class="font-mono font-semibold text-slate-800">32 px</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input id="prop_font_size_range" type="range" min="8" max="120" value="32" class="flex-1 accent-slate-900">
                                    <input id="prop_font_size" type="number" min="8" max="120" value="32" class="w-20 rounded-lg border-slate-300 text-sm font-mono focus:border-slate-900 focus:ring-slate-900">
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <label for="prop_color" class="text-xs text-slate-600">Warna Teks</label>
                                <div class="flex items-center gap-2">
                                    <input id="prop_color" type="color" value="#000000" class="h-8 w-12 rounded border border-slate-300 cursor-pointer">
                                    <span id="prop_color_hex" class="font-mono text-xs text-slate-600">#000000</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label for="prop_x" class="block text-xs text-slate-600 mb-0.5">Posisi X (%)</label>
                                    <input id="prop_x" type="number" step="0.01" min="0" max="100" value="50.00" class="w-full rounded-lg border-slate-300 text-sm font-mono focus:border-slate-900 focus:ring-slate-900">
                                </div>
                                <div>
                                    <label for="prop_y" class="block text-xs text-slate-600 mb-0.5">Posisi Y (%)</label>
                                    <input id="prop_y" type="number" step="0.01" min="0" max="100" value="50.00" class="w-full rounded-lg border-slate-300 text-sm font-mono focus:border-slate-900 focus:ring-slate-900">
                                </div>
                            </div>
                        </div>

                        {{-- Upload Font Kustom (.ttf) --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 space-y-2">
                            <label for="custom_font" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Upload Font Kustom (.ttf) — Opsional
                            </label>
                            <input
                                id="custom_font"
                                name="custom_font"
                                type="file"
                                accept=".ttf"
                                class="block w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-900 file:text-white hover:file:bg-slate-800"
                            >
                            <p class="text-[11px] text-slate-500 leading-relaxed">
                                @if ($template->custom_font_path)
                                    Font kustom aktif: <strong class="text-slate-800">{{ $template->custom_font_name }}</strong>. Unggah file `.ttf` baru untuk mengganti.
                                @else
                                    Unggah file `.ttf` (maks 3 MB) lalu klik <strong>Simpan Template</strong> agar tersedia di daftar Jenis Font.
                                @endif
                            </p>
                        </div>

                        <div class="space-y-2.5 pt-2 border-t border-slate-100">
                            <button
                                id="btn-save-template"
                                type="submit"
                                class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 transition"
                            >
                                Simpan Template
                            </button>

                            <button
                                id="btn-preview-pdf"
                                type="button"
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                            >
                                Test Preview PDF (Tab Baru)
                            </button>
                        </div>
                    </form>

                    {{-- Form tersembunyi untuk Test Preview PDF --}}
                    <form id="preview-pdf-form" method="POST" action="{{ route('admin.templates.preview') }}" target="_blank" class="hidden">
                        @csrf
                        <input type="hidden" name="template_id" value="{{ $template->id }}">
                        <input type="hidden" name="text_layers_json" id="pv_text_layers_json">
                        <input type="hidden" name="row_values_json" id="pv_row_values_json">
                    </form>

                    {{-- Form tersembunyi untuk Unduh Semua Sertifikat (ZIP) --}}
                    <form id="batch-zip-form" method="POST" action="{{ route('admin.templates.batch-zip', $template) }}" class="hidden">
                        @csrf
                        <input type="hidden" name="text_layers_json" id="zip_text_layers_json">
                        <input type="hidden" name="rows_json" id="zip_rows_json">
                    </form>
                </div>
            </div>

            {{-- BAGIAN 2: INPUT DATA MASSAL (SESUAI JUMLAH & URUTAN LAYER TEKS + KOLOM ROLE) --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 shadow-sm space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">
                            Input Data Peserta &amp; Generate Sertifikat Massal
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Kolom tabel otomatis mengikuti jumlah &amp; urutan layer teks di atas, ditambah kolom <strong>Role</strong> untuk pengelompokan folder dan nama file hasil.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            id="btn-add-row"
                            type="button"
                            class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            + 1 Baris
                        </button>
                        <button
                            id="btn-add-10-rows"
                            type="button"
                            class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            + 10 Baris
                        </button>
                        <button
                            id="btn-sync-participants"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-800 disabled:opacity-50 transition"
                        >
                            <span>Publikasikan ke Form Klaim</span>
                        </button>
                        <button
                            id="btn-download-zip-tab"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-600 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition"
                        >
                            <span>Unduh Tab Ini (ZIP)</span>
                        </button>
                        <button
                            id="btn-download-zip"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800 disabled:opacity-50 transition"
                        >
                            <span>Unduh Semua Role (ZIP PDF)</span>
                        </button>
                    </div>
                </div>

                {{-- Pengaturan Format Penomoran Sertifikat (Terhubung dengan Prefix Role Event) --}}
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-950">
                                Format Penomoran Sertifikat (Terhubung ke Prefix Role Event)
                            </h4>
                            <p class="text-[11px] text-slate-600 mt-0.5">
                                Format ini dipakai otomatis saat tombol <strong>Generate Nomor Otomatis</strong> diklik maupun saat peserta klaim sertifikat di halaman publik.
                            </p>
                        </div>
                        <a href="{{ route('admin.roles.index', ['template' => $template->id]) }}" class="text-xs font-semibold text-indigo-700 hover:underline">
                            Kelola Role &amp; Prefix Sertifikat Ini &rarr;
                        </a>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end">
                        <div class="lg:col-span-6">
                            <label for="number_format_input" class="block text-xs font-medium text-slate-700 mb-1">
                                Pola Format Nomor (bebas diketik atau klik chip di bawah)
                            </label>
                            <input
                                id="number_format_input"
                                type="text"
                                maxlength="150"
                                value="{{ old('number_format', $template->number_format ?? '{SEQ3}/{PREFIX}/{EVENT}/{YEAR}') }}"
                                placeholder="{SEQ3}/{PREFIX}/{EVENT}/{YEAR}"
                                class="w-full rounded-lg border-slate-300 font-mono text-xs shadow-sm focus:border-indigo-700 focus:ring-indigo-700"
                            >
                        </div>

                        <div class="lg:col-span-2">
                            <label for="number_start_seq" class="block text-xs font-medium text-slate-700 mb-1">
                                Mulai Urut
                            </label>
                            <input
                                id="number_start_seq"
                                type="number"
                                min="1"
                                value="1"
                                class="w-full rounded-lg border-slate-300 font-mono text-xs shadow-sm focus:border-indigo-700 focus:ring-indigo-700"
                            >
                        </div>

                        <div class="lg:col-span-4 flex flex-col gap-1">
                            <div class="text-[11px] text-slate-600 truncate">
                                Contoh hasil: <strong id="number-format-preview" class="font-mono text-indigo-900"></strong>
                            </div>
                            <button
                                id="btn-generate-numbers"
                                type="button"
                                class="w-full rounded-lg bg-indigo-700 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-800 transition"
                            >
                                Generate Nomor Otomatis ke Tabel
                            </button>
                        </div>
                    </div>

                    {{-- Chip Token Siap-Klik & Preset 1-Klik --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] text-slate-500 mr-1">Sisipkan:</span>
                            <button type="button" data-insert-token="{SEQ3}" class="rounded-md border border-indigo-200 bg-white px-2 py-0.5 text-[11px] font-mono text-indigo-800 hover:bg-indigo-100">+ Urut 001</button>
                            <button type="button" data-insert-token="{SEQ4}" class="rounded-md border border-indigo-200 bg-white px-2 py-0.5 text-[11px] font-mono text-indigo-800 hover:bg-indigo-100">+ Urut 0001</button>
                            <button type="button" data-insert-token="{PREFIX}" class="rounded-md border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[11px] font-mono font-semibold text-emerald-800 hover:bg-emerald-100">+ Prefix Role</button>
                            <button type="button" data-insert-token="{EVENT}" class="rounded-md border border-indigo-200 bg-white px-2 py-0.5 text-[11px] font-mono text-indigo-800 hover:bg-indigo-100">+ Kode Event</button>
                            <button type="button" data-insert-token="{MONTH_ROMAN}" class="rounded-md border border-indigo-200 bg-white px-2 py-0.5 text-[11px] font-mono text-indigo-800 hover:bg-indigo-100">+ Bln Romawi</button>
                            <button type="button" data-insert-token="{YEAR}" class="rounded-md border border-indigo-200 bg-white px-2 py-0.5 text-[11px] font-mono text-indigo-800 hover:bg-indigo-100">+ Tahun</button>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] text-slate-500">Preset:</span>
                            <button type="button" data-preset="{SEQ3}/{PREFIX}/{EVENT}/{YEAR}" class="rounded-md border border-slate-300 bg-white px-2 py-0.5 text-[11px] text-slate-700 hover:bg-slate-100">Standar</button>
                            <button type="button" data-preset="No. {SEQ3}/{PREFIX}/{EVENT}/{MONTH_ROMAN}/{YEAR}" class="rounded-md border border-slate-300 bg-white px-2 py-0.5 text-[11px] text-slate-700 hover:bg-slate-100">Surat Resmi</button>
                            <button type="button" data-preset="{PREFIX}-{YEAR}-{SEQ4}" class="rounded-md border border-slate-300 bg-white px-2 py-0.5 text-[11px] text-slate-700 hover:bg-slate-100">Ringkas</button>
                        </div>
                    </div>
                </div>

                {{-- Tab Sheet per Role (memisahkan data tiap Role agar tidak saling menimpa) --}}
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Pilih Sheet / Tabel Role (Data tiap role tersimpan terpisah)
                        </span>
                        <span id="total-all-rows-badge" class="text-xs font-medium text-slate-500"></span>
                    </div>
                    <div id="role-tabs-bar" class="flex flex-wrap items-center gap-1.5 border-b border-slate-200 pb-2"></div>
                </div>

                {{-- Kotak Paste dari Excel / Google Sheets --}}
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="excel-paste-box" class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Tempel Cepat dari Excel / Google Sheets (Atau langsung Ctrl+V di sel tabel di bawah)
                        </label>
                        <span id="paste-format-hint" class="text-xs font-mono text-slate-500"></span>
                    </div>

                    <textarea
                        id="excel-paste-box"
                        rows="3"
                        placeholder="Tempel 1 kolom daftar Nama (otomatis masuk kolom Nama + auto-generate No. Sertifikat), atau beberapa kolom dari Excel/Sheets..."
                        class="w-full rounded-xl border-slate-300 font-mono text-xs shadow-sm focus:border-slate-900 focus:ring-slate-900"
                    ></textarea>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                            <label for="paste-default-role" class="font-medium">Role default saat tempel:</label>
                            <select id="paste-default-role" class="rounded-lg border-slate-300 py-1 px-2 text-xs focus:border-slate-900 focus:ring-slate-900">
                                @foreach ($eventRoles as $er)
                                    <option value="{{ $er->name }}">{{ $er->name }} ({{ $er->code_prefix }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <button id="btn-parse-append" type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Tambahkan ke Tabel
                            </button>
                            <button id="btn-parse-replace" type="button" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                Ganti Isi Tabel
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Toolbar Aksi Massal (muncul saat ada baris yang diceklis) --}}
                <div id="bulk-action-bar" class="hidden rounded-xl border border-sky-300 bg-sky-50 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-sky-700 px-2.5 py-0.5 text-xs font-semibold text-white">
                            <span id="selected-count">0</span> baris dipilih
                        </span>
                        <button id="btn-clear-selection" type="button" class="text-xs text-sky-800 hover:underline">
                            Batal pilih
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <label for="bulk-target-col" class="text-xs font-semibold text-slate-700">Ubah kolom:</label>
                        <select id="bulk-target-col" class="rounded-lg border-slate-300 bg-white py-1.5 px-2.5 text-xs focus:border-sky-700 focus:ring-sky-700"></select>

                        <input
                            id="bulk-value-input"
                            type="text"
                            placeholder="Nilai baru serentak..."
                            class="rounded-lg border-slate-300 bg-white py-1.5 px-2.5 text-xs w-44 focus:border-sky-700 focus:ring-sky-700"
                        >
                        <select
                            id="bulk-value-role"
                            class="hidden rounded-lg border-emerald-300 bg-white py-1.5 px-2.5 text-xs focus:border-emerald-700 focus:ring-emerald-700"
                        >
                            @foreach ($eventRoles as $er)
                                <option value="{{ $er->name }}">{{ $er->name }} ({{ $er->code_prefix }})</option>
                            @endforeach
                        </select>

                        <button id="btn-bulk-apply" type="button" class="rounded-lg bg-sky-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-800 transition">
                            Terapkan Serentak
                        </button>
                        <button id="btn-bulk-delete" type="button" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 transition">
                            Hapus Terpilih
                        </button>
                    </div>
                </div>

                {{-- Tabel Spreadsheet Pratinjau Editable per Sel --}}
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Spreadsheet Data Peserta (<span id="row-count">0</span> baris)
                            <span class="font-normal normal-case text-slate-400 ml-1">— tips: klik sel lalu Ctrl+V langsung dari Excel/Sheets, atau Shift+Klik ceklis untuk pilih banyak</span>
                        </span>
                        <button id="btn-clear-rows" type="button" class="text-xs text-rose-600 hover:underline">
                            Kosongkan Tabel
                        </button>
                    </div>

                    <div class="overflow-auto max-h-[520px] rounded-xl border border-slate-300 shadow-inner bg-white">
                        <table class="min-w-full border-collapse text-xs">
                            <thead id="data-table-head" class="bg-slate-100 sticky top-0 z-10"></thead>
                            <tbody id="data-table-body" class="bg-white"></tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <button id="btn-add-row-bottom" type="button" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-700 hover:text-slate-900">
                            <span>+ Tambah baris baru di bawah</span>
                        </button>
                        <div class="flex items-center gap-3">
                            <span id="autosync-status" class="text-[11px] font-medium text-emerald-700">
                                ✓ Sinkron otomatis ke link publik aktif
                            </span>
                            @if ($template->slug)
                                <a href="{{ route('claim.template', $template->slug) }}" target="_blank" class="text-[11px] font-semibold text-indigo-700 hover:underline">
                                    Buka Link Publik &nearr;
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            {{-- MODAL POP-UP STATUS SIMPAN TEMPLATE --}}
            <div id="save-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
                <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl border border-slate-200 text-center space-y-4">
                    <div id="save-modal-icon" class="mx-auto flex h-12 w-12 items-center justify-center rounded-full"></div>
                    <div class="space-y-1">
                        <h3 id="save-modal-title" class="text-base font-bold text-slate-900"></h3>
                        <p id="save-modal-message" class="text-sm text-slate-600 leading-relaxed"></p>
                    </div>
                    <div class="pt-1">
                        <button
                            id="save-modal-btn"
                            type="button"
                            class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition"
                        >
                            OK
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const PAGE_WIDTH_PX = @json($pageWidthPx);
            const FONT_CSS_MAP = @json($fontCssMap);
            const INITIAL_LAYERS = @json($initialLayers);
            const INITIAL_ROWS = @json($initialRows ?? []);
            const EVENT_ROLES = @json($eventRoles);
            const EVENT_CODE = @json($eventCode);
            const UPDATE_URL = @json(route('admin.templates.update', $template));
            const SYNC_PARTICIPANTS_URL = @json(route('admin.templates.sync-participants', $template));
            const CSRF_TOKEN = @json(csrf_token());
            const ROWS_STORAGE_KEY = 'cert_editor_rows_' + @json($template->id);
            const SNAP_THRESHOLD = 0.8;
            const GUIDE_THRESHOLD = 1.5;

            const titleInput = document.getElementById('title');
            const autosaveStatus = document.getElementById('autosave-status');
            const numberFormatInput = document.getElementById('number_format_input');
            const numberFormatHidden = document.getElementById('number_format_hidden');
            const numberFormatPreview = document.getElementById('number-format-preview');
            const numberStartSeqInput = document.getElementById('number_start_seq');

            const stage = document.getElementById('certificate-stage');
            const img = document.getElementById('template-image');
            const overlay = document.getElementById('layers-overlay');
            const guideV = document.getElementById('guide-v');
            const guideH = document.getElementById('guide-h');
            const snapToggle = document.getElementById('snap-center-toggle');

            const layerListEl = document.getElementById('layer-list');
            const layerCountEl = document.getElementById('layer-count');
            const layersJsonInput = document.getElementById('text_layers_json');

            const propLabel = document.getElementById('prop_label');
            const propSample = document.getElementById('prop_sample');
            const propFontFamily = document.getElementById('prop_font_family');
            const propFontSize = document.getElementById('prop_font_size');
            const propFontSizeRange = document.getElementById('prop_font_size_range');
            const propFontSizeLabel = document.getElementById('prop_font_size_label');
            const propColor = document.getElementById('prop_color');
            const propColorHex = document.getElementById('prop_color_hex');
            const propX = document.getElementById('prop_x');
            const propY = document.getElementById('prop_y');
            const btnBold = document.getElementById('btn-bold');
            const btnItalic = document.getElementById('btn-italic');
            const alignButtons = Array.from(document.querySelectorAll('[data-align]'));

            const previewRowBanner = document.getElementById('preview-row-banner');
            const previewRowLabel = document.getElementById('preview-row-label');
            const btnExitRowPreview = document.getElementById('btn-exit-row-preview');

            const pasteBox = document.getElementById('excel-paste-box');
            const pasteHint = document.getElementById('paste-format-hint');
            const tableHead = document.getElementById('data-table-head');
            const tableBody = document.getElementById('data-table-body');
            const rowCountEl = document.getElementById('row-count');

            let layers = Array.isArray(INITIAL_LAYERS) && INITIAL_LAYERS.length
                ? INITIAL_LAYERS.map((l, idx) => normalizeLayer(l, idx))
                : [
                    normalizeLayer({ id: 'layer_number', key: 'number', label: 'No. Sertifikat', sample: '001/PAN/EVENT/2026', x: 50, y: 40, font_size: 16, color: '#333333', font_weight: 'normal' }, 0),
                    normalizeLayer({ id: 'layer_name', key: 'name', label: 'Nama', sample: 'CONTOH NAMA PESERTA', x: 50, y: 50, font_size: 32, color: '#000000', font_weight: 'bold' }, 1),
                ];

            const DEFAULT_ROLE_NAME = (EVENT_ROLES[0] && EVENT_ROLES[0].name) ? EVENT_ROLES[0].name : 'Peserta';

            function findEventRole(query) {
                const q = String(query || '').trim().toLowerCase();
                if (!q) return EVENT_ROLES[0] || null;
                return EVENT_ROLES.find((r) =>
                    String(r.name).toLowerCase() === q ||
                    String(r.code_prefix).toLowerCase() === q
                ) || null;
            }

            function formatCertNumber(seq, prefix) {
                const pattern = (numberFormatInput.value || '').trim() || '{SEQ3}/{PREFIX}/{EVENT}/{YEAR}';
                const now = new Date();
                const romans = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
                const m = now.getMonth() + 1;
                const mm = String(m).padStart(2, '0');
                const yyyy = String(now.getFullYear());
                const s = String(seq);

                return pattern
                    .replace(/\{SEQ4\}/g, s.padStart(4, '0'))
                    .replace(/\{SEQ3\}/g, s.padStart(3, '0'))
                    .replace(/\{SEQ\}/g, s)
                    .replace(/\{PREFIX\}/g, String(prefix || 'ROLE').toUpperCase())
                    .replace(/\{EVENT\}/g, EVENT_CODE)
                    .replace(/\{MONTH_ROMAN\}/g, romans[m] || mm)
                    .replace(/\{MONTH\}/g, mm)
                    .replace(/\{YEAR\}/g, yyyy);
            }

            function findLayerIndexByType(type) {
                return layers.findIndex((l) => {
                    const key = String(l.key || '').toLowerCase();
                    const lbl = String(l.label || '').toLowerCase();
                    if (type === 'number') {
                        return key === 'number' || lbl.includes('nomor') || lbl.includes('no.');
                    }
                    if (type === 'name') {
                        return key === 'name' || lbl.includes('nama');
                    }
                    if (type === 'role') {
                        return key === 'role' || lbl.includes('peran') || lbl.includes('role');
                    }
                    return false;
                });
            }

            function updateNumberFormatPreview() {
                const sampleRole = EVENT_ROLES[0] || { code_prefix: 'PAN' };
                const startSeq = Math.max(1, parseInt(numberStartSeqInput.value, 10) || 1);
                const formatted = formatCertNumber(startSeq, sampleRole.code_prefix);
                numberFormatPreview.textContent = formatted;
                numberFormatHidden.value = (numberFormatInput.value || '').trim() || '{SEQ3}/{PREFIX}/{EVENT}/{YEAR}';

                // Perbarui juga sample layer No. Sertifikat di canvas agar langsung terlihat
                const numIdx = findLayerIndexByType('number');
                if (numIdx !== -1 && previewRowIndex === null) {
                    layers[numIdx].sample = formatted;
                    if (selectedId === layers[numIdx].id && document.activeElement !== propSample) {
                        propSample.value = formatted;
                    }
                    renderCanvasLayers();
                }
            }

            function generateAllRowNumbers() {
                const numIdx = findLayerIndexByType('number');
                if (numIdx === -1) {
                    alert('Tidak ditemukan layer berlabel "No. Sertifikat" / "Nomor". Tambahkan atau beri label salah satu layer dengan kata "No." atau "Nomor".');
                    return;
                }

                const startSeq = Math.max(1, parseInt(numberStartSeqInput.value, 10) || 1);
                const countersByPrefix = {};

                rows.forEach((row) => {
                    while (row.values.length < layers.length) row.values.push('');
                    const matchedRole = findEventRole(row.role);
                    const prefix = matchedRole ? matchedRole.code_prefix : 'UMUM';

                    if (countersByPrefix[prefix] === undefined) {
                        countersByPrefix[prefix] = startSeq;
                    } else {
                        countersByPrefix[prefix]++;
                    }

                    row.values[numIdx] = formatCertNumber(countersByPrefix[prefix], prefix);
                });

                persistRowsLocally();
                renderDataTable();
                renderCanvasLayers();
            }

            let selectedId = layers[0]?.id || null;
            let previewRowIndex = null; // null = pakai sample; number = pratinjau baris tabel
            let rows = loadSavedRows();

            function loadSavedRows() {
                // Prioritaskan data resmi dari database (agar tampil sama di semua browser/profil)
                if (Array.isArray(INITIAL_ROWS) && INITIAL_ROWS.length > 0) {
                    return INITIAL_ROWS.map((r) => ({
                        values: Array.isArray(r.values) ? r.values.map((v) => String(v ?? '')) : layers.map(() => ''),
                        role: String(r.role ?? DEFAULT_ROLE_NAME),
                    }));
                }

                try {
                    const raw = localStorage.getItem(ROWS_STORAGE_KEY);
                    if (raw) {
                        const parsed = JSON.parse(raw);
                        if (Array.isArray(parsed) && parsed.length > 0) {
                            return parsed.map((r) => ({
                                values: Array.isArray(r.values) ? r.values.map((v) => String(v ?? '')) : layers.map(() => ''),
                                role: String(r.role ?? DEFAULT_ROLE_NAME),
                            }));
                        }
                    }
                } catch (_) {}

                return [
                    {
                        values: layers.map((l) => l.sample || ''),
                        role: DEFAULT_ROLE_NAME,
                    },
                ];
            }

            const autosyncStatus = document.getElementById('autosync-status');
            let autoSyncTimer = null;
            let autoSyncInFlight = false;
            let autoSyncQueued = false;

            function persistRowsLocally(triggerSync = true) {
                try {
                    localStorage.setItem(ROWS_STORAGE_KEY, JSON.stringify(rows));
                } catch (_) {}

                if (triggerSync) {
                    scheduleAutoSyncParticipants();
                }
            }

            function scheduleAutoSyncParticipants() {
                if (rows.length === 0) return;
                if (autosyncStatus) {
                    autosyncStatus.textContent = 'Menyinkronkan ke link publik...';
                    autosyncStatus.className = 'text-[11px] font-medium text-amber-700';
                }
                if (autoSyncTimer) clearTimeout(autoSyncTimer);
                autoSyncTimer = setTimeout(() => runAutoSyncParticipants(), 800);
            }

            async function runAutoSyncParticipants() {
                if (rows.length === 0) return;
                if (autoSyncInFlight) {
                    autoSyncQueued = true;
                    return;
                }

                autoSyncInFlight = true;
                autoSyncQueued = false;

                try {
                    const fd = new FormData();
                    fd.append('_token', CSRF_TOKEN);
                    fd.append('text_layers_json', JSON.stringify(layers));
                    fd.append('rows_json', JSON.stringify(rows));

                    const res = await fetch(SYNC_PARTICIPANTS_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: fd,
                    });

                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.ok && autosyncStatus) {
                        const nowStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
                        autosyncStatus.textContent = `✓ Tersinkron otomatis ke link publik (${nowStr})`;
                        autosyncStatus.className = 'text-[11px] font-medium text-emerald-700';
                    }
                } catch (_) {
                    if (autosyncStatus) {
                        autosyncStatus.textContent = 'Gagal auto-sync — klik Publikasikan';
                        autosyncStatus.className = 'text-[11px] font-medium text-rose-600';
                    }
                } finally {
                    autoSyncInFlight = false;
                    if (autoSyncQueued) {
                        runAutoSyncParticipants();
                    }
                }
            }

            // Auto-save ke database (debounce 500ms) agar tidak hilang saat refresh
            let autoSaveTimer = null;
            let autoSaveInFlight = false;
            let autoSaveQueued = false;

            function setAutosaveBadge(state, text) {
                if (!autosaveStatus) return;
                autosaveStatus.textContent = text;
                autosaveStatus.className = 'inline-flex items-center rounded-full border px-3 py-1 text-xs font-medium ';
                if (state === 'saving') {
                    autosaveStatus.className += 'border-amber-200 bg-amber-50 text-amber-700';
                } else if (state === 'error') {
                    autosaveStatus.className += 'border-rose-200 bg-rose-50 text-rose-700';
                } else {
                    autosaveStatus.className += 'border-emerald-200 bg-emerald-50 text-emerald-700';
                }
            }

            function scheduleAutoSave() {
                syncHiddenJson();
                setAutosaveBadge('saving', 'Menyimpan otomatis...');
                if (autoSaveTimer) clearTimeout(autoSaveTimer);
                autoSaveTimer = setTimeout(() => runAutoSave(), 500);
            }

            async function runAutoSave() {
                if (autoSaveInFlight) {
                    autoSaveQueued = true;
                    return;
                }

                autoSaveInFlight = true;
                autoSaveQueued = false;

                try {
                    const formData = new FormData();
                    formData.append('_token', CSRF_TOKEN);
                    formData.append('_method', 'PUT');
                    formData.append('title', (titleInput.value || '').trim() || @json($template->title));
                    formData.append('number_format', (numberFormatInput.value || '').trim() || '{SEQ3}/{PREFIX}/{EVENT}/{YEAR}');
                    formData.append('text_layers_json', JSON.stringify(layers));

                    const res = await fetch(UPDATE_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    });

                    if (!res.ok) {
                        throw new Error('HTTP ' + res.status);
                    }

                    const data = await res.json();
                    setAutosaveBadge('saved', `✓ Tersimpan otomatis (${data.saved_at || 'baru saja'})`);
                } catch (err) {
                    setAutosaveBadge('error', 'Gagal auto-save — klik Simpan Template');
                } finally {
                    autoSaveInFlight = false;
                    if (autoSaveQueued) {
                        runAutoSave();
                    }
                }
            }

            titleInput.addEventListener('input', () => scheduleAutoSave());

            // Ganti gambar background sertifikat tanpa menghapus layer teks
            const btnReplaceImage = document.getElementById('btn-replace-image');
            const replaceImageInput = document.getElementById('replace-image-input');

            if (btnReplaceImage && replaceImageInput) {
                btnReplaceImage.addEventListener('click', () => replaceImageInput.click());

                replaceImageInput.addEventListener('change', async () => {
                    const file = replaceImageInput.files && replaceImageInput.files[0];
                    if (!file) return;

                    if (file.size > 5 * 1024 * 1024) {
                        showSaveModal(false, 'Ukuran Gambar Terlalu Besar', 'Ukuran gambar sertifikat maksimal 5 MB (PNG/JPG).');
                        replaceImageInput.value = '';
                        return;
                    }

                    // Tampilkan pratinjau langsung di canvas (semua layer teks tetap utuh)
                    const blobUrl = URL.createObjectURL(file);
                    img.src = blobUrl;

                    setAutosaveBadge('saving', 'Mengunggah gambar baru...');
                    btnReplaceImage.disabled = true;
                    btnReplaceImage.textContent = 'Mengunggah...';

                    try {
                        const fd = new FormData();
                        fd.append('_token', CSRF_TOKEN);
                        fd.append('_method', 'PUT');
                        fd.append('title', (titleInput.value || '').trim() || @json($template->title));
                        fd.append('number_format', (numberFormatInput.value || '').trim() || '{SEQ3}/{PREFIX}/{EVENT}/{YEAR}');
                        fd.append('text_layers_json', JSON.stringify(layers));
                        fd.append('image', file);

                        const res = await fetch(UPDATE_URL, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: fd,
                        });

                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data.ok) {
                            const errMsg = data.errors
                                ? Object.values(data.errors).flat()[0]
                                : (data.message || 'Gagal mengganti gambar sertifikat.');
                            setAutosaveBadge('error', 'Gagal ganti gambar');
                            showSaveModal(false, 'Gagal Mengganti Gambar', errMsg);
                            return;
                        }

                        if (data.image_url) {
                            img.src = data.image_url + '?v=' + Date.now();
                        }
                        URL.revokeObjectURL(blobUrl);
                        replaceImageInput.value = '';
                        setAutosaveBadge('saved', `✓ Gambar diperbarui (${data.saved_at || 'baru saja'})`);
                    } catch (_) {
                        setAutosaveBadge('error', 'Gagal mengunggah gambar baru');
                        showSaveModal(false, 'Gagal Mengganti Gambar', 'Terjadi gangguan koneksi ke server.');
                    } finally {
                        btnReplaceImage.disabled = false;
                        btnReplaceImage.textContent = 'Ganti Gambar Sertifikat';
                    }
                });
            }

            // Event real-time untuk format penomoran sertifikat
            numberFormatInput.addEventListener('input', () => {
                updateNumberFormatPreview();
                scheduleAutoSave();
            });
            numberStartSeqInput.addEventListener('input', () => updateNumberFormatPreview());

            document.querySelectorAll('[data-insert-token]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const token = btn.getAttribute('data-insert-token');
                    const start = numberFormatInput.selectionStart ?? numberFormatInput.value.length;
                    const end = numberFormatInput.selectionEnd ?? numberFormatInput.value.length;
                    const val = numberFormatInput.value;
                    numberFormatInput.value = val.slice(0, start) + token + val.slice(end);
                    numberFormatInput.focus();
                    numberFormatInput.setSelectionRange(start + token.length, start + token.length);
                    updateNumberFormatPreview();
                    scheduleAutoSave();
                });
            });

            document.querySelectorAll('[data-preset]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    numberFormatInput.value = btn.getAttribute('data-preset');
                    updateNumberFormatPreview();
                    scheduleAutoSave();
                });
            });

            document.getElementById('btn-generate-numbers').addEventListener('click', () => {
                generateAllRowNumbers();
            });

            // State drag (Pointer Events)
            let dragState = null;

            function normalizeLayer(l, idx) {
                return {
                    id: String(l.id || ('layer_' + Date.now() + '_' + idx)),
                    key: String(l.key || ''),
                    label: String(l.label || ('Teks ' + (idx + 1))),
                    sample: String(l.sample ?? ''),
                    x: clamp(parseFloat(l.x ?? 50), 0, 100),
                    y: clamp(parseFloat(l.y ?? 50), 0, 100),
                    font_family: String(l.font_family || 'poppins'),
                    font_size: clamp(parseInt(l.font_size ?? 24, 10), 8, 120),
                    color: /^#[0-9A-Fa-f]{6}$/.test(String(l.color || '')) ? String(l.color) : '#000000',
                    font_weight: l.font_weight === 'bold' ? 'bold' : 'normal',
                    font_style: l.font_style === 'italic' ? 'italic' : 'normal',
                    text_align: ['left', 'center', 'right'].includes(l.text_align) ? l.text_align : 'center',
                };
            }

            function clamp(val, min, max) {
                if (Number.isNaN(val)) return min;
                return Math.min(max, Math.max(min, val));
            }

            function round2(val) {
                return Math.round(val * 100) / 100;
            }

            function getSelectedLayer() {
                return layers.find((l) => l.id === selectedId) || layers[0] || null;
            }

            function getScale() {
                return img.clientWidth ? (img.clientWidth / PAGE_WIDTH_PX) : 0.7;
            }

            function getAnchorTransform(align) {
                if (align === 'left') return 'translate(0%, -50%)';
                if (align === 'right') return 'translate(-100%, -50%)';
                return 'translate(-50%, -50%)';
            }

            function getDisplayedText(layer, idx) {
                if (previewRowIndex !== null && rows[previewRowIndex]) {
                    const val = rows[previewRowIndex].values[idx];
                    return val !== undefined && val !== '' ? val : '\u00A0';
                }
                return layer.sample !== '' ? layer.sample : `[${layer.label}]`;
            }

            function syncHiddenJson() {
                layersJsonInput.value = JSON.stringify(layers);
            }

            // Render seluruh layer teks di atas canvas
            function renderCanvasLayers() {
                const scale = getScale();
                overlay.innerHTML = '';

                layers.forEach((layer, idx) => {
                    const isSelected = layer.id === selectedId;
                    const div = document.createElement('div');
                    div.dataset.layerId = layer.id;
                    div.style.position = 'absolute';
                    div.style.left = layer.x + '%';
                    div.style.top = layer.y + '%';
                    div.style.transform = getAnchorTransform(layer.text_align);
                    div.style.whiteSpace = 'nowrap';
                    div.style.lineHeight = '1';
                    div.style.fontFamily = FONT_CSS_MAP[layer.font_family] || "'Poppins', sans-serif";
                    div.style.fontWeight = layer.font_weight === 'bold' ? '700' : '400';
                    div.style.fontStyle = layer.font_style;
                    div.style.textAlign = layer.text_align;
                    div.style.fontSize = (layer.font_size * scale) + 'px';
                    div.style.color = layer.color;
                    div.style.cursor = 'move';
                    div.style.touchAction = 'none';
                    div.style.userSelect = 'none';
                    div.style.padding = '3px 6px';
                    div.style.borderRadius = '4px';
                    div.style.zIndex = isSelected ? '40' : '30';

                    if (isSelected) {
                        div.style.outline = '2px solid #0284c7';
                        div.style.backgroundColor = 'rgba(2, 132, 199, 0.10)';
                    } else {
                        div.style.outline = '1px dashed rgba(100, 116, 139, 0.45)';
                        div.style.backgroundColor = 'transparent';
                    }

                    const textSpan = document.createElement('span');
                    textSpan.textContent = getDisplayedText(layer, idx);
                    div.appendChild(textSpan);

                    if (isSelected) {
                        const badge = document.createElement('span');
                        badge.textContent = layer.label;
                        badge.style.position = 'absolute';
                        badge.style.left = '0';
                        badge.style.top = '-20px';
                        badge.style.fontSize = '10px';
                        badge.style.fontFamily = 'sans-serif';
                        badge.style.fontWeight = '600';
                        badge.style.fontStyle = 'normal';
                        badge.style.lineHeight = '1';
                        badge.style.padding = '3px 6px';
                        badge.style.borderRadius = '4px';
                        badge.style.background = '#0284c7';
                        badge.style.color = '#ffffff';
                        badge.style.pointerEvents = 'none';
                        div.appendChild(badge);
                    }

                    overlay.appendChild(div);
                });

                // Update banner pratinjau baris
                if (previewRowIndex !== null && rows[previewRowIndex]) {
                    previewRowBanner.classList.remove('hidden');
                    previewRowLabel.textContent = `Pratinjau Baris #${previewRowIndex + 1} (Role: ${rows[previewRowIndex].role || 'Umum'})`;
                } else {
                    previewRowBanner.classList.add('hidden');
                }

                syncHiddenJson();
            }

            // Render daftar layer di panel kanan
            function renderLayerList() {
                layerCountEl.textContent = String(layers.length);
                layerListEl.innerHTML = '';

                layers.forEach((layer, idx) => {
                    const isSelected = layer.id === selectedId;
                    const row = document.createElement('div');
                    row.className = `flex items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 text-xs cursor-pointer transition ${
                        isSelected
                            ? 'border-sky-500 bg-sky-50 text-sky-950 font-semibold'
                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                    }`;

                    const left = document.createElement('div');
                    left.className = 'truncate flex-1';
                    left.textContent = `${idx + 1}. ${layer.label}`;
                    left.addEventListener('click', () => {
                        selectedId = layer.id;
                        renderAll();
                    });

                    const delBtn = document.createElement('button');
                    delBtn.type = 'button';
                    delBtn.textContent = 'Hapus';
                    delBtn.className = 'text-[11px] font-semibold text-rose-600 hover:text-rose-800 shrink-0';
                    delBtn.disabled = layers.length <= 1;
                    if (layers.length <= 1) {
                        delBtn.classList.add('opacity-30', 'cursor-not-allowed');
                    }
                    delBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        if (layers.length <= 1) return;
                        layers.splice(idx, 1);
                        rows.forEach((r) => r.values.splice(idx, 1));
                        if (selectedId === layer.id) {
                            selectedId = layers[Math.max(0, idx - 1)]?.id || null;
                        }
                        persistRowsLocally();
                        renderAll();
                        scheduleAutoSave();
                    });

                    row.appendChild(left);
                    row.appendChild(delBtn);
                    layerListEl.appendChild(row);
                });
            }

            // Sinkronkan nilai inspector dari layer terpilih
            function syncInspector() {
                const layer = getSelectedLayer();
                if (!layer) return;

                if (document.activeElement !== propLabel) propLabel.value = layer.label;
                if (document.activeElement !== propSample) propSample.value = layer.sample;
                propFontFamily.value = layer.font_family;
                propFontSize.value = String(layer.font_size);
                propFontSizeRange.value = String(layer.font_size);
                propFontSizeLabel.textContent = `${layer.font_size} px`;
                propColor.value = layer.color;
                propColorHex.textContent = layer.color;
                if (document.activeElement !== propX) propX.value = layer.x.toFixed(2);
                if (document.activeElement !== propY) propY.value = layer.y.toFixed(2);

                btnBold.classList.toggle('bg-slate-900', layer.font_weight === 'bold');
                btnBold.classList.toggle('text-white', layer.font_weight === 'bold');
                btnItalic.classList.toggle('bg-slate-900', layer.font_style === 'italic');
                btnItalic.classList.toggle('text-white', layer.font_style === 'italic');

                alignButtons.forEach((btn) => {
                    const active = btn.getAttribute('data-align') === layer.text_align;
                    btn.classList.toggle('bg-slate-900', active);
                    btn.classList.toggle('text-white', active);
                });
            }

            // Hit-testing: cari layer teks tepat di bawah pointer (teratas dulu)
            function hitTestLayer(clientX, clientY) {
                const nodes = Array.from(overlay.querySelectorAll('[data-layer-id]'));
                // Cek layer terpilih duluan, lalu dari paling atas ke bawah
                nodes.sort((a, b) => {
                    if (a.dataset.layerId === selectedId) return -1;
                    if (b.dataset.layerId === selectedId) return 1;
                    return 0;
                });

                for (const node of nodes) {
                    const rect = node.getBoundingClientRect();
                    if (
                        clientX >= rect.left &&
                        clientX <= rect.right &&
                        clientY >= rect.top &&
                        clientY <= rect.bottom
                    ) {
                        return { id: node.dataset.layerId, node };
                    }
                }
                return null;
            }

            // Pointer Events di stage (mouse & sentuh)
            stage.addEventListener('pointerdown', (e) => {
                const hit = hitTestLayer(e.clientX, e.clientY);
                if (!hit) return;

                const layer = layers.find((l) => l.id === hit.id);
                if (!layer) return;

                selectedId = layer.id;
                stage.focus({ preventScroll: true });
                renderLayerList();
                syncInspector();
                renderCanvasLayers();

                const imgRect = img.getBoundingClientRect();
                if (!imgRect.width || !imgRect.height) return;

                const anchorPxX = imgRect.left + (layer.x / 100) * imgRect.width;
                const anchorPxY = imgRect.top + (layer.y / 100) * imgRect.height;

                dragState = {
                    layerId: layer.id,
                    pointerId: e.pointerId,
                    offsetX: e.clientX - anchorPxX,
                    offsetY: e.clientY - anchorPxY,
                };

                try {
                    stage.setPointerCapture(e.pointerId);
                } catch (_) {}

                e.preventDefault();
            });

            stage.addEventListener('pointermove', (e) => {
                if (!dragState) {
                    // Hover cursor feedback
                    const hit = hitTestLayer(e.clientX, e.clientY);
                    stage.style.cursor = hit ? 'move' : 'default';
                    return;
                }

                const layer = layers.find((l) => l.id === dragState.layerId);
                if (!layer) return;

                const imgRect = img.getBoundingClientRect();
                if (!imgRect.width || !imgRect.height) return;

                const targetPxX = e.clientX - dragState.offsetX;
                const targetPxY = e.clientY - dragState.offsetY;

                let xPct = clamp(((targetPxX - imgRect.left) / imgRect.width) * 100, 0, 100);
                let yPct = clamp(((targetPxY - imgRect.top) / imgRect.height) * 100, 0, 100);

                const nearCenterX = Math.abs(xPct - 50) <= GUIDE_THRESHOLD;
                const nearCenterY = Math.abs(yPct - 50) <= GUIDE_THRESHOLD;

                if (snapToggle && snapToggle.checked) {
                    if (Math.abs(xPct - 50) <= SNAP_THRESHOLD) xPct = 50;
                    if (Math.abs(yPct - 50) <= SNAP_THRESHOLD) yPct = 50;
                }

                guideV.classList.toggle('hidden', !nearCenterX);
                guideH.classList.toggle('hidden', !nearCenterY);

                layer.x = round2(xPct);
                layer.y = round2(yPct);

                propX.value = layer.x.toFixed(2);
                propY.value = layer.y.toFixed(2);

                const activeNode = overlay.querySelector(`[data-layer-id="${layer.id}"]`);
                if (activeNode) {
                    activeNode.style.left = layer.x + '%';
                    activeNode.style.top = layer.y + '%';
                }

                syncHiddenJson();
            });

            function endPointerDrag(e) {
                if (!dragState) return;
                try {
                    stage.releasePointerCapture(dragState.pointerId);
                } catch (_) {}
                dragState = null;
                guideV.classList.add('hidden');
                guideH.classList.add('hidden');
                scheduleAutoSave();
            }

            stage.addEventListener('pointerup', endPointerDrag);
            stage.addEventListener('pointercancel', endPointerDrag);

            // Geser teks terpilih menggunakan tombol panah keyboard (ArrowUp/Down/Left/Right)
            window.addEventListener('keydown', (e) => {
                if (!['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.key)) {
                    return;
                }

                const activeTag = (document.activeElement?.tagName || '').toLowerCase();
                if (['input', 'textarea', 'select'].includes(activeTag) || document.activeElement?.isContentEditable) {
                    return;
                }

                const layer = getSelectedLayer();
                if (!layer) return;

                e.preventDefault();
                const step = e.shiftKey ? 1.0 : 0.2;

                if (e.key === 'ArrowLeft') layer.x = round2(clamp(layer.x - step, 0, 100));
                if (e.key === 'ArrowRight') layer.x = round2(clamp(layer.x + step, 0, 100));
                if (e.key === 'ArrowUp') layer.y = round2(clamp(layer.y - step, 0, 100));
                if (e.key === 'ArrowDown') layer.y = round2(clamp(layer.y + step, 0, 100));

                propX.value = layer.x.toFixed(2);
                propY.value = layer.y.toFixed(2);

                const activeNode = overlay.querySelector(`[data-layer-id="${layer.id}"]`);
                if (activeNode) {
                    activeNode.style.left = layer.x + '%';
                    activeNode.style.top = layer.y + '%';
                }

                syncHiddenJson();
                scheduleAutoSave();
            });

            // Event real-time ("input") pada semua properti inspector
            propLabel.addEventListener('input', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.label = propLabel.value.trim() || 'Teks';
                renderLayerList();
                renderCanvasLayers();
                renderDataTable();
                scheduleAutoSave();
            });

            propSample.addEventListener('input', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.sample = propSample.value;
                renderCanvasLayers();
                scheduleAutoSave();
            });

            propFontFamily.addEventListener('input', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.font_family = propFontFamily.value;
                renderCanvasLayers();
                scheduleAutoSave();
            });

            propFontSizeRange.addEventListener('input', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.font_size = clamp(parseInt(propFontSizeRange.value, 10) || 8, 8, 120);
                propFontSize.value = String(layer.font_size);
                propFontSizeLabel.textContent = `${layer.font_size} px`;
                renderCanvasLayers();
                scheduleAutoSave();
            });

            propFontSize.addEventListener('input', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.font_size = clamp(parseInt(propFontSize.value, 10) || 8, 8, 120);
                propFontSizeRange.value = String(layer.font_size);
                propFontSizeLabel.textContent = `${layer.font_size} px`;
                renderCanvasLayers();
                scheduleAutoSave();
            });

            propColor.addEventListener('input', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.color = propColor.value;
                propColorHex.textContent = layer.color;
                renderCanvasLayers();
                scheduleAutoSave();
            });

            propX.addEventListener('input', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.x = round2(clamp(parseFloat(propX.value), 0, 100));
                renderCanvasLayers();
                scheduleAutoSave();
            });

            propY.addEventListener('input', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.y = round2(clamp(parseFloat(propY.value), 0, 100));
                renderCanvasLayers();
                scheduleAutoSave();
            });

            btnBold.addEventListener('click', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.font_weight = layer.font_weight === 'bold' ? 'normal' : 'bold';
                syncInspector();
                renderCanvasLayers();
                scheduleAutoSave();
            });

            btnItalic.addEventListener('click', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.font_style = layer.font_style === 'italic' ? 'normal' : 'italic';
                syncInspector();
                renderCanvasLayers();
                scheduleAutoSave();
            });

            alignButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const layer = getSelectedLayer();
                    if (!layer) return;
                    layer.text_align = btn.getAttribute('data-align');
                    syncInspector();
                    renderCanvasLayers();
                    scheduleAutoSave();
                });
            });

            document.getElementById('btn-center-x').addEventListener('click', () => {
                const layer = getSelectedLayer();
                if (!layer) return;
                layer.x = 50;
                propX.value = '50.00';
                renderCanvasLayers();
                scheduleAutoSave();
            });

            // Tambah layer teks baru (tanpa batas jumlah)
            document.getElementById('btn-add-layer').addEventListener('click', () => {
                const num = layers.length + 1;
                const newLayer = normalizeLayer({
                    id: 'layer_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
                    key: '',
                    label: num === 3 ? 'Peran' : `Teks ${num}`,
                    sample: num === 3 ? 'PESERTA' : `Contoh Teks ${num}`,
                    x: 50,
                    y: clamp(30 + (num * 8) % 50, 15, 85),
                    font_family: 'poppins',
                    font_size: 20,
                    color: '#000000',
                    font_weight: 'normal',
                    font_style: 'normal',
                    text_align: 'center',
                }, layers.length);

                layers.push(newLayer);
                rows.forEach((r) => r.values.push(''));
                selectedId = newLayer.id;
                persistRowsLocally();
                renderAll();
                scheduleAutoSave();
            });

            // Keluar dari mode pratinjau baris
            btnExitRowPreview.addEventListener('click', () => {
                previewRowIndex = null;
                renderCanvasLayers();
                renderDataTable();
            });

            // Test Preview PDF (teks contoh / baris pratinjau)
            document.getElementById('btn-preview-pdf').addEventListener('click', () => {
                document.getElementById('pv_text_layers_json').value = JSON.stringify(layers);
                document.getElementById('pv_row_values_json').value = (previewRowIndex !== null && rows[previewRowIndex])
                    ? JSON.stringify(rows[previewRowIndex].values)
                    : '';
                document.getElementById('preview-pdf-form').submit();
            });

            // --- BAGIAN 2: SPREADSHEET DATA MASSAL PER ROLE (SHEET TABS), SMART PASTE & BULK ACTION ---
            const pasteDefaultRole = document.getElementById('paste-default-role');
            const roleTabsBar = document.getElementById('role-tabs-bar');
            const totalAllRowsBadge = document.getElementById('total-all-rows-badge');
            const btnParseReplace = document.getElementById('btn-parse-replace');
            const btnClearRows = document.getElementById('btn-clear-rows');
            const btnDownloadZipTab = document.getElementById('btn-download-zip-tab');
            const bulkActionBar = document.getElementById('bulk-action-bar');
            const selectedCountEl = document.getElementById('selected-count');
            const bulkTargetCol = document.getElementById('bulk-target-col');
            const bulkValueInput = document.getElementById('bulk-value-input');
            const bulkValueRole = document.getElementById('bulk-value-role');

            const ALL_ROLES_TAB = '__ALL__';
            let activeRoleTab = detectInitialRoleTab();
            let selectedRowIndices = new Set(); // menyimpan global index pada array `rows`
            let lastCheckedVisiblePos = null;

            function detectInitialRoleTab() {
                if (rows.length > 0 && rows[0].role) {
                    const matched = findEventRole(rows[0].role);
                    if (matched) return matched.name;
                }
                return DEFAULT_ROLE_NAME || ALL_ROLES_TAB;
            }

            function getVisibleRowEntries() {
                const entries = [];
                rows.forEach((row, globalIdx) => {
                    if (activeRoleTab === ALL_ROLES_TAB) {
                        entries.push({ row, globalIdx });
                    } else if (String(row.role || '').toLowerCase() === String(activeRoleTab).toLowerCase()) {
                        entries.push({ row, globalIdx });
                    }
                });
                return entries;
            }

            function getDefaultPasteRole() {
                if (activeRoleTab !== ALL_ROLES_TAB) {
                    return activeRoleTab;
                }
                return (pasteDefaultRole && pasteDefaultRole.value) ? pasteDefaultRole.value : DEFAULT_ROLE_NAME;
            }

            function renderRoleTabs() {
                if (!roleTabsBar) return;
                roleTabsBar.innerHTML = '';

                const countsByRole = {};
                rows.forEach((r) => {
                    const key = String(r.role || '').toLowerCase();
                    countsByRole[key] = (countsByRole[key] || 0) + 1;
                });

                if (totalAllRowsBadge) {
                    totalAllRowsBadge.textContent = `Total semua role: ${rows.length} baris`;
                }

                // Daftar tab dari Role Event
                EVENT_ROLES.forEach((er) => {
                    const cnt = countsByRole[String(er.name).toLowerCase()] || 0;
                    const isActive = activeRoleTab === er.name;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition ${
                        isActive
                            ? 'border-slate-900 bg-slate-900 text-white shadow-sm'
                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                    }`;
                    btn.innerHTML = '';
                    const lbl = document.createElement('span');
                    lbl.textContent = `${er.name} (${er.code_prefix})`;
                    const badge = document.createElement('span');
                    badge.className = `rounded-full px-1.5 py-0.5 text-[10px] font-mono ${
                        isActive ? 'bg-white/20 text-white' : (cnt > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500')
                    }`;
                    badge.textContent = String(cnt);
                    btn.appendChild(lbl);
                    btn.appendChild(badge);

                    btn.addEventListener('click', () => {
                        activeRoleTab = er.name;
                        selectedRowIndices.clear();
                        lastCheckedVisiblePos = null;
                        if (pasteDefaultRole) pasteDefaultRole.value = er.name;
                        renderDataTable();
                    });
                    roleTabsBar.appendChild(btn);
                });

                // Tab "Semua Role"
                const allActive = activeRoleTab === ALL_ROLES_TAB;
                const allBtn = document.createElement('button');
                allBtn.type = 'button';
                allBtn.className = `inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition ${
                    allActive
                        ? 'border-indigo-700 bg-indigo-700 text-white shadow-sm'
                        : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100'
                }`;
                const allLbl = document.createElement('span');
                allLbl.textContent = 'Semua Role';
                const allBadge = document.createElement('span');
                allBadge.className = `rounded-full px-1.5 py-0.5 text-[10px] font-mono ${
                    allActive ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'
                }`;
                allBadge.textContent = String(rows.length);
                allBtn.appendChild(allLbl);
                allBtn.appendChild(allBadge);
                allBtn.addEventListener('click', () => {
                    activeRoleTab = ALL_ROLES_TAB;
                    selectedRowIndices.clear();
                    lastCheckedVisiblePos = null;
                    renderDataTable();
                });
                roleTabsBar.appendChild(allBtn);

                // Sinkronkan label tombol agar jelas tab mana yang terpengaruh
                if (activeRoleTab !== ALL_ROLES_TAB) {
                    if (pasteDefaultRole) pasteDefaultRole.value = activeRoleTab;
                    btnParseReplace.textContent = `Ganti Isi Tab ${activeRoleTab}`;
                    btnClearRows.textContent = `Kosongkan Tab ${activeRoleTab}`;
                    if (btnDownloadZipTab) {
                        btnDownloadZipTab.classList.remove('hidden');
                        btnDownloadZipTab.textContent = `Unduh Tab ${activeRoleTab} (ZIP)`;
                    }
                } else {
                    btnParseReplace.textContent = 'Ganti Semua Data';
                    btnClearRows.textContent = 'Kosongkan Semua Role';
                    if (btnDownloadZipTab) btnDownloadZipTab.classList.add('hidden');
                }
            }

            function syncBulkToolbar() {
                // Bersihkan index yang sudah di luar batas
                selectedRowIndices.forEach((i) => {
                    if (i < 0 || i >= rows.length) selectedRowIndices.delete(i);
                });

                const count = selectedRowIndices.size;
                selectedCountEl.textContent = String(count);
                bulkActionBar.classList.toggle('hidden', count === 0);

                // Rebuild opsi kolom target bulk
                const prevTarget = bulkTargetCol.value;
                bulkTargetCol.innerHTML = '';

                layers.forEach((layer, idx) => {
                    const opt = document.createElement('option');
                    opt.value = 'layer:' + idx;
                    opt.textContent = layer.label;
                    bulkTargetCol.appendChild(opt);
                });

                const roleOpt = document.createElement('option');
                roleOpt.value = 'role';
                roleOpt.textContent = 'Role (Role Event)';
                bulkTargetCol.appendChild(roleOpt);

                if (prevTarget && Array.from(bulkTargetCol.options).some((o) => o.value === prevTarget)) {
                    bulkTargetCol.value = prevTarget;
                } else {
                    bulkTargetCol.value = 'role';
                }

                toggleBulkValueControl();
            }

            function toggleBulkValueControl() {
                const isRole = bulkTargetCol.value === 'role';
                bulkValueInput.classList.toggle('hidden', isRole);
                bulkValueRole.classList.toggle('hidden', !isRole);
            }

            bulkTargetCol.addEventListener('change', toggleBulkValueControl);

            document.getElementById('btn-clear-selection').addEventListener('click', () => {
                selectedRowIndices.clear();
                lastCheckedVisiblePos = null;
                renderDataTable();
            });

            document.getElementById('btn-bulk-apply').addEventListener('click', () => {
                if (selectedRowIndices.size === 0) return;

                const target = bulkTargetCol.value;
                if (target === 'role') {
                    const newRole = bulkValueRole.value || DEFAULT_ROLE_NAME;
                    const roleLayerIdx = findLayerIndexByType('role');

                    selectedRowIndices.forEach((rIdx) => {
                        const row = rows[rIdx];
                        if (!row) return;
                        const prevRole = row.role;
                        row.role = newRole;
                        if (roleLayerIdx !== -1 && (!row.values[roleLayerIdx] || row.values[roleLayerIdx].toLowerCase() === String(prevRole || '').toLowerCase())) {
                            row.values[roleLayerIdx] = newRole;
                        }
                    });

                    // Regenerasi nomor otomatis agar prefix langsung mengikuti Role baru
                    if (findLayerIndexByType('number') !== -1) {
                        generateAllRowNumbers();
                        return;
                    }
                } else if (target.startsWith('layer:')) {
                    const lIdx = parseInt(target.split(':')[1], 10);
                    const newVal = bulkValueInput.value;
                    selectedRowIndices.forEach((rIdx) => {
                        const row = rows[rIdx];
                        if (!row) return;
                        while (row.values.length < layers.length) row.values.push('');
                        row.values[lIdx] = newVal;
                    });
                }

                persistRowsLocally();
                renderDataTable();
                renderCanvasLayers();
            });

            document.getElementById('btn-bulk-delete').addEventListener('click', () => {
                const count = selectedRowIndices.size;
                if (count === 0) return;
                if (!confirm(`Hapus ${count} baris yang dipilih?`)) return;

                rows = rows.filter((_, idx) => !selectedRowIndices.has(idx));
                selectedRowIndices.clear();
                lastCheckedVisiblePos = null;
                previewRowIndex = null;

                persistRowsLocally();
                renderCanvasLayers();
                renderDataTable();
            });

            function addEmptyRows(count) {
                const roleName = getDefaultPasteRole();
                const roleLayerIdx = findLayerIndexByType('role');

                for (let c = 0; c < count; c++) {
                    const vals = layers.map(() => '');
                    if (roleLayerIdx !== -1) {
                        vals[roleLayerIdx] = roleName;
                    }
                    rows.push({ values: vals, role: roleName });
                }

                if (findLayerIndexByType('number') !== -1) {
                    generateAllRowNumbers();
                } else {
                    persistRowsLocally();
                    renderDataTable();
                }
            }

            // Paste langsung di sel spreadsheet (mendukung multi-baris & multi-kolom dari Excel/Sheets khusus tab aktif)
            function handleCellPaste(e, startVisiblePos, startCol) {
                const text = (e.clipboardData || window.clipboardData)?.getData('text') || '';
                if (!text.includes('\n') && !text.includes('\t')) {
                    return; // Paste teks biasa 1 sel -> biarkan perilaku bawaan browser
                }

                e.preventDefault();
                const pastedLines = text.split(/\r\n|\r|\n/).filter((line) => line.trim() !== '');
                if (!pastedLines.length) return;

                const defaultRole = getDefaultPasteRole();
                const roleLayerIdx = findLayerIndexByType('role');
                const visibleEntries = getVisibleRowEntries();

                pastedLines.forEach((line, offsetR) => {
                    const targetVisPos = startVisiblePos + offsetR;
                    let targetRow;

                    if (visibleEntries[targetVisPos]) {
                        targetRow = visibleEntries[targetVisPos].row;
                    } else {
                        const initVals = layers.map(() => '');
                        if (roleLayerIdx !== -1) initVals[roleLayerIdx] = defaultRole;
                        targetRow = { values: initVals, role: defaultRole };
                        rows.push(targetRow);
                        visibleEntries.push({ row: targetRow, globalIdx: rows.length - 1 });
                    }

                    const cells = line.split('\t').map((c) => c.trim());
                    cells.forEach((cellVal, offsetC) => {
                        const colIdx = startCol + offsetC;
                        if (colIdx < layers.length) {
                            while (targetRow.values.length < layers.length) targetRow.values.push('');
                            targetRow.values[colIdx] = cellVal;
                        } else if (colIdx === layers.length) {
                            const matched = findEventRole(cellVal);
                            targetRow.role = matched ? matched.name : (cellVal || defaultRole);
                        }
                    });
                });

                const numIdx = findLayerIndexByType('number');
                if (numIdx !== -1 && startCol !== numIdx) {
                    generateAllRowNumbers();
                } else {
                    persistRowsLocally();
                    renderDataTable();
                    renderCanvasLayers();
                }
            }

            function renderDataTable() {
                renderRoleTabs();

                const visibleEntries = getVisibleRowEntries();
                const visibleGlobalSet = new Set(visibleEntries.map((e) => e.globalIdx));
                // Bersihkan seleksi dari tab lain agar bulk action hanya menyasar baris yang terlihat
                selectedRowIndices.forEach((idx) => {
                    if (!visibleGlobalSet.has(idx)) selectedRowIndices.delete(idx);
                });

                const cols = [...layers.map((l) => l.label), 'Role'];
                pasteHint.textContent = '1 kolom = otomatis ke Nama + No. Sertifikat | Multi-kolom: ' + cols.join(' [TAB] ');
                rowCountEl.textContent = String(visibleEntries.length);

                syncBulkToolbar();

                // Header (gaya spreadsheet dengan checkbox Pilih Semua khusus tab aktif)
                tableHead.innerHTML = '';
                const trHead = document.createElement('tr');

                const thCheck = document.createElement('th');
                thCheck.className = 'border border-slate-300 bg-slate-100 px-2 py-2 text-center w-9';
                const checkAll = document.createElement('input');
                checkAll.type = 'checkbox';
                checkAll.className = 'rounded border-slate-400 text-sky-700 focus:ring-sky-600 cursor-pointer';
                checkAll.checked = visibleEntries.length > 0 && selectedRowIndices.size === visibleEntries.length;
                checkAll.indeterminate = selectedRowIndices.size > 0 && selectedRowIndices.size < visibleEntries.length;
                checkAll.title = 'Pilih semua baris di tab ini';
                checkAll.addEventListener('change', () => {
                    if (checkAll.checked) {
                        visibleEntries.forEach((entry) => selectedRowIndices.add(entry.globalIdx));
                    } else {
                        selectedRowIndices.clear();
                    }
                    renderDataTable();
                });
                thCheck.appendChild(checkAll);
                trHead.appendChild(thCheck);

                const thNo = document.createElement('th');
                thNo.className = 'border border-slate-300 bg-slate-100 px-2 py-2 text-center font-semibold text-slate-500 w-10';
                thNo.textContent = '#';
                trHead.appendChild(thNo);

                layers.forEach((layer) => {
                    const th = document.createElement('th');
                    th.className = 'border border-slate-300 bg-slate-100 px-3 py-2 text-left font-semibold text-slate-700';
                    th.textContent = layer.label;
                    trHead.appendChild(th);
                });

                const thRole = document.createElement('th');
                thRole.className = 'border border-slate-300 bg-emerald-50 px-3 py-2 text-left font-semibold text-emerald-800';
                thRole.textContent = 'Role (Role Event)';
                trHead.appendChild(thRole);

                const thAction = document.createElement('th');
                thAction.className = 'border border-slate-300 bg-slate-100 px-3 py-2 text-right font-semibold text-slate-500 w-28';
                thAction.textContent = 'Aksi';
                trHead.appendChild(thAction);

                tableHead.appendChild(trHead);

                // Body (gaya spreadsheet)
                tableBody.innerHTML = '';
                if (visibleEntries.length === 0) {
                    const trEmpty = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = layers.length + 4;
                    td.className = 'border border-slate-200 px-4 py-8 text-center text-slate-400';
                    td.textContent = activeRoleTab === ALL_ROLES_TAB
                        ? 'Belum ada baris data. Tempel daftar nama dari Excel/Sheets di atas atau klik "+ 1 Baris".'
                        : `Belum ada data untuk role "${activeRoleTab}". Tempel daftar nama di kotak atas atau klik "+ 1 Baris" — data role lain tetap aman.`;
                    trEmpty.appendChild(td);
                    tableBody.appendChild(trEmpty);
                    return;
                }

                visibleEntries.forEach(({ row, globalIdx: rIdx }, visiblePos) => {
                    while (row.values.length < layers.length) row.values.push('');
                    if (row.values.length > layers.length) row.values.length = layers.length;

                    const isSelected = selectedRowIndices.has(rIdx);
                    const tr = document.createElement('tr');
                    if (previewRowIndex === rIdx) {
                        tr.className = 'bg-sky-50';
                    } else if (isSelected) {
                        tr.className = 'bg-sky-50/50';
                    }

                    // Checkbox baris (Shift+Klik memilih rentang pada tab aktif)
                    const tdCheck = document.createElement('td');
                    tdCheck.className = 'border border-slate-300 bg-slate-50/60 px-2 py-0 text-center';
                    const cb = document.createElement('input');
                    cb.type = 'checkbox';
                    cb.checked = isSelected;
                    cb.className = 'rounded border-slate-400 text-sky-700 focus:ring-sky-600 cursor-pointer';
                    cb.addEventListener('click', (e) => {
                        if (e.shiftKey && lastCheckedVisiblePos !== null) {
                            const start = Math.min(lastCheckedVisiblePos, visiblePos);
                            const end = Math.max(lastCheckedVisiblePos, visiblePos);
                            for (let k = start; k <= end; k++) {
                                const targetGlobal = visibleEntries[k]?.globalIdx;
                                if (targetGlobal === undefined) continue;
                                if (cb.checked) selectedRowIndices.add(targetGlobal);
                                else selectedRowIndices.delete(targetGlobal);
                            }
                        } else {
                            if (cb.checked) selectedRowIndices.add(rIdx);
                            else selectedRowIndices.delete(rIdx);
                        }
                        lastCheckedVisiblePos = visiblePos;
                        renderDataTable();
                    });
                    tdCheck.appendChild(cb);
                    tr.appendChild(tdCheck);

                    const tdNo = document.createElement('td');
                    tdNo.className = 'border border-slate-300 bg-slate-50 px-2 py-1.5 text-center font-mono text-[11px] text-slate-500 select-none';
                    tdNo.textContent = String(visiblePos + 1);
                    tr.appendChild(tdNo);

                    layers.forEach((layer, lIdx) => {
                        const td = document.createElement('td');
                        td.className = 'border border-slate-300 p-0';
                        const inp = document.createElement('input');
                        inp.type = 'text';
                        inp.dataset.rowIdx = String(rIdx);
                        inp.dataset.colIdx = String(lIdx);
                        inp.value = row.values[lIdx] || '';
                        inp.placeholder = layer.label;
                        inp.className = 'w-full min-w-[140px] border-0 rounded-none bg-transparent px-2.5 py-2 text-xs text-slate-900 placeholder:text-slate-300 focus:bg-sky-50/70 focus:ring-2 focus:ring-inset focus:ring-sky-500';
                        inp.addEventListener('input', () => {
                            const newVal = inp.value;
                            const numIdx = findLayerIndexByType('number');
                            const nameIdx = findLayerIndexByType('name');
                            const applyToSelected = selectedRowIndices.has(rIdx)
                                && selectedRowIndices.size > 1
                                && lIdx !== numIdx
                                && lIdx !== nameIdx;

                            if (applyToSelected) {
                                selectedRowIndices.forEach((selIdx) => {
                                    if (!rows[selIdx]) return;
                                    while (rows[selIdx].values.length < layers.length) rows[selIdx].values.push('');
                                    rows[selIdx].values[lIdx] = newVal;
                                    if (selIdx !== rIdx) {
                                        const sibling = tableBody.querySelector(`input[data-row-idx="${selIdx}"][data-col-idx="${lIdx}"]`);
                                        if (sibling) sibling.value = newVal;
                                    }
                                });
                            } else {
                                row.values[lIdx] = newVal;
                            }

                            persistRowsLocally();
                            if (previewRowIndex !== null) {
                                renderCanvasLayers();
                            }
                        });
                        inp.addEventListener('paste', (e) => handleCellPaste(e, visiblePos, lIdx));
                        td.appendChild(inp);
                        tr.appendChild(td);
                    });

                    // Kolom Role (Dropdown terhubung langsung ke menu Role Event)
                    const tdRole = document.createElement('td');
                    tdRole.className = 'border border-slate-300 p-0 bg-emerald-50/25';

                    if (EVENT_ROLES.length > 0) {
                        const roleSelect = document.createElement('select');
                        roleSelect.className = 'w-full min-w-[155px] border-0 rounded-none bg-transparent px-2 py-2 text-xs font-medium text-slate-800 focus:bg-emerald-50 focus:ring-2 focus:ring-inset focus:ring-emerald-600';

                        const matched = findEventRole(row.role);
                        let foundInOptions = false;

                        EVENT_ROLES.forEach((er) => {
                            const opt = document.createElement('option');
                            opt.value = er.name;
                            opt.textContent = `${er.name} (${er.code_prefix})`;
                            if (matched && matched.id === er.id) {
                                opt.selected = true;
                                row.role = er.name;
                                foundInOptions = true;
                            }
                            roleSelect.appendChild(opt);
                        });

                        if (!foundInOptions && row.role) {
                            const customOpt = document.createElement('option');
                            customOpt.value = row.role;
                            customOpt.textContent = `${row.role} (tidak terdaftar)`;
                            customOpt.selected = true;
                            roleSelect.appendChild(customOpt);
                        }

                        roleSelect.addEventListener('change', () => {
                            const newRole = roleSelect.value;
                            const roleLayerIdx = findLayerIndexByType('role');
                            const targetIndices = (selectedRowIndices.has(rIdx) && selectedRowIndices.size > 1)
                                ? Array.from(selectedRowIndices)
                                : [rIdx];

                            targetIndices.forEach((targetIdx) => {
                                const targetRow = rows[targetIdx];
                                if (!targetRow) return;
                                const prevRole = targetRow.role;
                                targetRow.role = newRole;

                                if (roleLayerIdx !== -1 && (!targetRow.values[roleLayerIdx] || targetRow.values[roleLayerIdx].toLowerCase() === String(prevRole || '').toLowerCase())) {
                                    targetRow.values[roleLayerIdx] = newRole;
                                }
                            });

                            if (findLayerIndexByType('number') !== -1) {
                                generateAllRowNumbers();
                            } else {
                                persistRowsLocally();
                                renderDataTable();
                                if (previewRowIndex !== null) {
                                    renderCanvasLayers();
                                }
                            }
                        });
                        tdRole.appendChild(roleSelect);
                    } else {
                        const roleInp = document.createElement('input');
                        roleInp.type = 'text';
                        roleInp.value = row.role || '';
                        roleInp.placeholder = 'Belum ada Role Event';
                        roleInp.className = 'w-full min-w-[120px] border-0 rounded-none bg-transparent px-2.5 py-2 text-xs focus:ring-2 focus:ring-inset focus:ring-emerald-600';
                        roleInp.addEventListener('input', () => {
                            row.role = roleInp.value;
                            persistRowsLocally();
                        });
                        tdRole.appendChild(roleInp);
                    }
                    tr.appendChild(tdRole);

                    // Aksi per baris
                    const tdAct = document.createElement('td');
                    tdAct.className = 'border border-slate-300 px-2.5 py-1.5 text-right whitespace-nowrap space-x-2 bg-slate-50/40';

                    const btnCanvas = document.createElement('button');
                    btnCanvas.type = 'button';
                    btnCanvas.textContent = previewRowIndex === rIdx ? 'Aktif' : 'Pratinjau';
                    btnCanvas.className = 'text-xs font-semibold text-sky-700 hover:underline';
                    btnCanvas.addEventListener('click', () => {
                        previewRowIndex = (previewRowIndex === rIdx) ? null : rIdx;
                        renderCanvasLayers();
                        renderDataTable();
                        stage.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    });

                    const btnPdf = document.createElement('button');
                    btnPdf.type = 'button';
                    btnPdf.textContent = 'PDF';
                    btnPdf.className = 'text-xs font-semibold text-slate-700 hover:underline';
                    btnPdf.addEventListener('click', () => {
                        document.getElementById('pv_text_layers_json').value = JSON.stringify(layers);
                        document.getElementById('pv_row_values_json').value = JSON.stringify(row.values);
                        document.getElementById('preview-pdf-form').submit();
                    });

                    const btnDel = document.createElement('button');
                    btnDel.type = 'button';
                    btnDel.textContent = 'Hapus';
                    btnDel.className = 'text-xs font-semibold text-rose-600 hover:underline';
                    btnDel.addEventListener('click', () => {
                        rows.splice(rIdx, 1);
                        selectedRowIndices.clear();
                        if (previewRowIndex === rIdx) previewRowIndex = null;
                        else if (previewRowIndex !== null && previewRowIndex > rIdx) previewRowIndex--;
                        persistRowsLocally();
                        renderCanvasLayers();
                        renderDataTable();
                    });

                    tdAct.appendChild(btnCanvas);
                    tdAct.appendChild(btnPdf);
                    tdAct.appendChild(btnDel);
                    tr.appendChild(tdAct);

                    tableBody.appendChild(tr);
                });
            }

            // Smart Paste: HANYA mengganti data pada tab Role yang sedang aktif (data role lain aman 100%)
            function parsePastedText(replaceMode) {
                const raw = pasteBox.value;
                if (!raw.trim()) return;

                const lines = raw.split(/\r\n|\r|\n/).filter((line) => line.trim() !== '');
                const splitRows = lines.map((line) => {
                    const delimiter = line.includes('\t') ? '\t' : (line.includes(';') ? ';' : '\t');
                    return line.split(delimiter).map((c) => c.trim());
                });

                const maxCols = Math.max(...splitRows.map((p) => p.length));
                const numIdx = findLayerIndexByType('number');
                const nameIdx = findLayerIndexByType('name');
                const roleLayerIdx = findLayerIndexByType('role');
                const defaultRole = getDefaultPasteRole();

                let shouldAutoGenerateNumber = false;

                const parsed = splitRows.map((parts) => {
                    const values = layers.map(() => '');
                    let role = defaultRole;

                    if (maxCols === 1) {
                        const targetNameIdx = nameIdx !== -1 ? nameIdx : (numIdx === 0 && layers.length > 1 ? 1 : 0);
                        values[targetNameIdx] = parts[0] ?? '';
                        if (roleLayerIdx !== -1 && roleLayerIdx !== targetNameIdx) {
                            values[roleLayerIdx] = role;
                        }
                        shouldAutoGenerateNumber = true;
                    } else {
                        for (let i = 0; i < layers.length; i++) {
                            values[i] = parts[i] ?? '';
                        }
                        const rawRole = parts[layers.length] ?? defaultRole;
                        const matchedRole = findEventRole(rawRole);
                        role = matchedRole ? matchedRole.name : (rawRole || defaultRole);

                        if (roleLayerIdx !== -1 && !values[roleLayerIdx]) {
                            values[roleLayerIdx] = role;
                        }
                        if (numIdx !== -1 && !values[numIdx]) {
                            shouldAutoGenerateNumber = true;
                        }
                    }

                    return { values, role };
                });

                if (replaceMode) {
                    if (activeRoleTab === ALL_ROLES_TAB) {
                        rows = parsed;
                    } else {
                        // Pertahankan semua baris milik role lain, hanya ganti baris milik tab Role aktif!
                        const otherRolesRows = rows.filter(
                            (r) => String(r.role || '').toLowerCase() !== String(activeRoleTab).toLowerCase()
                        );
                        rows = otherRolesRows.concat(parsed);
                    }
                    previewRowIndex = null;
                    selectedRowIndices.clear();
                } else {
                    rows = rows.concat(parsed);
                }

                if (shouldAutoGenerateNumber && numIdx !== -1) {
                    generateAllRowNumbers();
                } else {
                    persistRowsLocally();
                    renderCanvasLayers();
                    renderDataTable();
                }
            }

            document.getElementById('btn-parse-replace').addEventListener('click', () => parsePastedText(true));
            document.getElementById('btn-parse-append').addEventListener('click', () => parsePastedText(false));

            pasteBox.addEventListener('paste', () => {
                setTimeout(() => parsePastedText(true), 20);
            });

            if (pasteDefaultRole) {
                pasteDefaultRole.addEventListener('change', () => {
                    if (activeRoleTab !== ALL_ROLES_TAB) {
                        activeRoleTab = pasteDefaultRole.value;
                        selectedRowIndices.clear();
                        lastCheckedVisiblePos = null;
                        renderDataTable();
                    }
                });
            }

            document.getElementById('btn-add-row').addEventListener('click', () => addEmptyRows(1));
            document.getElementById('btn-add-10-rows').addEventListener('click', () => addEmptyRows(10));
            document.getElementById('btn-add-row-bottom').addEventListener('click', () => addEmptyRows(1));

            document.getElementById('btn-clear-rows').addEventListener('click', () => {
                const visibleEntries = getVisibleRowEntries();
                if (visibleEntries.length === 0) return;

                const confirmMsg = activeRoleTab === ALL_ROLES_TAB
                    ? 'Kosongkan SELURUH baris dari semua role?'
                    : `Kosongkan semua baris pada tab "${activeRoleTab}"? (Data role lain tetap aman)`;

                if (!confirm(confirmMsg)) return;

                if (activeRoleTab === ALL_ROLES_TAB) {
                    rows = [];
                } else {
                    rows = rows.filter(
                        (r) => String(r.role || '').toLowerCase() !== String(activeRoleTab).toLowerCase()
                    );
                }

                selectedRowIndices.clear();
                lastCheckedVisiblePos = null;
                previewRowIndex = null;
                persistRowsLocally();
                renderCanvasLayers();
                renderDataTable();
            });

            if (btnDownloadZipTab) {
                btnDownloadZipTab.addEventListener('click', () => {
                    const visibleRows = getVisibleRowEntries().map((e) => e.row);
                    if (visibleRows.length === 0) {
                        alert(`Belum ada baris data pada tab "${activeRoleTab}".`);
                        return;
                    }
                    document.getElementById('zip_text_layers_json').value = JSON.stringify(layers);
                    document.getElementById('zip_rows_json').value = JSON.stringify(visibleRows);
                    document.getElementById('batch-zip-form').submit();
                });
            }

            // Publikasikan data spreadsheet ke database peserta (event_participants) agar tampil di form klaim publik
            const btnSyncParticipants = document.getElementById('btn-sync-participants');
            if (btnSyncParticipants) {
                btnSyncParticipants.addEventListener('click', async () => {
                    if (rows.length === 0) {
                        showSaveModal(false, 'Data Kosong', 'Tambahkan minimal satu baris data peserta di spreadsheet terlebih dahulu.');
                        return;
                    }

                    const origText = btnSyncParticipants.textContent;
                    btnSyncParticipants.disabled = true;
                    btnSyncParticipants.textContent = 'Mempublikasikan...';

                    try {
                        const fd = new FormData();
                        fd.append('_token', CSRF_TOKEN);
                        fd.append('text_layers_json', JSON.stringify(layers));
                        fd.append('rows_json', JSON.stringify(rows));

                        const res = await fetch(SYNC_PARTICIPANTS_URL, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: fd,
                        });

                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data.ok) {
                            showSaveModal(false, 'Gagal Mempublikasikan', data.message || 'Terjadi kesalahan saat menyimpan daftar peserta.');
                            return;
                        }

                        showSaveModal(
                            true,
                            'Berhasil Dipublikasikan!',
                            data.message,
                            data.public_url
                        );
                        saveModalBtn.textContent = 'Buka Link Klaim Publik';
                    } catch (err) {
                        showSaveModal(false, 'Gagal Mempublikasikan', 'Gangguan koneksi ke server. Silakan coba lagi.');
                    } finally {
                        btnSyncParticipants.disabled = false;
                        btnSyncParticipants.textContent = origText;
                    }
                });
            }

            document.getElementById('btn-download-zip').addEventListener('click', () => {
                if (rows.length === 0) {
                    alert('Tambahkan minimal satu baris data peserta di tabel terlebih dahulu.');
                    return;
                }
                document.getElementById('zip_text_layers_json').value = JSON.stringify(layers);
                document.getElementById('zip_rows_json').value = JSON.stringify(rows);
                document.getElementById('batch-zip-form').submit();
            });

            // Submit tombol "Simpan Template" dengan pop-up berhasil/gagal lalu kembali ke halaman daftar template
            const editorForm = document.getElementById('template-editor-form');
            const saveBtn = document.getElementById('btn-save-template');
            const saveModal = document.getElementById('save-modal');
            const saveModalIcon = document.getElementById('save-modal-icon');
            const saveModalTitle = document.getElementById('save-modal-title');
            const saveModalMessage = document.getElementById('save-modal-message');
            const saveModalBtn = document.getElementById('save-modal-btn');
            const TEMPLATES_INDEX_URL = @json(route('admin.templates.index'));

            let saveModalAction = () => saveModal.classList.add('hidden');

            saveModalBtn.addEventListener('click', () => {
                saveModalAction();
            });

            function showSaveModal(isSuccess, title, message, redirectUrl = null) {
                saveModalTitle.textContent = title;
                saveModalMessage.textContent = message;

                if (isSuccess) {
                    saveModalIcon.className = 'mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600';
                    saveModalIcon.innerHTML = '<svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>';
                    saveModalBtn.textContent = 'OK — Kembali ke Daftar Template';
                    saveModalBtn.className = 'w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 transition';
                    saveModalAction = () => {
                        window.location.href = redirectUrl || TEMPLATES_INDEX_URL;
                    };
                } else {
                    saveModalIcon.className = 'mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-600';
                    saveModalIcon.innerHTML = '<svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';
                    saveModalBtn.textContent = 'Tutup & Perbaiki';
                    saveModalBtn.className = 'w-full rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 transition';
                    saveModalAction = () => {
                        saveModal.classList.add('hidden');
                    };
                }

                saveModal.classList.remove('hidden');
            }

            editorForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                syncHiddenJson();
                numberFormatHidden.value = (numberFormatInput.value || '').trim() || '{SEQ3}/{PREFIX}/{EVENT}/{YEAR}';

                if (autoSaveTimer) {
                    clearTimeout(autoSaveTimer);
                    autoSaveTimer = null;
                }

                const originalText = saveBtn.textContent;
                saveBtn.disabled = true;
                saveBtn.textContent = 'Menyimpan Template...';

                try {
                    const formData = new FormData(editorForm);
                    const res = await fetch(editorForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    });

                    const payload = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        const firstError = payload.errors
                            ? Object.values(payload.errors).flat()[0]
                            : (payload.message || 'Gagal menyimpan template. Periksa kembali isian Anda.');
                        showSaveModal(false, 'Gagal Menyimpan Template', firstError);
                        return;
                    }

                    setAutosaveBadge('saved', `✓ Tersimpan (${payload.saved_at || 'baru saja'})`);
                    showSaveModal(
                        true,
                        'Template Berhasil Disimpan',
                        payload.message || 'Semua pengaturan posisi, font, dan format penomoran telah tersimpan.',
                        payload.redirect_url || TEMPLATES_INDEX_URL
                    );
                } catch (err) {
                    showSaveModal(false, 'Gagal Menyimpan Template', 'Terjadi gangguan koneksi ke server. Silakan coba lagi.');
                } finally {
                    saveBtn.disabled = false;
                    saveBtn.textContent = originalText;
                }
            });

            function renderAll() {
                renderLayerList();
                syncInspector();
                renderCanvasLayers();
                renderDataTable();
                updateNumberFormatPreview();
            }

            if (typeof ResizeObserver !== 'undefined') {
                const ro = new ResizeObserver(() => renderCanvasLayers());
                ro.observe(img);
            }
            window.addEventListener('resize', renderCanvasLayers);
            img.addEventListener('load', renderCanvasLayers);

            renderAll();
        })();
    </script>
</x-app-layout>
