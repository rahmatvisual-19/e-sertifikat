<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-slate-900 leading-tight">
                    Manajemen Role Event (Per Tujuan Sertifikat)
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Setiap sertifikat/event memiliki daftar role, kode prefix, counter nomor, dan link klaim publiknya sendiri.
                </p>
            </div>
            <a
                href="{{ route('admin.roles.create', $selectedTemplate ? ['template' => $selectedTemplate->id] : []) }}"
                class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition"
            >
                + Tambah Role {{ $selectedTemplate ? 'untuk ' . \Illuminate\Support\Str::limit($selectedTemplate->title, 25) : '' }}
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
            @if (session('error'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Tab Filter per Tujuan Sertifikat / Template --}}
            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-3">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Pilih Tujuan Sertifikat / Event
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('admin.roles.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ !$selectedTemplateParam ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}"
                    >
                        <span>Semua Sertifikat</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-mono {{ !$selectedTemplateParam ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $totalRolesCount }}</span>
                    </a>

                    @foreach ($templates as $tpl)
                        @php
                            $isActiveTab = $selectedTemplate && $selectedTemplate->id === $tpl->id;
                        @endphp
                        <a
                            href="{{ route('admin.roles.index', ['template' => $tpl->id]) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $isActiveTab ? 'border-indigo-700 bg-indigo-700 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}"
                        >
                            <span>{{ $tpl->title }}</span>
                            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-mono {{ $isActiveTab ? 'bg-white/20 text-white' : 'bg-indigo-50 text-indigo-700' }}">{{ $tpl->event_roles_count }}</span>
                        </a>
                    @endforeach

                    @if ($unassignedCount > 0)
                        <a
                            href="{{ route('admin.roles.index', ['template' => 'none']) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $selectedTemplateParam === 'none' ? 'border-amber-600 bg-amber-600 text-white' : 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' }}"
                        >
                            <span>Tanpa Template</span>
                            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-mono {{ $selectedTemplateParam === 'none' ? 'bg-white/20 text-white' : 'bg-amber-200/70 text-amber-900' }}">{{ $unassignedCount }}</span>
                        </a>
                    @endif
                </div>

                {{-- Link Klaim Publik Khusus Sertifikat Terpilih --}}
                @if ($selectedTemplate && $selectedTemplate->slug)
                    @php
                        $publicUrl = route('claim.template', $selectedTemplate->slug);
                    @endphp
                    <div
                        x-data="{ copied: false }"
                        class="mt-2 rounded-lg border border-indigo-200 bg-indigo-50/60 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-indigo-800">
                                Link Klaim Publik Khusus "{{ $selectedTemplate->title }}"
                            </div>
                            <div class="mt-0.5 font-mono text-xs text-slate-700 truncate">
                                {{ $publicUrl }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="navigator.clipboard.writeText(@js($publicUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                class="rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-800 transition"
                            >
                                <span x-text="copied ? '✓ Tersalin!' : 'Salin Link'">Salin Link</span>
                            </button>
                            <a
                                href="{{ $publicUrl }}"
                                target="_blank"
                                class="rounded-lg border border-indigo-300 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-800 hover:bg-indigo-50 transition"
                            >
                                Buka &nearr;
                            </a>
                        </div>
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                @if ($roles->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-500">
                        Belum ada role untuk tujuan sertifikat ini.
                        <a
                            href="{{ route('admin.roles.create', $selectedTemplate ? ['template' => $selectedTemplate->id] : []) }}"
                            class="font-semibold text-slate-900 underline ml-1"
                        >
                            + Tambah Role Sekarang
                        </a>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Role</th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Prefix</th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Tujuan Sertifikat / Template</th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Peserta Terdaftar</th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Sertifikat</th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Counter</th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($roles as $role)
                                    @php
                                        $deleteMessage = $role->event_participants_count > 0
                                            ? "Hapus role {$role->name}? Sebanyak {$role->event_participants_count} peserta terdaftar pada role ini juga akan ikut terhapus."
                                            : "Hapus role {$role->name}?";
                                    @endphp
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-5 py-3.5 font-medium text-slate-900">
                                            <div>{{ $role->name }}</div>
                                            @if (filled($role->email_message) || filled($role->email_subject))
                                                <span class="mt-0.5 inline-flex items-center rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-medium text-emerald-700">
                                                    Pesan email kustom
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 font-mono text-xs text-slate-700">{{ $role->code_prefix }}</td>
                                        <td class="px-5 py-3.5 text-slate-700">
                                            @if ($role->certificateTemplate)
                                                <a href="{{ route('admin.roles.index', ['template' => $role->certificateTemplate->id]) }}" class="hover:underline font-medium text-indigo-800">
                                                    {{ $role->certificateTemplate->title }}
                                                </a>
                                            @else
                                                <span class="text-xs italic text-amber-600">Belum dipilih (tersembunyi di publik)</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <a href="{{ route('admin.participants.index', ['role' => $role->id]) }}" class="font-semibold text-slate-900 hover:underline">
                                                {{ number_format($role->event_participants_count) }}
                                            </a>
                                            @if ($role->is_active && $role->event_participants_count === 0)
                                                <div class="mt-0.5 text-[11px] text-amber-700">
                                                    Role ini tidak tampil di form publik
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 font-semibold text-slate-900">{{ number_format($role->certificates_count) }}</td>
                                        <td class="px-5 py-3.5 font-mono text-xs text-slate-500">{{ $role->last_sequence }}</td>
                                        <td class="px-5 py-3.5">
                                            @if ($role->is_active)
                                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800">Aktif</span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                            <a href="{{ route('admin.roles.edit', $role) }}" class="text-xs font-semibold text-slate-700 hover:text-slate-900 underline">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="inline" onsubmit="return confirm({{ json_encode($deleteMessage) }})">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800 underline">
                                                    Hapus
                                                </button>
                                            </form>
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
</x-app-layout>
