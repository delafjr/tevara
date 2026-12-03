<?php

namespace App\Support;

/**
 * Pemetaan label status ke Bahasa Indonesia yang konsisten.
 *
 * Dipakai oleh seluruh halaman aplikasi agar istilah status
 * tidak lagi bercampur antara Bahasa Inggris dan Bahasa Indonesia.
 */
final class StatusLabel
{
    /**
     * Normalisasi nilai status menjadi key yang mudah dicocokkan.
     */
    private static function key(string|int|null $status): string
    {
        $normalized = strtolower(trim((string) $status));
        $normalized = str_replace(['_', '-'], ' ', $normalized);

        return preg_replace('/\s+/', ' ', $normalized) ?? '';
    }

    /**
     * Label status umum (proposal, projek, tiket, pengajuan, dsb).
     */
    public static function label(string|int|null $status): string
    {
        if ($status === null || trim((string) $status) === '') {
            return '—';
        }

        $key = self::key($status);

        return match ($key) {
            // Status proposal / projek
            'draft'                                    => 'Draft',
            'submitted', 'diajukan'                    => 'Diajukan',
            'under review', 'review', 'ditinjau'       => 'Sedang Ditinjau',
            'revision required', 'revision', 'improvement', 'perlu revisi' => 'Perlu Revisi',
            'approved', 'disetujui'                    => 'Disetujui',
            'rejected', 'ditolak'                      => 'Ditolak',
            'active', 'berjalan', 'aktif'              => 'Aktif',
            'testing', 'uji', 'pengujian'              => 'Pengujian',
            'siap diuji'                               => 'Siap Diuji',
            'handover', 'serah terima'                 => 'Serah Terima',
            'completed', 'selesai', 'done'             => 'Selesai',
            'cancelled', 'canceled', 'dibatalkan'      => 'Dibatalkan',
            'menunggu validasi'                        => 'Menunggu Validasi',

            // Status pembayaran
            'paid', 'lunas'                            => 'Lunas',
            'verified', 'terverifikasi'                => 'Terverifikasi',
            'pending', 'menunggu'                      => 'Menunggu',
            'pending review'                           => 'Menunggu Pemeriksaan',
            'waiting payment', 'menunggu pembayaran'   => 'Menunggu Pembayaran',

            // Status review UAT
            'needs improvement'                        => 'Perlu Perbaikan',
            'ready for retest'                         => 'Siap Diuji Ulang',

            // Hasil UAT
            'passed', 'lulus'                          => 'Lulus',
            'failed', 'tidak lulus'                    => 'Tidak Lulus',
            'partial', 'sebagian'                      => 'Sebagian',

            // Status tiket maintenance
            'open', 'terbuka'                          => 'Terbuka',
            'in progress', 'sedang dikerjakan'         => 'Sedang Dikerjakan',
            'resolved'                                 => 'Selesai',
            'offered'                                  => 'Menunggu Klien',

            // Tingkat keparahan bug
            'critical'                                 => 'Kritis',
            'major'                                    => 'Berat',
            'minor'                                    => 'Ringan',
            'bug found'                                => 'Ada Masalah',

            // Status task
            'todo'                                     => 'Belum Dikerjakan',

            // Status lain
            'proposal', 'pengajuan'                    => 'Pengajuan',
            'maintenance', 'pemeliharaan'              => 'Pemeliharaan',
            'expired', 'kedaluwarsa'                   => 'Kedaluwarsa',
            'inactive', 'tidak aktif'                  => 'Tidak Aktif',

            // ID status proposal (1-10)
            '1' => 'Draft',
            '2' => 'Diajukan',
            '3' => 'Sedang Ditinjau',
            '4' => 'Perlu Revisi',
            '5' => 'Disetujui',
            '6' => 'Ditolak',
            '7' => 'Aktif',
            '8' => 'Pengujian',
            '9' => 'Serah Terima',
            '10' => 'Selesai',

            default => ucfirst($key),
        };
    }

    /**
     * Label status pembayaran (konteks termin/tagihan).
     */
    public static function payment(string|int|null $status): string
    {
        return match (self::key($status)) {
            'paid', 'verified', 'lunas', 'terverifikasi' => 'Terverifikasi',
            'pending', 'menunggu'                        => 'Menunggu Verifikasi',
            'rejected', 'ditolak'                        => 'Ditolak',
            default                                      => self::label($status),
        };
    }
}
