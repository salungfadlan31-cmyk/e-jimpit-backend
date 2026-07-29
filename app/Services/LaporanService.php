<?php

namespace App\Services;

use App\Models\TransaksiJimpitModel;

class LaporanService
{
    protected $transaksiModel;

    public function __construct()
    {
        $this->transaksiModel = new TransaksiJimpitModel();
    }

    /**
     * Laporan Harian: mengambil ringkasan & detail transaksi pada tanggal tertentu
     */
    public function getLaporanHarian(string $tanggal): array
    {
        $db = \Config\Database::connect();
        $settingsService = new \App\Services\SettingsService();
        $tarif = $settingsService->getNominalDefault();
        $totalWarga = $db->table('warga')->where('deleted_at IS NULL')->where('status_aktif', 1)->countAllResults();

        // Dapatkan daftar RT yang ada di database
        $rts = $db->query("SELECT DISTINCT rt FROM warga WHERE status_aktif = 1 AND deleted_at IS NULL ORDER BY rt ASC")->getResultArray();
        $rtList = array_column($rts, 'rt');
        if (empty($rtList)) {
            $rtList = ['01', '02'];
        }

        $perRt = [];
        $allDetails = [];
        $totalMembayar = 0;
        $totalTidakMembayar = 0;
        $totalNominal = 0.0;
        $totalTransaksi = 0;

        foreach ($rtList as $rt) {
            // Semua warga di RT ini
            $wargaList = $db->query("
                SELECT DISTINCT w.id, w.nama as nama_warga, w.no_rumah, w.rt, w.nomor_warga
                FROM warga w
                WHERE w.rt = ? AND w.status_aktif = 1 AND w.deleted_at IS NULL
                UNION
                SELECT DISTINCT w.id, w.nama as nama_warga, w.no_rumah, w.rt, w.nomor_warga
                FROM warga w
                INNER JOIN transaksi_jimpit t ON t.warga_id = w.id
                WHERE w.rt = ? AND t.tanggal = ? AND w.deleted_at IS NOT NULL
                ORDER BY CAST(no_rumah AS UNSIGNED) ASC, no_rumah ASC, nama_warga ASC
            ", [$rt, $rt, $tanggal])->getResultArray();

            // Ambil transaksi pada tanggal tersebut untuk RT ini
            $txList = $db->table('transaksi_jimpit t')
                ->select('t.warga_id, t.jam_scan, t.status, t.nominal, t.input_method, u.nama as nama_petugas, u.role as user_role')
                ->join('warga w', 'w.id = t.warga_id')
                ->join('petugas p', 'p.id = t.petugas_id', 'left')
                ->join('users u', 'u.id = p.user_id', 'left')
                ->where('w.rt', $rt)
                ->where('t.tanggal', $tanggal)
                ->get()->getResultArray();

            $txMap = [];
            foreach ($txList as $tx) {
                $wid = $tx['warga_id'];
                $inputMethod = $tx['input_method'] ?? 'qr';
                $userRole = $tx['user_role'] ?? '';
                $namaPetugas = $tx['nama_petugas'] ?? '';
                if ($inputMethod === 'manual' || $userRole === 'admin' || strtolower($namaPetugas) === 'admin' || empty($namaPetugas)) {
                    $namaPetugas = 'Admin';
                }

                if ($tx['status'] === 'ada') {
                    $txMap[$wid] = [
                        'status'       => 'ada',
                        'jam_scan'     => $tx['jam_scan'] ?? '-',
                        'nama_petugas' => $namaPetugas,
                        'nominal'      => (float) $tx['nominal'],
                        'input_method' => $inputMethod,
                        'user_role'    => $userRole
                    ];
                } elseif (!isset($txMap[$wid])) {
                    $txMap[$wid] = [
                        'status'       => 'tidak_ada',
                        'jam_scan'     => $tx['jam_scan'] ?? '-',
                        'nama_petugas' => $namaPetugas,
                        'nominal'      => 0.0,
                        'input_method' => $inputMethod,
                        'user_role'    => $userRole
                    ];
                }
            }

            $rtRows = [];
            foreach ($wargaList as $w) {
                $wid = $w['id'];
                $hasTx = isset($txMap[$wid]);
                $st = $hasTx ? $txMap[$wid]['status'] : 'tidak_ada';
                $jam = $hasTx ? $txMap[$wid]['jam_scan'] : '-';
                $petugas = $hasTx ? $txMap[$wid]['nama_petugas'] : '-';
                $nominal = $hasTx ? $txMap[$wid]['nominal'] : 0.0;
                $inputMethod = $hasTx ? ($txMap[$wid]['input_method'] ?? 'qr') : 'qr';
                $userRole = $hasTx ? ($txMap[$wid]['user_role'] ?? '') : '';

                if ($st === 'ada') {
                    $totalMembayar++;
                    $totalNominal += $nominal;
                    $totalTransaksi++;
                } else {
                    $totalTidakMembayar++;
                }

                $item = [
                    'id'           => $wid,
                    'nomor_warga'  => $w['nomor_warga'],
                    'nama_warga'   => $w['nama_warga'],
                    'no_rumah'     => $w['no_rumah'],
                    'rt'           => $w['rt'],
                    'jam_scan'     => $jam,
                    'nama_petugas' => $petugas,
                    'status'       => $st,
                    'nominal'      => $nominal,
                    'input_method' => $inputMethod,
                    'user_role'    => $userRole
                ];

                $rtRows[] = $item;
                $allDetails[] = $item;
            }

            $perRt[$rt] = $rtRows;
        }

        return [
            'tanggal' => $tanggal,
            'summary' => [
                'jumlah_transaksi'            => $totalTransaksi,
                'jumlah_warga_membayar'       => $totalMembayar,
                'jumlah_warga_tidak_membayar' => $totalTidakMembayar,
                'total_nominal'               => $totalNominal,
                'total_nunggak'               => $totalTidakMembayar * $tarif,
                'target'                      => $totalWarga * $tarif,
            ],
            'detail_transaksi' => $allDetails,
            'per_rt'           => $perRt
        ];
    }

    /**
     * Laporan Bulanan: mengambil ringkasan & breakdown harian pada bulan & tahun tertentu
     */
    public function getLaporanBulanan(int $bulan, int $tahun): array
    {
        // Aggregation ringkasan bulanan
        $stats = $this->transaksiModel
            ->select('
                COUNT(id) as jumlah_transaksi,
                SUM(CASE WHEN status = "ada" THEN 1 ELSE 0 END) as warga_membayar,
                SUM(CASE WHEN status = "tidak_ada" THEN 1 ELSE 0 END) as warga_tidak_membayar,
                SUM(nominal) as total_nominal
            ')
            ->where('MONTH(tanggal)', $bulan)
            ->where('YEAR(tanggal)', $tahun)
            ->first();

        // Breakdown per tanggal di bulan tersebut
        $breakdown = $this->transaksiModel
            ->select('
                tanggal,
                COUNT(id) as jumlah_transaksi,
                SUM(CASE WHEN status = "ada" THEN 1 ELSE 0 END) as warga_membayar,
                SUM(CASE WHEN status = "tidak_ada" THEN 1 ELSE 0 END) as warga_tidak_membayar,
                SUM(nominal) as total_nominal
            ')
            ->where('MONTH(tanggal)', $bulan)
            ->where('YEAR(tanggal)', $tahun)
            ->groupBy('tanggal')
            ->orderBy('tanggal', 'ASC')
            ->findAll();

        $db = \Config\Database::connect();
        $totalWarga = $db->table('warga')->countAllResults();
        
        // Buat index dari data database
        $breakdownIndex = [];
        foreach ($breakdown as $row) {
            $breakdownIndex[$row['tanggal']] = $row;
        }

        $jumlahHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
        $formattedBreakdown = [];
        
        $totalWargaTidakMembayarBulanIni = 0;
        $totalWargaMembayarBulanIni = 0;
        $totalNominalBulanIni = 0;
        $totalTransaksiBulanIni = 0;

        for ($d = 1; $d <= $jumlahHari; $d++) {
            $tanggalDate = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
            $row = $breakdownIndex[$tanggalDate] ?? [
                'jumlah_transaksi' => 0,
                'warga_membayar' => 0,
                'warga_tidak_membayar' => 0,
                'total_nominal' => 0,
            ];

            $jmlMembayar = (int) $row['warga_membayar'];
            $jmlTidakMembayar = (int) $row['warga_tidak_membayar'];

            // Logika otomatis jika tanggal sudah lewat (menggunakan timezone WIB)
            $todayWIB = (new \DateTime('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
            if ($tanggalDate < $todayWIB) {
                $jmlTidakMembayar = max(0, $totalWarga - $jmlMembayar);
            }

            $formattedBreakdown[] = [
                'tanggal'                     => $tanggalDate,
                'jumlah_transaksi'            => (int) $row['jumlah_transaksi'],
                'jumlah_warga_membayar'       => $jmlMembayar,
                'jumlah_warga_tidak_membayar' => $jmlTidakMembayar,
                'total_nominal'               => (float) $row['total_nominal']
            ];

            $totalWargaTidakMembayarBulanIni += $jmlTidakMembayar;
            $totalWargaMembayarBulanIni += $jmlMembayar;
            $totalNominalBulanIni += (float) $row['total_nominal'];
            $totalTransaksiBulanIni += (int) $row['jumlah_transaksi'];
        }

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'summary' => [
                'jumlah_transaksi'            => $totalTransaksiBulanIni,
                'jumlah_warga_membayar'       => $totalWargaMembayarBulanIni,
                'jumlah_warga_tidak_membayar' => $totalWargaTidakMembayarBulanIni,
                'total_nominal'               => $totalNominalBulanIni
            ],
            'breakdown_harian' => $formattedBreakdown
        ];
    }

    /**
     * Laporan Tahunan: mengambil ringkasan & breakdown bulanan pada tahun tertentu
     */
    public function getLaporanTahunan(int $tahun): array
    {
        // Aggregation ringkasan tahunan
        $stats = $this->transaksiModel
            ->select('
                COUNT(id) as jumlah_transaksi,
                SUM(CASE WHEN status = "ada" THEN 1 ELSE 0 END) as warga_membayar,
                SUM(CASE WHEN status = "tidak_ada" THEN 1 ELSE 0 END) as warga_tidak_membayar,
                SUM(nominal) as total_nominal
            ')
            ->where('YEAR(tanggal)', $tahun)
            ->first();

        // Breakdown per bulan di tahun tersebut
        $breakdown = $this->transaksiModel
            ->select('
                MONTH(tanggal) as bulan_num,
                COUNT(id) as jumlah_transaksi,
                SUM(CASE WHEN status = "ada" THEN 1 ELSE 0 END) as warga_membayar,
                SUM(CASE WHEN status = "tidak_ada" THEN 1 ELSE 0 END) as warga_tidak_membayar,
                SUM(nominal) as total_nominal
            ')
            ->where('YEAR(tanggal)', $tahun)
            ->groupBy('MONTH(tanggal)')
            ->orderBy('MONTH(tanggal)', 'ASC')
            ->findAll();

        $bulanNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $lookupBreakdown = [];
        foreach ($breakdown as $row) {
            $lookupBreakdown[(int) $row['bulan_num']] = $row;
        }

        $formattedBreakdown = [];
        for ($m = 1; $m <= 12; $m++) {
            $row = $lookupBreakdown[$m] ?? null;
            $formattedBreakdown[] = [
                'bulan_num'                   => $m,
                'bulan_nama'                  => $bulanNames[$m],
                'jumlah_transaksi'            => $row ? (int) $row['jumlah_transaksi'] : 0,
                'jumlah_warga_membayar'       => $row ? (int) $row['warga_membayar'] : 0,
                'jumlah_warga_tidak_membayar' => $row ? (int) $row['warga_tidak_membayar'] : 0,
                'total_nominal'               => $row ? (float) $row['total_nominal'] : 0.00
            ];
        }

        return [
            'tahun' => $tahun,
            'summary' => [
                'jumlah_transaksi'            => (int) ($stats['jumlah_transaksi'] ?? 0),
                'jumlah_warga_membayar'       => (int) ($stats['warga_membayar'] ?? 0),
                'jumlah_warga_tidak_membayar' => (int) ($stats['warga_tidak_membayar'] ?? 0),
                'total_nominal'               => (float) ($stats['total_nominal'] ?? 0.00)
            ],
            'breakdown_bulanan' => $formattedBreakdown
        ];
    }

    /**
     * Laporan Per RT: ringkasan & daftar warga pada RT tertentu dalam satu bulan
     */
    public function getLaporanPerRt(string $rt, int $bulan, int $tahun): array
    {
        $db = \Config\Database::connect();
        $settingsService = new SettingsService();
        $tarif  = $settingsService->getNominalDefault();
        $jumlahHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
        $target = $tarif * $jumlahHari;
        $todayWIB = (new \DateTime('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');

        // Semua warga di RT ini:
        // (1) warga aktif yang belum dihapus
        // (2) warga yang sudah dihapus (soft-delete) tapi masih punya transaksi di bulan ini
        $wargaList = $db->query("
            SELECT DISTINCT w.id, w.nama, w.no_rumah, w.rt, w.nomor_warga, w.status_aktif
            FROM warga w
            WHERE w.rt = ? AND w.status_aktif = 1 AND w.deleted_at IS NULL
            UNION
            SELECT DISTINCT w.id, w.nama, w.no_rumah, w.rt, w.nomor_warga, w.status_aktif
            FROM warga w
            INNER JOIN transaksi_jimpit t ON t.warga_id = w.id
            WHERE w.rt = ? AND MONTH(t.tanggal) = ? AND YEAR(t.tanggal) = ? AND w.deleted_at IS NOT NULL
            ORDER BY CAST(no_rumah AS UNSIGNED) ASC, no_rumah ASC, nama ASC
        ", [$rt, $rt, $bulan, $tahun])->getResultArray();

        $jumlahWarga = count($wargaList);
        $totalTarget = $target * $jumlahWarga;

        // Transaksi semua warga di RT ini bulan ini
        $transaksi = $db->table('transaksi_jimpit t')
            ->select('t.warga_id, t.tanggal, t.nominal, t.status')
            ->join('warga w', 'w.id = t.warga_id')
            ->where('w.rt', $rt)
            ->where('MONTH(t.tanggal)', $bulan)
            ->where('YEAR(t.tanggal)', $tahun)
            ->whereIn('t.status', ['ada', 'tidak_ada'])
            ->get()->getResultArray();

        // Index transaksi per warga
        $txByWarga = [];
        foreach ($transaksi as $tx) {
            $wid = $tx['warga_id'];
            if ($tx['status'] === 'ada') {
                $txByWarga[$wid]['total'] = ($txByWarga[$wid]['total'] ?? 0) + (float) $tx['nominal'];
                $txByWarga[$wid]['hari_bayar'] = ($txByWarga[$wid]['hari_bayar'] ?? 0) + 1;
            }
        }

        $daftarWarga = [];
        $totalTerkumpul = 0;
        $jumlahLunas = 0;

        foreach ($wargaList as $w) {
            $wid        = $w['id'];
            $totalBayar = $txByWarga[$wid]['total'] ?? 0;
            $hariSudahLewat = 0;

            // Hitung hari yang sudah lewat di bulan ini untuk kalkulasi target progresif
            for ($d = 1; $d <= $jumlahHari; $d++) {
                $dateStr = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                if ($dateStr < $todayWIB) $hariSudahLewat++;
            }

            $targetProgresif = $tarif * $hariSudahLewat;
            $minus  = max(0, $targetProgresif - $totalBayar);
            $lunas  = $totalBayar >= $target;
            if ($lunas) $jumlahLunas++;
            $totalTerkumpul += $totalBayar;

            $daftarWarga[] = [
                'id'            => $wid,
                'nomor_warga'   => $w['nomor_warga'] ?? '-',
                'nama'          => $w['nama'],
                'no_rumah'      => $w['no_rumah'] ?? '-',
                'total_bayar'   => $totalBayar,
                'target'        => $target,
                'minus'         => $minus,
                'lunas'         => $lunas,
                'persen'        => $target > 0 ? round(($totalBayar / $target) * 100, 1) : 0,
            ];
        }

        $totalMinus = max(0, $totalTarget - $totalTerkumpul);

        return [
            'rt'             => $rt,
            'bulan'          => $bulan,
            'tahun'          => $tahun,
            'jumlah_warga'   => $jumlahWarga,
            'jumlah_lunas'   => $jumlahLunas,
            'target_per_warga' => $target,
            'total_target'   => $totalTarget,
            'total_terkumpul'=> $totalTerkumpul,
            'total_minus'    => $totalMinus,
            'persen'         => $totalTarget > 0 ? round(($totalTerkumpul / $totalTarget) * 100, 1) : 0,
            'daftar_warga'   => $daftarWarga,
        ];
    }

    /**
     * Laporan Per Warga: riwayat & ringkasan pembayaran satu warga dalam satu bulan
     */
    public function getLaporanPerWarga(int $wargaId, int $bulan, int $tahun): array
    {
        $db = \Config\Database::connect();
        $settingsService = new SettingsService();
        $tarif      = $settingsService->getNominalDefault();
        $jumlahHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
        $target     = $tarif * $jumlahHari;
        $todayWIB   = (new \DateTime('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');

        // Data warga
        $warga = $db->table('warga')->where('id', $wargaId)->get()->getRowArray();
        if (!$warga) {
            return ['error' => 'Warga tidak ditemukan'];
        }

        // Riwayat transaksi bulan ini
        $riwayat = $db->table('transaksi_jimpit')
            ->where('warga_id', $wargaId)
            ->where('MONTH(tanggal)', $bulan)
            ->where('YEAR(tanggal)', $tahun)
            ->where('status', 'ada')
            ->orderBy('tanggal', 'ASC')
            ->get()->getResultArray();

        $totalBayar = 0;
        $formattedRiwayat = [];
        foreach ($riwayat as $row) {
            $nom = (float) $row['nominal'];
            $totalBayar += $nom;
            $formattedRiwayat[] = [
                'tanggal' => $row['tanggal'],
                'nominal' => $nom,
            ];
        }

        // Hitung hari lewat untuk target progresif
        $hariSudahLewat = 0;
        for ($d = 1; $d <= $jumlahHari; $d++) {
            $ds = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
            if ($ds < $todayWIB) $hariSudahLewat++;
        }

        $targetProgresif = $tarif * $hariSudahLewat;
        $minus  = max(0, $targetProgresif - $totalBayar);
        $persen = $target > 0 ? round(($totalBayar / $target) * 100, 1) : 0;

        return [
            'warga'    => [
                'id'        => $warga['id'],
                'nama'      => $warga['nama'],
                'rt'        => $warga['rt'],
                'no_rumah'  => $warga['no_rumah'] ?? '-',
                'status_aktif' => (bool) $warga['status_aktif'],
            ],
            'bulan'          => $bulan,
            'tahun'          => $tahun,
            'target'         => $target,
            'total_bayar'    => $totalBayar,
            'minus'          => $minus,
            'persen'         => $persen,
            'riwayat'        => $formattedRiwayat,
        ];
    }

    /**
     * Laporan Harian Per RT: ringkasan & daftar warga pada RT tertentu pada satu tanggal
     */
    public function getLaporanHarianPerRt(string $rt, string $tanggal): array
    {
        $db = \Config\Database::connect();
        $settingsService = new SettingsService();
        $tarif  = $settingsService->getNominalDefault();
        $todayWIB = (new \DateTime('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');

        // Target per hari per warga = tarif (1 hari)
        $target = $tarif;

        // Semua warga di RT ini:
        // (1) warga aktif yang belum dihapus
        // (2) warga yang sudah dihapus (soft-delete) tapi masih punya transaksi di tanggal ini
        $wargaList = $db->query("
            SELECT DISTINCT w.id, w.nama, w.no_rumah, w.rt, w.nomor_warga, w.status_aktif
            FROM warga w
            WHERE w.rt = ? AND w.status_aktif = 1 AND w.deleted_at IS NULL
            UNION
            SELECT DISTINCT w.id, w.nama, w.no_rumah, w.rt, w.nomor_warga, w.status_aktif
            FROM warga w
            INNER JOIN transaksi_jimpit t ON t.warga_id = w.id
            WHERE w.rt = ? AND t.tanggal = ? AND w.deleted_at IS NOT NULL
            ORDER BY CAST(no_rumah AS UNSIGNED) ASC, no_rumah ASC, nama ASC
        ", [$rt, $rt, $tanggal])->getResultArray();

        $jumlahWarga = count($wargaList);
        $totalTarget = $target * $jumlahWarga;

        $transaksi = $db->table('transaksi_jimpit t')
            ->select('t.warga_id, t.nominal, t.status, t.jam_scan, t.input_method, u.nama as nama_petugas, u.role as user_role, k.nama_kelompok as petugas_hari')
            ->join('warga w', 'w.id = t.warga_id')
            ->join('petugas p', 'p.id = t.petugas_id', 'left')
            ->join('users u', 'u.id = p.user_id', 'left')
            ->join('kelompok k', 'k.id = p.kelompok_id', 'left')
            ->where('w.rt', $rt)
            ->where('t.tanggal', $tanggal)
            ->get()->getResultArray();

        // Index transaksi per warga
        $txByWarga = [];
        foreach ($transaksi as $tx) {
            $wid = $tx['warga_id'];
            if ($tx['status'] === 'ada') {
                $txByWarga[$wid] = [
                    'total'       => (float) $tx['nominal'],
                    'status'      => 'ada',
                    'jam_scan'    => $tx['jam_scan'] ?? '-',
                    'petugas'     => $tx['nama_petugas'] ?? '-',
                    'petugas_hari'=> $tx['petugas_hari'] ?? '-',
                    'input_method'=> $tx['input_method'] ?? 'qr',
                    'user_role'   => $tx['user_role'] ?? '',
                ];
            } elseif (!isset($txByWarga[$wid])) {
                $txByWarga[$wid] = [
                    'total'  => 0,
                    'status' => 'tidak_ada',
                ];
            }
        }

        $daftarWarga = [];
        $totalTerkumpul = 0;
        $jumlahLunas = 0;

        foreach ($wargaList as $w) {
            $wid      = $w['id'];
            $tx       = $txByWarga[$wid] ?? null;
            $totalBayar = $tx ? $tx['total'] : 0;
            $lunas    = $totalBayar >= $target;
            if ($lunas) $jumlahLunas++;
            $totalTerkumpul += $totalBayar;

            $daftarWarga[] = [
                'id'          => $wid,
                'nomor_warga' => $w['nomor_warga'] ?? '-',
                'nama'        => $w['nama'],
                'no_rumah'    => $w['no_rumah'] ?? '-',
                'total_bayar' => $totalBayar,
                'target'      => $target,
                'minus'       => max(0, $target - $totalBayar),
                'lunas'       => $lunas,
                'persen'      => $target > 0 ? round(($totalBayar / $target) * 100, 1) : 0,
                'status'      => $tx ? $tx['status'] : 'belum_scan',
                'petugas'     => $tx ? ($tx['petugas'] ?? '-') : '-',
                'petugas_hari'=> $tx ? ($tx['petugas_hari'] ?? '-') : '-',
                'input_method'=> $tx ? ($tx['input_method'] ?? 'qr') : 'qr',
                'user_role'   => $tx ? ($tx['user_role'] ?? '') : '',
            ];
        }

        $totalMinus = max(0, $totalTarget - $totalTerkumpul);

        return [
            'rt'              => $rt,
            'tanggal'         => $tanggal,
            'jumlah_warga'    => $jumlahWarga,
            'jumlah_lunas'    => $jumlahLunas,
            'target_per_warga'=> $target,
            'total_target'    => $totalTarget,
            'total_terkumpul' => $totalTerkumpul,
            'total_minus'     => $totalMinus,
            'persen'          => $totalTarget > 0 ? round(($totalTerkumpul / $totalTarget) * 100, 1) : 0,
            'daftar_warga'    => $daftarWarga,
        ];
    }

    /**
     * Laporan Tahunan Per RT: ringkasan & daftar warga pada RT tertentu dalam satu tahun
     */
    public function getLaporanTahunanPerRt(string $rt, int $tahun): array
    {
        $db = \Config\Database::connect();
        $settingsService = new SettingsService();
        $tarif  = $settingsService->getNominalDefault();

        // Jumlah hari dalam setahun
        $isLeap = (new \DateTime("$tahun-01-01"))->format('L') == 1;
        $jumlahHari = $isLeap ? 366 : 365;
        $target = $tarif * $jumlahHari;

        // Semua warga di RT ini:
        // (1) warga aktif yang belum dihapus
        // (2) warga yang sudah dihapus (soft-delete) tapi masih punya transaksi di tahun ini
        $wargaList = $db->query("
            SELECT DISTINCT w.id, w.nama, w.no_rumah, w.rt, w.nomor_warga, w.status_aktif
            FROM warga w
            WHERE w.rt = ? AND w.status_aktif = 1 AND w.deleted_at IS NULL
            UNION
            SELECT DISTINCT w.id, w.nama, w.no_rumah, w.rt, w.nomor_warga, w.status_aktif
            FROM warga w
            INNER JOIN transaksi_jimpit t ON t.warga_id = w.id
            WHERE w.rt = ? AND YEAR(t.tanggal) = ? AND w.deleted_at IS NOT NULL
            ORDER BY CAST(no_rumah AS UNSIGNED) ASC, no_rumah ASC, nama ASC
        ", [$rt, $rt, $tahun])->getResultArray();

        $jumlahWarga = count($wargaList);
        $totalTarget = $target * $jumlahWarga;

        // Transaksi semua warga di RT ini sepanjang tahun
        $transaksi = $db->table('transaksi_jimpit t')
            ->select('t.warga_id, SUM(CASE WHEN t.status = "ada" THEN t.nominal ELSE 0 END) as total_bayar, COUNT(CASE WHEN t.status = "ada" THEN 1 END) as hari_bayar')
            ->join('warga w', 'w.id = t.warga_id')
            ->where('w.rt', $rt)
            ->where('YEAR(t.tanggal)', $tahun)
            ->groupBy('t.warga_id')
            ->get()->getResultArray();

        $txByWarga = [];
        foreach ($transaksi as $tx) {
            $txByWarga[$tx['warga_id']] = [
                'total' => (float) $tx['total_bayar'],
                'hari'  => (int) $tx['hari_bayar'],
            ];
        }

        $daftarWarga = [];
        $totalTerkumpul = 0;
        $jumlahLunas = 0;

        foreach ($wargaList as $w) {
            $wid      = $w['id'];
            $totalBayar = $txByWarga[$wid]['total'] ?? 0;
            $lunas    = $totalBayar >= $target;
            if ($lunas) $jumlahLunas++;
            $totalTerkumpul += $totalBayar;

            $daftarWarga[] = [
                'id'         => $wid,
                'nomor_warga'=> $w['nomor_warga'] ?? '-',
                'nama'       => $w['nama'],
                'no_rumah'   => $w['no_rumah'] ?? '-',
                'total_bayar'=> $totalBayar,
                'target'     => $target,
                'minus'      => max(0, $target - $totalBayar),
                'lunas'      => $lunas,
                'persen'     => $target > 0 ? round(($totalBayar / $target) * 100, 1) : 0,
            ];
        }

        $totalMinus = max(0, $totalTarget - $totalTerkumpul);

        return [
            'rt'              => $rt,
            'tahun'           => $tahun,
            'jumlah_warga'    => $jumlahWarga,
            'jumlah_lunas'    => $jumlahLunas,
            'target_per_warga'=> $target,
            'total_target'    => $totalTarget,
            'total_terkumpul' => $totalTerkumpul,
            'total_minus'     => $totalMinus,
            'persen'          => $totalTarget > 0 ? round(($totalTerkumpul / $totalTarget) * 100, 1) : 0,
            'daftar_warga'    => $daftarWarga,
        ];
    }

    /**
     * Daftar semua warga (untuk autocomplete search Per Warga)
     */
    public function getDaftarWarga(?string $rt = null): array
    {
        $db = \Config\Database::connect();
        $q  = $db->table('warga')
            ->select('id, nomor_warga, nama, rt, no_rumah')
            ->where('status_aktif', 1)
            ->orderBy('rt', 'ASC')
            ->orderBy('CAST(no_rumah AS UNSIGNED)', 'ASC', false)
            ->orderBy('no_rumah', 'ASC');
        if ($rt) {
            $q->where('rt', $rt);
        }
        return $q->get()->getResultArray();
    }
}
