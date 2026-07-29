<?php

namespace App\Services;

use App\Models\TransaksiJimpitModel;
use App\Models\WargaModel;
use App\Models\PetugasModel;
use App\Services\SettingsService;
use Exception;

class TransaksiJimpitService
{
    protected $transaksiModel;
    protected $wargaModel;
    protected $petugasModel;
    protected $settingsService;

    public function __construct()
    {
        $this->transaksiModel = new TransaksiJimpitModel();
        $this->wargaModel = new WargaModel();
        $this->petugasModel = new PetugasModel();
        $this->settingsService = new SettingsService();
    }

    /**
     * Mencatat transaksi jimpitan baru
     */
    public function catatTransaksi(array $data): array
    {
        $wargaId = (int) $data['warga_id'];
        $status = $data['status'];
        $userId = (int) $data['user_id']; // ID dari user yang sedang login

        // 1. Validasi warga
        $warga = $this->wargaModel->find($wargaId);
        if (!$warga) {
            throw new Exception('Data warga tidak ditemukan');
        }
        if ($warga['status_aktif'] == 0) {
            throw new Exception('Warga tersebut berstatus tidak aktif');
        }

        // 2. Dapatkan petugas_id berdasarkan user_id yang terautentikasi JWT
        $petugas = $this->petugasModel->where('user_id', $userId)->first();
        if (!$petugas) {
            throw new Exception('Akses ditolak. Pengguna ini bukan petugas yang terdaftar.');
        }

        // 3. Validasi scan hanya sekali sehari per warga
        $today = date('Y-m-d');
        $existing = $this->transaksiModel
            ->where('warga_id', $wargaId)
            ->where('tanggal', $today)
            ->first();

        if ($existing) {
            throw new Exception('Warga ini sudah discan hari ini');
        }

        // 4. Tentukan nominal berdasarkan status
        $nominal = 0.00;
        if ($status === 'ada') {
            $settings = $this->settingsService->getSettings();
            $nominal = $settings['nominal_default'];
        }

        // 5. Simpan transaksi jimpit
        $insertData = [
            'warga_id'     => $wargaId,
            'petugas_id'   => $petugas['id'],
            'tanggal'      => $today,
            'jam_scan'     => date('H:i:s'),
            'status'       => $status,
            'nominal'      => $nominal,
            'input_method' => $data['input_method'] ?? 'qr'
        ];

        $id = $this->transaksiModel->insert($insertData);
        if (!$id) {
            throw new Exception('Gagal mencatat transaksi jimpitan');
        }

        return $this->getTransaksiById($id);
    }

    /**
     * Ambil detail transaksi berdasarkan ID beserta relasi nama
     */
    public function getTransaksiById(int $id): array
    {
        $db = \Config\Database::connect();
        $transaksi = $db->table('transaksi_jimpit t')
            ->select('t.id, t.tanggal, t.jam_scan, t.status, t.nominal, t.input_method, w.nomor_warga, w.nama as nama_warga, w.no_rumah, u.nama as nama_petugas')
            ->join('warga w', 'w.id = t.warga_id')
            ->join('petugas p', 'p.id = t.petugas_id')
            ->join('users u', 'u.id = p.user_id')
            ->where('t.id', $id)
            ->get()
            ->getRowArray();

        if (!$transaksi) {
            throw new Exception('Transaksi jimpit tidak ditemukan');
        }

        return $transaksi;
    }

    /**
     * Mengambil riwayat transaksi (opsional, dengan filter)
     */
    public function getRiwayatTransaksi(array $filters = []): array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('transaksi_jimpit t')
            ->select('t.id, t.tanggal, t.jam_scan, t.status, t.nominal, t.input_method, w.nomor_warga, w.nama as nama_warga, w.no_rumah, u.nama as nama_petugas')
            ->join('warga w', 'w.id = t.warga_id')
            ->join('petugas p', 'p.id = t.petugas_id')
            ->join('users u', 'u.id = p.user_id');

        if (isset($filters['tanggal']) && !empty($filters['tanggal'])) {
            $builder->where('t.tanggal', $filters['tanggal']);
        }

        if (isset($filters['petugas_id'])) {
            $builder->where('t.petugas_id', $filters['petugas_id']);
        }

