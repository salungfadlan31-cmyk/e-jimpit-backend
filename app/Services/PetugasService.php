<?php

namespace App\Services;

use App\Models\UserModel;
use App\Models\PetugasModel;
use Exception;

class PetugasService
{
    protected $userModel;
    protected $petugasModel;
    protected $db;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->petugasModel = new PetugasModel();
        $this->db = \Config\Database::connect();
    }

    /**
     * Mengambil semua data petugas (menghubungkan tabel users, petugas, dan kelompok)
     */
    public function getAllPetugas(array $filters = []): array
    {
        $builder = $this->db->table('petugas p')
            ->select('p.id as petugas_id, u.id as user_id, u.nama, u.username, u.no_hp, u.status_aktif, k.nama_kelompok as hari_tugas, p.created_at')
            ->join('users u', 'u.id = p.user_id')
            ->join('kelompok k', 'k.id = p.kelompok_id')
            ->where('p.deleted_at', null)
            ->where('u.deleted_at', null);

        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $builder->groupStart()
                ->like('u.nama', $search)
                ->orLike('u.username', $search)
                ->orLike('k.nama_kelompok', $search)
                ->groupEnd();
        }

        return $builder->orderBy('p.id', 'DESC')->get()->getResultArray();
    }

    /**
     * Mengambil detail satu petugas berdasarkan ID
     */
    public function getPetugasById(int $id): array
    {
        $builder = $this->db->table('petugas p')
            ->select('p.id as petugas_id, u.id as user_id, u.nama, u.username, u.no_hp, u.status_aktif, k.nama_kelompok as hari_tugas, p.created_at')
            ->join('users u', 'u.id = p.user_id')
            ->join('kelompok k', 'k.id = p.kelompok_id')
            ->where('p.id', $id)
            ->where('p.deleted_at', null)
            ->where('u.deleted_at', null);

        $petugas = $builder->get()->getRowArray();

        if (!$petugas) {
            throw new Exception('Data petugas tidak ditemukan');
        }

        return $petugas;
    }

    /**
     * Menambahkan petugas baru (Membuat record user + record petugas)
     */
    public function createPetugas(array $data): array
    {
        $this->db->transStart();

        // Cari ID kelompok hari tugas
        $kelompok = $this->db->table('kelompok')
            ->where('nama_kelompok', $data['hari_tugas'])
            ->get()
            ->getRowArray();

        if (!$kelompok) {
            throw new Exception('Hari tugas tidak valid. Harus salah satu dari: Senin, Selasa, Rabu, Kamis, Jumat, Sabtu, Minggu.');
        }

        // Cek jika username sudah terdaftar
        $existingUser = $this->userModel->where('username', $data['username'])->first();
        if ($existingUser) {
            throw new Exception('Username sudah digunakan');
        }

        // Tambahkan user baru (role = petugas)
        $userData = [
            'nama'         => $data['nama'],
            'username'     => $data['username'],
            'password'     => password_hash($data['password'], PASSWORD_DEFAULT),
            'role'         => 'petugas',
            'no_hp'        => $data['no_hp'] ?? null,
            'status_aktif' => 1
        ];

        $userId = $this->userModel->insert($userData);
        if (!$userId) {
            throw new Exception('Gagal membuat akun user petugas');
        }

        // Tambahkan petugas baru
        $petugasData = [
            'user_id'     => $userId,
            'kelompok_id' => $kelompok['id']
        ];

        $petugasId = $this->petugasModel->insert($petugasData);
        if (!$petugasId) {
            throw new Exception('Gagal menyimpan detail petugas');
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            throw new Exception('Gagal menambahkan petugas (transaksi database gagal)');
        }

        return $this->getPetugasById($petugasId);
    }

    /**
     * Mengubah data petugas
     */
    public function updatePetugas(int $id, array $data): array
    {
        $petugas = $this->petugasModel->find($id);
        if (!$petugas) {
            throw new Exception('Data petugas tidak ditemukan');
        }

        $this->db->transStart();

        // Jika hari_tugas dikirimkan, ubah kelompok_id
        if (isset($data['hari_tugas'])) {
            $kelompok = $this->db->table('kelompok')
                ->where('nama_kelompok', $data['hari_tugas'])
                ->get()
                ->getRowArray();

            if (!$kelompok) {
                throw new Exception('Hari tugas tidak valid. Harus salah satu dari: Senin, Selasa, Rabu, Kamis, Jumat, Sabtu, Minggu.');
            }

            $this->petugasModel->update($id, ['kelompok_id' => $kelompok['id']]);
        }

        // Siapkan data update akun user petugas
        $userUpdate = [];
        if (isset($data['nama'])) {
            $userUpdate['nama'] = $data['nama'];
        }
        if (isset($data['username'])) {
            // Pastikan username tidak bentrok dengan user lain
            $existingUser = $this->userModel
                ->where('username', $data['username'])
                ->where('id !=', $petugas['user_id'])
                ->first();

            if ($existingUser) {
                throw new Exception('Username sudah digunakan');
            }
            $userUpdate['username'] = $data['username'];
        }
        if (isset($data['password']) && !empty($data['password'])) {
            $userUpdate['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        if (isset($data['no_hp'])) {
            $userUpdate['no_hp'] = $data['no_hp'];
        }
        if (isset($data['status_aktif'])) {
            $userUpdate['status_aktif'] = $data['status_aktif'];
        }

        if (!empty($userUpdate)) {
            $this->userModel->update($petugas['user_id'], $userUpdate);
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            throw new Exception('Gagal memperbarui data petugas');
        }

        return $this->getPetugasById($id);
    }

    /**
     * Menghapus petugas secara soft delete (menghapus user dan petugas)
     */
    public function deletePetugas(int $id): bool
    {
        $petugas = $this->petugasModel->find($id);
        if (!$petugas) {
            throw new Exception('Data petugas tidak ditemukan');
        }

        $this->db->transStart();

        // Soft delete user
        $this->userModel->delete($petugas['user_id']);

        // Soft delete petugas
        $this->petugasModel->delete($id);

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            throw new Exception('Gagal menghapus petugas');
        }

        return true;
    }
}
