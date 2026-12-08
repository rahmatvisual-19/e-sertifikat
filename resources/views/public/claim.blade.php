<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Klaim E-Sertifikat — {{ config('app.name', 'Sistem E-Sertifikat') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col justify-between">
    <header class="w-full border-b border-slate-200 bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ !empty($activeTemplate) ? route('claim.template', $activeTemplate->slug) : route('claim.form') }}" class="flex items-center gap-2.5 font-semibold text-slate-900">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-slate-900 text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z" />
                    </svg>
                </span>
                <span class="tracking-tight">{{ config('app.name', 'Sistem E-Sertifikat') }}</span>
            </a>

            @auth
                <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                    Panel Admin &rarr;
                </a>
            @else
                <a href="{{ route('login') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">
                    Login Admin
                </a>
            @endauth
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-10 sm:py-16">
        <div class="w-full max-w-md">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-8">
                <div class="mb-6">
                    @if (! empty($activeTemplate))
                        <span class="inline-flex items-center rounded-full bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 text-xs font-semibold text-indigo-800 mb-2">
                            {{ $activeTemplate->title }}
                        </span>
                    @endif
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        Klaim E-Sertifikat Event
                    </h1>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                        Pilih peran Anda, pilih nama Anda dari daftar resmi panitia, lalu masukkan email untuk langsung mengunduh sertifikat PDF.
                    </p>
                </div>

                @if ($roles->isEmpty())
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                        <p class="font-semibold">Belum ada sertifikat yang tersedia</p>
                        <p class="mt-1 text-amber-700">
                            Saat ini belum ada role event aktif yang memiliki template dan daftar peserta. Silakan coba lagi nanti.
                        </p>
                    </div>
                @endif

                @if ($errors->has('website'))
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                        {{ $errors->first('website') }}
                    </div>
                @endif

                <form
                    method="POST"
                    action="{{ route('claim.store') }}"
                    x-data="certificateClaimForm({
                        endpoint: @js(route('claim.participants')),
                        initialRoleId: @js((string) old('event_role_id', '')),
                        initialParticipantId: @js((string) old('event_participant_id', '')),
                        hasRoles: {{ $roles->isNotEmpty() ? 'true' : 'false' }}
                    })"
                    @submit="handleSubmit($event)"
                    class="space-y-5 mt-5"
                >
                    @csrf
                    <input type="hidden" name="return_slug" value="{{ $activeTemplate->slug ?? old('return_slug', '') }}">

                    {{-- Honeypot anti-bot (tersembunyi dari pengguna) --}}
                    <div class="hidden" aria-hidden="true">
                        <label for="website">Website</label>
                        <input id="website" name="website" type="text" value="" tabindex="-1" autocomplete="off">
                    </div>

                    {{-- Input 1: Role --}}
                    <div>
                        <label for="event_role_id" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Peran / Role Event <span class="text-rose-600">*</span>
                        </label>
                        <select
                            id="event_role_id"
                            name="event_role_id"
                            x-model="roleId"
                            @change="onRoleChange()"
                            required
                            @disabled($roles->isEmpty())
                            class="w-full rounded-xl border-slate-300 text-slate-900 shadow-sm focus:border-slate-900 focus:ring-slate-900 disabled:bg-slate-100 disabled:text-slate-400"
                        >
                            <option value="">-- Pilih Peran Anda --</option>
                            @php
                                $distinctTemplates = $roles->pluck('certificate_template_id')->unique()->filter();
                            @endphp
                            @if (empty($activeTemplate) && $distinctTemplates->count() > 1)
                                @foreach ($roles->groupBy(fn ($r) => $r->certificateTemplate?->title ?? 'Lainnya') as $groupTitle => $groupRoles)
                                    <optgroup label="{{ $groupTitle }}">
                                        @foreach ($groupRoles as $role)
                                            <option value="{{ $role->id }}" @selected((string) old('event_role_id') === (string) $role->id)>
                                                {{ $role->name }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            @else
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" @selected((string) old('event_role_id') === (string) $role->id)>
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        @error('event_role_id')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Input 2: Nama Peserta (Searchable Combobox Dependen) --}}
                    <div class="relative" @click.outside="open = false">
                        <label for="participant_search" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Nama Lengkap <span class="text-rose-600">*</span>
                        </label>

                        <input type="hidden" name="event_participant_id" :value="participantId">

                        <div class="relative">
                            <input
                                id="participant_search"
                                type="text"
                                x-model="search"
                                :disabled="!roleId || !hasRoles || loading"
                                :placeholder="!roleId ? 'Pilih role terlebih dahulu' : (loading ? 'Memuat daftar nama...' : 'Ketik untuk mencari nama Anda...')"
                                @focus="if (roleId && !loading) open = true"
                                @input="onSearchInput()"
                                @keydown.arrow-down.prevent="moveHighlight(1)"
                                @keydown.arrow-up.prevent="moveHighlight(-1)"
                                @keydown.enter.prevent="selectHighlighted()"
                                @keydown.escape="open = false"
                                autocomplete="off"
                                role="combobox"
                                :aria-expanded="open"
                                aria-autocomplete="list"
                                class="w-full rounded-xl border-slate-300 pr-10 text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-slate-900 focus:ring-slate-900 disabled:bg-slate-100 disabled:text-slate-400"
                            >

                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400">
                                <svg x-show="loading" x-cloak class="animate-spin h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <svg x-show="!loading" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </div>
                        </div>

                        {{-- Pesan error fetch + tombol coba lagi --}}
                        <div x-show="fetchError" x-cloak class="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 flex items-center justify-between gap-2">
                            <span x-text="fetchError"></span>
                            <button type="button" @click="fetchParticipants(roleId)" class="font-semibold underline hover:text-rose-900 shrink-0">
                                Coba Lagi
                            </button>
                        </div>

                        {{-- Dropdown hasil pencarian --}}
                        <div
                            x-show="open && roleId && !loading && !fetchError"
                            x-cloak
                            class="absolute z-30 mt-1.5 w-full max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg py-1"
                            role="listbox"
                        >
                            <template x-if="participants.length === 0">
                                <div class="px-3.5 py-3 text-xs text-slate-500 text-center">
                                    Belum ada nama terdaftar untuk role ini.
                                </div>
                            </template>

                            <template x-if="participants.length > 0 && filteredParticipants().length === 0">
                                <div class="px-3.5 py-3 text-xs text-slate-500 text-center">
                                    Nama tidak ditemukan. Periksa ejaan atau hubungi panitia.
                                </div>
                            </template>

                            <template x-for="(item, index) in filteredParticipants()" :key="item.id">
                                <button
                                    type="button"
                                    role="option"
                                    :aria-selected="String(participantId) === String(item.id)"
                                    @click="selectParticipant(item)"
                                    @mouseenter="highlightedIndex = index"
                                    :class="{
                                        'bg-slate-100': highlightedIndex === index,
                                        'bg-slate-900/5 font-semibold': String(participantId) === String(item.id)
                                    }"
                                    class="w-full text-left px-3.5 py-2.5 text-sm text-slate-900 cursor-pointer flex items-center justify-between gap-2 hover:bg-slate-100 transition"
                                >
                                    <span class="truncate" x-text="item.name"></span>
                                    <span
                                        x-show="item.claimed"
                                        class="shrink-0 inline-flex items-center rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-medium text-emerald-700"
                                    >
                                        ✓ Sudah diklaim · Unduh ulang
                                    </span>
                                </button>
                            </template>
                        </div>

                        <p x-show="selectionError" x-cloak class="mt-1.5 text-xs text-rose-600" x-text="selectionError"></p>
                        @error('event_participant_id')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Input 3: Email --}}
                    <div>
                        <label for="participant_email" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Alamat Email <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="participant_email"
                            name="participant_email"
                            type="email"
                            value="{{ old('participant_email') }}"
                            required
                            maxlength="150"
                            placeholder="nama@email.com"
                            @disabled($roles->isEmpty())
                            class="w-full rounded-xl border-slate-300 text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-slate-900 focus:ring-slate-900 disabled:bg-slate-100 disabled:text-slate-400"
                        >
                        <p class="mt-1 text-xs text-slate-500">Digunakan sebagai data catatan panitia (sertifikat langsung diunduh dalam format PDF).</p>
                        @error('participant_email')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        :disabled="submitting || !hasRoles"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition"
                    >
                        <svg x-show="submitting" x-cloak class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyiapkan Sertifikat PDF...' : 'Klaim & Unduh Sertifikat (PDF)'">
                            Klaim &amp; Unduh Sertifikat (PDF)
                        </span>
                    </button>
                </form>
            </div>

            <p class="mt-6 text-center text-xs text-slate-500">
                Nama tidak ditemukan di daftar? Silakan hubungi panitia pelaksana event.
            </p>
        </div>
    </main>

    <footer class="py-5 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} {{ config('app.name', 'Sistem E-Sertifikat') }}
    </footer>

    <script>
        function certificateClaimForm(config) {
            return {
                endpoint: config.endpoint,
                hasRoles: config.hasRoles,
                roleId: config.initialRoleId || '',
                participantId: config.initialParticipantId || '',
                search: '',
                participants: [],
                open: false,
                loading: false,
                fetchError: '',
                selectionError: '',
                highlightedIndex: 0,
                submitting: false,

                init() {
                    if (this.roleId) {
                        this.fetchParticipants(this.roleId, this.participantId);
                    }
                },

                normalizeText(text) {
                    return String(text || '')
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '')
                        .toLowerCase()
                        .trim();
                },

                filteredParticipants() {
                    const q = this.normalizeText(this.search);
                    if (!q) return this.participants;
                    return this.participants.filter((item) => this.normalizeText(item.name).includes(q));
                },

                async onRoleChange() {
                    this.participantId = '';
                    this.search = '';
                    this.participants = [];
                    this.open = false;
                    this.fetchError = '';
                    this.selectionError = '';
                    this.highlightedIndex = 0;

                    if (this.roleId) {
                        await this.fetchParticipants(this.roleId);
                    }
                },

                async fetchParticipants(roleId, preserveParticipantId = '') {
                    if (!roleId) return;
                    this.loading = true;
                    this.fetchError = '';

                    try {
                        const url = `${this.endpoint}?role=${encodeURIComponent(roleId)}`;
                        const res = await fetch(url, {
                            headers: { 'Accept': 'application/json' },
                        });

                        if (!res.ok) {
                            throw new Error('Gagal memuat daftar peserta.');
                        }

                        const data = await res.json();
                        this.participants = Array.isArray(data) ? data : [];

                        if (preserveParticipantId) {
                            const found = this.participants.find((p) => String(p.id) === String(preserveParticipantId));
                            if (found) {
                                this.participantId = String(found.id);
                                this.search = found.name;
                            }
                        }
                    } catch (err) {
                        this.fetchError = 'Gagal memuat daftar nama. Periksa koneksi Anda lalu coba lagi.';
                    } finally {
                        this.loading = false;
                    }
                },

                onSearchInput() {
                    this.open = true;
                    this.highlightedIndex = 0;
                    this.selectionError = '';

                    const selected = this.participants.find((p) => String(p.id) === String(this.participantId));
                    if (!selected || selected.name !== this.search) {
                        this.participantId = '';
                    }
                },

                selectParticipant(item) {
                    this.participantId = String(item.id);
                    this.search = item.name;
                    this.open = false;
                    this.selectionError = '';
                },

                moveHighlight(step) {
                    const list = this.filteredParticipants();
                    if (!list.length) return;
                    this.open = true;
                    this.highlightedIndex = (this.highlightedIndex + step + list.length) % list.length;
                },

                selectHighlighted() {
                    const list = this.filteredParticipants();
                    if (this.open && list[this.highlightedIndex]) {
                        this.selectParticipant(list[this.highlightedIndex]);
                    }
                },

                handleSubmit(event) {
                    if (!this.participantId) {
                        event.preventDefault();
                        this.selectionError = 'Silakan pilih nama Anda dari daftar yang tersedia.';
                        this.open = Boolean(this.roleId);
                        return;
                    }
                    this.submitting = true;
                },
            };
        }
    </script>
</body>
</html>
