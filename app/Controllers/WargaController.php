<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\WargaService;
use Exception;

class WargaController extends ResourceController
{
    protected $format = 'json';
    protected $wargaService;

    public function __construct()
    {
        $this->wargaService = new WargaService();
    }

    /**
     * Mengambil daftar warga (GET /warga)
     */
    public function index()
    {
        $filters = [
            'status_aktif' => $this->request->getGet('status_aktif'),
            'search'       => $this->request->getGet('search')
        ];

        // Membersihkan filter yang bernilai null atau string kosong
        $filters = array_filter($filters, function($value) {
            return $value !== null && $value !== '';
        });

        try {
            $wargaList = $this->wargaService->getAllWarga($filters);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil daftar warga berhasil',
                'data'    => $wargaList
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
     * Mengambil detail warga berdasarkan ID (GET /warga/{id})
     */
    public function show($id = null)
    {
        try {
            $warga = $this->wargaService->getWargaById((int) $id);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil detail warga berhasil',
                'data'    => $warga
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
     * Menambahkan warga baru (POST /warga)
     */
    public function create()
    {
        // Aturan Validasi
        $rules = [
            'nama'     => 'required|max_length[100]',
            'rt'       => 'required|in_list[01,02]',
            'no_rumah' => 'required|max_length[20]',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $data = [
            'nama'         => $this->request->getVar('nama'),
            'rt'           => $this->request->getVar('rt'),
            'no_rumah'     => $this->request->getVar('no_rumah'),
            'status_aktif' => $this->request->getVar('status_aktif') ?? 1
        ];

        try {
            $warga = $this->wargaService->createWarga($data);
            return $this->respond([
                'status'  => 201,
                'error'   => null,
                'message' => 'Berhasil menambahkan data warga',
                'data'    => $warga
            ], 201);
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

    /**
     * Memperbarui data warga (PUT /warga/{id} atau PATCH /warga/{id})
     */
    public function update($id = null)
    {
        // Aturan Validasi
        $rules = [
            'nama'         => 'required|max_length[100]',
            'rt'           => 'permit_empty|in_list[01,02]',
            'no_rumah'     => 'required|max_length[20]',
            'status_aktif' => 'permit_empty|in_list[0,1]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $data = [
            'nama'         => $this->request->getVar('nama'),
            'rt'           => $this->request->getVar('rt'),
            'no_rumah'     => $this->request->getVar('no_rumah'),
            'status_aktif' => $this->request->getVar('status_aktif')
        ];

        // Hapus field yang bernilai null (misal status_aktif tidak dikirimkan)
        $data = array_filter($data, function($value) {
            return $value !== null;
        });

        try {
            $updatedWarga = $this->wargaService->updateWarga((int) $id, $data);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Berhasil memperbarui data warga',
                'data'    => $updatedWarga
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

    /**
     * Menghapus warga secara soft delete (DELETE /warga/{id})
     */
    public function delete($id = null)
    {
        try {
            $this->wargaService->deleteWarga((int) $id);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Berhasil menghapus data warga (Soft Delete)'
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
     * Mengunduh kartu stiker QR Code warga dalam format PNG (GET /warga/{id}/qr)
     */
    public function downloadQr($id = null)
    {
        try {
            $qrService = new \App\Services\QrService();
            $imageData = $qrService->generateQrCard((int) $id);

            return $this->response
                ->setHeader('Content-Type', 'image/png')
                ->setHeader('Content-Disposition', 'attachment; filename="QR-warga-' . $id . '.png"')
                ->setBody($imageData);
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
     * Mengambil detail warga aktif berdasarkan nomor rumah (GET /warga/by-no-rumah/{no_rumah})
     */
    public function getByNoRumah($noRumah = null)
    {
        if (empty($noRumah)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => [
                    'error' => 'Nomor rumah tidak boleh kosong'
                ]
            ], 400);
        }

        try {
            $warga = $this->wargaService->getWargaByNoRumah($noRumah);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil data warga berdasarkan nomor rumah berhasil',
                'data'    => $warga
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
}
