<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JurusanWorkflowPageTest extends TestCase
{
    private function sessionJurusan(): array
    {
        return [
            'api_token' => 'dummy-token',
            'user' => [
                'id' => 15,
                'name' => 'Jurusan Teknik Elektro',
                'email' => 'jurusan.te@polines.ac.id',
                'phone_number' => '6281234567890',
                'company_name' => 'Jurusan Teknik Elektro',
                'roles' => ['jurusan'],
                'is_pm' => false,
            ],
            'active_role' => 'jurusan',
        ];
    }

    public function test_ajukan_proyek_jurusan_merender_sidebar_dan_menyimpan_ke_route_jurusan(): void
    {
        Http::fake([
            '*/api/v1/users/company' => Http::response([
                'success' => true,
                'data' => [
                    'name' => 'Jurusan Teknik Elektro',
                    'email' => 'jurusan.te@polines.ac.id',
                    'no_hp' => '6281234567890',
                    'company_name' => 'Jurusan Teknik Elektro',
                    'role' => 'jurusan',
                ],
            ]),
            '*/api/v1/categories' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'name' => 'Web'],
                ],
            ]),
            '*/api/v1/proposals' => Http::response(['id' => 701], 201),
        ]);

        $response = $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.ajukan-proyek'));

        $response->assertOk()
            ->assertSee('Ajukan Proyek')
            ->assertSee(route('jurusan.ajukan-proyek.store'), false)
            ->assertSee(route('jurusan.projek-saya'), false)
            ->assertSee(route('jurusan.bast'), false)
            ->assertSee(route('jurusan.tagihan'), false)
            ->assertSee(route('jurusan.maintenance'), false)
            ->assertDontSee('/klien/projek-saya', false)
            ->assertDontSee('/klien/tagihan', false);

        $storeResponse = $this->withSession($this->sessionJurusan())
            ->post(route('jurusan.ajukan-proyek.store'), [
                'nama_instansi' => 'Jurusan Teknik Elektro',
                'pic_nama' => 'Jurusan Teknik Elektro',
                'kontak_email' => 'jurusan.te@polines.ac.id',
                'judul_proyek' => 'Sistem Inventaris Lab Elektro',
                'kategori_id' => 1,
                'delivery_type' => 'tefa_managed',
                'warranty_months' => 3,
                'ringkasan' => 'Aplikasi pencatatan alat laboratorium jurusan.',
                'target_pengguna' => 'Teknisi dan mahasiswa elektro',
                'deadline' => now()->addDays(45)->toDateString(),
                'anggaran' => 15000000,
                'modul' => json_encode([
                    ['judul' => 'Manajemen Alat', 'deskripsi' => 'CRUD data alat lab'],
                ]),
            ]);

        $storeResponse->assertRedirect(route('jurusan.ajukan-proyek'))
            ->assertSessionHas('success');
    }

    public function test_projek_saya_jurusan_memfilter_banner_bast_dan_revisi_tanpa_minlength(): void
    {
        Http::fake([
            '*proposals/mine' => Http::response([
                [
                    'id' => 701,
                    'proposal_code' => 'PRSL-2026-701',
                    'project_code' => 'PRJ-2026/701',
                    'title' => 'Sistem Siap BAST',
                    'status' => 'Handover',
                    'category_name' => 'Web',
                    'bast_prepared' => true,
                    'bast_eligible' => true,
                    'client_approved' => false,
                    'bast_number' => 'BAST/TEFA/2026/701',
                    'handover_deliverables' => [
                        ['name' => 'App', 'type' => 'digital', 'quantity' => 1, 'unit' => 'paket', 'condition' => 'good'],
                    ],
                ],
                [
                    'id' => 702,
                    'proposal_code' => 'PRSL-2026-702',
                    'project_code' => 'PRJ-2026/702',
                    'title' => 'Sistem Sudah Disetujui BAST',
                    'status' => 'Completed',
                    'category_name' => 'Web',
                    'bast_prepared' => true,
                    'bast_eligible' => true,
                    'client_approved' => true,
                ],
                [
                    'id' => 703,
                    'proposal_code' => 'PRSL-2026-703',
                    'project_code' => 'PRJ-2026/703',
                    'title' => 'Sistem Belum Siap BAST',
                    'status' => 'Active',
                    'category_name' => 'Web',
                    'bast_prepared' => false,
                    'bast_eligible' => true,
                    'client_approved' => false,
                ],
            ]),
            '*proposals/701' => Http::response([
                'id' => 701,
                'proposal_code' => 'PRSL-2026-701',
                'title' => 'Sistem Siap BAST',
                'background' => 'Ringkasan singkat.',
                'target_audience' => 'Mahasiswa',
                'category_id' => 1,
                'delivery_type' => 'source_code',
                'desired_deadline' => now()->addDays(45)->toDateString(),
                'estimated_budget' => 15000000,
                'status' => ['name' => 'Revision Required'],
                'category' => ['id' => 1, 'name' => 'Web'],
                'modules' => [],
            ]),
            '*/api/v1/categories' => Http::response([
                'success' => true,
                'data' => [['id' => 1, 'name' => 'Web']],
            ]),
        ]);

        $listResponse = $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.projek-saya'));

        $listResponse->assertOk()
            ->assertSee('1 menunggu persetujuan', false)
            ->assertSee(route('jurusan.projek-saya.bast.review', 701), false)
            ->assertDontSee(route('jurusan.projek-saya.bast.review', 702), false)
            ->assertDontSee(route('jurusan.projek-saya.bast.review', 703), false)
            ->assertSee(route('jurusan.projek-saya.detail', 701), false)
            ->assertDontSee('/klien/projek-saya', false);

        $detailResponse = $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.projek-saya.detail', 701));

        $detailResponse->assertOk()
            ->assertSee(route('jurusan.projek-saya.revisi.store', 701), false)
            ->assertDontSee('minlength="100"', false)
            ->assertDontSee('/klien/projek-saya', false);

        $revResponse = $this->withSession($this->sessionJurusan())
            ->post(route('jurusan.projek-saya.revisi.store', 701), [
                'judul_proyek' => 'Sistem Revisi',
                'kategori_id' => 1,
                'delivery_type' => 'source_code',
                'warranty_months' => 3,
                'ringkasan' => 'Ringkasan revisi singkat kurang dari 100 karakter.',
                'target_pengguna' => 'Dosen dan mahasiswa',
                'deadline' => now()->addDays(45)->toDateString(),
                'anggaran' => 15000000,
                'modul' => json_encode([]),
            ]);

        $revResponse->assertRedirect(route('jurusan.projek-saya'));
    }

    public function test_tagihan_uat_bast_dan_maintenance_jurusan_berfungsi_lengkap(): void
    {
        Http::fake([
            '*proposals/mine' => Http::response([
                [
                    'id' => 801,
                    'proposal_code' => 'PRSL-2026-801',
                    'project_code' => 'PRJ-2026/801',
                    'title' => 'Sistem Akademik Jurusan',
                    'status' => 'Handover',
                    'latest_uat_result' => 'PASSED',
                    'uat_signed_off_at' => '2026-11-25T10:00:00+00:00',
                    'bast_eligible' => true,
                    'bast_prepared' => true,
                    'client_approved' => false,
                    'bast_number' => 'BAST/TEFA/2026/801',
                    'warranty' => [
                        'has_warranty' => true,
                        'warranty_months' => 3,
                        'warranty_start_date' => now()->toDateString(),
                        'warranty_end_date' => now()->addMonths(3)->toDateString(),
                    ],
                    'handover_deliverables' => [
                        ['name' => 'App', 'type' => 'digital', 'quantity' => 1, 'unit' => 'unit', 'condition' => 'good'],
                    ],
                ],
                [
                    'id' => 802,
                    'proposal_code' => 'PRSL-2026-802',
                    'project_code' => 'PRJ-2026/802',
                    'title' => 'Sistem Maintenance Jurusan',
                    'status' => 'Completed',
                    'latest_uat_result' => 'PASSED',
                    'uat_signed_off_at' => '2026-11-25T10:00:00+00:00',
                    'bast_eligible' => true,
                    'bast_prepared' => true,
                    'client_approved' => true,
                    'bast_number' => 'BAST/TEFA/2026/802',
                    'warranty' => [
                        'has_warranty' => true,
                        'warranty_months' => 3,
                        'warranty_start_date' => now()->toDateString(),
                        'warranty_end_date' => now()->addMonths(3)->toDateString(),
                    ],
                ],
            ]),
            '*proposals/801' => Http::response([
                'id' => 801,
                'proposal_code' => 'PRSL-2026-801',
                'project_code' => 'PRJ-2026/801',
                'spk_number' => 'SPK/TEFA/2026/801',
                'title' => 'Sistem Akademik Jurusan',
                'total_amount' => 10000000,
                'status' => ['name' => 'Testing'],
                'has_warranty' => true,
                'warranty_months' => 3,
                'warranty_start_date' => now()->toDateString(),
                'warranty_end_date' => now()->addMonths(3)->toDateString(),
                'modules' => [['title' => 'Dashboard', 'description' => 'Halaman utama']],
                'payments' => [[
                    'id' => 901,
                    'invoice_number' => 'INV/2026/000901',
                    'term_sequence' => 1,
                    'amount' => 10000000,
                    'due_date' => now()->addDays(7)->toDateString(),
                    'status' => 'PENDING',
                    'proof_url' => null,
                    'payment_method' => null,
                ]],
            ]),
            '*proposals/801/payments/901/proof' => Http::response(['success' => true], 200),
            '*payments/901/invoice*' => Http::response('%PDF-1.4 INVOICE', 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="invoice-901.pdf"',
            ]),
            '*proposals/801/uat' => Http::response(['success' => true, 'data' => null], 200),
            '*proposals/801/uat/signoff' => Http::response(['success' => true], 200),
            '*proposals/801/handover' => Http::response([
                'success' => true,
                'data' => [
                    'proposal' => [
                        'id' => 801,
                        'title' => 'Sistem Akademik Jurusan',
                        'bast_number' => 'BAST/TEFA/2026/801',
                        'has_warranty' => true,
                        'warranty_months' => 3,
                        'handover_deliverables' => [],
                        'client_approved' => false,
                    ],
                    'latest_uat' => [
                        'overall_result' => 'PASSED',
                        'signed_off_at' => '2026-11-25T10:00:00+00:00',
                    ],
                    'eligible_for_handover' => true,
                    'awaiting_client_approval' => true,
                ],
            ]),
            '*proposals/801/handover/approve' => Http::response(['success' => true, 'message' => 'BAST disetujui'], 200),
            '*proposals/801/handover/bast' => Http::response('%PDF-1.4 BAST', 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="bast-801.pdf"',
            ]),
            '*proposals/801/maintenance-tickets' => Http::response(['data' => []], 200),
            '*proposals/801/warranty-extensions/12/respond' => Http::response(['success' => true], 200),
            '*proposals/801/warranty-extensions' => Http::response(['data' => []], 200),
            '*proposals/801/modules' => Http::response(['data' => []], 200),
        ]);

        // Tagihan & Pembayaran
        $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.tagihan'))
            ->assertOk()
            ->assertSee('INV/2026/000901')
            ->assertSee(route('jurusan.tagihan.unggah', [801, 901]), false)
            ->assertDontSee('/klien/tagihan', false);

        $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.tagihan.unggah', [801, 901]))
            ->assertOk()
            ->assertSee(route('jurusan.tagihan.upload-proof', [801, 901]), false);

        $this->withSession($this->sessionJurusan())
            ->post(route('jurusan.tagihan.upload-proof', [801, 901]), [
                'payment_date' => now()->toDateString(),
                'payment_method' => 'BANK_TRANSFER',
                'transfer_reference' => 'TRX-JUR-1',
                'proof' => UploadedFile::fake()->create('bukti.png', 20, 'image/png'),
            ])
            ->assertRedirect(route('jurusan.tagihan'));

        $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.tagihan.invoice', 901))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // UAT
        $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.projek-saya.uat', 801))
            ->assertOk()
            ->assertSee(route('jurusan.projek-saya.uat.submit', 801), false)
            ->assertDontSee('/klien/projek-saya', false);

        $this->withSession($this->sessionJurusan())
            ->post(route('jurusan.projek-saya.uat.submit', 801), [
                'client_notes' => 'Berjalan baik',
                'items' => [
                    [
                        'feature_name' => 'Dashboard',
                        'test_scenario' => 'Buka halaman',
                        'result' => 'PASSED',
                    ],
                ],
            ])
            ->assertRedirect(route('jurusan.projek-saya.uat', 801));

        $this->withSession($this->sessionJurusan())
            ->post(route('jurusan.projek-saya.uat.signoff', 801), [
                'client_signoff_name' => 'Ketua Jurusan',
            ])
            ->assertRedirect(route('jurusan.projek-saya.uat', 801));

        // BAST
        $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.bast'))
            ->assertOk()
            ->assertSee(route('jurusan.bast.show', 801), false)
            ->assertDontSee('/klien/bast', false);

        $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.bast.show', 801))
            ->assertOk()
            ->assertSee(route('jurusan.bast.approve', 801), false);

        $this->withSession($this->sessionJurusan())
            ->post(route('jurusan.bast.approve', 801), [
                'client_signoff_name' => 'Ketua Jurusan',
                'client_approved' => '1',
            ])
            ->assertRedirect(route('jurusan.bast.show', 801));

        $this->withSession($this->sessionJurusan())
            ->patch(route('jurusan.projek-saya.bast.approve', 801), [
                'client_signoff_name' => 'Ketua Jurusan',
                'client_approved' => '1',
            ])
            ->assertRedirect(route('jurusan.projek-saya'));

        $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.projek-saya.bast.pdf', 801))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Maintenance, Perpanjangan, & Tambah Modul
        $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.maintenance'))
            ->assertOk()
            ->assertSee(route('jurusan.maintenance.detail', 802), false)
            ->assertDontSee('/klien/maintenance', false);

        $this->withSession($this->sessionJurusan())
            ->get(route('jurusan.maintenance.detail', 801))
            ->assertOk()
            ->assertSee(route('jurusan.maintenance.report', 801), false)
            ->assertSee(route('jurusan.maintenance.extend', 801), false);

        $this->withSession($this->sessionJurusan())
            ->post(route('jurusan.maintenance.report', 801), [
                'title' => 'Bug Export Excel',
                'description' => 'Kolom tanggal terpotong',
                'priority' => 'medium',
            ])
            ->assertRedirect(route('jurusan.maintenance.detail', 801));

        $this->withSession($this->sessionJurusan())
            ->post(route('jurusan.maintenance.extend', 801), [
                'type' => 'maintenance',
                'months' => 6,
                'notes' => 'Perpanjang maintenance',
            ])
            ->assertRedirect(route('jurusan.maintenance.detail', 801));

        $this->withSession($this->sessionJurusan())
            ->patch(route('jurusan.maintenance.respond', [801, 12]), [
                'response' => 'accept',
            ])
            ->assertRedirect(route('jurusan.tagihan'));

        Http::assertSent(function (ClientRequest $request) {
            return str_contains($request->url(), '/api/v1/proposals/801/handover/approve')
                || str_contains($request->url(), '/api/v1/proposals/801/warranty-extensions/12/respond');
        });
    }
}
