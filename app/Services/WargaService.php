<?php

namespace App\Services;

use App\Models\WargaModel;
use Exception;

class WargaService
{
    protected $wargaModel;

    public function __construct()
    {
        $this->wargaModel = new WargaModel();
    }

    /**
     * Mengambil semua data warga (non-deleted, dengan opsional filter dan pencarian)
     */
    public function getAllWarga(array $filters = []): array
    {
        $query = $this->wargaModel;

        if (isset($filters['status_aktif'])) {
            $query = $query->where('status_aktif', $filters['status_aktif']);
        }

        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query = $query->groupStart()
                           ->like('nama', $search)
                           ->orLike('nomor_warga', $search)
                           ->orLike('no_rumah', $search)
                           ->orLike('rt', $search)
                           ->groupEnd();
        }

        return $query
            ->orderBy('rt', 'ASC')
            ->orderBy('CAST(no_rumah AS UNSIGNED)', 'ASC', false)
            ->orderBy('no_rumah', 'ASC')
            ->orderBy('nama', 'ASC')
            ->findAll();
    }

    /**
     * Mengambil detail satu warga berdasarkan ID
     */
    public function getWargaById(int $id): array
    {
        $warga = $this->wargaModel->find($id);

        if (!$warga) {
            throw new Exception('Data warga tidak ditemukan');
        }

        return $warga;
    }

    /**
     * Menambahkan data warga baru
     */
    public function createWarga(array $data): array
    {
        $rt = $data['rt'] ?? '01';
        $noRumah = $data['no_rumah'] ?? '1';
        $rtFormatted = str_pad(preg_replace('/\D/', '', $rt) ?: '1', 2, '0', STR_PAD_LEFT);

        // Membuat nomor_warga dan qr_code unik secara otomatis (WRG01001)
        if (empty($data['nomor_warga'])) {
            $data['nomor_warga'] = $this->generateNomorWarga($rt, $noRumah);
        }
        if (empty($data['qr_code'])) {
            $data['qr_code'] = $data['nomor_warga'];
        }

        // Cek jika nomor rumah di RT ini sudah terdaftar
        $existing = $this->wargaModel->withDeleted()
            ->where('nomor_warga', $data['nomor_warga'])
            ->first();

        if ($existing) {
            throw new Exception("Nomor rumah {$noRumah} di RT {$rtFormatted} sudah terdaftar dan tidak dapat digunakan kembali.");
        }

        if (!isset($data['status_aktif'])) {
            $data['status_aktif'] = 1;
        }

        try {
            $id = $this->wargaModel->insert($data);
            if (!$id) {
                throw new Exception('Gagal menyimpan data warga');
            }
            return $this->getWargaById($id);
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), 'nomor_warga')) {
                throw new Exception("Nomor rumah {$noRumah} di RT {$rtFormatted} sudah terdaftar dan tidak dapat digunakan kembali.");
            }
            throw $e;
        }
    }

    /**
     * Mengubah data warga
     */
    public function updateWarga(int $id, array $data): array
    {
        $wargaExist = $this->getWargaById($id);

        unset($data['id']);

        $rt = $data['rt'] ?? $wargaExist['rt'] ?? '01';
        $noRumah = $data['no_rumah'] ?? $wargaExist['no_rumah'] ?? '1';
        $rtFormatted = str_pad(preg_replace('/\D/', '', $rt) ?: '1', 2, '0', STR_PAD_LEFT);

        $newNomorWarga = $this->generateNomorWarga($rt, $noRumah);
        $data['nomor_warga'] = $newNomorWarga;
        $data['qr_code']     = $newNomorWarga;

        // Cek jika nomor_warga baru ini milik warga lain
        $existing = $this->wargaModel->withDeleted()
            ->where('nomor_warga', $newNomorWarga)
            ->where('id !=', $id)
            ->first();

        if ($existing) {
            throw new Exception("Nomor rumah {$noRumah} di RT {$rtFormatted} sudah terdaftar dan tidak dapat digunakan kembali.");
        }

        try {
            if (!$this->wargaModel->update($id, $data)) {
                throw new Exception('Gagal memperbarui data warga');
            }
            return $this->getWargaById($id);
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), 'nomor_warga')) {
                throw new Exception("Nomor rumah {$noRumah} di RT {$rtFormatted} sudah terdaftar dan tidak dapat digunakan kembali.");
            }
            throw $e;
        }
    }

    /**
     * Menghapus warga secara soft delete
     */
    public function deleteWarga(int $id): bool
    {
        // Pastikan warga yang dicari ada
        $this->getWargaById($id);

        if (!$this->wargaModel->delete($id)) {
            throw new Exception('Gagal menghapus data warga');
        }

        return true;
    }

    /**
     * Mengambil detail warga aktif berdasarkan nomor rumah
     */
    public function getWargaByNoRumah(string $noRumah): array
    {
        $warga = $this->wargaModel
            ->where('no_rumah', $noRumah)
            ->where('status_aktif', 1)
            ->first();

        if (!$warga) {
            throw new Exception('Data warga aktif dengan nomor rumah tersebut tidak ditemukan');
        }

        return $warga;
    }

    /**
     * Menghasilkan nomor warga dengan format WRG + 2-digit RT + 3-digit NoRumah (contoh: WRG01001, WRG02033)
     */
    public function generateNomorWarga(string $rt = '01', string $noRumah = '1'): string
    {
        $rtDigits = preg_replace('/\D/', '', $rt);
        $rtFormatted = str_pad($rtDigits !== '' ? $rtDigits : '1', 2, '0', STR_PAD_LEFT);

        $noDigits = preg_replace('/\D/', '', $noRumah);
        $noFormatted = str_pad($noDigits !== '' ? $noDigits : '1', 3, '0', STR_PAD_LEFT);

        return "WRG{$rtFormatted}{$noFormatted}";
    }
}
