<?php

namespace App\Services;

use App\Models\WargaModel;
use App\Models\PetugasModel;
use App\Models\UserModel;
use App\Models\TransaksiJimpitModel;

class DashboardService
{
    protected $wargaModel;
    protected $petugasModel;
    protected $userModel;
    protected $transaksiModel;

    public function __construct()
    {
        $this->wargaModel = new WargaModel();
        $this->petugasModel = new PetugasModel();
        $this->userModel = new UserModel();
        $this->transaksiModel = new TransaksiJimpitModel();
    }

    /**
     * Mengambil data statistik untuk dashboard admin
     */
    public function getAdminStats(): array
    {
        $today = date('Y-m-d');
        $db = \Config\Database::connect();

        // 1. Total warga aktif
        $totalWarga = $this->wargaModel->where('status_aktif', 1)->countAllResults();
        $totalPetugas = $this->petugasModel->countAllResults();
        $totalBendahara = $this->userModel->where('role', 'bendahara')->countAllResults();

        // 2. Statistik per RT
        $rtStats = [];
        foreach (['01', '02'] as $rt) {
            // Warga aktif di RT ini
            $totalWargaRt = $this->wargaModel
                ->where('rt', $rt)
                ->where('status_aktif', 1)
                ->countAllResults();

            // Warga yang sudah ditarik hari ini di RT ini
            $sudahDitarik = $db->table('transaksi_jimpit t')
                ->join('warga w', 'w.id = t.warga_id')
                ->where('t.tanggal', $today)
                ->where('w.rt', $rt)
                ->where('w.deleted_at IS NULL', null, false)
                ->countAllResults();

            // Nominal jimpitan hari ini di RT ini
            $nominalRow = $db->table('transaksi_jimpit t')
                ->select('SUM(t.nominal) as total')
                ->join('warga w', 'w.id = t.warga_id')
                ->where('t.tanggal', $today)
                ->where('w.rt', $rt)
                ->where('w.deleted_at IS NULL', null, false)
                ->get()->getRowArray();
            $nominalRt = (float) ($nominalRow['total'] ?? 0.00);

            $rtStats['rt_' . $rt] = [
                'rt'                => $rt,
                'total_warga'       => $totalWargaRt,
                'sudah_ditarik'     => $sudahDitarik,
                'belum_ditarik'     => max(0, $totalWargaRt - $sudahDitarik),
                'jimpitan_hari_ini' => $nominalRt,
            ];
        }

        // 3. Total keseluruhan hari ini & total kas keseluruhan
        $jimpitanHariIni = $this->transaksiModel->selectSum('nominal')->where('tanggal', $today)->first();
        $nominalHariIni = (float) ($jimpitanHariIni['nominal'] ?? 0.00);

        $jimpitanKeseluruhan = $this->transaksiModel->selectSum('nominal')->first();
        $nominalKeseluruhan = (float) ($jimpitanKeseluruhan['nominal'] ?? 0.00);

        // Hitung total pengeluaran dari tabel cash_expenses
        $cashExpenseModel = new \App\Models\CashExpenseModel();
        $pengeluaranRow = $cashExpenseModel->selectSum('amount')->first();
        $totalPengeluaran = (float) ($pengeluaranRow['amount'] ?? 0.00);
        $saldoKas = $nominalKeseluruhan - $totalPengeluaran;

        $rumahSudah = $this->transaksiModel->where('tanggal', $today)->countAllResults();
        $rumahBelum = max(0, $totalWarga - $rumahSudah);

        return [
            'total_warga'                  => $totalWarga,
            'total_petugas'                => $totalPetugas,
            'total_bendahara'              => $totalBendahara,
            'jimpitan_hari_ini'            => $nominalHariIni,
            'total_jimpitan_keseluruhan'   => $nominalKeseluruhan,
            'total_pemasukan'              => $nominalKeseluruhan,
            'total_pengeluaran'            => $totalPengeluaran,
            'saldo_kas'                    => $saldoKas,
            'rumah_sudah_diambil_hari_ini' => $rumahSudah,
            'rumah_belum_diambil_hari_ini' => $rumahBelum,
            'per_rt'                       => $rtStats,
        ];
    }


