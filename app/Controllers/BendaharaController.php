<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\BendaharaService;
use Exception;

class BendaharaController extends ResourceController
{
    protected $format = 'json';
    protected $bendaharaService;

    public function __construct()
    {
        $this->bendaharaService = new BendaharaService();
    }

    /**
     * Mengambil daftar bendahara (GET /bendahara)
     */
    public function index()
    {
        $filters = [
            'search' => $this->request->getGet('search')
        ];

        try {
            $bendaharaList = $this->bendaharaService->getAllBendahara($filters);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil daftar bendahara berhasil',
                'data'    => $bendaharaList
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
     * Mengambil detail bendahara berdasarkan ID (GET /bendahara/{id})
     */
    public function show($id = null)
    {
        try {
            $bendahara = $this->bendaharaService->getBendaharaById((int) $id);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil detail bendahara berhasil',
                'data'    => $bendahara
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
     * Menambahkan bendahara baru (POST /bendahara)
     */
    public function create()
    {
        // Aturan Validasi
        $rules = [
            'nama'     => 'required|max_length[100]',
            'username' => 'required|alpha_numeric|max_length[50]',
            'password' => 'required|min_length[6]',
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

        try {
            $bendahara = $this->bendaharaService->createBendahara($data);
            return $this->respond([
                'status'  => 201,
                'error'   => null,
                'message' => 'Berhasil menambahkan data bendahara',
                'data'    => $bendahara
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
     * Memperbarui data bendahara (PUT /bendahara/{id} atau PATCH /bendahara/{id})
     */
    public function update($id = null)
    {
        // Aturan Validasi
        $rules = [
            'nama'         => 'permit_empty|max_length[100]',
            'username'     => 'permit_empty|alpha_numeric|max_length[50]',
            'password'     => 'permit_empty|min_length[6]',
            'no_hp'        => 'permit_empty|numeric|max_length[20]',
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
            'username'     => $this->request->getVar('username'),
            'password'     => $this->request->getVar('password'),
            'no_hp'        => $this->request->getVar('no_hp'),
            'status_aktif' => $this->request->getVar('status_aktif')
        ];

        // Membersihkan field yang bernilai null
        $data = array_filter($data, function($value) {
            return $value !== null;
        });

        try {
            $updatedBendahara = $this->bendaharaService->updateBendahara((int) $id, $data);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Berhasil memperbarui data bendahara',
                'data'    => $updatedBendahara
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
     * Menghapus bendahara secara soft delete (DELETE /bendahara/{id})
     */
    public function delete($id = null)
    {
        try {
            $this->bendaharaService->deleteBendahara((int) $id);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Berhasil menghapus data bendahara (Soft Delete)'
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
