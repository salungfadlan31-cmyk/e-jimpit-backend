<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\LaporanService;
use App\Services\ExcelExportService;
use App\Services\AgendaJimpitanExport;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Exception;

class LaporanController extends ResourceController
{
    protected $format = 'json';
    protected $laporanService;
    protected $excelExportService;

    public function __construct()
    {
        $this->laporanService = new LaporanService();
        $this->excelExportService = new ExcelExportService();
    }

    /**
     * Mengambil laporan harian (GET /laporan/harian)
     */
    public function laporanHarian()
    {
        $rules = [
            'tanggal' => 'permit_empty|valid_date[Y-m-d]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $tanggal = $this->request->getGet('tanggal') ?: date('Y-m-d');

        try {
            $data = $this->laporanService->getLaporanHarian($tanggal);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Laporan harian berhasil diambil',
                'data'    => $data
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
     * Mengambil laporan bulanan (GET /laporan/bulanan)
     */
    public function laporanBulanan()
    {
        $rules = [
            'bulan' => 'permit_empty|is_natural_no_zero|less_than[13]',
            'tahun' => 'permit_empty|is_natural_no_zero'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $bulan = $this->request->getGet('bulan') ? (int) $this->request->getGet('bulan') : (int) date('m');
        $tahun = $this->request->getGet('tahun') ? (int) $this->request->getGet('tahun') : (int) date('Y');

        try {
            $data = $this->laporanService->getLaporanBulanan($bulan, $tahun);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Laporan bulanan berhasil diambil',
                'data'    => $data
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
     * Mengambil laporan tahunan (GET /laporan/tahunan)
     */
    public function laporanTahunan()
    {
        $rules = [
            'tahun' => 'permit_empty|is_natural_no_zero'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $tahun = $this->request->getGet('tahun') ? (int) $this->request->getGet('tahun') : (int) date('Y');

        try {
            $data = $this->laporanService->getLaporanTahunan($tahun);
            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Laporan tahunan berhasil diambil',
                'data'    => $data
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
     * Export Laporan Harian ke Excel (GET /laporan/harian/export)
     */
    public function exportHarian()
    {
        $rules = [
            'tanggal' => 'permit_empty|valid_date[Y-m-d]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $tanggal = $this->request->getGet('tanggal') ?: date('Y-m-d');

        try {
            $data = $this->laporanService->getLaporanHarian($tanggal);
            $spreadsheet = $this->excelExportService->exportHarian($data);

            $filename = 'laporan_jimpitan_harian_' . $tanggal . '.xlsx';

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Expose-Headers: Content-Disposition');

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            exit;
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
     * Export Laporan Bulanan ke Excel (GET /laporan/bulanan/export)
     */
    public function exportBulanan()
    {
        $rules = [
            'bulan' => 'permit_empty|is_natural_no_zero|less_than[13]',
            'tahun' => 'permit_empty|is_natural_no_zero'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $bulan = $this->request->getGet('bulan') ? (int) $this->request->getGet('bulan') : (int) date('m');
        $tahun = $this->request->getGet('tahun') ? (int) $this->request->getGet('tahun') : (int) date('Y');

        try {
            $data = $this->laporanService->getLaporanBulanan($bulan, $tahun);
            $spreadsheet = $this->excelExportService->exportBulanan($data);

            $filename = 'laporan_jimpitan_bulanan_' . $tahun . '_' . str_pad($bulan, 2, '0', STR_PAD_LEFT) . '.xlsx';

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Expose-Headers: Content-Disposition');

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            exit;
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
     * Export Laporan Tahunan ke Excel (GET /laporan/tahunan/export)
     */
    public function exportTahunan()
    {
        $rules = [
            'tahun' => 'permit_empty|is_natural_no_zero'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $tahun = $this->request->getGet('tahun') ? (int) $this->request->getGet('tahun') : (int) date('Y');

        try {
            $data = $this->laporanService->getLaporanTahunan($tahun);
            $spreadsheet = $this->excelExportService->exportTahunan($data);

            $filename = 'laporan_jimpitan_tahunan_' . $tahun . '.xlsx';

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Expose-Headers: Content-Disposition');

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            exit;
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
     * Export Agenda Jimpitan ke Excel (GET /laporan/agenda/export)
     * Param: bulan (1-12), tahun (YYYY)
     */
    public function exportAgenda()
    {
        $rules = [
            'bulan' => 'permit_empty|is_natural_no_zero|less_than[13]',
            'tahun' => 'permit_empty|is_natural_no_zero',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        $bulan = $this->request->getGet('bulan') ? (int) $this->request->getGet('bulan') : (int) date('m');
        $tahun = $this->request->getGet('tahun') ? (int) $this->request->getGet('tahun') : (int) date('Y');

        try {
            $export      = new AgendaJimpitanExport();
            $spreadsheet = $export->generate($bulan, $tahun);

            $filename = 'agenda_jimpitan_' . $tahun . '_' . str_pad($bulan, 2, '0', STR_PAD_LEFT) . '.xlsx';

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Expose-Headers: Content-Disposition');

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            exit;
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 500,
                'error'    => 500,
                'messages' => ['error' => $e->getMessage()]
            ], 500);
        }
    }

    /**
     * Laporan Per RT (GET /laporan/per-rt?rt=01&bulan=6&tahun=2026)
     */
    public function laporanPerRt()
    {
        $rt    = $this->request->getGet('rt') ?? '01';
        $bulan = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun = (int) ($this->request->getGet('tahun') ?? date('Y'));

        try {
            $data = $this->laporanService->getLaporanPerRt($rt, $bulan, $tahun);
            return $this->respond(['status' => 200, 'error' => null, 'message' => 'Laporan per RT berhasil diambil', 'data' => $data]);
        } catch (Exception $e) {
            return $this->respond(['status' => 500, 'error' => 500, 'messages' => ['error' => $e->getMessage()]], 500);
        }
    }

    /**
     * Laporan Per Warga (GET /laporan/per-warga?warga_id=1&bulan=6&tahun=2026)
     */
    public function laporanPerWarga()
    {
        $wargaId = (int) ($this->request->getGet('warga_id') ?? 0);
        $bulan   = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun   = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if ($wargaId <= 0) {
            return $this->respond(['status' => 400, 'error' => 400, 'messages' => ['error' => 'warga_id diperlukan']], 400);
        }

        try {
            $data = $this->laporanService->getLaporanPerWarga($wargaId, $bulan, $tahun);
            return $this->respond(['status' => 200, 'error' => null, 'message' => 'Laporan per warga berhasil diambil', 'data' => $data]);
        } catch (Exception $e) {
            return $this->respond(['status' => 500, 'error' => 500, 'messages' => ['error' => $e->getMessage()]], 500);
        }
    }

    /**
     * Laporan Harian Per RT (GET /laporan/harian/per-rt?rt=01&tanggal=2026-06-26)
     */
    public function laporanHarianPerRt()
    {
        $rt      = $this->request->getGet('rt') ?? '01';
        $tanggal = $this->request->getGet('tanggal') ?: date('Y-m-d');

        try {
            $data = $this->laporanService->getLaporanHarianPerRt($rt, $tanggal);
            return $this->respond(['status' => 200, 'error' => null, 'message' => 'Laporan harian per RT berhasil diambil', 'data' => $data]);
        } catch (Exception $e) {
            return $this->respond(['status' => 500, 'error' => 500, 'messages' => ['error' => $e->getMessage()]], 500);
        }
    }

    /**
     * Laporan Tahunan Per RT (GET /laporan/tahunan/per-rt?rt=01&tahun=2026)
     */
    public function laporanTahunanPerRt()
    {
        $rt    = $this->request->getGet('rt') ?? '01';
        $tahun = (int) ($this->request->getGet('tahun') ?? date('Y'));

        try {
            $data = $this->laporanService->getLaporanTahunanPerRt($rt, $tahun);
            return $this->respond(['status' => 200, 'error' => null, 'message' => 'Laporan tahunan per RT berhasil diambil', 'data' => $data]);
        } catch (Exception $e) {
            return $this->respond(['status' => 500, 'error' => 500, 'messages' => ['error' => $e->getMessage()]], 500);
        }
    }

    /**
     * Daftar warga (GET /laporan/warga?rt=01) — untuk dropdown/search
     */
    public function getDaftarWarga()
    {
        $rt = $this->request->getGet('rt');
        try {
            $data = $this->laporanService->getDaftarWarga($rt);
            return $this->respond(['status' => 200, 'error' => null, 'message' => 'OK', 'data' => $data]);
        } catch (Exception $e) {
            return $this->respond(['status' => 500, 'error' => 500, 'messages' => ['error' => $e->getMessage()]], 500);
        }
    }
}