        return $builder->orderBy('t.id', 'DESC')->get()->getResultArray();
    }

    /**
     * Mengambil daftar warga beserta status transaksi jimpitan manual pada tanggal tertentu
     */
    public function getManualList(array $filters = []): array
    {
        $db = \Config\Database::connect();
        $tanggal = $filters['tanggal'] ?? date('Y-m-d');
        $rt = $filters['rt'] ?? '';
        $search = $filters['search'] ?? '';

        $sql = "
            SELECT 
                w.id as warga_id,
                w.nomor_warga,
                w.nama as nama_warga,
                w.rt,
                w.no_rumah,
                t.id as transaksi_id,
                t.status as status_jimpitan,
                t.nominal,
                t.jam_scan,
                t.input_method,
                u.nama as nama_petugas
            FROM warga w
            LEFT JOIN transaksi_jimpit t ON t.warga_id = w.id AND t.tanggal = ?
            LEFT JOIN petugas p ON p.id = t.petugas_id
            LEFT JOIN users u ON u.id = p.user_id
            WHERE w.status_aktif = 1 AND w.deleted_at IS NULL
        ";

        $params = [$tanggal];

        if (!empty($rt)) {
            $sql .= " AND w.rt = ?";
            $params[] = $rt;
        }

        if (!empty($search)) {
            $sql .= " AND (w.nama LIKE ? OR w.nomor_warga LIKE ? OR w.no_rumah LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $sql .= " ORDER BY w.rt ASC, CAST(w.no_rumah AS UNSIGNED) ASC, w.no_rumah ASC, w.nama ASC";

        return $db->query($sql, $params)->getResultArray();
    }

    /**
     * Menyimpan/Memperbarui input manual jimpitan oleh Admin
     */
    public function saveManual(array $data): array
    {
        $db = \Config\Database::connect();
        $wargaId = (int) $data['warga_id'];
        $tanggal = $data['tanggal'] ?? date('Y-m-d');
        $status = $data['status']; // 'ada', 'tidak_ada', atau 'hapus' / 'belum'
        $userId = (int) $data['user_id'];

        $warga = $this->wargaModel->find($wargaId);
        if (!$warga) {
            throw new Exception('Data warga tidak ditemukan');
        }

        // Cari petugas_id dari user_id login, atau fallback ke petugas pertama
        $petugas = $this->petugasModel->where('user_id', $userId)->first();
        if (!$petugas) {
            $firstPetugas = $this->petugasModel->first();
            if ($firstPetugas) {
                $petugasId = (int) $firstPetugas['id'];
            } else {
                throw new Exception('Tidak ada petugas terdaftar di sistem');
            }
        } else {
            $petugasId = (int) $petugas['id'];
        }

        // Cek transaksi eksisting pada tanggal tersebut
        $existing = $this->transaksiModel
            ->where('warga_id', $wargaId)
            ->where('tanggal', $tanggal)
            ->first();

        if ($status === 'hapus' || $status === 'belum' || empty($status)) {
            if ($existing) {
                $this->transaksiModel->delete($existing['id']);
            }
            return ['warga_id' => $wargaId, 'status' => null, 'message' => 'Status jimpitan direset'];
        }

        $nominal = 0.00;
        if ($status === 'ada') {
            $settings = $this->settingsService->getSettings();
            $nominal = $settings['nominal_default'];
        }

        if ($existing) {
            // Update transaksi yang ada
            $updateData = [
                'status'       => $status,
                'nominal'      => $nominal,
                'petugas_id'   => $petugasId,
                'input_method' => 'manual',
                'jam_scan'     => date('H:i:s')
            ];
            $this->transaksiModel->update($existing['id'], $updateData);
            $txId = $existing['id'];
        } else {
            // Insert transaksi baru
            $insertData = [
                'warga_id'     => $wargaId,
                'petugas_id'   => $petugasId,
                'tanggal'      => $tanggal,
                'jam_scan'     => date('H:i:s'),
                'status'       => $status,
                'nominal'      => $nominal,
                'input_method' => 'manual'
            ];
            $txId = $this->transaksiModel->insert($insertData);
        }

        return $this->getTransaksiById((int) $txId);
    }
}
