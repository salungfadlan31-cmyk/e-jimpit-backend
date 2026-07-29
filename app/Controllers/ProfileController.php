<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\ProfileService;
use Exception;

class ProfileController extends ResourceController
{
    protected $format = 'json';
    protected $profileService;

    public function __construct()
    {
        $this->profileService = new ProfileService();
    }

    /**
     * Tampilkan profil sendiri (GET /profile)
     */
    public function showProfile()
    {
        $userId = $this->request->user['id'] ?? null;
        if (!$userId) {
            return $this->respond([
                'status'   => 401,
                'error'    => 401,
                'messages' => [
                    'error' => 'Sesi login tidak valid'
                ]
            ], 401);
        }

        try {
            $profile = $this->profileService->getProfile((int) $userId);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil profil berhasil',
                'data'    => $profile
            ]);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 404,
                'error'    => 404,
                'messages' => [
                    'error' => $e->getMessage()
                ]
            ], 404);
        }
    }

    /**
     * Ubah profil sendiri (PUT /profile atau PATCH /profile)
     */
    public function updateProfile()
    {
        $userId = $this->request->user['id'] ?? null;
        if (!$userId) {
            return $this->respond([
                'status'   => 401,
                'error'    => 401,
                'messages' => [
                    'error' => 'Sesi login tidak valid'
                ]
            ], 401);
        }

        $rules = [
            'nama'     => 'permit_empty|max_length[100]',
            'username' => 'permit_empty|alpha_numeric|max_length[50]',
            'password' => 'permit_empty|min_length[6]',
            'no_hp'    => 'permit_empty|numeric|max_length[20]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $data = [
            'nama'     => $this->request->getVar('nama'),
            'username' => $this->request->getVar('username'),
            'password' => $this->request->getVar('password'),
            'no_hp'    => $this->request->getVar('no_hp')
        ];

        // Hapus key yang bernilai null
        $data = array_filter($data, function($value) {
            return $value !== null;
        });

        try {
            $updatedProfile = $this->profileService->updateProfile((int) $userId, $data);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Profil berhasil diperbarui',
                'data'    => $updatedProfile
            ]);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => [
                    'error' => $e->getMessage()
                ]
            ], 400);
        }
    }
}
