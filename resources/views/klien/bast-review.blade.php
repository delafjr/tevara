<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tinjau &amp; Setujui BAST - Tevara</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] font-sans text-[#1E293B] antialiased">
@php
    $routePrefix = request()->routeIs('jurusan.*') ? 'jurusan' : 'klien';
    $project = is_array($project ?? null) ? $project : [];
    $maintenance = is_array($project['maintenance'] ?? null) ? $project['maintenance'] : [];
    $deliverables = is_array($project['handover_deliverables'] ?? null) ? $project['handover_deliverables'] : [];

    $deliveryType = $project['delivery_type'] ?? 'source_code';
    $isSourceCode = $deliveryType === 'source_code';

    // Garansi: Pastikan tidak pernah 0 jika proyek bergaransi
    $warrantyMonths = $project['warranty_months']
        ?? $maintenance['maintenance_warranty_months']
        ?? ($project['warranty']['warranty_months'] ?? null)
        ?? 3;
    if ((int) $warrantyMonths <= 0) {
        $warrantyMonths = 3;
    }

    $typeLabels = [
        'physical' => 'Barang Fisik (Hardware / IoT)',
        'digital'  => 'Produk Digital (Aplikasi / Web)',
        'document' => 'Dokumen Teknis & Cetak',
        'other'    => 'Lainnya',
    ];

    $typeBadgeClasses = [
        'physical' => 'bg-amber-50 text-amber-700 border-amber-200',
        'digital'  => 'bg-blue-50 text-blue-700 border-blue-200',
        'document' => 'bg-purple-50 text-purple-700 border-purple-200',
        'other'    => 'bg-slate-100 text-slate-700 border-slate-200',
    ];

    $conditionLabels = [
        'new'            => 'Kondisi Baru',
        'good'           => 'Kondisi Baik & Berfungsi',
        'needs_repair'   => 'Perlu Perbaikan Ringan',
        'not_applicable' => 'Tidak Berlaku (Digital)',
    ];

    $conditionBadgeClasses = [
        'new'            => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'good'           => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'needs_repair'   => 'bg-rose-50 text-rose-700 border-rose-200',
        'not_applicable' => 'bg-slate-100 text-slate-600 border-slate-200',
    ];

    // URL langsung ke Cloudinary (tanpa melalui proxy localhost)
    $documentationUrl = $project['documentation_url'] ?? null;
    $userManualUrl = $project['user_manual_file_url'] ?? $project['user_manual_url'] ?? null;
    $repositoryUrl = $project['repository_url'] ?? null;
    $appUrl = $project['app_url'] ?? null;

    $picName = session('user.name', $project['client_signoff_name'] ?? 'Perwakilan Mitra Klien');
@endphp

<div class="flex min-h-screen">
    <x-sidebar active="projek-saya" />
    <div class="ml-64 flex min-h-screen flex-1 flex-col">
        <main class="flex-1 space-y-6 px-8 py-7">
            <!-- Navigasi Kembali -->
            <div class="flex items-center justify-between">
                <a href="{{ route($routePrefix . '.projek-saya') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-[#0B3B82] transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    Kembali ke Projek Saya
                </a>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 border border-amber-200/60">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                    Menunggu Persetujuan PIC Klien
                </span>
            </div>

            @if(!empty($error))
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 shadow-sm flex items-start gap-3">
                    <svg class="h-5 w-5 text-red-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <div>{{ $error }}</div>
                </div>
            @endif

            @if(!empty($errors) && $errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 shadow-sm">
                    <p class="font-semibold text-red-800 flex items-center gap-2">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Persetujuan BAST belum berhasil disimpan:
                    </p>
                    <ul class="mt-2 list-disc pl-5 space-y-1 text-xs text-red-700">
                        @foreach($errors->all() as $errorItem)
                            <li>{{ $errorItem }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Header Utama -->
            <header class="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-6 md:p-8 shadow-sm">
                <div class="pointer-events-none absolute -right-10 -top-10 h-64 w-96 rounded-full bg-gradient-to-br from-emerald-100/40 via-blue-50/40 to-transparent blur-2xl"></div>
                <div class="relative z-10">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-emerald-800 border border-emerald-200">
                            <svg class="h-3 w-3 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Tinjauan Berita Acara Serah Terima (BAST)
                        </span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600">
                            {{ $project['project_code'] ?? ('Proposal #' . ($project['id'] ?? '—')) }}
                        </span>
                    </div>

                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 md:text-3xl">
                        Tinjau &amp; Sahkan <span class="text-emerald-700">Serah Terima Pekerjaan</span>
                    </h1>
                    <p class="mt-2 max-w-3xl text-sm leading-relaxed text-slate-500">
                        Silakan periksa kelengkapan hasil pekerjaan, dokumen arsitektur/API, panduan pengguna, serta rincian barang sebelum menandatangani persetujuan serah terima resmi secara digital.
                    </p>
                </div>

                <!-- Info Grid -->
                <div class="mt-6 grid grid-cols-1 gap-3 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl bg-slate-50/80 p-3.5 border border-slate-100">
                        <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Judul Proyek</p>
                        <p class="mt-1 font-semibold text-slate-800 text-xs line-clamp-2" title="{{ $project['title'] ?? 'Proyek' }}">{{ $project['title'] ?? 'Proyek' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50/80 p-3.5 border border-slate-100">
                        <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Nomor BAST Resmi</p>
                        <p class="mt-1 font-mono font-bold text-[#0B3B82] text-xs">{{ $project['bast_number'] ?? 'BAST/TEFA/' . date('Y') . '/—' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50/80 p-3.5 border border-slate-100">
                        <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Skema Penyerahan</p>
                        <div class="mt-1">
                            @if($isSourceCode)
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                                    Penyerahan Source Code
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M12 5l7 7-7 7"/></svg>
                                    Kelola Penuh oleh TEVARA
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="rounded-xl bg-slate-50/80 p-3.5 border border-slate-100">
                        <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Status Pengujian UAT</p>
                        <div class="mt-1">
                            <span class="inline-flex items-center gap-1 font-semibold text-emerald-700 text-xs">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Lulus &amp; Disetujui
                            </span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- TABEL HASIL / BARANG YANG DISERAHKAN -->
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 px-6 py-4 bg-slate-50/50">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <svg class="h-4 w-4 text-[#0B3B82]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            Daftar Hasil &amp; Barang yang Akan Diterima
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">Rincian wujud fisik, produk digital, atau dokumen yang diserahterimakan.</p>
                    </div>
                    <span class="self-start sm:self-auto rounded-full bg-slate-200/70 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                        Total {{ count($deliverables) }} Item
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="w-12 px-4 py-3 text-center">No</th>
                                <th scope="col" class="px-5 py-3">Nama Hasil / Barang</th>
                                <th scope="col" class="px-4 py-3">Jenis / Kategori</th>
                                <th scope="col" class="px-4 py-3 text-center">Jumlah</th>
                                <th scope="col" class="px-4 py-3">Kondisi</th>
                                <th scope="col" class="px-5 py-3">Keterangan / Spesifikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($deliverables as $index => $item)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="px-4 py-3.5 text-center text-xs font-semibold text-slate-400">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-semibold text-slate-800 text-xs md:text-sm">{{ $item['name'] ?? '—' }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @php
                                            $typeKey = $item['type'] ?? 'other';
                                            $typeClass = $typeBadgeClasses[$typeKey] ?? $typeBadgeClasses['other'];
                                            $typeText = $typeLabels[$typeKey] ?? 'Lainnya';
                                        @endphp
                                        <span class="inline-flex rounded-lg border px-2.5 py-1 text-[11px] font-semibold {{ $typeClass }}">
                                            {{ $typeText }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap font-mono text-xs font-semibold text-slate-700">
                                        {{ $item['quantity'] ?? 1 }} {{ $item['unit'] ?? 'unit' }}
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @php
                                            $condKey = $item['condition'] ?? 'not_applicable';
                                            $condClass = $conditionBadgeClasses[$condKey] ?? $conditionBadgeClasses['not_applicable'];
                                            $condText = $conditionLabels[$condKey] ?? 'Tidak berlaku';
                                        @endphp
                                        <span class="inline-flex rounded-lg border px-2.5 py-1 text-[11px] font-semibold {{ $condClass }}">
                                            {{ $condText }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600 max-w-xs">
                                        {{ !empty($item['notes']) ? $item['notes'] : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-xs text-slate-400">
                                        Tidak ada daftar hasil atau barang yang dicatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- AKSES SISTEM & DEPLOYMENT (SOURCE CODE & DOKUMENTASI) -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- KARTU 1: Akses Kode Sumber (Repository) & Aplikasi -->
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-900 text-white">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Akses Kode Sumber (Repository)</h3>
                                <p class="text-xs text-slate-500">Repository proyek resmi yang diserahkan kepada pihak mitra.</p>
                            </div>
                        </div>

                        <div class="mt-4 space-y-4">
                            @if($isSourceCode)
                                @if(!empty($repositoryUrl))
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Tautan Repository GitHub / GitLab</p>
                                        <div class="mt-1.5 flex items-center gap-2">
                                            <svg class="h-4 w-4 shrink-0 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                                            <span class="font-mono text-xs text-slate-800 break-all select-all font-medium">{{ $repositoryUrl }}</span>
                                        </div>
                                    </div>
                                    <a href="{{ $repositoryUrl }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-slate-800 transition">
                                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"/></svg>
                                        Buka Repository Source Code
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                @else
                                    <div class="rounded-xl border border-dashed border-slate-200 p-4 text-center">
                                        <p class="text-xs text-slate-500">Tautan repository source code tidak dicantumkan oleh pengurus.</p>
                                    </div>
                                @endif
                            @else
                                <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-4">
                                    <div class="flex items-center gap-2 text-xs font-bold text-[#0B3B82]">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Skema Kelola Penuh oleh TEVARA
                                    </div>
                                    <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                                        Proyek ini dikelola secara penuh oleh infrastruktur Teaching Factory. Source code tetap dipelihara secara internal dan tidak diserahterimakan.
                                    </p>
                                </div>
                            @endif

                            @if(!empty($appUrl))
                                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">URL Akses Aplikasi Live</p>
                                    <a href="{{ $appUrl }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="mt-1 inline-flex items-center gap-1.5 font-medium text-xs text-[#0B3B82] hover:underline break-all">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                        {{ $appUrl }}
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>

                <!-- KARTU 2: Berkas Dokumen Teknis & Panduan Pengguna (Cloudinary Direct Links) -->
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-[#0B3B82]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Dokumentasi &amp; Panduan Pengguna</h3>
                                <p class="text-xs text-slate-500">Unduh berkas resmi langsung dari Cloudinary CDN server.</p>
                            </div>
                        </div>

                        <div class="mt-4 space-y-3">
                            <!-- Dokumentasi API -->
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 transition hover:border-slate-300">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-100 text-[#0B3B82]">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">Dokumentasi API &amp; Arsitektur</p>
                                            <p class="text-[11px] text-slate-500">Kredensial dan endpoint teknis sistem</p>
                                        </div>
                                    </div>

                                    @if(!empty($documentationUrl))
                                        <a href="{{ $documentationUrl }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           download
                                           class="inline-flex items-center gap-1.5 rounded-xl bg-[#0B3B82] px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#082d64] transition">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            Unduh Dokumen
                                        </a>
                                    @else
                                        <span class="text-[11px] font-medium text-slate-400">Belum terunggah</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Buku Panduan Pengguna -->
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 transition hover:border-slate-300">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">Buku Panduan Pengguna (User Manual)</p>
                                            <p class="text-[11px] text-slate-500">Petunjuk tata cara pengoperasian sistem</p>
                                        </div>
                                    </div>

                                    @if(!empty($userManualUrl))
                                        <a href="{{ $userManualUrl }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           download
                                           class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            Unduh Panduan
                                        </a>
                                    @else
                                        <span class="text-[11px] font-medium text-slate-400">Belum terunggah</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center gap-2 text-[11px] text-slate-500">
                        <svg class="h-4 w-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Semua dokumen aman dan di-host langsung melalui Cloudinary Storage.</span>
                    </div>
                </section>
            </div>

            <!-- KARTU 3: KETENTUAN MASA GARANSI & CATATAN -->
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Ketentuan Masa Garansi &amp; Pemeliharaan</h3>
                        <p class="text-xs text-slate-500">Jaminan perbaikan bug dan layanan purna jual dari TEVARA Polines.</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="rounded-xl border border-teal-200/80 bg-teal-50/50 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-teal-700">Durasi Masa Garansi</p>
                        <p class="mt-1 text-2xl font-bold text-teal-900">{{ $warrantyMonths }} Bulan</p>
                        <p class="mt-1 text-[11px] text-teal-700/80">Garansi resmi TeFa berlaku mulai H+1 setelah penandatanganan BAST.</p>
                    </div>

                    <div class="md:col-span-2 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Catatan Khusus Serah Terima</p>
                        <p class="mt-1.5 text-xs text-slate-700 leading-relaxed whitespace-pre-line">
                            {{ !empty($project['handover_notes']) ? $project['handover_notes'] : 'Tidak ada catatan serah terima tambahan dari Pengurus TeFa. Seluruh fitur telah diverifikasi sesuai hasil UAT yang disetujui.' }}
                        </p>
                        @if(!empty($maintenance['maintenance_notes']))
                            <div class="mt-2.5 pt-2 border-t border-slate-200 text-xs text-slate-600">
                                <span class="font-semibold text-slate-700">Catatan Pemeliharaan:</span> {{ $maintenance['maintenance_notes'] }}
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            <!-- FORM PERSETUJUAN & SIGN-OFF PIC KLIEN -->
            <section class="rounded-2xl border border-emerald-200 bg-gradient-to-br from-white to-emerald-50/30 p-6 md:p-8 shadow-sm">
                <div class="flex items-center gap-2.5 border-b border-emerald-100 pb-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Pernyataan Pengesahan &amp; Tanda Tangan BAST</h2>
                        <p class="text-xs text-slate-500">Konfirmasi persetujuan penerimaan hasil proyek dari pihak mitra.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route($routePrefix . '.projek-saya.bast.approve', $project['id']) }}" class="mt-6 space-y-5">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Nama PIC Klien (READ ONLY) -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-bold text-slate-800">
                                    Nama Perwakilan PIC yang Menyetujui
                                </label>
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">Read Only</span>
                            </div>
                            <input type="text"
                                   name="client_signoff_name"
                                   value="{{ $picName }}"
                                   readonly
                                   required
                                   class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm font-semibold text-slate-700 cursor-not-allowed">
                            <p class="mt-1 text-[11px] text-slate-400">
                                Nama PIC terverifikasi otomatis sesuai profil akun klien yang sedang aktif.
                            </p>
                        </div>

                        <!-- Tanggal Pengesahan -->
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-800">
                                Tanggal Pengesahan Resmi
                            </label>
                            <input type="text"
                                   value="{{ date('d F Y') }} (Hari Ini)"
                                   readonly
                                   class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm font-semibold text-slate-700 cursor-not-allowed">
                            <p class="mt-1 text-[11px] text-slate-400">
                                Tanggal sah serah terima dicatat otomatis saat Anda menekan tombol setujui.
                            </p>
                        </div>
                    </div>

                    <!-- Checkbox Pernyataan -->
                    <div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox"
                                   name="client_approved"
                                   value="1"
                                   required
                                   class="mt-1 h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                            <span class="text-xs text-slate-700 leading-relaxed font-medium">
                                Saya selaku perwakilan PIC resmi dari pihak mitra menyatakan telah meninjau dan menerima seluruh hasil/barang, berkas dokumen teknis, dan ketentuan serah terima yang tercantum pada Berita Acara Serah Terima ini dengan baik.
                            </span>
                        </label>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-3">
                        <p class="text-[11px] text-slate-400">
                            Dokumen resmi BAST bertanda tangan digital akan otomatis di-generate dalam bentuk PDF dan dapat diunduh kapan saja.
                        </p>
                        <div class="flex items-center gap-3">
                            <a href="{{ route($routePrefix . '.projek-saya') }}"
                               class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                                Kembali
                            </a>
                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-800 active:scale-[0.99] transition">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Setujui &amp; Sahkan BAST
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>
</body>
</html>
