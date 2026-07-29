<?php

namespace App\Services;

use App\Models\UserModel;
use Exception;

class BendaharaService
{
    protected $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Mengambil semua bendahara (user dengan role = 'bendahara' yang tidak didelete)
     */
    public function getAllBendahara(array $filters = []): array
    {
        $query = $this->userModel->where('role', 'bendahara');

        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query = $query->groupStart()
                           ->like('nama', $search)
                           ->orLike('username', $search)
                           ->groupEnd();
        }

        return $query->orderBy('id', 'DESC')->findAll();
    }

    /**
     * Mengambil detail satu bendahara berdasarkan ID
     */
    public function getBendaharaById(int $id): array
    {
        $bendahara = $this->userModel->where('role', 'bendahara')->find($id);

        if (!$bendahara) {
            throw new Exception('Data bendahara tidak ditemukan');
        }

        return $bendahara;
    }

    /**
     * Menambahkan bendahara baru
     */
    public function createBendahara(array $data): array
    {
        // Cek jika username sudah terdaftar
        $existing = $this->userModel->where('username', $data['username'])->first();
        if ($existing) {
            throw new Exception('Username sudah digunakan');
        }

        $insertData = [
            'nama'         => $data['nama'],
            'username'     => $data['username'],
            'password'     => password_hash($data['password'], PASSWORD_DEFAULT),
            'role'         => 'bendahara',
            'no_hp'        => $data['no_hp'] ?? null,
            'status_aktif' => 1
        ];

        $id = $this->userModel->insert($insertData);
        if (!$id) {
            throw new Exception('Gagal menyimpan data bendahara');
        }

        return $this->getBendaharaById($id);
    }

    /**
     * Mengubah data bendahara
     */
    public function updateBendahara(int $id, array $data): array
    {
        // Pastikan bendahara tersebut ada
        $this->getBendaharaById($id);

        $updateData = [];
        if (isset($data['nama'])) {
            $updateData['nama'] = $data['nama'];
        }
        if (isset($data['username'])) {
            // Cek keunikan username
            $existing = $this->userModel
                ->where('username', $data['username'])
                ->where('id !=', $id)
                ->first();
            if ($existing) {
                throw new Exception('Username sudah digunakan');
            }
            $updateData['username'] = $data['username'];
        }
        if (isset($data['password']) && !empty($data['password'])) {
            $updateData['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        if (isset($data['no_hp'])) {
            $updateData['no_hp'] = $data['no_hp'];
        }
        if (isset($data['status_aktif'])) {
            $updateData['status_aktif'] = $data['status_aktif'];
        }

        if (!empty($updateData)) {
            if (!$this->userModel->update($id, $updateData)) {
                throw new Exception('Gagal memperbarui data bendahara');
            }
        }

        return $this->getBendaharaById($id);
    }

    /**
     * Menghapus bendahara secara soft delete
     */
    public function deleteBendahara(int $id): bool
    {
        // Pastikan bendahara tersebut ada
        $this->getBendaharaById($id);

        if (!$this->userModel->delete($id)) {
            throw new Exception('Gagal menghapus data bendahara');
        }

        return true;
    }
}