    /**
     * Mengambil data statistik untuk dashboard petugas
     */
    public function getPetugasStats(int $userId): array
    {
        $today = date('Y-m-d');

        // Cari petugas_id dari user_id yang sedang login
        $petugas = $this->petugasModel->where('user_id', $userId)->first();
        if (!$petugas) {
            throw new \Exception('Akun Anda bukan petugas yang terdaftar');
        }
        $petugasId = (int) $petugas['id'];

        // 1. Total nominal jimpitan petugas ini hari ini
        $jimpitanHariIni = $this->transaksiModel
            ->selectSum('nominal')
            ->where('petugas_id', $petugasId)
            ->where('tanggal', $today)
            ->first();
        $nominalHariIni = (float) ($jimpitanHariIni['nominal'] ?? 0.00);

        // 2. Total seluruh jimpitan petugas ini
        $jimpitanSeluruh = $this->transaksiModel
            ->selectSum('nominal')
            ->where('petugas_id', $petugasId)
            ->first();
        $nominalSeluruh = (float) ($jimpitanSeluruh['nominal'] ?? 0.00);

        // 3. Ambil data statistik umum admin untuk visualisasi Aktivitas Penarikan Hari Ini & Kas
        $adminStats = $this->getAdminStats();

        // 4. Riwayat scan hari ini oleh petugas ini, diurutkan berdasarkan jam_scan terbaru
        $db = \Config\Database::connect();
        $riwayat = $db->table('transaksi_jimpit t')
            ->select('t.id, t.jam_scan, t.status, t.nominal, w.nomor_warga, w.nama as nama_warga, w.no_rumah')
            ->join('warga w', 'w.id = t.warga_id')
            ->where('t.petugas_id', $petugasId)
            ->where('t.tanggal', $today)
            ->orderBy('t.jam_scan', 'DESC')
            ->get()
            ->getResultArray();

        return [
            'total_jimpitan_hari_ini'      => $nominalHariIni,
            'total_seluruh_jimpitan_saya'  => $nominalSeluruh,
            'total_jimpitan_keseluruhan'   => $adminStats['total_jimpitan_keseluruhan'],
            'rumah_sudah_diambil_hari_ini' => $adminStats['rumah_sudah_diambil_hari_ini'],
            'rumah_belum_diambil_hari_ini' => $adminStats['rumah_belum_diambil_hari_ini'],
            'per_rt'                        => $adminStats['per_rt'],
            'riwayat_scan_hari_ini'        => $riwayat
        ];
    }

    /**
     * Mengambil data statistik untuk dashboard bendahara
     */
    public function getBendaharaStats(): array
    {
        $today = date('Y-m-d');
        $currentYear = (int) date('Y');

        // 1. Total nominal jimpitan hari ini
        $jimpitanHariIni = $this->transaksiModel
            ->selectSum('nominal')
            ->where('tanggal', $today)
            ->first();
        $nominalHariIni = (float) ($jimpitanHariIni['nominal'] ?? 0.00);

        // 2. Total nominal jimpitan keseluruhan
        $jimpitanKeseluruhan = $this->transaksiModel
            ->selectSum('nominal')
            ->first();
        $nominalKeseluruhan = (float) ($jimpitanKeseluruhan['nominal'] ?? 0.00);

        // 3. Jumlah transaksi hari ini (total scan)
        $jumlahTransaksi = $this->transaksiModel
            ->where('tanggal', $today)
            ->countAllResults();

        // 4. Jumlah warga membayar hari ini (status = 'ada')
        $wargaMembayar = $this->transaksiModel
            ->where('tanggal', $today)
            ->where('status', 'ada')
            ->countAllResults();

        // 5. Jumlah warga tidak membayar hari ini (status = 'tidak_ada')
        $wargaTidakMembayar = $this->transaksiModel
            ->where('tanggal', $today)
            ->where('status', 'tidak_ada')
            ->countAllResults();

        // 6. Statistik jimpitan per bulan untuk tahun berjalan
        $db = \Config\Database::connect();
        $monthlyData = $db->table('transaksi_jimpit')
            ->select('MONTH(tanggal) as bulan_num, SUM(nominal) as total')
            ->where('YEAR(tanggal)', $currentYear)
            ->groupBy('MONTH(tanggal)')
            ->get()
            ->getResultArray();

        $lookup = [];
        foreach ($monthlyData as $row) {
            $lookup[(int)$row['bulan_num']] = (float)$row['total'];
        }

        $bulanNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $chartData = [];
        for ($m = 1; $m <= 12; $m++) {
            $chartData[] = [
                'bulan_num'  => $m,
                'bulan_nama' => $bulanNames[$m],
                'total'      => $lookup[$m] ?? 0.00
            ];
        }

        return [
            'total_jimpitan_hari_ini'               => $nominalHariIni,
            'total_jimpitan_keseluruhan'            => $nominalKeseluruhan,
            'jumlah_transaksi_hari_ini'             => $jumlahTransaksi,
            'jumlah_warga_membayar_hari_ini'       => $wargaMembayar,
            'jumlah_warga_tidak_membayar_hari_ini' => $wargaTidakMembayar,
            'statistik_bulanan'                     => $chartData
        ];
    }
}
