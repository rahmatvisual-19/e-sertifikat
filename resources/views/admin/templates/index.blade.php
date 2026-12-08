<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                Manajemen Template Sertifikat
            </h2>
            <a href="{{ route('admin.templates.create') }}" class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition">
                + Upload Template
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('warning'))
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    {{ session('warning') }}
                </div>
            @endif

            @if ($templates->isEmpty())
                <div class="bg-white rounded-xl border border-slate-200 p-10 text-center shadow-sm">
                    <p class="text-sm text-slate-600">Belum ada template sertifikat.</p>
                    <a href="{{ route('admin.templates.create') }}" class="mt-4 inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                        Upload Template Pertama
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($templates as $template)
                        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                            <div class="aspect-[1.414/1] bg-slate-100 overflow-hidden border-b border-slate-200">
                                <img
                                    src="{{ $template->image_url }}"
                                    alt="{{ $template->title }}"
                                    class="w-full h-full object-cover"
                                    loading="lazy"
                                >
                            </div>

                            <div class="p-4 flex-1 flex flex-col justify-between">
                                <div>
                                    <h3 class="font-semibold text-slate-900 line-clamp-2">{{ $template->title }}</h3>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Dipakai oleh <span class="font-semibold text-slate-800">{{ $template->event_roles_count }}</span> role event
                                    </p>
                                </div>

                                <div
                                    x-data="{ copied: false }"
                                    class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2"
                                >
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a
                                            href="{{ route('admin.templates.edit', $template) }}"
                                            class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 transition"
                                        >
                                            Edit Posisi
                                        </a>
                                        <a
                                            href="{{ route('admin.roles.index', ['template' => $template->id]) }}"
                                            class="inline-flex items-center rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-800 hover:bg-indigo-100 transition"
                                        >
                                            Role ({{ $template->event_roles_count }})
                                        </a>
                                        @if ($template->slug)
                                            @php
                                                $publicClaimUrl = route('claim.template', $template->slug);
                                            @endphp
                                            <a
                                                href="{{ $publicClaimUrl }}"
                                                target="_blank"
                                                class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 transition"
                                                title="Buka halaman klaim publik khusus sertifikat ini"
                                            >
                                                Link Publik &nearr;
                                            </a>
                                            <button
                                                type="button"
                                                @click="navigator.clipboard.writeText(@js($publicClaimUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50 transition"
                                                title="Salin link klaim publik"
                                            >
                                                <span x-text="copied ? '✓ Tersalin' : 'Salin'">Salin</span>
                                            </button>
                                        @endif
                                    </div>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.templates.destroy', $template) }}"
                                        onsubmit="return confirm('Hapus template ini? File gambar akan dihapus dan role yang memakai template ini akan menjadi belum memiliki template.')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800 underline">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
