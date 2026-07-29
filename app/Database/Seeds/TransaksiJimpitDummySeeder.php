<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * TransaksiJimpitDummySeeder
 *
 * Membuat transaksi jimpitan dummy yang realistis untuk:
 * - Mei 2024  (31 hari)
 * - Juni 2024 (30 hari)
 *
 * Karakteristik data yang dibuat:
 * - Sebagian besar warga membayar rutin (>80% hari)
 * - Beberapa warga jarang bayar (mewakili yang minus)
 * - Satu warga (row ke-3 RT01) tidak bayar sama sekali di beberapa hari
 * - Nominal default 500, beberapa warga ada yang 1000 (2× tarif)
 * - Input method campuran: qr dan manual
 * - jam_scan bervariasi pagi - sore
 *
 * Jalankan: php spark db:seed TransaksiJimpitDummySeeder
 */
class TransaksiJimpitDummySeeder extends Seeder
{
    // Nominal default per hari
    private const NOMINAL = 500.00;

    public function run()
    {
        // ── Ambil semua warga aktif ─────────────────────────────────────────
        $wargaList = $this->db->table('warga')
            ->where('status_aktif', 1)
            ->where('deleted_at IS NULL')
            ->like('nomor_warga', 'WRG', 'after')
            ->orderBy('rt', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($wargaList)) {
            echo "Tidak ada warga. Jalankan WargaDummySeeder terlebih dahulu.\n";
            return;
        }

        // ── Ambil ID petugas ───────────────────────────────────────────────
        $petugasList = $this->db->table('petugas')
            ->select('petugas.id')
            ->where('petugas.deleted_at IS NULL')
            ->get()
            ->getResultArray();

        if (empty($petugasList)) {
            echo "Tidak ada petugas. Jalankan WargaDummySeeder terlebih dahulu.\n";
            return;
        }

        $petugasIds = array_column($petugasList, 'id');

        // Cek apakah sudah ada transaksi untuk warga dummy
        if (!empty($wargaList)) {
            $firstWargaId = $wargaList[0]['id'];
            $existingTx = $this->db->table('transaksi_jimpit')
                ->where('warga_id', $firstWargaId)
                ->countAllResults();
            if ($existingTx > 0) {
                echo "Transaksi dummy sudah ada. Lewati seeder ini.\n";
                return;
            }
        }

        // ── Generate transaksi untuk Mei & Juni 2024 ───────────────────────
        $bulanList = [
            ['tahun' => 2024, 'bulan' => 5,  'hari' => 31],
            ['tahun' => 2024, 'bulan' => 6,  'hari' => 30],
        ];

        $batch = [];
        $wargaCount = count($wargaList);

        foreach ($bulanList as $periode) {
            $tahun = $periode['tahun'];
            $bulan = $periode['bulan'];
            $maxHari = $periode['hari'];

            foreach ($wargaList as $idx => $warga) {
                $wargaId = $warga['id'];

                // Tentukan "profil bayar" warga berdasarkan indeks
                $profilBayar = $this->getProfilBayar($idx, $wargaCount);

                for ($hari = 1; $hari <= $maxHari; $hari++) {
                    $tanggal = sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);

                    // Tentukan apakah warga ini bayar pada hari ini
                    $isPaid = $this->shouldPay($profilBayar, $hari);
                    
                    // Pilih petugas secara bergilir
                    $petugasId = $petugasIds[$hari % count($petugasIds)];

                    // Nominal selalu 500 per hari
                    $nominal = self::NOMINAL;

                    // Input method: mayoritas QR, sebagian manual
                    $inputMethod = ($hari % 8 === 0 || $idx % 9 === 0) ? 'manual' : 'qr';

                    // Jam scan realistis: 06:00 – 11:30
                    $jamScan = $this->randomJam($hari, $idx);

                    $now = sprintf('%04d-%02d-%02d %s', $tahun, $bulan, $hari, $jamScan) ;

                    $batch[] = [
                        'warga_id'     => $wargaId,
                        'petugas_id'   => $petugasId,
                        'tanggal'      => $tanggal,
                        'nominal'      => $isPaid ? $nominal : 0,
                        'status'       => $isPaid ? 'ada' : 'tidak_ada',
                        'input_method' => $isPaid ? $inputMethod : 'manual',
                        'jam_scan'     => $jamScan, // selalu ada, sama untuk ada/tidak_ada
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];

                    // Insert dalam batch 500 untuk efisiensi
                    if (count($batch) >= 500) {
                        $this->db->table('transaksi_jimpit')->insertBatch($batch);
                        $batch = [];
                    }
                }
            }
        }

        // Insert sisa
        if (!empty($batch)) {
            $this->db->table('transaksi_jimpit')->insertBatch($batch);
        }

        $total = $this->db->table('transaksi_jimpit')->countAllResults();
        echo "Selesai! Total {$total} transaksi jimpitan berhasil dibuat.\n";
    }

    /**
     * Menentukan profil bayar warga.
     *
     * Profil:
     * - 'rajin'  : bayar hampir setiap hari (80-95%)
     * - 'normal' : bayar sebagian besar hari (60-80%)
     * - 'jarang' : sering bolong (30-60%)
     * - 'absen'  : sangat jarang (10-30%) — representasi warga bermasalah
     */
    private function getProfilBayar(int $idx, int $total): string
    {
        // 70% rajin, 20% normal, 8% jarang, 2% absen
        $mod = $idx % 50;
        if ($mod < 35) return 'rajin';
        if ($mod < 45) return 'normal';
        if ($mod < 49) return 'jarang';
        return 'absen';
    }

    /**
     * Apakah warga bayar pada hari ini, berdasarkan profil?
     */
    private function shouldPay(string $profil, int $hari): bool
    {
        // Gunakan deterministic pseudo-random berdasarkan hari
        // agar data konsisten setiap kali seeder dijalankan
        $seed = crc32("{$profil}_{$hari}") % 100;
        if ($seed < 0) $seed += 100;

        return match($profil) {
            'rajin'  => $seed < 90,
            'normal' => $seed < 72,
            'jarang' => $seed < 48,
            'absen'  => $seed < 22,
            default  => true,
        };
    }

    /**
     * Menghasilkan jam scan yang realistis (06:00 – 11:30)
     * deterministic berdasarkan hari & idx warga.
     */
    private function randomJam(int $hari, int $idx): string
    {
        $totalMenit = (($hari * 37 + $idx * 13) % 330); // 0 – 329 menit
        $jam   = 6 + intdiv($totalMenit, 60);
        $menit = $totalMenit % 60;
        $detik = ($hari * $idx) % 60;
        return sprintf('%02d:%02d:%02d', $jam, $menit, $detik);
    }
}
