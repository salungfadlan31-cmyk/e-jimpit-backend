<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Models\CashExpenseModel;
use App\Models\TransaksiJimpitModel;
use App\Models\UserModel;
use Exception;

class CashExpenseController extends ResourceController
{
    protected $format = 'json';
    protected $cashExpenseModel;
    protected $transaksiModel;
    protected $userModel;

    public function __construct()
    {
        $this->cashExpenseModel = new CashExpenseModel();
        $this->transaksiModel   = new TransaksiJimpitModel();
        $this->userModel        = new UserModel();
    }

    /**
     * GET /pengeluaran-kas
     * Mengambil ringkasan saldo kas & daftar riwayat pengeluaran kas
     */
    public function index()
    {
        try {
            // 1. Total Pemasukan Jimpitan (akumulatif)
            $jimpitanSum = $this->transaksiModel->selectSum('nominal')->first();
            $totalPemasukan = (float) ($jimpitanSum['nominal'] ?? 0.00);

            // 2. Total Pengeluaran Kas
            $expenseSum = $this->cashExpenseModel->selectSum('amount')->first();
            $totalPengeluaran = (float) ($expenseSum['amount'] ?? 0.00);

            // 3. Saldo Kas Saat Ini = Total Pemasukan - Total Pengeluaran
            $saldoKas = $totalPemasukan - $totalPengeluaran;

            // Search filter
            $search = $this->request->getGet('search');

            $db = \Config\Database::connect();
            $builder = $db->table('cash_expenses c')
                ->select('c.id, c.expense_date, c.purpose, c.amount, c.added_by, c.notes, c.created_at, c.updated_at, u.nama as ditambahkan_oleh')
                ->join('users u', 'u.id = c.added_by', 'left');

            if (!empty($search)) {
                $builder->groupStart()
                    ->like('c.purpose', $search)
                    ->orLike('c.notes', $search)
                    ->orLike('u.nama', $search)
                    ->groupEnd();
            }

            $builder->orderBy('c.expense_date', 'DESC');
            $builder->orderBy('c.id', 'DESC');
            $expenses = $builder->get()->getResultArray();

            foreach ($expenses as &$item) {
                $item['amount'] = (float) $item['amount'];
                if (empty($item['ditambahkan_oleh'])) {
                    $item['ditambahkan_oleh'] = 'Admin';
                }
            }

            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Berhasil mengambil data pengeluaran kas',
                'summary' => [
                    'total_pemasukan'   => $totalPemasukan,
                    'total_pengeluaran' => $totalPengeluaran,
                    'saldo_kas'         => $saldoKas,
                ],
                'data' => $expenses
            ]);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 500,
                'error'    => 500,
                'messages' => ['error' => $e->getMessage()]
            ], 500);
        }
    }

    /**
     * GET /pengeluaran-kas/{id}
     */
    public function show($id = null)
    {
        try {
            $db = \Config\Database::connect();
            $expense = $db->table('cash_expenses c')
                ->select('c.id, c.expense_date, c.purpose, c.amount, c.added_by, c.notes, c.created_at, c.updated_at, u.nama as ditambahkan_oleh')
                ->join('users u', 'u.id = c.added_by', 'left')
                ->where('c.id', (int) $id)
                ->get()
                ->getRowArray();

            if (!$expense) {
                return $this->respond([
                    'status'   => 404,
                    'error'    => 404,
                    'messages' => ['error' => 'Data pengeluaran kas tidak ditemukan']
                ], 404);
            }

            $expense['amount'] = (float) $expense['amount'];
            if (empty($expense['ditambahkan_oleh'])) {
                $expense['ditambahkan_oleh'] = 'Admin';
            }

            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Detail pengeluaran kas',
                'data'    => $expense
            ]);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 500,
                'error'    => 500,
                'messages' => ['error' => $e->getMessage()]
            ], 500);
        }
    }

    /**
     * POST /pengeluaran-kas
     * Menambahkan data pengeluaran kas baru
     */
    public function create()
    {
        $rules = [
            'expense_date' => 'required|valid_date[Y-m-d]',
            'purpose'      => 'required|min_length[3]|max_length[255]',
            'amount'       => 'required|numeric|greater_than[0]',
            'notes'        => 'permit_empty|string',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $userId = $this->request->user['id'] ?? null;

        $data = [
            'expense_date' => $this->request->getVar('expense_date'),
            'purpose'      => $this->request->getVar('purpose'),
            'amount'       => (float) $this->request->getVar('amount'),
            'added_by'     => $userId,
            'notes'        => $this->request->getVar('notes') ?: null,
        ];

        try {
            $insertId = $this->cashExpenseModel->insert($data);
            $newRecord = $this->cashExpenseModel->find($insertId);

            $user = $userId ? $this->userModel->find($userId) : null;
            $newRecord['ditambahkan_oleh'] = $user['nama'] ?? 'Admin';
            $newRecord['amount'] = (float) $newRecord['amount'];

            return $this->respond([
                'status'  => 201,
                'error'   => null,
                'message' => 'Pengeluaran kas berhasil ditambahkan',
                'data'    => $newRecord
            ], 201);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 500,
                'error'    => 500,
                'messages' => ['error' => $e->getMessage()]
            ], 500);
        }
    }

    /**
     * PUT /pengeluaran-kas/{id}
     * Edit pengeluaran kas (hanya dalam 24 jam setelah dibuat)
     */
    public function update($id = null)
    {
        try {
            $expense = $this->cashExpenseModel->find((int) $id);
            if (!$expense) {
                return $this->respond([
                    'status'  => 404,
                    'error'   => 404,
                    'message' => 'Data pengeluaran tidak ditemukan'
                ], 404);
            }

            // Cek 24 jam
            $createdAt = strtotime($expense['created_at']);
            $now       = time();
            if (($now - $createdAt) > 86400) {
                return $this->respond([
                    'status'  => 403,
                    'error'   => 403,
                    'message' => 'Data hanya bisa diedit dalam 24 jam setelah dibuat'
                ], 403);
            }

            $data = [];
            if ($this->request->getVar('expense_date') !== null) {
                $data['expense_date'] = $this->request->getVar('expense_date');
            }
            if ($this->request->getVar('purpose') !== null) {
                $data['purpose'] = $this->request->getVar('purpose');
            }
            if ($this->request->getVar('amount') !== null) {
                $data['amount'] = (float) $this->request->getVar('amount');
            }
            if ($this->request->getVar('notes') !== null) {
                $data['notes'] = $this->request->getVar('notes') ?: null;
            }

            if (empty($data)) {
                return $this->respond([
                    'status'  => 400,
                    'error'   => 400,
                    'message' => 'Tidak ada data yang diubah'
                ], 400);
            }

            $this->cashExpenseModel->update((int) $id, $data);

            // Ambil data terbaru dengan join
            $db = \Config\Database::connect();
            $updated = $db->table('cash_expenses c')
                ->select('c.id, c.expense_date, c.purpose, c.amount, c.added_by, c.notes, c.created_at, c.updated_at, u.nama as ditambahkan_oleh')
                ->join('users u', 'u.id = c.added_by', 'left')
                ->where('c.id', (int) $id)
                ->get()->getRowArray();

            if ($updated) {
                $updated['amount'] = (float) $updated['amount'];
                if (empty($updated['ditambahkan_oleh'])) {
                    $updated['ditambahkan_oleh'] = 'Admin';
                }
            }

            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Pengeluaran kas berhasil diperbarui',
                'data'    => $updated
            ]);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 500,
                'error'    => 500,
                'messages' => ['error' => $e->getMessage()]
            ], 500);
        }
    }

    /**
     * DELETE /pengeluaran-kas/{id}
     * Hapus pengeluaran kas (hanya dalam 24 jam setelah dibuat)
     */
    public function delete($id = null)
    {
        try {
            $expense = $this->cashExpenseModel->find((int) $id);
            if (!$expense) {
                return $this->respond([
                    'status'  => 404,
                    'error'   => 404,
                    'message' => 'Data pengeluaran tidak ditemukan'
                ], 404);
            }

            // Cek 24 jam
            $createdAt = strtotime($expense['created_at']);
            $now       = time();
            if (($now - $createdAt) > 86400) {
                return $this->respond([
                    'status'  => 403,
                    'error'   => 403,
                    'message' => 'Data hanya bisa dihapus dalam 24 jam setelah dibuat'
                ], 403);
            }

            $this->cashExpenseModel->delete((int) $id);

            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Pengeluaran kas berhasil dihapus'
            ]);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 500,
                'error'    => 500,
                'messages' => ['error' => $e->getMessage()]
            ], 500);
        }
    }
}
