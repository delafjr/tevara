<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Siapkan BAST - Tevara</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] font-sans text-[#1E293B] antialiased">
@php
    $project = is_array($project ?? null) ? $project : [];
    $projectCode = $project['project_code'] ?? ('Proposal #' . ($project['id'] ?? '—'));
    $deliverables = !empty($project['handover_deliverables'])
        ? $project['handover_deliverables']
        : [['name' => '', 'type' => 'digital', 'quantity' => 1, 'unit' => 'unit', 'condition' => 'not_applicable', 'notes' => '']];

    $deliveryType = $project['delivery_type'] ?? 'source_code';
    $isSourceCode = $deliveryType === 'source_code';

    // Bersihkan nilai repository_url dari default URL lokal / localhost
    $repoVal = old('repository_url', $project['repository_url'] ?? '');
    if (str_contains((string) $repoVal, '127.0.0.1') || str_contains((string) $repoVal, 'localhost') || str_contains((string) $repoVal, '/prepare')) {
        $repoVal = '';
    }

    $existingManualFile = $project['user_manual_file_url'] ?? $project['user_manual_url'] ?? '';
    $hasManualFile = !empty($existingManualFile);
    $hasDocFile = !empty($project['documentation_url']);

    $uatResult = $project['latest_uat_result'] ?? 'PASSED';
    $uatResultLabel = [
        'PASSED' => 'Lulus (Disetujui Klien)',
        'PARTIAL' => 'Sebagian Lulus',
        'FAILED' => 'Perlu Perbaikan',
    ][$uatResult] ?? $uatResult;
@endphp

<div class="flex min-h-screen">
    <x-sidebar active="bast" />
    <div class="ml-64 flex min-h-screen flex-1 flex-col">
        <main class="flex-1 space-y-6 px-8 py-7">
            <!-- Navigasi Kembali -->
            <div class="flex items-center justify-between">
                <a href="{{ route('pengurus-tefa.bast') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-[#0B3B82] transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    Kembali ke Daftar BAST
                </a>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                    Tahap: Persiapan Serah Terima Proyek
                </span>
            </div>

            @if(session('error'))
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 shadow-sm flex items-start gap-3">
                    <svg class="h-5 w-5 text-red-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if(!empty($errors) && $errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 shadow-sm">
                    <div class="flex items-center gap-2 font-semibold text-red-800">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Mohon periksa kembali formulir BAST:
                    </div>
                    <ul class="mt-2 list-disc pl-5 space-y-1 text-xs text-red-700">
                        @foreach($errors->all() as $errorItem)
                            <li>{{ $errorItem }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Banner Utama -->
            <header class="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-6 md:p-8 shadow-sm">
                <div class="pointer-events-none absolute -right-10 -top-10 h-64 w-96 rounded-full bg-gradient-to-br from-blue-100/50 via-amber-50/40 to-transparent blur-2xl"></div>
                <div class="relative z-10">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#EAF3FF] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#0B3B82]">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Berita Acara Serah Terima (BAST)
                        </span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600">
                            {{ $projectCode }}
                        </span>
                    </div>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 md:text-3xl">
                        Siapkan Berkas <span class="text-[#0B3B82]">Serah Terima Proyek</span>
                    </h1>
                    <p class="mt-2 max-w-3xl text-sm leading-relaxed text-slate-500">
                        Lengkapi akses sistem, dokumen panduan, dan daftar hasil pekerjaan yang akan diserahkan. Setelah formulir ini disimpan, PIC Klien dapat meninjau serta menandatangani BAST secara digital.
                    </p>
                </div>

                <!-- Ringkasan Info Proyek -->
                <div class="mt-6 grid grid-cols-1 gap-3 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl bg-slate-50/70 p-3.5 border border-slate-100">
                        <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Judul Proyek</p>
                        <p class="mt-1 font-semibold text-slate-800 text-xs line-clamp-2" title="{{ $project['title'] ?? '—' }}">{{ $project['title'] ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50/70 p-3.5 border border-slate-100">
                        <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Mitra / Klien</p>
                        <p class="mt-1 font-semibold text-slate-800 text-xs">{{ $project['client_company_name'] ?? $project['client_name'] ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50/70 p-3.5 border border-slate-100">
                        <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Skema Penyerahan</p>
                        <div class="mt-1">
                            @if($isSourceCode)
                                <span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                                    Penyerahan Source Code
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700">
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M12 5l7 7-7 7"/></svg>
                                    Kelola Penuh oleh TEVARA
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="rounded-xl bg-slate-50/70 p-3.5 border border-slate-100">
                        <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Hasil Pengujian UAT</p>
                        <div class="mt-1">
                            <span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">
                                <svg class="h-3 w-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                {{ $uatResultLabel }}
                            </span>
                        </div>
                    </div>
                </div>
            </header>

            <form method="POST" enctype="multipart/form-data" action="{{ route('pengurus-tefa.bast.prepare', $project['id']) }}" class="space-y-6"
                  x-data="{
                      items: {{ \Illuminate\Support\Js::from($deliverables) }},
                      addItem() {
                          this.items.push({ name: '', type: 'digital', quantity: 1, unit: 'unit', condition: 'not_applicable', notes: '' });
                      },
                      removeItem(index) {
                          if (this.items.length > 1) {
                              this.items.splice(index, 1);
                          }
                      }
                  }">
                @csrf
                <input type="hidden" name="delivery_type" value="{{ $deliveryType }}">

                <!-- CARD 1: Identitas & Legalitas BAST -->
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-2.5 border-b border-slate-100 pb-4">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-[#0B3B82]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">1. Nomor &amp; Legalitas Dokumen</h2>
                            <p class="text-xs text-slate-500">Nomor resmi dan tanggal pengesahan serah terima.</p>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nomor BAST</label>
                            <input type="text" value="{{ $project['bast_number'] ?? 'Dibuat otomatis oleh sistem saat disimpan' }}" readonly class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 font-mono text-sm text-slate-600 cursor-not-allowed">
                            <p class="mt-1 text-[11px] text-slate-400">Format penomoran: BAST/TEFA/{{ date('Y') }}/XXX.</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal Serah Terima Resmi</label>
                            <input type="text" value="{{ !empty($project['handover_date']) ? date('d F Y', strtotime($project['handover_date'])) : 'Tercatat otomatis saat PIC Klien menandatangani BAST' }}" readonly class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600 cursor-not-allowed">
                            <p class="mt-1 text-[11px] text-slate-400">Dicatat secara digital dan sah pada saat disetujui klien.</p>
                        </div>
                    </div>
                </section>

                <!-- CARD 2: Akses Sistem & Tautan Deployment -->
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-2.5 border-b border-slate-100 pb-4">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">2. Akses Sistem &amp; Deployment</h2>
                            <p class="text-xs text-slate-500">Tautan repository kode sumber dan URL live aplikasi sistem.</p>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                        <!-- Input Repository -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-semibold text-slate-700">
                                    Tautan Repository Source Code
                                    @if($isSourceCode)
                                        <span class="text-slate-400 font-normal">(Opsional)</span>
                                    @endif
                                </label>
                                @if(!$isSourceCode)
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">Hanya Baca</span>
                                @endif
                            </div>

                            @if($isSourceCode)
                                <div class="relative">
                                    <input type="url"
                                           name="repository_url"
                                           maxlength="255"
                                           value="{{ $repoVal }}"
                                           placeholder="https://github.com/organisasi/repo-proyek"
                                           class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#0B3B82] focus:outline-none focus:ring-2 focus:ring-[#0B3B82]/10 transition">
                                </div>
                                <p class="mt-1 text-[11px] text-slate-400">Tautan repository GitHub/GitLab untuk diserahkan kepada pihak klien.</p>
                            @else
                                <input type="text"
                                       name="repository_url"
                                       value=""
                                       readonly
                                       placeholder="(Dikelola penuh oleh TEVARA — Source code tidak diserahkan ke klien)"
                                       class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-500 placeholder:text-slate-400 cursor-not-allowed">
                                <p class="mt-1 text-[11px] text-slate-500">
                                    Sesuai kesepakatan skema TeFa, source code dikelola internal TEVARA dan tidak diserahkan ke mitra.
                                </p>
                            @endif
                        </div>

                        <!-- Input URL Akses Aplikasi -->
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                                URL Akses Aplikasi / Web Sistem
                                @if(!$isSourceCode)
                                    <span class="text-rose-500">*</span>
                                @else
                                    <span class="text-slate-400 font-normal">(Opsional)</span>
                                @endif
                            </label>
                            <input type="url"
                                   name="app_url"
                                   @required(!$isSourceCode)
                                   maxlength="255"
                                   value="{{ old('app_url', $project['app_url'] ?? '') }}"
                                   placeholder="https://aplikasi.polines.ac.id"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#0B3B82] focus:outline-none focus:ring-2 focus:ring-[#0B3B82]/10 transition">
                            <p class="mt-1 text-[11px] text-slate-400">
                                {{ !$isSourceCode ? 'Wajib diisi: Tautan live server / dashboard aplikasi yang siap digunakan oleh klien.' : 'Tautan deployment sistem aplikasi (bila ada).' }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- CARD 3: Dokumen Teknis & Panduan Pengguna (Cloudinary) -->
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-2.5 border-b border-slate-100 pb-4">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">3. Berkas Dokumentasi &amp; Panduan Pengguna</h2>
                            <p class="text-xs text-slate-500">Berkas lampiran teknis tersimpan aman di Cloudinary.</p>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-6 md:grid-cols-2">
                        <!-- Dokumentasi API -->
                        <div class="rounded-xl border border-slate-100 bg-slate-50/50 p-4">
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-xs font-semibold text-slate-800">
                                    Dokumentasi API &amp; Arsitektur Sistem
                                    <span class="text-rose-500">*</span>
                                </label>
                                @if($hasDocFile)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-800">
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Sudah Terunggah
                                    </span>
                                @endif
                            </div>
                            <input type="file"
                                   name="documentation_file"
                                   accept=".pdf,.docx,.zip,.doc"
                                   @required(!$hasDocFile)
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0B3B82]/10 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-[#0B3B82] hover:file:bg-[#0B3B82]/20">
                            <p class="mt-2 text-[11px] leading-relaxed text-slate-400">
                                {{ $hasDocFile ? 'Pilih berkas baru jika ingin mengganti lampiran yang tersimpan.' : 'Wajib diunggah: Berkas dokumentasi API / arsitektur teknis (PDF, DOCX, ZIP maks 10 MB).' }}
                            </p>
                        </div>

                        <!-- Panduan Pengguna -->
                        <div class="rounded-xl border border-slate-100 bg-slate-50/50 p-4">
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-xs font-semibold text-slate-800">
                                    Buku Panduan Pengguna (User Manual)
                                    <span class="text-rose-500">*</span>
                                </label>
                                @if($hasManualFile)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-800">
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Sudah Terunggah
                                    </span>
                                @endif
                            </div>
                            <input type="file"
                                   name="user_manual_file"
                                   accept=".pdf,.docx,.doc,.zip"
                                   @required(!$hasManualFile)
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0B3B82]/10 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-[#0B3B82] hover:file:bg-[#0B3B82]/20">
                            <p class="mt-2 text-[11px] leading-relaxed text-slate-400">
                                {{ $hasManualFile ? 'Pilih berkas baru jika ingin mengganti panduan pengguna yang tersimpan.' : 'Wajib diunggah: Dokumen petunjuk penggunaan operasional sistem (PDF, DOCX, ZIP maks 10 MB).' }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- CARD 4: Daftar Hasil / Barang yang Diserahkan (Deliverables) -->
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm" aria-labelledby="deliverables-title">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            </div>
                            <div>
                                <h2 id="deliverables-title" class="text-sm font-bold text-slate-900">4. Rincian Hasil &amp; Barang yang Diserahkan</h2>
                                <p class="text-xs text-slate-500">Daftar item resmi yang akan dicantumkan pada lampiran cetak BAST.</p>
                            </div>
                        </div>
                        <button type="button"
                                @click="addItem()"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-[#0B3B82]/30 bg-white px-3.5 py-2 text-xs font-semibold text-[#0B3B82] hover:bg-[#0B3B82]/5 transition shadow-sm">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah Item
                        </button>
                    </div>

                    <input type="hidden" name="handover_deliverables" :value="JSON.stringify(items)">

                    <div class="mt-5 space-y-4">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="relative rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:p-5 transition hover:border-slate-300">
                                <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-200/60">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700">
                                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-200 text-[10px] font-bold text-slate-700" x-text="index + 1"></span>
                                        Item Serah Terima
                                    </span>
                                    <button type="button"
                                            @click="removeItem(index)"
                                            :disabled="items.length === 1"
                                            class="inline-flex items-center gap-1 text-xs font-medium text-rose-600 hover:text-rose-800 disabled:opacity-30 disabled:cursor-not-allowed transition">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        Hapus
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Hasil / Barang <span class="text-rose-500">*</span></label>
                                        <input type="text"
                                               x-model="item.name"
                                               required
                                               maxlength="255"
                                               placeholder="Contoh: Modul Perangkat IoT LoRa atau Kode Sumber Web"
                                               class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#0B3B82] focus:outline-none focus:ring-1 focus:ring-[#0B3B82]">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Jenis / Kategori</label>
                                        <select x-model="item.type" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#0B3B82] focus:outline-none focus:ring-1 focus:ring-[#0B3B82]">
                                            <option value="digital">Produk Digital (Aplikasi / Web)</option>
                                            <option value="physical">Barang Fisik (Hardware / IoT)</option>
                                            <option value="document">Dokumen Teknis & Cetak</option>
                                            <option value="other">Lainnya</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Kondisi Barang / Hasil</label>
                                        <select x-model="item.condition" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#0B3B82] focus:outline-none focus:ring-1 focus:ring-[#0B3B82]">
                                            <option value="good">Kondisi Baik &amp; Berfungsi</option>
                                            <option value="new">Kondisi Baru</option>
                                            <option value="needs_repair">Perlu Perbaikan Ringan</option>
                                            <option value="not_applicable">Tidak Berlaku (Digital)</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Jumlah <span class="text-rose-500">*</span></label>
                                        <input type="number"
                                               x-model="item.quantity"
                                               min="1"
                                               max="1000000"
                                               required
                                               class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#0B3B82] focus:outline-none focus:ring-1 focus:ring-[#0B3B82]">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Satuan <span class="text-rose-500">*</span></label>
                                        <input type="text"
                                               x-model="item.unit"
                                               required
                                               maxlength="50"
                                               placeholder="unit, set, berkas, modul"
                                               class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#0B3B82] focus:outline-none focus:ring-1 focus:ring-[#0B3B82]">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Keterangan / Spesifikasi Tambahan</label>
                                        <textarea x-model="item.notes"
                                                  rows="2"
                                                  maxlength="2000"
                                                  placeholder="Spesifikasi nomor seri, versi rilis, atau catatan penyerahan"
                                                  class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#0B3B82] focus:outline-none focus:ring-1 focus:ring-[#0B3B82]"></textarea>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>

                <!-- CARD 5: Ketentuan Garansi & Catatan Serah Terima -->
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-2.5 border-b border-slate-100 pb-4">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">5. Ketentuan Garansi &amp; Catatan Khusus</h2>
                            <p class="text-xs text-slate-500">Masa pemeliharaan dan garansi hasil pekerjaan.</p>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Durasi Masa Garansi (Bulan)</label>
                            @php
                                $warrantyMonthsVal = $project['warranty_months'] ?? $project['maintenance']['maintenance_warranty_months'] ?? $project['warranty']['warranty_months'] ?? 3;
                            @endphp
                            <input type="number"
                                   name="maintenance_warranty_months"
                                   value="{{ $warrantyMonthsVal }}"
                                   readonly
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 font-semibold text-sm text-slate-600 cursor-not-allowed">
                            <p class="mt-1 text-[11px] text-slate-400">Durasi garansi otomatis berlaku mulai H+1 setelah penandatanganan BAST oleh klien.</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Catatan Pemeliharaan Berkala <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <textarea name="maintenance_notes"
                                      rows="2"
                                      placeholder="Contoh: Jadwal pemantauan server berkala setiap awal bulan selama masa garansi."
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#0B3B82] focus:outline-none focus:ring-1 focus:ring-[#0B3B82]">{{ old('maintenance_notes', $project['maintenance']['maintenance_notes'] ?? '') }}</textarea>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Catatan Umum Berita Acara Serah Terima <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <textarea name="handover_notes"
                                      rows="3"
                                      placeholder="Pesan atau catatan tambahan dari Pengurus TeFa untuk PIC Klien saat serah terima pekerjaan..."
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#0B3B82] focus:outline-none focus:ring-1 focus:ring-[#0B3B82]">{{ old('handover_notes', $project['handover_notes'] ?? '') }}</textarea>
                        </div>
                    </div>
                </section>

                <!-- FOOTER ACTIONS -->
                <div class="sticky bottom-4 z-20 rounded-2xl border border-slate-200 bg-white/95 backdrop-blur-md p-4 sm:p-5 shadow-lg flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <svg class="h-4 w-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Dokumen PDF BAST resmi digenerate otomatis ke Cloudinary saat disahkan oleh PIC Klien.</span>
                    </div>
                    <div class="flex w-full sm:w-auto items-center justify-end gap-3">
                        <a href="{{ route('pengurus-tefa.bast') }}" class="w-full sm:w-auto rounded-xl border border-slate-200 px-5 py-2.5 text-center text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                            Batal
                        </a>
                        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-[#0B3B82] px-6 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#082d64] active:scale-[0.99] transition">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            Kirim ke PIC Klien
                        </button>
                    </div>
                </div>
            </form>
        </main>
    </div>
</div>
</body>
</html>
