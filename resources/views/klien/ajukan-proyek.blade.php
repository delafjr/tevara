{{-- == ( halaman ajukan proyek baru - klien ) == --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Ajukan proyek baru bersama TEVARA Teaching Factory Polines. Isi data klien, rincian kebutuhan proyek, dan estimasi deadline dalam satu formulir.">
    <title>Ajukan Proyek Baru - Tevara</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F1F5F9] font-sans text-[#1E293B] antialiased">

@php
    $user = $user ?? session('user', []);
    $company = $company ?? [];

    // Profil diambil dari GET /users/company (prioritas), lalu fallback ke session user.
    $profile = [
        'instansi' => $company['company_name'] ?? $user['company_name'] ?? $user['name'] ?? '',
        'pic'      => $company['name'] ?? $user['name'] ?? '',
        'telepon'  => $company['no_hp'] ?? $user['phone_number'] ?? '',
        'email'    => $company['email'] ?? $user['email'] ?? '',
        'jabatan'  => $company['position'] ?? $user['position'] ?? '',
    ];
    $deadlineMin = now()->addDays(30)->toDateString();

    $categories = is_array($categories ?? null) ? $categories : [];
    $selectedKategori = old('kategori_id', $categories[0]['id'] ?? '');
    $routePrefix = request()->routeIs('jurusan.*') ? 'jurusan' : 'klien';
    $submitRoute = $routePrefix . '.ajukan-proyek.store';

    // Modul dikirim sebagai JSON string dari repeater Alpine (hidden input) atau sudah array (flash old()).
    $oldModul = old('modul');
    if (is_string($oldModul)) {
        $oldModul = json_decode($oldModul, true);
    }
    $modulesDefault = array_values(array_filter((array) $oldModul, fn ($m) => !empty($m['judul'])))
        ?: [['judul' => '', 'deskripsi' => '']];
@endphp

<div class="flex min-h-screen">

    {{-- == ( sidebar komponen DRY ) == --}}
    <x-sidebar active="ajukan-projek" />

    <div class="flex-1 ml-64 flex flex-col min-h-screen">

        @if (session('success'))
            <div class="mx-8 mt-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-emerald-800">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                <p class="text-sm font-medium leading-relaxed">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div class="mx-8 mt-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-red-700">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                <p class="text-sm font-medium leading-relaxed">{{ $errors->first() }}</p>
            </div>
        @endif

        {{-- == ( form utama : alpine scope untuk ringkasan + modul ) == --}}
        <form id="form-ajukan-proyek"
              method="POST"
              action="{{ route($submitRoute) }}"
              enctype="multipart/form-data"
              x-data="{
                  ringkasan: @js(old('ringkasan') ?: ''),
                  deliveryType: @js(old('delivery_type', 'source_code')),
                  hasWarranty: '1',
                  warrantyMonths: @js((string) old('warranty_months', '3')),
                  maintenanceMonths: @js((string) old('maintenance_months', '0')),
                  modules: @js($modulesDefault),
                  addModule() { this.modules.push({ judul: '', deskripsi: '' }) },
                  removeModule(i) { if (this.modules.length > 1) this.modules.splice(i, 1) }
              }"
              class="flex-1 flex flex-col">
            @csrf

            <main class="flex-1 px-8 py-7 flex flex-col">

                {{-- == ( header halaman ) == --}}
                <header class="relative overflow-hidden rounded-2xl bg-white border border-slate-100 shadow-sm px-8 py-6 flex items-center justify-between gap-6">
                    <div class="absolute inset-y-0 right-0 w-1/2 bg-gradient-to-r from-white via-[#EAF3FF] to-[#FFF6E0] opacity-60 pointer-events-none"></div>
                    <div class="relative z-10">
                        <span class="inline-flex items-center gap-1.5 bg-[#EAF3FF] text-[#0B3B82] text-[10px] font-bold tracking-wide uppercase px-2.5 py-1 rounded-full mb-2.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0B3B82]"></span>
                            {{ $routePrefix === 'jurusan' ? 'Workspace Jurusan' : 'Workspace Klien' }}
                        </span>
                        <h1 class="text-2xl font-bold leading-snug text-[#1E293B]">
                            Ajukan Proyek <span class="text-[#FFB800]">Baru</span>
                        </h1>
                        <p class="text-sm text-slate-400 mt-1.5">Isi data kebutuhan dan estimasi proyek untuk ditinjau oleh tim pengurus TeFa</p>
                    </div>
                </header>

                @php
                    $field = 'w-full rounded-xl border bg-white px-4 py-3 text-sm text-[#1E293B] placeholder:text-slate-300 transition focus:outline-none focus:ring-2';
                    $inputOk  = $field . ' border-slate-200 focus:border-[#0B3B82] focus:ring-[#0B3B82]/15';
                    $inputErr = $field . ' border-red-300 focus:border-red-500 focus:ring-red-500/15';
                    $label = 'block text-[10.5px] font-bold tracking-wide uppercase text-slate-400 mb-1.5';
                @endphp

                <div class="space-y-6 mt-6 flex-1">

                    {{-- == ( STEP 1 : informasi klien & instansi ) == --}}
                    <section class="bg-white rounded-2xl border border-slate-100 shadow-sm px-7 py-6">
                        <div class="flex items-start gap-3.5 mb-6">
                            <span class="w-8 h-8 rounded-xl bg-[#0B3B82] text-white flex items-center justify-center text-xs font-bold flex-shrink-0 shadow-sm">1</span>
                            <div>
                                <h2 class="text-[15px] font-bold text-[#1E293B] leading-tight">Informasi Klien &amp; Instansi</h2>
                                <p class="text-xs text-slate-400 mt-0.5">Data penanggung jawab dan perusahaan yang akan partnering dengan TEVARA</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-x-6 gap-y-5">
                            {{-- Nama klien / instansi --}}
                            <div class="lg:col-span-2">
                                <label for="nama_instansi" class="{{ $label }}">Nama Perusahaan / Instansi <span class="text-red-500">*</span></label>
                                <input id="nama_instansi" name="nama_instansi" type="text" required
                                       placeholder="Contoh: PT. Maju Bersama Sentosa"
                                       value="{{ old('nama_instansi') ?: $profile['instansi'] }}"
                                       class="{{ $errors->has('nama_instansi') ? $inputErr : $inputOk }}">
                                @error('nama_instansi') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>

                            {{-- Nama penanggung jawab --}}
                            <div>
                                <label for="pic_nama" class="{{ $label }}">Nama Penanggung Jawab (PIC) <span class="text-red-500">*</span></label>
                                <input id="pic_nama" name="pic_nama" type="text" required
                                       placeholder="Contoh: Budi Santoso"
                                       value="{{ old('pic_nama') ?: $profile['pic'] }}"
                                       class="{{ $errors->has('pic_nama') ? $inputErr : $inputOk }}">
                                @error('pic_nama') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                                @if (!empty($profile['jabatan']))
                                    <p class="mt-1.5 text-xs text-slate-400">Jabatan PIC: {{ $profile['jabatan'] }}</p>
                                @endif
                            </div>

                            {{-- Nomor kontak --}}
                            <div>
                                <label for="kontak_nomor" class="{{ $label }}">Kontak / No. WhatsApp <span class="text-slate-300 normal-case tracking-normal font-medium">(opsional)</span></label>
                                <input id="kontak_nomor" name="kontak_nomor" type="text"
                                       placeholder="Contoh: 6281234567890"
                                       value="{{ old('kontak_nomor') ?: $profile['telepon'] }}"
                                       class="{{ $errors->has('kontak_nomor') ? $inputErr : $inputOk }}">
                                @error('kontak_nomor') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>

                            {{-- Email --}}
                            <div class="lg:col-span-2">
                                <label for="kontak_email" class="{{ $label }}">Kontak &mdash; Email <span class="text-red-500">*</span></label>
                                <input id="kontak_email" name="kontak_email" type="email" required
                                       placeholder="nama@perusahaan.co.id"
                                       value="{{ old('kontak_email') ?: $profile['email'] }}"
                                       class="{{ $errors->has('kontak_email') ? $inputErr : $inputOk }}">
                                @error('kontak_email') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </section>

                    {{-- == ( STEP 2 : rincian & kebutuhan proyek ) == --}}
                    <section class="bg-white rounded-2xl border border-slate-100 shadow-sm px-7 py-6">
                        <div class="flex items-start gap-3.5 mb-6">
                            <span class="w-8 h-8 rounded-xl bg-[#0B3B82] text-white flex items-center justify-center text-xs font-bold flex-shrink-0 shadow-sm">2</span>
                            <div>
                                <h2 class="text-[15px] font-bold text-[#1E293B] leading-tight">Rincian &amp; Kebutuhan Proyek</h2>
                                <p class="text-xs text-slate-400 mt-0.5">Deskripsikan kebutuhan agar tim dapat menyusun ruang lingkup kerja</p>
                            </div>
                        </div>

                        <div class="space-y-5">
                            {{-- Judul proyek --}}
                            <div>
                                <label for="judul_proyek" class="{{ $label }}">Judul Proyek <span class="text-red-500">*</span></label>
                                <input id="judul_proyek" name="judul_proyek" type="text" required
                                       placeholder="Contoh: Sistem Informasi Manajemen Proyek Teaching Factory"
                                       value="{{ old('judul_proyek') }}"
                                       class="{{ $errors->has('judul_proyek') ? $inputErr : $inputOk }}">
                                @error('judul_proyek') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>

                            {{-- Kategori proyek (dropdown dari master data /categories) --}}
                            <div>
                                <label for="kategori_id" class="{{ $label }}">Kategori Proyek <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <select id="kategori_id" name="kategori_id" required
                                            class="{{ $errors->has('kategori_id') ? $inputErr : $inputOk }} appearance-none pr-10 cursor-pointer">
                                        @foreach ($categories as $cat)
                                            <option value="{{ $cat['id'] }}" @selected((string) $selectedKategori === (string) $cat['id'])>
                                                {{ $cat['name'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <svg class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"
                                         fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                                    </svg>
                                </div>
                                <p class="mt-1.5 text-[11px] text-slate-400">Daftar kategori mengikuti master data TEVARA.</p>
                                @if (empty($categories))
                                    <p class="mt-1.5 text-xs text-red-500" role="alert">Kategori proyek belum dapat dimuat dari database. Silakan coba lagi nanti.</p>
                                @endif
                                @error('kategori_id') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>

                            {{-- Ringkasan kebutuhan --}}
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="ringkasan" class="text-[10.5px] font-bold tracking-wide uppercase text-slate-400">Ringkasan Kebutuhan Proyek <span class="text-red-500">*</span></label>
                                    <span class="text-[11px] font-semibold text-slate-500"
                                          x-text="ringkasan.length + '/500 karakter maksimum'">0/500 karakter maksimum</span>
                                </div>
                                <textarea id="ringkasan" name="ringkasan" rows="4" required maxlength="500"
                                          x-model="ringkasan"
                                          placeholder="Uraikan kebutuhan utama proyek, maksimal 500 karakter."
                                          class="{{ $errors->has('ringkasan') ? $inputErr : $inputOk }}">{{ old('ringkasan') }}</textarea>
                                @error('ringkasan') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>

                            {{-- Target pengguna --}}
                            <div>
                                <label for="target_pengguna" class="{{ $label }}">Target Pengguna <span class="text-red-500">*</span></label>
                                <textarea id="target_pengguna" name="target_pengguna" rows="2" required
                                          placeholder="Siapa yang akan memakai hasil proyek, misalnya: staff operasional, pelanggan, atau siswa."
                                          class="{{ $errors->has('target_pengguna') ? $inputErr : $inputOk }}">{{ old('target_pengguna') }}</textarea>
                                @error('target_pengguna') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </section>

                    {{-- == ( STEP 3 : skema pengelolaan, garansi, & layanan pemeliharaan ) == --}}
                    <section class="bg-white rounded-2xl border border-slate-100 shadow-sm px-7 py-6">
                        <div class="flex items-start gap-3.5 mb-6">
                            <span class="w-8 h-8 rounded-xl bg-[#0B3B82] text-white flex items-center justify-center text-xs font-bold flex-shrink-0 shadow-sm">3</span>
                            <div>
                                <h2 class="text-[15px] font-bold text-[#1E293B] leading-tight">Skema Pengelolaan, Garansi, &amp; Layanan Pemeliharaan</h2>
                                <p class="text-xs text-slate-400 mt-0.5">Tentukan kepemilikan source code, masa garansi perbaikan bug, dan paket pemeliharaan berkala</p>
                            </div>
                        </div>

                        <div class="space-y-6">
                            {{-- Pertanyaan 3A: Skema Penyerahan (Delivery Type) --}}
                            <div>
                                <label class="{{ $label }}">Skema Penyerahan &amp; Pengelolaan Produk <span class="text-red-500">*</span></label>
                                <p class="text-[11px] text-slate-400 mb-3">Pilih apakah sistem akan diserahkan mandiri ke klien atau dikelola penuh oleh infrastruktur TEVARA.</p>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    {{-- Opsi 1: source_code --}}
                                    <label class="relative flex items-start gap-3.5 p-4 rounded-xl border cursor-pointer transition"
                                           :class="deliveryType === 'source_code' ? 'border-[#0B3B82] bg-[#EAF3FF]/40 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white'">
                                        <input type="radio" name="delivery_type" value="source_code" x-model="deliveryType" class="mt-1 text-[#0B3B82] focus:ring-[#0B3B82]">
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-[#1E293B]">Diserahkan ke Klien (Source Code)</p>
                                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                Seluruh source code, aset, dan hak operasional diserahkan mandiri kepada pihak klien. Tim TEVARA tetap bertanggung jawab memberikan garansi perbaikan bug dan layanan maintenance selama masa aktif.
                                            </p>
                                        </div>
                                    </label>

                                    {{-- Opsi 2: tefa_managed --}}
                                    <label class="relative flex items-start gap-3.5 p-4 rounded-xl border cursor-pointer transition"
                                           :class="deliveryType === 'tefa_managed' ? 'border-[#0B3B82] bg-[#EAF3FF]/40 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white'">
                                        <input type="radio" name="delivery_type" value="tefa_managed" x-model="deliveryType" class="mt-1 text-[#0B3B82] focus:ring-[#0B3B82]">
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-[#1E293B]">Dikelola Penuh oleh TEVARA</p>
                                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                Infrastruktur server, deployment, pemantauan performa, dan pengelolaan hosting tetap dipegang tim TEVARA Polines.
                                            </p>
                                        </div>
                                    </label>
                                </div>
                                @error('delivery_type') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>

                            {{-- Pertanyaan 3B: Garansi Sistem (Warranty) - Mandatory & Free --}}
                            <div class="pt-5 border-t border-slate-100 space-y-4">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <label for="warranty_months" class="{{ $label }}">1. Garansi Cacat Produk<span class="text-red-500">*</span></label>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            Wajib Bawaan Proyek (Gratis)
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mb-3">Jaminan perbaikan bug bawaan, cacat kode, atau ketidaksesuaian fungsi sistem pasca serah terima (BAST) tanpa biaya tambahan.</p>

                                    <input type="hidden" name="has_warranty" value="1">

                                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                                        <label for="warranty_months" class="block text-xs font-bold text-[#1E293B]">Durasi Garansi Cacat Produk <span class="text-red-500">*</span></label>
                                        <div class="relative max-w-md">
                                            <select id="warranty_months" name="warranty_months"
                                                    x-model="warrantyMonths"
                                                    required
                                                    class="{{ $errors->has('warranty_months') ? $inputErr : $inputOk }} appearance-none pr-10 cursor-pointer bg-white">
                                                <option value="1">1 Bulan</option>
                                                <option value="3">3 Bulan (Standar Rekomendasi)</option>
                                                <option value="6">6 Bulan</option>
                                                <option value="12">12 Bulan (1 Tahun)</option>
                                            </select>
                                            <svg class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"
                                                 fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                                            </svg>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                                            Masa garansi aktif otomatis setelah Berita Acara Serah Terima (BAST) disetujui. Berlaku untuk seluruh skema penyerahan produk.
                                        </p>
                                        @error('warranty_months') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Pertanyaan 3C: Layanan Pemeliharaan (Maintenance) - Dihitung Bulanan, Maks 3 Tahun --}}
                            <div class="pt-5 border-t border-slate-100 space-y-4">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <label for="maintenance_months" class="{{ $label }}">2. Layanan Pemeliharaan Sistem <span class="text-slate-400 normal-case font-medium">(Opsional)</span></label>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-[#EAF3FF] text-[#0B3B82] border border-[#0B3B82]/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#0B3B82]"></span>
                                            Bulanan (Maks. 3 Tahun)
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mb-3">Layanan operasional lanjutan: pemantauan server, update keamanan, backup berkala, dan penyesuaian minor di luar garansi bug.</p>

                                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                                        <label for="maintenance_months" class="block text-xs font-bold text-[#1E293B]">Durasi Pemeliharaan yang Diajukan</label>
                                        <div class="relative max-w-md">
                                            <select id="maintenance_months" name="maintenance_months"
                                                    x-model="maintenanceMonths"
                                                    class="{{ $errors->has('maintenance_months') ? $inputErr : $inputOk }} appearance-none pr-10 cursor-pointer bg-white">
                                                <option value="0">Tidak Ada Tambahan Maintenance (Hanya Garansi)</option>
                                                <option value="3">3 Bulan</option>
                                                <option value="6">6 Bulan</option>
                                                <option value="12">12 Bulan (1 Tahun)</option>
                                                <option value="24">24 Bulan (2 Tahun)</option>
                                                <option value="36">36 Bulan (3 Tahun - Maksimal)</option>
                                            </select>
                                            <svg class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"
                                                 fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                                            </svg>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                                            Kontrak pemeliharaan dihitung dalam satuan bulan (maksimal 36 bulan). Kebutuhan SLA dan rincian biaya dapat disepakati bersama Pengurus TeFa pada tahap penyusunan SPK.
                                        </p>
                                        @error('maintenance_months') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- == ( STEP 4 : estimasi & dokumen pendukung ) == --}}
                    <section class="bg-white rounded-2xl border border-slate-100 shadow-sm px-7 py-6">
                        <div class="flex items-start gap-3.5 mb-6">
                            <span class="w-8 h-8 rounded-xl bg-[#0B3B82] text-white flex items-center justify-center text-xs font-bold flex-shrink-0 shadow-sm">4</span>
                            <div>
                                <h2 class="text-[15px] font-bold text-[#1E293B] leading-tight">Estimasi &amp; Dokumen Pendukung</h2>
                                <p class="text-xs text-slate-400 mt-0.5">Tentukan target waktu, anggaran, dan rincian modul yang dibutuhkan</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-x-6 gap-y-5">
                            {{-- Deadline --}}
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="deadline" class="text-[10.5px] font-bold tracking-wide uppercase text-slate-400">Estimasi Deadline <span class="text-red-500">*</span></label>
                                    <span class="text-[10.5px] font-bold text-[#0B3B82] bg-[#EAF3FF] px-2 py-0.5 rounded-full">Min H+30 hari</span>
                                </div>
                                <input id="deadline" name="deadline" type="date" required
                                       min="{{ $deadlineMin }}"
                                       value="{{ old('deadline') ?: $deadlineMin }}"
                                       class="{{ $errors->has('deadline') ? $inputErr : $inputOk }}">
                                @error('deadline') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>

                            {{-- Anggaran --}}
                            <div>
                                <label for="anggaran" class="{{ $label }}">Estimasi Anggaran <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400">Rp</span>
                                    <input id="anggaran" name="anggaran" type="number" min="0" step="100000" required
                                           value="{{ old('anggaran') }}"
                                           placeholder="0"
                                           class="{{ $errors->has('anggaran') ? $inputErr : $inputOk }} pl-11">
                                </div>
                                <p class="mt-2 text-[11px] text-slate-400 leading-relaxed">
                                    Perkiraan budget membantu administrators TeFa menyusun estimasi biaya dan termin pembayaran.
                                </p>
                                @error('anggaran') <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        {{-- Modul proyek --}}
                        <div class="mt-6">
                            <div class="flex items-center justify-between gap-4 mb-3.5">
                                <span class="text-[10.5px] font-bold tracking-wide uppercase text-slate-400">Modul Proyek yang Diminta <span class="text-red-500">*</span></span>
                                <button type="button" id="tambah-modul"
                                        @click="addModule()"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-[#0B3B82] px-3 py-1.5 text-[11.5px] font-bold text-[#0B3B82] hover:bg-[#EAF3FF] transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                    Tambah Modul Proyek
                                </button>
                            </div>

                            <input type="hidden" name="modul" :value="JSON.stringify(modules)">

                            <div class="space-y-4">
                                <template x-for="(mod, i) in modules" :key="i">
                                    <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4">
                                        <div class="flex items-start gap-3">
                                            <span class="shrink-0 mt-1 text-[10px] font-extrabold tracking-wide text-[#0B3B82] bg-[#EAF3FF] px-2 py-1 rounded-md"
                                                  x-text="'MODUL ' + (i + 1)">MODUL 1</span>
                                            <div class="flex-1 min-w-0 space-y-3">
                                                <div>
                                                    <label class="block text-[11px] font-bold text-[#1E293B] mb-1.5" :for="'modul-judul-' + i">Komponen Proyek</label>
                                                    <input :id="'modul-judul-' + i" type="text" x-model="mod.judul"
                                                           placeholder="Contoh: Modul Autentikasi & Manajemen Role"
                                                           class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:outline-none focus:border-[#0B3B82] focus:ring-2 focus:ring-[#0B3B82]/15 transition">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-bold text-[#1E293B] mb-1.5" :for="'modul-deskripsi-' + i">Deskripsi Modul</label>
                                                    <textarea :id="'modul-deskripsi-' + i" rows="2" x-model="mod.deskripsi"
                                                              placeholder="Jelaskan singkat apa yang harus dikerjakan pada modul ini."
                                                              class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:outline-none focus:border-[#0B3B82] focus:ring-2 focus:ring-[#0B3B82]/15 transition"></textarea>
                                                </div>
                                            </div>
                                            <button type="button" @click="removeModule(i)"
                                                    class="shrink-0 mt-1 p-2 rounded-lg text-red-500 hover:text-red-600 hover:bg-red-50 transition cursor-pointer"
                                                    :aria-label="'Hapus modul ' + (i + 1)">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            @error('modul') <p class="mt-2 text-xs text-red-500">{{ $message }}</p> @enderror
                            @error('modul.*.judul') <p class="mt-2 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </section>

                </div>

                {{-- == ( sticky action bar ) == --}}
                <div class="sticky bottom-0 -mx-8 px-8 py-4 mt-6 bg-white/90 backdrop-blur border-t border-slate-200 flex items-center justify-between gap-6">
                    <p class="flex items-center gap-2 text-xs text-slate-400">
                        <svg class="w-4 h-4 flex-shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                        Pengajuan diteruskan ke administrators TEVARA untuk ditinjau
                    </p>
                    <button type="submit" @disabled(empty($categories))
                            class="inline-flex items-center gap-2 rounded-xl bg-[#0B3B82] px-6 py-3 text-sm font-bold text-white hover:bg-[#0a3372] transition shadow-sm shadow-[#0B3B82]/25 cursor-pointer">
                        Ajukan Proyek Sekarang
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </button>
                </div>

            </main>
        </form>
    </div>
</div>

</body>
</html>
