<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class ProjekSayaKlienTest extends TestCase
{
    private function sessionKlien(): array
    {
        return [
            'api_token'   => 'dummy-token',
            'user'        => [
                'id'           => 106,
                'name'         => 'Budi Santoso',
                'email'        => 'budi.santoso@majubersamasentosa.co.id',
                'phone_number' => '6281234567890',
                'company_name' => 'PT. Maju Bersama Sentosa',
                'position'     => 'IT Manager',
                'roles'        => ['klien'],
                'is_pm'        => false,
            ],
            'active_role' => 'klien',
        ];
    }

    public function test_halaman_projek_saya_bisa_diakses_klien(): void
    {
        Http::fake(['*' => Http::response([], 200)]);
        $response = $this->withSession($this->sessionKlien())
            ->get('/klien/projek-saya');

        $response->assertStatus(200);
        $response->assertSee('Daftar');
        $response->assertSee('Projek Saya');
        $response->assertSee('Belum ada projek yang terdaftar di database.');
        $response->assertDontSee('PRJ-2026/014');
        $response->assertDontSee('Dr. Hendra Kusuma, M.T.');
        $response->assertSee('TOTAL PROYEK PORTOFOLIO');
        $response->assertSee('RATA - RATA PROGRES');
        $response->assertSee('0 Modul');
        $response->assertDontSee('Cari kode proyek, judul deliverable, nama dosen');
        $response->assertDontSee('Web Platform');
        $response->assertSee('Persetujuan BAST');
        $response->assertSee('Pengurus TeFa menyiapkan dokumen');
        $response->assertSee('Belum ada BAST yang menunggu persetujuan PIC Klien.');
        $response->assertDontSee('Isi formulir BAST');
    }

    public function test_proyek_dengan_uat_passed_muncul_di_daftar_bast(): void
    {
        Http::fake([
            '*proposals/mine' => Http::response([[
                'id' => 501,
                'project_code' => 'PRJ-2026/501',
                'title' => 'Proyek UAT Lulus',
                'bast_eligible' => true,
                'bast_prepared' => true,
                'bast_number' => 'BAST/TEFA/2026/001',
                'repository_url' => 'https://example.test/repository',
                'documentation_url' => 'handover-documents/api-documentation.pdf',
                'handover_deliverables' => [[
                    'name' => 'Aplikasi inventaris',
                    'type' => 'digital',
                    'quantity' => 1,
                    'unit' => 'aplikasi',
                    'condition' => 'not_applicable',
                    'notes' => 'Akses tersedia melalui repository.',
                ]],
                'maintenance' => ['maintenance_warranty_months' => 3],
            ]], 200),
        ]);

        $response = $this->withSession($this->sessionKlien())
            ->get('/klien/projek-saya');

        $response->assertOk()
            ->assertSee('PRJ-2026/501')
            ->assertSee('Proyek UAT Lulus')
            ->assertSee('BAST/TEFA/2026/001')
            ->assertSee('Tinjau BAST')
            ->assertSee(route('klien.projek-saya.bast.review', 501), false)
            ->assertDontSee('Yang akan diterima')
            ->assertDontSee('Isi formulir BAST');
    }

    public function test_klien_meninjau_bast_di_halaman_terpisah_sebelum_menyetujui(): void
    {
        Http::fake([
            '*proposals/mine' => Http::response([[
                'id' => 501,
                'project_code' => 'PRJ-2026/501',
                'title' => 'Proyek UAT Lulus',
                'bast_prepared' => true,
                'client_approved' => false,
                'bast_number' => 'BAST/TEFA/2026/001',
                'repository_url' => 'https://example.test/repository',
                'documentation_url' => 'handover-documents/api-documentation.pdf',
                'handover_deliverables' => [[
                    'name' => 'Aplikasi inventaris',
                    'type' => 'digital',
                    'quantity' => 1,
                    'unit' => 'aplikasi',
                    'condition' => 'not_applicable',
                    'notes' => 'Akses tersedia melalui repository.',
                ]],
                'maintenance' => ['maintenance_warranty_months' => 3],
            ]], 200),
        ]);

        $this->withSession($this->sessionKlien())
            ->get('/klien/projek-saya/501/bast')
            ->assertOk()
            ->assertSee('Tinjau')
            ->assertSee('Serah Terima')
            ->assertSee('Aplikasi inventaris')
            ->assertSee('Buka Repository Source Code')
            ->assertSee('Setujui BAST')
            ->assertSee(route('klien.projek-saya.bast.approve', 501), false);
    }

    public function test_bast_lama_yang_sudah_disetujui_menampilkan_peringatan_jika_daftar_hasil_belum_tercatat(): void
    {
        Http::fake([
            '*proposals/mine' => Http::response([[
                'id' => 501,
                'project_code' => 'PRJ-2026/501',
                'title' => 'Proyek BAST lama',
                'status' => 'Completed',
                'client_approved' => true,
                'bast_number' => 'BAST/TEFA/2026/001',
            ]], 200),
        ]);

        $this->withSession($this->sessionKlien())
            ->get('/klien/projek-saya')
            ->assertOk()
            ->assertSee('Proyek BAST lama')
            ->assertSee('Completed')
            ->assertSee('0 menunggu persetujuan')
            ->assertDontSee('Tinjau BAST')
            ->assertSee(route('klien.projek-saya.detail', 501), false);
    }

    public function test_daftar_proyek_menggunakan_data_api_dan_menampilkan_spk_terbitan(): void
    {
        Http::fake([
            '*proposals/mine' => Http::response([[
                'id' => 501,
                'project_code' => 'PRJ-2026/501',
                'spk_number' => 'SPK/TEFA/2026/011',
                'contract_file_url' => 'contracts/501-spk-tefa-2026-011.pdf',
                'title' => 'Sistem Inventaris Perusahaan',
                'category' => 'Web',
                'status' => 'Active',
                'overall_progress' => 65,
                'start_date' => '2026-11-01',
                'target_completion_date' => '2027-01-31',
                'pm' => ['name' => 'Dosen Backend', 'nidn' => '123456', 'department' => 'Teknik Informatika'],
                'modules' => [['title' => 'Manajemen Barang', 'description' => 'Master data stok']],
                'team_members' => [['name' => 'Mahasiswa Aktif', 'role' => 'Backend']],
            ]], 200),
        ]);

        $response = $this->withSession($this->sessionKlien())
            ->get('/klien/projek-saya');

        $response->assertOk()
            ->assertSee('PRJ-2026/501')
            ->assertSee('Sistem Inventaris Perusahaan')
            ->assertSee('Dosen Backend')
            ->assertSee('1 mhs')
            ->assertSee('Unduh SPK')
            ->assertSee(route('dokumen.spk', 501), false)
            ->assertDontSee('PRJ-2026/014')
            ->assertDontSee('Sistem Monitoring Rantai Pasok Terpadu');
    }

    public function test_persetujuan_bast_dikirim_ke_api_milik_proposal_klien(): void
    {
        Http::fake([
            '*proposals/501/handover/approve' => Http::response(['success' => true], 200),
        ]);

        $response = $this->withSession($this->sessionKlien())
            ->patch('/klien/projek-saya/501/bast/approve', [
                'client_signoff_name' => 'Klien Tevara',
                'client_approved' => '1',
            ]);

        $response->assertRedirect('/klien/projek-saya')
            ->assertSessionHas('success', 'Persetujuan BAST berhasil dikirim.');
        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && str_ends_with($request->url(), '/proposals/501/handover/approve'));
    }

    public function test_pengurus_menyiapkan_bast_di_halaman_proyek(): void
    {
        Http::fake([
            '*proposals/handover' => Http::response([[
                'id' => 501,
                'project_code' => 'PRJ-2026/501',
                'title' => 'Proyek UAT Lulus',
                'client_name' => 'PT Contoh',
                'latest_uat_result' => 'PASSED',
                'bast_eligible' => true,
                'bast_prepared' => false,
            ]], 200),
        ]);
        $session = [
            'api_token' => 'dummy-token',
            'user' => ['id' => 5, 'name' => 'Pengurus', 'roles' => ['pengurus_tefa']],
            'active_role' => 'pengurus_tefa',
        ];

        $this->withSession($session)
            ->get('/pengurus-tefa/bast')
            ->assertOk()
            ->assertSee('Siapkan BAST')
            ->assertSee(route('pengurus-tefa.bast.prepare.form', 501), false)
            ->assertDontSee('Hasil/barang yang diserahkan');
    }

    public function test_pengurus_mengisi_bast_di_halaman_lanjutan_terpisah(): void
    {
        Http::fake([
            '*proposals/handover' => Http::response([[
                'id' => 501,
                'project_code' => 'PRJ-2026/501',
                'title' => 'Proyek UAT Lulus',
                'latest_uat_result' => 'PASSED',
                'bast_eligible' => true,
                'bast_prepared' => false,
                'client_approved' => false,
            ]], 200),
        ]);
        $session = [
            'api_token' => 'dummy-token',
            'user' => ['id' => 5, 'name' => 'Pengurus', 'roles' => ['pengurus_tefa']],
            'active_role' => 'pengurus_tefa',
        ];

        $this->withSession($session)
            ->get('/pengurus-tefa/bast/501/prepare')
            ->assertOk()
            ->assertSee('Siapkan')
            ->assertSee('Serah Terima')
            ->assertSee('Rincian Hasil')
            ->assertSee('Item Serah Terima')
            ->assertSee('Kirim ke PIC Klien')
            ->assertSee(route('pengurus-tefa.bast.prepare', 501), false);
    }

    public function test_halaman_projek_pengurus_tetap_ke_halaman_semula_dan_bast_punya_menu_sendiri(): void
    {
        Http::fake([
            '*tefa/dashboard' => Http::response([
                'success' => true,
                'data' => [
                    'total_projects' => 1,
                    'running_projects' => 1,
                    'in_review_projects' => 0,
                    'submitted_proposals' => 0,
                    'projects' => [
                        [
                            'id' => 1,
                            'title' => 'Sistem Informasi UMKM',
                            'client_name' => 'PT. ABC Indonesia',
                            'pm_name' => 'Dimas Setiawan',
                            'student_count' => 8,
                            'category' => 'web',
                            'status' => 'Active',
                            'progress' => 75,
                            'deadline' => '2026-10-12',
                        ],
                    ],
                ],
            ], 200),
            '*' => Http::response([], 200),
        ]);

        $session = [
            'api_token' => 'dummy-token',
            'user' => ['id' => 5, 'name' => 'Pengurus', 'roles' => ['pengurus_tefa']],
            'active_role' => 'pengurus_tefa',
        ];

        $this->withSession($session)
            ->get('/pengurus-tefa/projek')
            ->assertOk()
            ->assertSee('Kelola Semua')
            ->assertSee('Sistem Informasi UMKM')
            ->assertSee('href="' . route('pengurus-tefa.bast') . '"', false)
            ->assertDontSee('Serah Terima &amp; BAST', false);
    }

    public function test_pengurus_mengirimkan_isian_bast_dan_lampiran_ke_api(): void
    {
        Http::fake([
            '*proposals/501/handover/prepare' => Http::response(['success' => true], 200),
        ]);
        $session = [
            'api_token' => 'dummy-token',
            'user' => ['id' => 5, 'name' => 'Pengurus', 'roles' => ['pengurus_tefa']],
            'active_role' => 'pengurus_tefa',
        ];

        $this->withSession($session)
            ->post('/pengurus-tefa/proposals/501/bast', [
                'repository_url' => 'https://example.test/repository',
                'documentation_file' => UploadedFile::fake()->create('api-documentation.pdf', 20, 'application/pdf'),
                'user_manual_file' => UploadedFile::fake()->create('panduan.pdf', 20, 'application/pdf'),
                'handover_deliverables' => json_encode([[
                    'name' => 'Aplikasi inventaris',
                    'type' => 'digital',
                    'quantity' => 1,
                    'unit' => 'aplikasi',
                    'condition' => 'not_applicable',
                    'notes' => 'Akses tersedia melalui repository.',
                ]]),
                'user_manual_url' => 'https://example.test/manual',
                'maintenance_warranty_months' => '3',
            ])
            ->assertRedirect('/pengurus-tefa/bast')
            ->assertSessionHas('success', 'BAST berhasil disiapkan untuk persetujuan PIC Klien.');

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/proposals/501/handover/prepare')
            && $request->hasFile('documentation_file')
            && $request->hasFile('user_manual_file')
            && str_contains($request->body(), 'Aplikasi inventaris'));
    }

    public function test_pengurus_dapat_mengunggah_file_pdf_panduan_pengguna_saat_menyiapkan_bast(): void
    {
        Http::fake([
            '*proposals/501/handover/prepare' => Http::response(['success' => true], 200),
        ]);
        $session = [
            'api_token' => 'dummy-token',
            'user' => ['id' => 5, 'name' => 'Pengurus', 'roles' => ['pengurus_tefa']],
            'active_role' => 'pengurus_tefa',
        ];

        $this->withSession($session)
            ->post('/pengurus-tefa/proposals/501/bast', [
                'repository_url' => 'https://example.test/repository',
                'documentation_file' => UploadedFile::fake()->create('api-documentation.pdf', 20, 'application/pdf'),
                'user_manual_file' => UploadedFile::fake()->create('panduan-pengguna.pdf', 50, 'application/pdf'),
                'handover_deliverables' => json_encode([[
                    'name' => 'Aplikasi inventaris',
                    'type' => 'digital',
                    'quantity' => 1,
                    'unit' => 'aplikasi',
                    'condition' => 'not_applicable',
                    'notes' => 'Akses tersedia melalui repository.',
                ]]),
                'maintenance_warranty_months' => '3',
            ])
            ->assertRedirect('/pengurus-tefa/bast')
            ->assertSessionHas('success', 'BAST berhasil disiapkan untuk persetujuan PIC Klien.');

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/proposals/501/handover/prepare')
            && $request->hasFile('documentation_file')
            && $request->hasFile('user_manual_file'));
    }

    public function test_halaman_projek_saya_dicegah_untuk_role_lain(): void
    {
        $this->withSession([
            'api_token'   => 'dummy-token',
            'user'        => ['id' => 1, 'name' => 'Mahasiswa User', 'roles' => ['mahasiswa']],
            'active_role' => 'mahasiswa',
        ])->get('/klien/projek-saya')->assertStatus(403);
    }

    public function test_alias_proyek_saya_redirect_ke_projek_saya(): void
    {
        $response = $this->withSession($this->sessionKlien())
            ->get('/klien/proyek-saya');

        $response->assertRedirect('/klien/projek-saya');
    }

    public function test_detail_projek_active_menampilkan_progress_dan_tim_pelaksana(): void
    {
        Http::fake([
            '*/api/v1/proposals/9' => Http::response([
                'id'                  => 9,
                'proposal_code'       => 'PRSL-2026-009',
                'client_company_name' => 'PT. Maju Bersama Sentosa',
                'title'               => 'Sistem Informasi Manajemen Teaching Factory',
                'background'          => 'Pembuatan sistem informasi manajemen teaching factory terintegrasi.',
                'target_audience'     => 'Pengurus TeFa dan mahasiswa',
                'category_id'         => 1,
                'category'            => ['id' => 1, 'name' => 'Web'],
                'status_id'           => 7,
                'status'              => ['id' => 7, 'name' => 'Active'],
                'desired_deadline'    => '2026-12-15',
                'estimated_budget'    => '30000000.00',
                'overall_progress'    => 62,
                'pm'                  => ['id' => 15, 'name' => 'Dr. Hendra Kusuma, M.T.'],
                'project_teams'       => [
                    [
                        'id'    => 1,
                        'user'  => ['id' => 28, 'name' => 'Aang Kunadi'],
                        'role'  => ['id' => 2, 'name' => 'Frontend'],
                    ],
                    [
                        'id'    => 2,
                        'user'  => ['id' => 29, 'name' => 'Alvian Reza Mahardika'],
                        'role'  => ['id' => 3, 'name' => 'Backend'],
                    ],
                ],
                'client' => [
                    'name'         => 'Budi Santoso',
                    'email'        => 'budi.santoso@majubersamasentosa.co.id',
                    'phone_number' => '6281234567890',
                ],
                'modules' => [
                    ['id' => 1, 'title' => 'Modul Manajemen Proposal', 'description' => 'Pengelolaan proposal proyek.'],
                ],
            ], 200),
            '*/api/v1/categories' => Http::response(['success' => true, 'data' => [['id' => 1, 'name' => 'Web']]], 200),
            '*/api/v1/users/company' => Http::response([
                'success' => true,
                'data'    => [
                    'company_name' => 'PT. Maju Bersama Sentosa',
                    'name'         => 'Budi Santoso',
                    'email'        => 'budi.santoso@majubersamasentosa.co.id',
                    'no_hp'        => '6281234567890',
                ],
            ], 200),
        ]);

        $response = $this->withSession($this->sessionKlien())
            ->get('/klien/projek-saya/9');

        $response->assertOk();
        $response->assertSee('Progres Pengerjaan');
        $response->assertSee('Overall Progress');
        $response->assertSee('62%');
        $response->assertSee('Project Manager');
        $response->assertSee('Dr. Hendra Kusuma, M.T.');
        $response->assertSee('Tim Pelaksana');
        $response->assertSee('Aang Kunadi');
        $response->assertSee('Alvian Reza Mahardika');
        $response->assertSee('Frontend');
        $response->assertSee('Backend');
    }

    public function test_detail_projek_submitted_tidak_menampilkan_progress_dan_tim_pelaksana(): void
    {
        Http::fake([
            '*/api/v1/proposals/9' => Http::response([
                'id'                  => 9,
                'proposal_code'       => 'PRSL-2026-009',
                'client_company_name' => 'PT. Maju Bersama Sentosa',
                'title'               => 'Sistem Informasi Manajemen Teaching Factory',
                'background'          => 'Pembuatan sistem informasi manajemen teaching factory terintegrasi.',
                'category_id'         => 1,
                'category'            => ['id' => 1, 'name' => 'Web'],
                'status_id'           => 2,
                'status'              => ['id' => 2, 'name' => 'Submitted'],
                'desired_deadline'    => '2026-12-15',
                'estimated_budget'    => '30000000.00',
                'client'              => [
                    'name'         => 'Budi Santoso',
                    'email'        => 'budi.santoso@majubersamasentosa.co.id',
                    'phone_number' => '6281234567890',
                ],
                'modules' => [
                    ['id' => 1, 'title' => 'Modul Manajemen Proposal', 'description' => 'Pengelolaan proposal proyek.'],
                ],
            ], 200),
            '*/api/v1/categories' => Http::response(['success' => true, 'data' => [['id' => 1, 'name' => 'Web']]], 200),
            '*/api/v1/users/company' => Http::response([
                'success' => true,
                'data'    => [
                    'company_name' => 'PT. Maju Bersama Sentosa',
                    'name'         => 'Budi Santoso',
                    'email'        => 'budi.santoso@majubersamasentosa.co.id',
                    'no_hp'        => '6281234567890',
                ],
            ], 200),
        ]);

        $response = $this->withSession($this->sessionKlien())
            ->get('/klien/projek-saya/9');

        $response->assertOk();
        $response->assertDontSee('Progres Pengerjaan');
        $response->assertDontSee('Tim Pelaksana');
    }
}
