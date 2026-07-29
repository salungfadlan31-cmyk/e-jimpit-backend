<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\TransaksiJimpitService;
use Exception;

class TransaksiJimpitController extends ResourceController
{
    protected $format = 'json';
    protected $transaksiService;

    public function __construct()
    {
        $this->transaksiService = new TransaksiJimpitService();
    }

    /**
     * Mengambil riwayat transaksi jimpit (GET /jimpitan)
     */
    public function index()
    {
        $filters = [
            'tanggal'    => $this->request->getGet('tanggal'),
            'petugas_id' => $this->request->getGet('petugas_id')
        ];

        // Membersihkan filter yang kosong
        $filters = array_filter($filters, function($value) {
            return $value !== null && $value !== '';
        });

        try {
            $riwayat = $this->transaksiService->getRiwayatTransaksi($filters);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil riwayat transaksi berhasil',
                'data'    => $riwayat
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
     * Mengambil detail transaksi jimpit berdasarkan ID (GET /jimpitan/{id})
     */
    public function show($id = null)
    {
        try {
            $transaksi = $this->transaksiService->getTransaksiById((int) $id);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil detail transaksi berhasil',
                'data'    => $transaksi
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
     * Mencatat transaksi jimpit baru (POST /jimpitan)
     */
    public function create()
    {
        // Aturan Validasi
        $rules = [
            'warga_id'     => 'required|is_natural_no_zero',
            'status'       => 'required|in_list[ada,tidak_ada]',
            'input_method' => 'permit_empty|in_list[qr,manual]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        // Ambil user_id dari payload JWT token yang didecode oleh JWTFilter
        $userId = $this->request->user['id'] ?? null;

        if (!$userId) {
            return $this->respond([
                'status'   => 401,
                'error'    => 401,
                'messages' => [
                    'error' => 'Sesi autentikasi tidak valid'
                ]
            ], 401);
        }

        $data = [
            'warga_id'     => $this->request->getVar('warga_id'),
            'status'       => $this->request->getVar('status'),
            'input_method' => $this->request->getVar('input_method') ?? 'qr',
            'user_id'      => $userId
        ];

        try {
            $transaksi = $this->transaksiService->catatTransaksi($data);
            return $this->respond([
                'status'  => 201,
                'error'   => null,
                'message' => 'Berhasil mencatat transaksi jimpitan',
                'data'    => $transaksi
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
     * Mengambil daftar warga & status jimpitan manual (GET /jimpitan/manual-list)
     */
    public function getManualList()
    {
        $filters = [
            'tanggal' => $this->request->getGet('tanggal') ?? date('Y-m-d'),
            'rt'      => $this->request->getGet('rt') ?? '',
            'search'  => $this->request->getGet('search') ?? ''
        ];

        try {
            $list = $this->transaksiService->getManualList($filters);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Berhasil mengambil daftar jimpitan manual',
                'data'    => $list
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
     * Menyimpan / memperbarui transaksi jimpitan manual (POST /jimpitan/manual-save)
     */
    public function saveManual()
    {
        $rules = [
            'warga_id' => 'required|is_natural_no_zero',
            'status'   => 'required|in_list[ada,tidak_ada,hapus,belum]',
            'tanggal'  => 'permit_empty|valid_date[Y-m-d]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $userId = $this->request->user['id'] ?? null;
        if (!$userId) {
            return $this->respond([
                'status'   => 401,
                'error'    => 401,
                'messages' => ['error' => 'Sesi autentikasi tidak valid']
            ], 401);
        }

        $data = [
            'warga_id' => $this->request->getVar('warga_id'),
            'status'   => $this->request->getVar('status'),
            'tanggal'  => $this->request->getVar('tanggal') ?? date('Y-m-d'),
            'user_id'  => $userId
        ];

        try {
            $result = $this->transaksiService->saveManual($data);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Berhasil menyimpan status jimpitan manual',
                'data'    => $result
            ]);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => ['error' => $e->getMessage()]
            ], 400);
        }
    }
}
