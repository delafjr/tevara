{{-- == ( halaman tagihan & pembayaran - klien ) == --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Tagihan & Pembayaran Proyek - Pantau status penagihan termin proyek (SPK), riwayat pembayaran terverifikasi, dan unggah bukti transfer per termin.">
    <title>Tagihan & Pembayaran Proyek - Tevara</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F7FB] font-sans text-[#1E293B] antialiased min-h-screen overflow-x-hidden">

@php
    $routePrefix = request()->routeIs('jurusan.*') ? 'jurusan' : 'klien';
    $user = $user ?? session('user', []);
    $projectsBilling = is_array($projectsBilling ?? null) ? $projectsBilling : [];
    $billingTerms = collect($projectsBilling)->flatMap(fn ($project) => $project['termins'] ?? [])->values();

    // Pisahkan termin kontrak proyek (SPK) dengan tagihan perpanjangan maintenance
    $maintenanceTerms = $billingTerms->filter(fn ($term) => !empty($term['is_maintenance']))->values();
    $projectTerms = $billingTerms->filter(fn ($term) => empty($term['is_maintenance']))->values();

    $totalBilled = $billingTerms->sum(fn ($term) => (float) ($term['amount'] ?? 0));
    $totalVerified = $billingTerms->filter(fn ($term) => ($term['status'] ?? '') === 'verified')->sum(fn ($term) => (float) ($term['amount'] ?? 0));
    $totalVerifying = $billingTerms->filter(fn ($term) => ($term['status'] ?? '') === 'verifying')->sum(fn ($term) => (float) ($term['amount'] ?? 0));
    $totalOpen = $billingTerms->filter(fn ($term) => in_array(($term['status'] ?? ''), ['unpaid', 'rejected', 'pending'], true))->sum(fn ($term) => (float) ($term['amount'] ?? 0));
    $verifiedPercent = $totalBilled > 0 ? round($totalVerified / $totalBilled * 100, 1) : 0;
    $verifyingPercent = $totalBilled > 0 ? round($totalVerifying / $totalBilled * 100, 1) : 0;
    $openPercent = $totalBilled > 0 ? max(0, 100 - $verifiedPercent - $verifyingPercent) : 0;

    // Tagihan Maintenance urgent yang menunggu upload bukti
    $urgentMaintenance = $maintenanceTerms->first(fn ($term) => !empty($term['can_upload']));

    // Termin Proyek SPK urgent yang menunggu upload bukti
    $urgentProjectTerm = $projectTerms->first(fn ($term) => !empty($term['can_upload']));
    $urgentProjectProposalId = $urgentProjectTerm['proposal_id'] ?? null;
    $urgentProjectPaymentId = $urgentProjectTerm['id'] ?? null;
    $urgentProject = $urgentProjectProposalId ? collect($projectsBilling)->first(
        fn ($project) => (int) ($project['proposal_id'] ?? 0) === (int) $urgentProjectProposalId
    ) : null;

    $statusCounts = [
        'Menunggu Bayar'   => $billingTerms->whereIn('status', ['unpaid', 'rejected', 'pending'])->count(),
        'Dalam Verifikasi' => $billingTerms->where('status', 'verifying')->count(),
        'Lunas'            => $billingTerms->where('status', 'verified')->count(),
    ];
@endphp

<div class="flex min-h-screen"
     x-data="{
         searchQuery: '',
         activeStatusFilter: 'Semua',
         selectedProjectFilter: 'all',
         expanded: {},
         toggle(id) {
             this.expanded[id] = !this.expanded[id];
         },
         toastMessage: '',
         showToast: false,
         triggerToast(msg) {
             this.toastMessage = msg;
             this.showToast = true;
             setTimeout(() => { this.showToast = false; }, 3000);
         },
         copyText(text, label) {
             navigator.clipboard.writeText(text);
             this.triggerToast(label + ' berhasil disalin ke clipboard!');
         },

         matches(p) {
             if (this.selectedProjectFilter !== 'all' && p.id !== this.selectedProjectFilter) {
                 return false;
             }
             const q = this.searchQuery.toLowerCase().trim();
             const hasQuery = !q || p.id.toLowerCase().includes(q) ||
                              p.title.toLowerCase().includes(q) ||
                              p.spk.toLowerCase().includes(q) ||
                              p.termins.some(t => t.name.toLowerCase().includes(q) || t.nominal.toLowerCase().includes(q));

             if (!hasQuery) return false;

             if (this.activeStatusFilter === 'Semua') return true;
             if (this.activeStatusFilter === 'Menunggu Bayar') {
                 return p.termins.some(t => ['unpaid', 'rejected', 'pending'].includes(t.status));
             }
             if (this.activeStatusFilter === 'Dalam Verifikasi') {
                 return p.termins.some(t => t.status === 'verifying');
             }
             if (this.activeStatusFilter === 'Lunas') {
                 return p.termins.some(t => t.status === 'verified');
             }
             return true;
         },


     }">

    {{-- == ( sidebar komponen DRY ) == --}}
    <x-sidebar active="tagihan" />

    {{-- == ( konten utama ) == --}}
    <div class="flex-1 ml-64 flex flex-col min-h-screen min-w-0 max-w-[calc(100vw-16rem)] overflow-x-hidden">

        {{-- Toast Notification --}}
        <div x-show="showToast"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-2"
             style="display: none;"
             class="fixed bottom-6 right-6 z-50 bg-[#0B1E3F] text-white text-xs font-semibold px-4 py-3 rounded-xl shadow-xl flex items-center gap-2 border border-blue-900/60">
            <svg class="w-4 h-4 text-emerald-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            </svg>
            <span x-text="toastMessage"></span>
        </div>

        <main class="flex-1 px-8 py-7 space-y-6 min-w-0 w-full overflow-hidden">

            {{-- Flash Alert Messages --}}
            @if (session('success'))
                <div class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-emerald-800 shadow-xs">
                    <svg class="w-5 h-5 flex-shrink-0 text-emerald-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    <div>
                        <p class="text-xs font-bold text-emerald-900">Berhasil</p>
                        <p class="text-xs font-medium text-emerald-700 leading-relaxed">{{ session('success') }}</p>
                    </div>
                </div>
            @endif

            @if (session('error') || ($error ?? null))
                <div class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-red-700 shadow-xs">
                    <svg class="w-5 h-5 flex-shrink-0 text-red-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                    <div>
                        <p class="text-xs font-bold text-red-900">Perhatian</p>
                        <p class="text-xs font-medium text-red-700 leading-relaxed">{{ session('error') ?? $error }}</p>
                    </div>
                </div>
            @endif

            {{-- == ( hero card : judul halaman & informasi sinkronisasi ) == --}}
            <div class="relative overflow-hidden rounded-2xl bg-white border border-slate-100 shadow-sm px-8 py-6 flex items-center justify-between gap-6">
                {{-- gradient dekoratif --}}
                <div class="absolute inset-y-0 right-0 w-1/2 bg-gradient-to-r from-white via-[#EAF3FF] to-[#FFF6E0] opacity-60 pointer-events-none"></div>

                <div class="relative z-10">
                    <span class="inline-flex items-center gap-1.5 bg-[#EAF3FF] text-[#0B3B82] text-[10px] font-bold tracking-wide uppercase px-2.5 py-1 rounded-full mb-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0B3B82]"></span>
                        {{ $routePrefix === 'jurusan' ? 'Workspace Jurusan' : 'Workspace Klien' }}
                    </span>
                    <h1 class="text-2xl font-bold leading-snug text-[#1E293B]">
                        Tagihan & Pembayaran <span class="text-[#FFB800]">Proyek</span>
                    </h1>
                    <p class="text-sm text-slate-400 mt-1.5">Pantau status penagihan termin, riwayat pembayaran, dan unggah bukti transfer per termin</p>
                </div>
            </div>

            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4" aria-label="Ringkasan tagihan">
                <x-stat-card label="Total Tagihan" :value="'Rp ' . number_format($totalBilled, 0, ',', '.')" :sub="$billingTerms->count() . ' Termin tercatat'" color="#0B3B82" icon="folder" />
                <x-stat-card label="Terverifikasi" :value="'Rp ' . number_format($totalVerified, 0, ',', '.')" :sub="$verifiedPercent . '% dari total tagihan'" color="#16A34A" icon="check" />
                <x-stat-card label="Dalam Verifikasi" :value="'Rp ' . number_format($totalVerifying, 0, ',', '.')" :sub="$statusCounts['Dalam Verifikasi'] . ' Termin'" color="#F59E0B" icon="clock-file" />
                <x-stat-card label="Menunggu Pembayaran" :value="'Rp ' . number_format($totalOpen, 0, ',', '.')" :sub="$statusCounts['Menunggu Bayar'] . ' Termin'" color="#6366F1" icon="calendar" />
            </section>

            {{-- == ( BANNER 1: TAGIHAN PERPANJANGAN MAINTENANCE MENUNGGU PEMBAYARAN ) == --}}
            @if($urgentMaintenance)
            <div class="bg-gradient-to-r from-purple-50 via-indigo-50/60 to-white border-2 border-purple-200 rounded-2xl p-5 md:p-6 flex flex-col md:flex-row md:items-center justify-between gap-6 shadow-xs">

                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-purple-600 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.07a4.5 4.5 0 004.486-6.32l-3.27 3.27-2.652-2.652 3.27-3.27a4.5 4.5 0 00-6.32 4.486c.118.58.094 1.193-.07 1.743"/>
                        </svg>
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="bg-purple-100 text-purple-800 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wide">
                                PERPANJANGAN MAINTENANCE
                            </span>
                            <span class="bg-red-50 text-red-600 text-[10.5px] font-semibold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1 border border-red-100">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                Jatuh Tempo: {{ $urgentMaintenance['due_date'] ?? '24 Jam' }}
                            </span>
                        </div>

                        <h2 class="text-base font-bold text-slate-800 leading-snug">
                            Unggah Bukti Pembayaran {{ $urgentMaintenance['name'] }}
                        </h2>

                        <p class="text-xs text-slate-500 leading-relaxed max-w-2xl">
                            Proyek <strong class="text-slate-800">{{ $urgentMaintenance['project_title'] }}</strong> memiliki tagihan perpanjangan maintenance <strong class="text-purple-700 font-mono">{{ $urgentMaintenance['invoice_number'] }}</strong> sebesar <strong class="text-purple-700 font-mono">{{ $urgentMaintenance['nominal'] }}</strong> yang menunggu pembayaran.
                        </p>
                    </div>
                </div>

                <div class="flex-shrink-0 flex items-center gap-2 flex-wrap">
                    <a href="{{ route($routePrefix . '.tagihan.invoice', $urgentMaintenance['id']) }}"
                       class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold px-4 py-3 rounded-xl flex items-center gap-2 shadow-2xs transition">
                        <svg class="w-4 h-4 flex-shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                        </svg>
                        <span>Unduh Invoice</span>
                    </a>
                    <a href="{{ route($routePrefix . '.tagihan.unggah', ['proposal' => $urgentMaintenance['proposal_id'], 'payment' => $urgentMaintenance['id']]) }}"
                       class="bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold px-5 py-3 rounded-xl flex items-center gap-2 shadow-sm transition">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m6.75 12-3-3m0 0-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                        </svg>
                        <span>Unggah Bukti Transfer Maintenance</span>
                    </a>
                </div>

            </div>
            @endif

            {{-- == ( BANNER 2: TAGIHAN TERMIN PROYEK SPK MENUNGGU PEMBAYARAN ) == --}}
            @if($urgentProjectTerm && $urgentProject)
            <div class="bg-gradient-to-r from-[#EFF5FF] to-[#FAF5E8] border border-blue-100/90 rounded-2xl p-5 md:p-6 flex flex-col md:flex-row md:items-center justify-between gap-6 shadow-xs">

                <div class="flex items-start gap-4">
                    {{-- Bell / Alert Icon --}}
                    <div class="w-11 h-11 rounded-full bg-[#FFB800] text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                        </svg>
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="bg-amber-100 text-amber-900 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wide">
                                TERMIN PROYEK AKTIF
                            </span>
                            <span class="bg-red-50 text-red-600 text-[10.5px] font-semibold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                {{ $urgentProjectTerm['due_date'] ?? 'Jatuh tempo belum ditetapkan' }}
                            </span>
                        </div>

                        <h2 class="text-base font-bold text-slate-800 leading-snug">
                            Unggah Bukti Pembayaran {{ $urgentProjectTerm['name'] ?? 'Termin' }}
                        </h2>

                        <p class="text-xs text-slate-500 leading-relaxed max-w-2xl">
                            Proyek <strong class="text-slate-700">{{ $urgentProject['title'] }}</strong> memiliki tagihan {{ $urgentProjectTerm['invoice_number'] ?? '' }} sebesar {{ $urgentProjectTerm['nominal'] ?? '—' }} yang menunggu pembayaran.
                        </p>
                    </div>
                </div>

                <div class="flex-shrink-0">
                    <a href="{{ route($routePrefix . '.tagihan.unggah', ['proposal' => $urgentProjectProposalId, 'payment' => $urgentProjectPaymentId]) }}"
                       class="bg-[#0B3B82] hover:bg-[#082d64] text-white text-xs font-semibold px-5 py-3 rounded-xl flex items-center gap-2 shadow-sm transition">
                        {{-- Document Upload Icon --}}
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m6.75 12-3-3m0 0-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                        </svg>
                        <span>Unggah Bukti Pembayaran Termin</span>
                    </a>
                </div>

            </div>
            @endif

            {{-- == ( filter & search bar ) == --}}
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-3 flex flex-col md:flex-row md:items-center justify-between gap-3">

                {{-- Status Pills --}}
                <div class="flex items-center gap-1.5 flex-nowrap overflow-x-auto">
                    @php
                        $statusTabs = [
                            'Semua'            => 'Semua (' . $billingTerms->count() . ')',
                            'Menunggu Bayar'   => 'Menunggu Bayar (' . $statusCounts['Menunggu Bayar'] . ')',
                            'Dalam Verifikasi' => 'Dalam Verifikasi (' . $statusCounts['Dalam Verifikasi'] . ')',
                            'Lunas'            => 'Lunas (' . $statusCounts['Lunas'] . ')',
                        ];
                    @endphp

                    @foreach($statusTabs as $tabKey => $tabLabel)
                        <button type="button"
                                @click="activeStatusFilter = '{{ $tabKey }}'"
                                :class="activeStatusFilter === '{{ $tabKey }}'
                                    ? 'bg-[#0B3B82] text-white shadow-xs font-semibold'
                                    : 'bg-transparent text-slate-600 hover:bg-slate-100 font-medium'"
                                class="px-3.5 py-1.5 rounded-xl text-xs transition cursor-pointer shrink-0 whitespace-nowrap">
                            {{ $tabLabel }}
                        </button>
                    @endforeach
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    {{-- Search Box --}}
                    <div class="relative w-48 sm:w-56">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                            </svg>
                        </span>
                        <input type="text"
                               x-model="searchQuery"
                               placeholder="Cari termin..."
                               class="w-full bg-[#F8FAFC] border border-slate-200/80 rounded-xl pl-8 pr-3 py-1.5 text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:border-[#0B3B82] focus:bg-white transition">
                    </div>
                </div>

            </div>

            {{-- == ( daftar kartu proyek & termin tagihan ) == --}}
            <div class="space-y-4">

                @forelse($projectsBilling as $proj)
                @php
                    $openMaintenance = collect($proj['termins'])->first(fn($t) => !empty($t['is_maintenance']) && !empty($t['can_upload']));
                    $openProjectTerm = collect($proj['termins'])->first(fn($t) => empty($t['is_maintenance']) && !empty($t['can_upload']));
                @endphp
                <div x-show="matches(@js($proj))"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="bg-white rounded-2xl border border-slate-100 shadow-xs transition hover:shadow-md overflow-hidden">

                    {{-- == KEPALA KARTU PROYEK == --}}
                    <div class="p-6 flex flex-col md:flex-row md:items-center justify-between gap-5">

                        <div class="space-y-1.5 flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-bold text-[#0B3B82] bg-[#EAF3FF] px-2.5 py-0.5 rounded-md font-mono">
                                    {{ $proj['id'] }}
                                </span>
                                <span class="text-xs text-slate-500 font-medium">
                                    • {{ $proj['spk'] }}
                                </span>
                                <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/>
                                    </svg>
                                    {{ \App\Support\StatusLabel::label($proj['spk_status'] ?? null) }}
                                </span>
                                @if(!empty($proj['has_open_maintenance']))
                                    <span class="text-xs font-bold text-purple-700 bg-purple-50 border border-purple-200 px-2.5 py-0.5 rounded-full inline-flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-purple-600 animate-pulse"></span>
                                        Tagihan Maintenance Menunggu Bayar
                                    </span>
                                @endif
                                @if(!empty($proj['has_open_project']) && !empty($proj['open_badge']))
                                    <span class="text-xs font-bold text-amber-800 bg-amber-100 px-2.5 py-0.5 rounded-full inline-flex items-center gap-1">
                                        {{ $proj['open_badge'] }}
                                    </span>
                                @endif
                            </div>

                            <h3 class="text-base font-bold text-slate-800 leading-snug">
                                {{ $proj['title'] }}
                            </h3>

                            <p class="text-xs text-slate-400">
                                {{ $proj['period'] }}
                            </p>
                        </div>

                        {{-- Sisi Kanan: Nilai Kontrak, Persentase, & Tombol Toggle --}}
                        <div class="flex items-center justify-between md:justify-end gap-5 flex-shrink-0">

                            <div class="space-y-1 text-left md:text-right">
                                <div class="flex items-center gap-3">
                                    <span class="text-xs text-slate-500 font-medium">Nilai Kontrak: {{ $proj['total_value'] }}</span>
                                    <span class="text-xs font-bold {{ !empty($proj['has_open_project']) ? 'text-amber-700' : 'text-[#0B3B82]' }}">
                                        {{ $proj['paid_status'] }}
                                    </span>
                                </div>
                                <div class="w-32 md:w-36 h-2 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full {{ !empty($proj['has_open_project']) ? 'bg-[#FFB800]' : 'bg-[#0B3B82]' }} rounded-full"
                                         style="width: {{ $proj['paid_percent'] }}%"></div>
                                </div>
                            </div>

                            {{-- Tombol Aksi Cepat Bayar --}}
                            <div class="flex items-center gap-2">
                                @if($openMaintenance)
                                    <a href="{{ route($routePrefix . '.tagihan.unggah', ['proposal' => $proj['proposal_id'], 'payment' => $openMaintenance['id']]) }}"
                                       class="bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold px-4 py-2 rounded-xl inline-flex items-center gap-1.5 shadow-sm transition">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m6.75 12-3-3m0 0-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                                        </svg>
                                        <span>Bayar Maintenance</span>
                                    </a>
                                @elseif($openProjectTerm)
                                    <a href="{{ route($routePrefix . '.tagihan.unggah', ['proposal' => $proj['proposal_id'], 'payment' => $openProjectTerm['id']]) }}"
                                       class="bg-[#0B3B82] hover:bg-[#082d64] text-white text-xs font-semibold px-4 py-2 rounded-xl inline-flex items-center gap-1.5 shadow-sm transition">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m6.75 12-3-3m0 0-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                                        </svg>
                                        <span>Bayar {{ $openProjectTerm['name'] }}</span>
                                    </a>
                                @endif

                                {{-- Accordion Toggle Button --}}
                                <button type="button"
                                        @click="toggle('{{ $proj['id'] }}')"
                                        class="bg-[#EAF3FF] hover:bg-[#D9E9FF] text-[#0B3B82] text-xs font-semibold px-3.5 py-2 rounded-xl inline-flex items-center gap-1.5 transition cursor-pointer">
                                    <span x-text="expanded['{{ $proj['id'] }}'] ? 'Tutup' : 'Lihat Rincian Tagihan'"></span>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-200"
                                         :class="expanded['{{ $proj['id'] }}'] ? 'rotate-180' : ''"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                                    </svg>
                                </button>
                            </div>

                        </div>

                    </div>

                    {{-- Strip Notifikasi Maintenance di Dalam Kartu --}}
                    @if($openMaintenance)
                    <div class="mx-6 mb-4 p-3.5 rounded-xl bg-purple-50/80 border border-purple-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-purple-600 animate-pulse flex-shrink-0"></span>
                            <div class="text-xs">
                                <span class="font-bold text-purple-900">Tagihan Maintenance Menunggu Pembayaran:</span>
                                <span class="text-purple-700">{{ $openMaintenance['desc'] ?? 'Perpanjangan Maintenance' }} — <strong class="font-mono text-purple-900">{{ $openMaintenance['nominal'] }}</strong> ({{ $openMaintenance['invoice_number'] }})</span>
                                <span class="text-slate-400 ml-1">• Jatuh tempo: {{ $openMaintenance['due_date'] ?? '-' }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <a href="{{ route($routePrefix . '.tagihan.invoice', $openMaintenance['id']) }}" class="text-xs font-semibold text-purple-700 hover:underline">Unduh Invoice</a>
                            <a href="{{ route($routePrefix . '.tagihan.unggah', ['proposal' => $proj['proposal_id'], 'payment' => $openMaintenance['id']]) }}" class="bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold px-3 py-1.5 rounded-lg shadow-xs transition">Unggah Bukti</a>
                        </div>
                    </div>
                    @endif

                    {{-- == TABEL EXPANDED RINCIAN TERMIN PROYEK == --}}
                    <div x-show="expanded['{{ $proj['id'] }}']"
                         x-collapse
                         class="px-6 pb-6 pt-2 border-t border-slate-100/80 space-y-4">

                        <div class="flex items-center justify-between text-xs pt-2">
                            <h4 class="font-bold text-slate-700">
                                Rincian Dokumen & Riwayat Termin Proyek
                            </h4>
                            <span class="text-slate-400 font-medium">
                                Status pembayaran tersinkron dari database
                            </span>
                        </div>

                        {{-- Tabel Termin --}}
                        <div class="overflow-x-auto rounded-xl border border-slate-100 shadow-2xs">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="bg-[#F8FAFD] text-slate-500 uppercase tracking-wider text-[10.5px] border-b border-slate-100 font-bold">
                                        <th class="px-5 py-3.5">INVOICE & TERMIN</th>
                                        <th class="px-5 py-3.5">NOMINAL SPK</th>
                                        <th class="px-5 py-3.5">KANAL PEMBAYARAN</th>
                                        <th class="px-5 py-3.5">STATUS TRANSAKSI</th>
                                        <th class="px-5 py-3.5 text-right">AKSI DOKUMEN</th>
                                    </tr>
                                </thead>
                                @php
                                    $paymentChannels = [
                                        'bca' => ['group' => 'Transfer Bank', 'method' => 'BANK_TRANSFER', 'label' => 'Bank BCA', 'account' => '1234 5678 9012', 'holder' => 'TEFA Polines / TEVARA'],
                                        'mandiri' => ['group' => 'Transfer Bank', 'method' => 'BANK_TRANSFER', 'label' => 'Bank Mandiri', 'account' => '1350 0987 6543 2', 'holder' => 'TEFA Polines / TEVARA'],
                                        'bni' => ['group' => 'Transfer Bank', 'method' => 'BANK_TRANSFER', 'label' => 'Bank BNI', 'account' => '0889 1122 3344', 'holder' => 'TEFA Polines / TEVARA'],
                                        'bri' => ['group' => 'Transfer Bank', 'method' => 'BANK_TRANSFER', 'label' => 'Bank BRI', 'account' => '0022 0100 4455 501', 'holder' => 'TEFA Polines / TEVARA'],
                                        'gopay' => ['group' => 'E-Wallet', 'method' => 'OTHER', 'label' => 'GoPay', 'account' => '0811 2345 6789', 'holder' => 'TEVARA Polines'],
                                        'ovo' => ['group' => 'E-Wallet', 'method' => 'OTHER', 'label' => 'OVO', 'account' => '0811 2345 6789', 'holder' => 'TEVARA Polines'],
                                        'dana' => ['group' => 'E-Wallet', 'method' => 'OTHER', 'label' => 'DANA', 'account' => '0811 2345 6789', 'holder' => 'TEVARA Polines'],
                                        'shopeepay' => ['group' => 'E-Wallet', 'method' => 'OTHER', 'label' => 'ShopeePay', 'account' => '0811 2345 6789', 'holder' => 'TEVARA Polines'],
                                    ];
                                @endphp
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach($proj['termins'] as $termin)
                                    @php
                                        $uploadBaseUrl = route($routePrefix . '.tagihan.unggah', ['proposal' => $termin['proposal_id'] ?? ($proj['proposal_id'] ?? 0), 'payment' => $termin['id'] ?? 0]);
                                        $invoiceBaseUrl = route($routePrefix . '.tagihan.invoice', $termin['id']);
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 transition"
                                        x-data="{
                                            selectedChannel: '',
                                            copied: false,
                                            channels: {{ \Illuminate\Support\Js::from($paymentChannels) }},
                                            get current() { return this.channels[this.selectedChannel] || null; },
                                            get invoiceUrl() {
                                                if (!this.selectedChannel) return '{{ $invoiceBaseUrl }}';
                                                return '{{ $invoiceBaseUrl }}?channel=' + encodeURIComponent(this.selectedChannel);
                                            },
                                            get uploadUrl() {
                                                if (!this.current) return '{{ $uploadBaseUrl }}';
                                                return '{{ $uploadBaseUrl }}?method=' + encodeURIComponent(this.current.method) + '&channel=' + encodeURIComponent(this.selectedChannel);
                                            },
                                            copyAccount() {
                                                if (!this.current) return;
                                                navigator.clipboard?.writeText(this.current.account.replace(/\s+/g, ''));
                                                this.copied = true;
                                                setTimeout(() => this.copied = false, 1800);
                                            }
                                        }">

                                        {{-- 1. Termin & Uraian --}}
                                        <td class="px-5 py-4 max-w-sm">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-slate-800 text-[13px] leading-snug">
                                                    {{ $termin['name'] }}
                                                </span>
                                                @if(!empty($termin['is_maintenance']))
                                                    <span class="bg-purple-100 text-purple-700 text-[9.5px] font-bold px-2 py-0.5 rounded-full uppercase">
                                                        Maintenance
                                                    </span>
                                                @elseif(($termin['payment_type'] ?? '') === 'module')
                                                    <span class="bg-emerald-100 text-emerald-700 text-[9.5px] font-bold px-2 py-0.5 rounded-full uppercase">
                                                        Modul Baru
                                                    </span>
                                                @elseif(!empty($termin['is_urgent']))
                                                    <span class="bg-amber-100 text-amber-900 text-[9.5px] font-extrabold px-2 py-0.5 rounded-full uppercase tracking-wider">
                                                        URGENT
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-slate-400 mt-0.5 leading-relaxed">
                                                {{ $termin['desc'] ?? ($termin['name'] ?? '-') }}
                                            </p>
                                            <p class="mt-2 text-[11px] text-slate-500">
                                                Invoice: <span class="font-semibold text-slate-700">{{ $termin['invoice_number'] ?? 'Belum diterbitkan' }}</span>
                                                @if(empty($termin['is_maintenance']) && ($termin['payment_type'] ?? '') !== 'module')
                                                    <span class="mx-1">•</span> Termin {{ $termin['term_sequence'] ?? ($loop->iteration ?? 1) }}
                                                @endif
                                            </p>
                                            <p class="mt-1 text-[11px] text-slate-500">
                                                Jatuh tempo: <span class="font-medium text-slate-700">{{ $termin['due_date'] ?? 'Belum ditetapkan' }}</span>
                                            </p>
                                        </td>

                                        {{-- 2. Nominal SPK --}}
                                        <td class="px-5 py-4 whitespace-nowrap">
                                            <div class="font-bold text-slate-800 text-[13px]">
                                                {{ $termin['nominal'] ?? 'Rp 0' }}
                                            </div>
                                        </td>

                                        {{-- 3. Kanal Pembayaran --}}
                                        <td class="px-5 py-4 min-w-[230px]">
                                            @if(!empty($termin['can_upload']))
                                                <div class="space-y-2">
                                                    <select x-model="selectedChannel"
                                                            aria-label="Pilih kanal pembayaran"
                                                            class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-[#0B3B82] focus:bg-white focus:outline-none">
                                                        <option value="">-- Pilih Kanal Pembayaran --</option>
                                                        <optgroup label="Transfer Bank">
                                                            <option value="bca">Transfer Bank - BCA</option>
                                                            <option value="mandiri">Transfer Bank - Mandiri</option>
                                                            <option value="bni">Transfer Bank - BNI</option>
                                                            <option value="bri">Transfer Bank - BRI</option>
                                                        </optgroup>
                                                        <optgroup label="E-Wallet">
                                                            <option value="gopay">E-Wallet - GoPay</option>
                                                            <option value="ovo">E-Wallet - OVO</option>
                                                            <option value="dana">E-Wallet - DANA</option>
                                                            <option value="shopeepay">E-Wallet - ShopeePay</option>
                                                        </optgroup>
                                                    </select>

                                                    <template x-if="current">
                                                        <div class="rounded-lg border border-blue-100 bg-blue-50/60 px-2.5 py-2 text-[11px]">
                                                            <div class="flex items-center justify-between gap-2">
                                                                <span class="font-bold text-[#0B3B82]" x-text="current.label"></span>
                                                                <button type="button"
                                                                        @click="copyAccount()"
                                                                        class="text-[10px] font-semibold text-[#0B3B82] hover:underline cursor-pointer"
                                                                        x-text="copied ? 'Tersalin!' : 'Salin'"></button>
                                                            </div>
                                                            <p class="mt-0.5 font-mono font-bold text-slate-800 tracking-wide" x-text="current.account"></p>
                                                            <p class="text-[10px] text-slate-500" x-text="'a.n. ' + current.holder"></p>
                                                        </div>
                                                    </template>
                                                </div>
                                            @else
                                                <div class="inline-flex items-center gap-2 text-slate-600 font-medium">
                                                    @if(($termin['channel_icon'] ?? 'bank') === 'bank')
                                                        <svg class="w-4 h-4 text-[#0B3B82]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.5M4.5 21V10.5M3 21h18"/>
                                                        </svg>
                                                    @else
                                                        <svg class="w-4 h-4 text-[#0B3B82]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                            <rect width="20" height="14" x="2" y="5" rx="2"/>
                                                            <line x1="2" x2="22" y1="10" y2="10"/>
                                                        </svg>
                                                    @endif
                                                    <span>{{ $termin['channel'] ?? 'Transfer Bank' }}</span>
                                                </div>
                                            @endif
                                        </td>

                                        {{-- 4. Status Transaksi --}}
                                        <td class="px-5 py-4 whitespace-nowrap">
                                            @if($termin['status'] === 'verified')
                                                <span class="inline-flex items-center gap-1.5 text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full text-xs font-bold">
                                                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                                    </svg>
                                                    {{ $termin['status_label'] }}
                                                </span>
                                            @elseif($termin['status'] === 'unpaid')
                                                <div class="space-y-1">
                                                    <span class="inline-flex items-center gap-1.5 text-amber-900 bg-amber-100 px-3 py-1 rounded-full text-[11px] font-extrabold tracking-wide uppercase">
                                                        <svg class="w-3.5 h-3.5 text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                                        </svg>
                                                        {{ $termin['status_label'] }}
                                                    </span>
                                                    @if(!empty($termin['due_date']))
                                                            <p class="text-[10px] text-red-600 font-semibold pl-1">
                                                            {{ $termin['due_date'] }}
                                                        </p>
                                                    @endif
                                                </div>
                                            @elseif($termin['status'] === 'verifying')
                                                <span class="inline-flex items-center gap-1.5 text-blue-800 bg-blue-100 px-3 py-1 rounded-full text-[11px] font-bold">
                                                    <span class="w-2 h-2 rounded-full bg-blue-600 animate-ping"></span>
                                                    {{ $termin['status_label'] }}
                                                </span>
                                            @elseif($termin['status'] === 'rejected')
                                                <div class="space-y-1">
                                                    <span class="inline-flex items-center gap-1.5 text-red-800 bg-red-100 px-3 py-1 rounded-full text-[11px] font-bold">
                                                        <svg class="w-3.5 h-3.5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                                                        {{ $termin['status_label'] }}
                                                    </span>
                                                    @if(!empty($termin['verification_notes']))
                                                        <p class="text-[10px] text-red-600 font-semibold pl-1">
                                                            Catatan: {{ $termin['verification_notes'] }}
                                                        </p>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 text-slate-500 bg-slate-100 px-3 py-1 rounded-full text-xs font-semibold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                    {{ $termin['status_label'] }}
                                                </span>
                                            @endif
                                        </td>

                                        {{-- 5. Aksi Dokumen --}}
                                        <td class="px-5 py-4 whitespace-nowrap text-right">
                                            <div class="inline-flex items-center gap-2">
                                                <a :href="invoiceUrl"
                                                   href="{{ $invoiceBaseUrl }}"
                                                        class="bg-white border border-slate-200 hover:border-[#0B3B82] hover:text-[#0B3B82] text-slate-700 text-xs font-semibold px-3 py-1.5 rounded-lg inline-flex items-center gap-1.5 shadow-2xs transition cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                                                    </svg>
                                                    <span>Unduh Invoice</span>
                                                </a>
                                                @if($termin['can_upload'])
                                                <a :href="uploadUrl"
                                                   href="{{ $uploadBaseUrl }}"
                                                   class="bg-[#0B3B82] hover:bg-[#082d64] text-white text-xs font-semibold px-3.5 py-1.5 rounded-lg inline-flex items-center gap-1.5 shadow-xs transition">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/>
                                                    </svg>
                                                    <span>Unggah Bukti</span>
                                                </a>
                                                @endif
                                            </div>
                                        </td>

                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    </div>

                </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada tagihan proyek.</p>
                        <p class="mt-1 text-xs text-slate-500">Tagihan akan tampil setelah termin pembayaran dibuat pada proyek Anda.</p>
                    </div>
                @endforelse

            </div>

            <section class="rounded-2xl border border-blue-100 bg-white p-6 shadow-xs" aria-label="Informasi pembayaran">
                <h2 class="text-sm font-bold text-slate-800">Informasi Pembayaran</h2>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    Gunakan informasi rekening yang tercantum pada dokumen invoice resmi untuk setiap termin. Pastikan nomor invoice dan nominal pembayaran sesuai sebelum mengirim bukti transfer.
                </p>
            </section>
        </main>

    </div>

</div>

</body>
</html>
