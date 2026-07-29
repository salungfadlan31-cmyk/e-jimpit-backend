<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\DashboardService;
use Exception;

class DashboardController extends ResourceController
{
    protected $format = 'json';
    protected $dashboardService;

    public function __construct()
    {
        $this->dashboardService = new DashboardService();
    }

    /**
     * Mengambil statistik dashboard admin (GET /dashboard/admin)
     */
    public function getAdminDashboard()
    {
        // Validasi Role: Hanya Admin atau Bendahara yang diizinkan melihat dashboard statistik
        $role = $this->request->user['role'] ?? null;
        if ($role !== 'admin' && $role !== 'bendahara') {
            return $this->respond([
                'status'   => 403,
                'error'    => 403,
                'messages' => [
                    'error' => 'Akses ditolak. Statistik dashboard hanya untuk Admin atau Bendahara.'
                ]
            ], 403);
        }

        try {
            $stats = $this->dashboardService->getAdminStats();
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil statistik dashboard admin berhasil',
                'data'    => $stats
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
     * Mengambil statistik dashboard petugas (GET /dashboard/petugas)
     */
    public function getPetugasDashboard()
    {
        // Validasi Role: Hanya Petugas yang diizinkan melihat dashboard petugas
        $role = $this->request->user['role'] ?? null;
        if ($role !== 'petugas') {
            return $this->respond([
                'status'   => 403,
                'error'    => 403,
                'messages' => [
                    'error' => 'Akses ditolak. Statistik dashboard ini hanya untuk Petugas.'
                ]
            ], 403);
        }

        $userId = (int) ($this->request->user['id'] ?? 0);

        try {
            $stats = $this->dashboardService->getPetugasStats($userId);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil statistik dashboard petugas berhasil',
                'data'    => $stats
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
     * Mengambil statistik dashboard bendahara (GET /dashboard/bendahara)
     */
    public function getBendaharaDashboard()
    {
        // Validasi Role: Hanya Bendahara yang diizinkan melihat dashboard bendahara
        $role = $this->request->user['role'] ?? null;
        if ($role !== 'bendahara') {
            return $this->respond([
                'status'   => 403,
                'error'    => 403,
                'messages' => [
                    'error' => 'Akses ditolak. Statistik dashboard ini hanya untuk Bendahara.'
                ]
            ], 403);
        }

        try {
            $stats = $this->dashboardService->getBendaharaStats();
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Mengambil statistik dashboard bendahara berhasil',
                'data'    => $stats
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
