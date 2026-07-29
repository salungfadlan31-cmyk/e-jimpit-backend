<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use App\Services\SettingsService;
use Exception;

class ExcelExportService
{
    protected $settingsService;

    public function __construct()
    {
        $this->settingsService = new SettingsService();
    }

    /**
     * Export Laporan Harian ke Excel
     */
    public function exportHarian(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Harian');

        $settings = $this->settingsService->getSettings();
        $namaDusun = $settings['nama_dusun'] ?? 'E-Jimpit';

        // 1. Judul & Metadata Laporan (Merge A-H agar tidak melebarkan kolom No)
        $sheet->setCellValue('A1', 'LAPORAN HARIAN JIMPITAN');
        $sheet->setCellValue('A2', 'Dusun: ' . $namaDusun);
        $sheet->setCellValue('A3', 'Tanggal Laporan: ' . $data['tanggal']);
        $sheet->setCellValue('A4', 'Tanggal Cetak: ' . date('Y-m-d H:i:s'));

        $sheet->mergeCells('A1:H1');
        $sheet->mergeCells('A2:H2');
        $sheet->mergeCells('A3:H3');
        $sheet->mergeCells('A4:H4');

        // Styling Judul & Metadata
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2:A4')->getFont()->setItalic(true);

        // 2. Ringkasan Summary (Merge A-C agar label tidak terpotong oleh lebar kolom No)
        $sheet->setCellValue('A6', 'Ringkasan Laporan');
        $sheet->mergeCells('A6:D6');
        $sheet->getStyle('A6')->getFont()->setBold(true)->setSize(12);

        $sheet->setCellValue('A7', 'Jumlah Transaksi');
        $sheet->mergeCells('A7:C7');
        $sheet->setCellValue('D7', $data['summary']['jumlah_transaksi']);

        $sheet->setCellValue('A8', 'Warga Membayar');
        $sheet->mergeCells('A8:C8');
        $sheet->setCellValue('D8', $data['summary']['jumlah_warga_membayar']);

        $sheet->setCellValue('A9', 'Warga Tidak Membayar');
        $sheet->mergeCells('A9:C9');
        $sheet->setCellValue('D9', $data['summary']['jumlah_warga_tidak_membayar']);

        $sheet->setCellValue('A10', 'Total Nominal');
        $sheet->mergeCells('A10:C10');
        $sheet->setCellValue('D10', $data['summary']['total_nominal']);
        $sheet->getStyle('D10')->getNumberFormat()->setFormatCode('#,##0.00');

        $sheet->getStyle('A7:A10')->getFont()->setBold(true);

        // 3. Header & Data Tabel per RT
        $headers = ['No', 'Jam Scan', 'ID Warga', 'Nama Warga', 'No. Rumah', 'Petugas', 'Status', 'Nominal'];

        if (!empty($data['per_rt'])) {
            $currentRow = 12;
            $subtotalCells = [];

            foreach ($data['per_rt'] as $rtKey => $wargaList) {
                $rtTitle = 'RT ' . str_pad($rtKey, 2, '0', STR_PAD_LEFT);

                // Section Banner RT
                $sheet->setCellValue('A' . $currentRow, $rtTitle);
                $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
                $sheet->getStyle("A{$currentRow}:H{$currentRow}")->getFont()->setBold(true)->setSize(11)->setColor(new Color(Color::COLOR_WHITE));
                $sheet->getStyle("A{$currentRow}:H{$currentRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('1F497D'); // Dark Navy Banner
                $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $currentRow++;

                // Header Tabel RT
                $col = 'A';
                foreach ($headers as $header) {
                    $sheet->setCellValue($col . $currentRow, $header);
                    $col++;
                }

                $headerRange = "A{$currentRow}:H{$currentRow}";
                $sheet->getStyle($headerRange)->getFont()->setBold(true)->setColor(new Color(Color::COLOR_WHITE));
                $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('4F81BD');
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $tableStartRow = $currentRow + 1;
                $currentRow++;

                // Data Transaksi / Warga di RT ini
                $no = 1;
                foreach ($wargaList as $tx) {
                    $inputMethod = $tx['input_method'] ?? 'qr';
                    $userRole = $tx['user_role'] ?? '';
                    $namaPetugas = $tx['nama_petugas'] ?? '-';
                    $status = $tx['status'] ?? 'tidak_ada';

                    if ($inputMethod === 'manual' || $userRole === 'admin' || strtolower($namaPetugas) === 'admin' || empty($namaPetugas) || $namaPetugas === '-') {
                        if ($status === 'ada' || $inputMethod === 'manual') {
                            $namaPetugas = 'Admin';
                        } else {
                            $namaPetugas = '-';
                        }
                    }

                    $sheet->setCellValue('A' . $currentRow, $no++);
                    $sheet->setCellValue('B' . $currentRow, $tx['jam_scan']);
                    $sheet->setCellValue('C' . $currentRow, $tx['nomor_warga']);
                    $sheet->setCellValue('D' . $currentRow, $tx['nama_warga']);
                    $sheet->setCellValue('E' . $currentRow, $tx['no_rumah']);
                    $sheet->setCellValue('F' . $currentRow, $namaPetugas);
                    $sheet->setCellValue('G' . $currentRow, ucfirst(str_replace('_', ' ', $status)));
                    $sheet->setCellValue('H' . $currentRow, $tx['nominal']);
                    $sheet->getStyle('H' . $currentRow)->getNumberFormat()->setFormatCode('#,##0.00');

                    // Perataan alignment
                    $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('B' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('C' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('E' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('G' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    $currentRow++;
                }

                $tableEndRow = $currentRow - 1;

                // Subtotal Row per RT
                $sheet->setCellValue('A' . $currentRow, 'SUBTOTAL ' . $rtTitle);
                $sheet->mergeCells("A{$currentRow}:G{$currentRow}");
                $sheet->setCellValue('H' . $currentRow, "=SUM(H{$tableStartRow}:H{$tableEndRow})");
                $sheet->getStyle('H' . $currentRow)->getNumberFormat()->setFormatCode('#,##0.00');

                $subtotalRange = "A{$currentRow}:H{$currentRow}";
                $sheet->getStyle($subtotalRange)->getFont()->setBold(true);
                $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle($subtotalRange)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle($subtotalRange)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

                $subtotalCells[] = 'H' . $currentRow;

                $currentRow += 2; // Spacing sebelum RT berikutnya
            }

            // Total Keseluruhan (Grand Total)
            $sheet->setCellValue('A' . $currentRow, 'TOTAL KESELURUHAN');
            $sheet->mergeCells("A{$currentRow}:G{$currentRow}");
            $sheet->setCellValue('H' . $currentRow, "=SUM(" . implode(',', $subtotalCells) . ")");
            $sheet->getStyle('H' . $currentRow)->getNumberFormat()->setFormatCode('#,##0.00');

            $totalRange = "A{$currentRow}:H{$currentRow}";
            $sheet->getStyle($totalRange)->getFont()->setBold(true)->setSize(11);
            $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle($totalRange)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle($totalRange)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_DOUBLE);

        } else {
            // Fallback jika per_rt kosong
            $no = 1;
            $currentRow = 13;
            foreach ($data['detail_transaksi'] as $tx) {
                $inputMethod = $tx['input_method'] ?? 'qr';
                $userRole = $tx['user_role'] ?? '';
                $namaPetugas = $tx['nama_petugas'] ?? '-';

                if ($inputMethod === 'manual' || $userRole === 'admin' || strtolower($namaPetugas) === 'admin' || empty($namaPetugas) || $namaPetugas === '-') {
                    $namaPetugas = 'Admin';
                }

                $sheet->setCellValue('A' . $currentRow, $no++);
                $sheet->setCellValue('B' . $currentRow, $tx['jam_scan']);
                $sheet->setCellValue('C' . $currentRow, $tx['nomor_warga']);
                $sheet->setCellValue('D' . $currentRow, $tx['nama_warga']);
                $sheet->setCellValue('E' . $currentRow, $tx['no_rumah']);
                $sheet->setCellValue('F' . $currentRow, $namaPetugas);
                $sheet->setCellValue('G' . $currentRow, ucfirst(str_replace('_', ' ', $tx['status'])));
                $sheet->setCellValue('H' . $currentRow, $tx['nominal']);
                $sheet->getStyle('H' . $currentRow)->getNumberFormat()->setFormatCode('#,##0.00');

                $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('B' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('C' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('E' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('G' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $currentRow++;
            }

            $sheet->setCellValue('A' . $currentRow, 'TOTAL');
            $sheet->mergeCells("A{$currentRow}:G{$currentRow}");
            $sheet->setCellValue('H' . $currentRow, "=SUM(H13:H" . ($currentRow - 1) . ")");
            $sheet->getStyle('H' . $currentRow)->getNumberFormat()->setFormatCode('#,##0.00');

            $totalRange = "A{$currentRow}:H{$currentRow}";
            $sheet->getStyle($totalRange)->getFont()->setBold(true);
            $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle($totalRange)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle($totalRange)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_DOUBLE);
        }

        // Lebar kolom A diset pas untuk nomor (tidak melebarkan kolom No)
        $sheet->getColumnDimension('A')->setAutoSize(false);
        $sheet->getColumnDimension('A')->setWidth(6);

        // Mengatur lebar kolom B-H otomatis
        foreach (range('B', 'H') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * Export Laporan Bulanan ke Excel
     */
    public function exportBulanan(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Bulanan');

        $settings = $this->settingsService->getSettings();
        $namaDusun = $settings['nama_dusun'] ?? 'E-Jimpit';
        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $namaBulan = $bulanNames[$data['bulan']] ?? $data['bulan'];

        // 1. Judul & Metadata Laporan
        $sheet->setCellValue('A1', 'LAPORAN BULANAN JIMPITAN');
        $sheet->setCellValue('A2', 'Dusun: ' . $namaDusun);
        $sheet->setCellValue('A3', "Periode: {$namaBulan} {$data['tahun']}");
        $sheet->setCellValue('A4', 'Tanggal Cetak: ' . date('Y-m-d H:i:s'));

        $sheet->mergeCells('A1:F1');
        $sheet->mergeCells('A2:F2');
        $sheet->mergeCells('A3:F3');
        $sheet->mergeCells('A4:F4');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2:A4')->getFont()->setItalic(true);

        // 2. Ringkasan Summary
        $sheet->setCellValue('A6', 'Ringkasan Laporan');
        $sheet->mergeCells('A6:C6');
        $sheet->getStyle('A6')->getFont()->setBold(true)->setSize(12);

        $sheet->setCellValue('A7', 'Jumlah Transaksi');
        $sheet->mergeCells('A7:B7');
        $sheet->setCellValue('C7', $data['summary']['jumlah_transaksi']);

        $sheet->setCellValue('A8', 'Warga Membayar');
        $sheet->mergeCells('A8:B8');
        $sheet->setCellValue('C8', $data['summary']['jumlah_warga_membayar']);

        $sheet->setCellValue('A9', 'Warga Tidak Membayar');
        $sheet->mergeCells('A9:B9');
        $sheet->setCellValue('C9', $data['summary']['jumlah_warga_tidak_membayar']);

        $sheet->setCellValue('A10', 'Total Nominal');
        $sheet->mergeCells('A10:B10');
        $sheet->setCellValue('C10', $data['summary']['total_nominal']);
        $sheet->getStyle('C10')->getNumberFormat()->setFormatCode('#,##0.00');

        $sheet->getStyle('A7:A10')->getFont()->setBold(true);

        // 3. Header Tabel
        $headers = ['No', 'Tanggal', 'Jumlah Transaksi', 'Warga Membayar', 'Warga Tidak Membayar', 'Nominal'];
        $rowNum = 12;
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . $rowNum, $header);
            $col++;
        }

        $headerRange = 'A12:F12';
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->setColor(new Color(Color::COLOR_WHITE));
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('4F81BD');
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 4. Data Harian
        $no = 1;
        $currentRow = 13;
        foreach ($data['breakdown_harian'] as $row) {
            $sheet->setCellValue('A' . $currentRow, $no++);
            $sheet->setCellValue('B' . $currentRow, $row['tanggal']);
            $sheet->setCellValue('C' . $currentRow, $row['jumlah_transaksi']);
            $sheet->setCellValue('D' . $currentRow, $row['jumlah_warga_membayar']);
            $sheet->setCellValue('E' . $currentRow, $row['jumlah_warga_tidak_membayar']);
            $sheet->setCellValue('F' . $currentRow, $row['total_nominal']);
            $sheet->getStyle('F' . $currentRow)->getNumberFormat()->setFormatCode('#,##0.00');

            $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $currentRow++;
        }

        // 5. Total Row
        $sheet->setCellValue('A' . $currentRow, 'TOTAL');
        $sheet->mergeCells("A{$currentRow}:E{$currentRow}");
        $sheet->setCellValue('F' . $currentRow, "=SUM(F13:F" . ($currentRow - 1) . ")");
        $sheet->getStyle('F' . $currentRow)->getNumberFormat()->setFormatCode('#,##0.00');

        $totalRange = "A{$currentRow}:F{$currentRow}";
        $sheet->getStyle($totalRange)->getFont()->setBold(true);
        $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle($totalRange)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($totalRange)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_DOUBLE);

        // Lebar kolom A diset pas untuk nomor (tidak melebarkan kolom No)
        $sheet->getColumnDimension('A')->setAutoSize(false);
        $sheet->getColumnDimension('A')->setWidth(6);

        // Mengatur lebar kolom B-F otomatis
        foreach (range('B', 'F') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * Export Laporan Tahunan ke Excel
     */
    public function exportTahunan(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Tahunan');

        $settings = $this->settingsService->getSettings();
        $namaDusun = $settings['nama_dusun'] ?? 'E-Jimpit';

        // 1. Judul & Metadata Laporan
        $sheet->setCellValue('A1', 'LAPORAN TAHUNAN JIMPITAN');
        $sheet->setCellValue('A2', 'Dusun: ' . $namaDusun);
        $sheet->setCellValue('A3', "Tahun Periode: {$data['tahun']}");
        $sheet->setCellValue('A4', 'Tanggal Cetak: ' . date('Y-m-d H:i:s'));

        $sheet->mergeCells('A1:F1');
        $sheet->mergeCells('A2:F2');
        $sheet->mergeCells('A3:F3');
        $sheet->mergeCells('A4:F4');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2:A4')->getFont()->setItalic(true);

        // 2. Ringkasan Summary
        $sheet->setCellValue('A6', 'Ringkasan Laporan');
        $sheet->mergeCells('A6:C6');
        $sheet->getStyle('A6')->getFont()->setBold(true)->setSize(12);

        $sheet->setCellValue('A7', 'Jumlah Transaksi');
        $sheet->mergeCells('A7:B7');
        $sheet->setCellValue('C7', $data['summary']['jumlah_transaksi']);

        $sheet->setCellValue('A8', 'Warga Membayar');
        $sheet->mergeCells('A8:B8');
        $sheet->setCellValue('C8', $data['summary']['jumlah_warga_membayar']);

        $sheet->setCellValue('A9', 'Warga Tidak Membayar');
        $sheet->mergeCells('A9:B9');
        $sheet->setCellValue('C9', $data['summary']['jumlah_warga_tidak_membayar']);

        $sheet->setCellValue('A10', 'Total Nominal');
        $sheet->mergeCells('A10:B10');
        $sheet->setCellValue('C10', $data['summary']['total_nominal']);
        $sheet->getStyle('C10')->getNumberFormat()->setFormatCode('#,##0.00');

        $sheet->getStyle('A7:A10')->getFont()->setBold(true);

        // 3. Header Tabel
        $headers = ['No', 'Bulan', 'Jumlah Transaksi', 'Warga Membayar', 'Warga Tidak Membayar', 'Nominal'];
        $rowNum = 12;
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . $rowNum, $header);
            $col++;
        }

        $headerRange = 'A12:F12';
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->setColor(new Color(Color::COLOR_WHITE));
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('4F81BD');
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 4. Data Bulanan
        $no = 1;
        $currentRow = 13;
        foreach ($data['breakdown_bulanan'] as $row) {
            $sheet->setCellValue('A' . $currentRow, $no++);
            $sheet->setCellValue('B' . $currentRow, $row['bulan_nama']);
            $sheet->setCellValue('C' . $currentRow, $row['jumlah_transaksi']);
            $sheet->setCellValue('D' . $currentRow, $row['jumlah_warga_membayar']);
            $sheet->setCellValue('E' . $currentRow, $row['jumlah_warga_tidak_membayar']);
            $sheet->setCellValue('F' . $currentRow, $row['total_nominal']);
            $sheet->getStyle('F' . $currentRow)->getNumberFormat()->setFormatCode('#,##0.00');

            $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $currentRow++;
        }

        // 5. Total Row
        $sheet->setCellValue('A' . $currentRow, 'TOTAL');
        $sheet->mergeCells("A{$currentRow}:E{$currentRow}");
        $sheet->setCellValue('F' . $currentRow, "=SUM(F13:F" . ($currentRow - 1) . ")");
        $sheet->getStyle('F' . $currentRow)->getNumberFormat()->setFormatCode('#,##0.00');

        $totalRange = "A{$currentRow}:F{$currentRow}";
        $sheet->getStyle($totalRange)->getFont()->setBold(true);
        $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle($totalRange)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($totalRange)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_DOUBLE);

        // Lebar kolom A diset pas untuk nomor (tidak melebarkan kolom No)
        $sheet->getColumnDimension('A')->setAutoSize(false);
        $sheet->getColumnDimension('A')->setWidth(6);

        // Mengatur lebar kolom B-F otomatis
        foreach (range('B', 'F') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
