<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\PetugasService;
use Exception;

class PetugasController extends ResourceController
{
    protected $format = 'json';
    protected $petugasService;

    public function __construct()
    {
        $this->petugasService = new PetugasService();
    }

    /**
     * Mengambil daftar petugas (GET /petugas)
     */
    public function index()
    {
        $filters = [
            'search' => $this->request->getGet('search')
        ];

        try {
            $petugasList = $this->petugasService->getAllPetugas($filters);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil daftar petugas berhasil',
                'data'    => $petugasList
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
     * Mengambil detail petugas berdasarkan ID (GET /petugas/{id})
     */
    public function show($id = null)
    {
        try {
            $petugas = $this->petugasService->getPetugasById((int) $id);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil detail petugas berhasil',
                'data'    => $petugas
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
     * Menambahkan petugas baru (POST /petugas)
     */
    public function create()
    {
        // Aturan Validasi
        $rules = [
            'nama'       => 'required|max_length[100]',
            'username'   => 'required|alpha_numeric|max_length[50]',
            'password'   => 'required|min_length[6]',
            'hari_tugas' => 'required|in_list[Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu]',
            'no_hp'      => 'permit_empty|numeric|max_length[20]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $data = [
            'nama'       => $this->request->getVar('nama'),
            'username'   => $this->request->getVar('username'),
            'password'   => $this->request->getVar('password'),
            'hari_tugas' => $this->request->getVar('hari_tugas'),
            'no_hp'      => $this->request->getVar('no_hp')
        ];

        try {
            $petugas = $this->petugasService->createPetugas($data);
            return $this->respond([
                'status'  => 201,
                'error'   => null,
                'message' => 'Berhasil menambahkan data petugas',
                'data'    => $petugas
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
     * Memperbarui data petugas (PUT /petugas/{id} atau PATCH /petugas/{id})
     */
    public function update($id = null)
    {
        // Aturan Validasi
        $rules = [
            'nama'         => 'permit_empty|max_length[100]',
            'username'     => 'permit_empty|alpha_numeric|max_length[50]',
            'password'     => 'permit_empty|min_length[6]',
            'hari_tugas'   => 'permit_empty|in_list[Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu]',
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
            'hari_tugas'   => $this->request->getVar('hari_tugas'),
            'no_hp'        => $this->request->getVar('no_hp'),
            'status_aktif' => $this->request->getVar('status_aktif')
        ];

        // Membersihkan field yang bernilai null
        $data = array_filter($data, function($value) {
            return $value !== null;
        });

        try {
            $updatedPetugas = $this->petugasService->updatePetugas((int) $id, $data);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Berhasil memperbarui data petugas',
                'data'    => $updatedPetugas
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
     * Menghapus petugas secara soft delete (DELETE /petugas/{id})
     */
    public function delete($id = null)
    {
        try {
            $this->petugasService->deletePetugas((int) $id);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Berhasil menghapus data petugas (Soft Delete)'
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
