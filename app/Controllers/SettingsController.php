<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\SettingsService;
use Exception;

class SettingsController extends ResourceController
{
    protected $format = 'json';
    protected $settingsService;

    public function __construct()
    {
        $this->settingsService = new SettingsService();
    }

    /**
     * Mengambil data pengaturan (GET /settings)
     */
    public function index()
    {
        try {
            $settings = $this->settingsService->getSettings();
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil pengaturan berhasil',
                'data'    => $settings
            ]);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 500,
                'error'    => 500,
                'messages' => [
                    'error' => $e->getMessage()
                ]
            ], 500);
        }
    }

    /**
     * Memperbarui data pengaturan (PUT /settings ATAU POST /settings)
     * Karena menggunakan RESTful singleton, kita tidak memerlukan ID spesifik di URL parameter.
     */
    public function update($id = null)
    {
        // Aturan validasi input
        $rules = [
            'nama_aplikasi'   => 'required|max_length[100]',
            'nama_dusun'      => 'required|max_length[255]',
            'nominal_default' => 'required|numeric|greater_than_equal_to[0]',
            'catatan_qr'      => 'permit_empty|string',
        ];

        // Validasi input data request
        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        // Menyiapkan data untuk diupdate
        $data = [
            'nama_aplikasi'   => $this->request->getVar('nama_aplikasi'),
            'nama_dusun'      => $this->request->getVar('nama_dusun'),
            'nominal_default' => (float) $this->request->getVar('nominal_default'),
            'catatan_qr'      => $this->request->getVar('catatan_qr'),
            'tahun_aktif'     => (int) date('Y'), // otomatis dari server
        ];

        // Menangani upload logo jika dikirimkan
        $logoFile = $this->request->getFile('logo');
        if ($logoFile && $logoFile->isValid() && !$logoFile->hasMoved()) {
            $fileRules = [
                'logo' => 'uploaded[logo]|is_image[logo]|mime_in[logo,image/jpg,image/jpeg,image/png]|max_size[logo,2048]'
            ];
            
            if (!$this->validate($fileRules)) {
                return $this->respond([
                    'status'   => 400,
                    'error'    => 400,
                    'messages' => $this->validator->getErrors()
                ], 400);
            }

            // Simpan file logo ke public/uploads/logos
            $newName = $logoFile->getRandomName();
            $logoFile->move(ROOTPATH . 'public/uploads/logos', $newName);
            $data['logo'] = 'uploads/logos/' . $newName;
        }

        try {
            $updatedSettings = $this->settingsService->updateSettings($data);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Pengaturan berhasil diperbarui',
                'data'    => $updatedSettings
            ]);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 500,
                'error'    => 500,
                'messages' => [
                    'error' => $e->getMessage()
                ]
            ], 500);
        }
    }
}
