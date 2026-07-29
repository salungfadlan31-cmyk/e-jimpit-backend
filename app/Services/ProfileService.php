<?php

namespace App\Services;

use App\Models\UserModel;
use Exception;

class ProfileService
{
    protected $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Dapatkan detail profil user yang sedang login
     */
    public function getProfile(int $userId): array
    {
        $user = $this->userModel->find($userId);
        if (!$user) {
            throw new Exception('User tidak ditemukan');
        }

        // Hapus password dari response demi alasan keamanan
        unset($user['password']);
        return $user;
    }

    /**
     * Perbarui data profil user yang sedang login
     */
    public function updateProfile(int $userId, array $data): array
    {
        $user = $this->userModel->find($userId);
        if (!$user) {
            throw new Exception('User tidak ditemukan');
        }

        $updateData = [];

        // 1. Ubah Nama
        if (isset($data['nama']) && !empty($data['nama'])) {
            $updateData['nama'] = $data['nama'];
        }

        // 2. Ubah Username (Harus Unik)
        if (isset($data['username']) && !empty($data['username'])) {
            $existing = $this->userModel
                ->where('username', $data['username'])
                ->where('id !=', $userId)
                ->first();
            if ($existing) {
                throw new Exception('Username sudah digunakan oleh pengguna lain');
            }
            $updateData['username'] = $data['username'];
        }

        // 3. Ubah Password (dengan hashing)
        if (isset($data['password']) && !empty($data['password'])) {
            $updateData['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        // 4. Ubah No HP
        if (isset($data['no_hp'])) {
            $updateData['no_hp'] = $data['no_hp'];
        }

        if (!empty($updateData)) {
            if (!$this->userModel->update($userId, $updateData)) {
                throw new Exception('Gagal memperbarui data profil');
            }
        }

        return $this->getProfile($userId);
    }
}
