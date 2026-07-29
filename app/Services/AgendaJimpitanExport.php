<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use App\Models\WargaModel;
use App\Models\TransaksiJimpitModel;
use App\Services\SettingsService;

/**
 * AgendaJimpitanExport
 *
 * Satu sheet, semua RT. Sebelum RT ke-2 dan seterusnya, header (NO|NAMA|TANGGAL|TOTAL|TARGET|MINUS)
 * ditulis ulang agar tiap seksi RT punya headernya sendiri.
 * Freeze: kolom A–B (nama tidak scroll kanan), baris bebas scroll.
 */
class AgendaJimpitanExport
{
    // ── Warna ARGB ──────────────────────────────────────────────────────────
    private const CLR_JUDUL  = 'F2AE00'; // Kuning
    private const CLR_HEADER = '1A9C00'; // Hijau
    private const CLR_DATA   = 'FFFFFFFF';
    private const CLR_WHITE  = 'FFFFFFFF';
    private const CLR_RED    = 'FFFF0000';
    private const CLR_NONE   = 'FFFFFFFF';

    protected SettingsService $settingsService;
    protected WargaModel $wargaModel;
    protected TransaksiJimpitModel $transaksiModel;

    public function __construct()
    {
        $this->settingsService = new SettingsService();
        $this->wargaModel      = new WargaModel();
        $this->transaksiModel  = new TransaksiJimpitModel();
    }

    // ────────────────────────────────────────────────────────────────────────
    // PUBLIC ENTRY POINT
    // ────────────────────────────────────────────────────────────────────────

    public function generate(int $bulan, int $tahun): Spreadsheet
    {
        $settings  = $this->settingsService->getSettings();
        $namaDusun = $settings['nama_dusun']      ?? 'Dusun';
        $tarif     = (float)($settings['nominal_default'] ?? 500);

        $jumlahHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
        $namaBulan  = $this->namaBulan($bulan);
        $targetVal  = $tarif * $jumlahHari;

        // ── Ambil warga ─────────────────────────────────────────────────────
        $allWarga = $this->wargaModel
            ->where('status_aktif', 1)
            ->orderBy('rt', 'ASC')
            ->orderBy('CAST(no_rumah AS UNSIGNED)', 'ASC')
            ->orderBy('no_rumah', 'ASC')
            ->orderBy('nama', 'ASC')
            ->findAll();

        $wargaPerRt = [];
        foreach ($allWarga as $w) {
            $wargaPerRt[$w['rt'] ?? '00'][] = $w;
        }
        ksort($wargaPerRt);

        // ── Ambil transaksi bulan ini ────────────────────────────────────────
        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate   = sprintf('%04d-%02d-%02d', $tahun, $bulan, $jumlahHari);

        $transaksiRows = $this->transaksiModel
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->whereIn('status', ['ada', 'tidak_ada'])
            ->findAll();

        $txIndex     = [];
        $absentIndex = [];
        foreach ($transaksiRows as $tx) {
            $wargaId = $tx['warga_id'];
            $day     = (int) date('j', strtotime($tx['tanggal']));
            if ($tx['status'] === 'ada') {
                $txIndex[$wargaId][$day] = ($txIndex[$wargaId][$day] ?? 0) + (float)$tx['nominal'];
            } elseif ($tx['status'] === 'tidak_ada') {
                $absentIndex[$wargaId][$day] = true;
            }
        }

        // ── Layout kolom ─────────────────────────────────────────────────────
        $colStart  = 3; // C
        $colEnd    = $colStart + $jumlahHari - 1;
        $colTotal  = $this->colLetter($colEnd + 1);
        $colTarget = $this->colLetter($colEnd + 2);
        $colMinus  = $this->colLetter($colEnd + 3);
        $lastCol   = $colMinus;
        $colTglStart = $this->colLetter($colStart);
        $colTglEnd   = $this->colLetter($colEnd);
        $firstDayCol = $this->colLetter($colStart);
        $lastDayCol  = $this->colLetter($colStart + $jumlahHari - 1);

        // ── Spreadsheet ──────────────────────────────────────────────────────
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Agenda Jimpitan');

        // ── Baris 1: Judul utama ─────────────────────────────────────────────
        $judulText = strtoupper("AGENDA JIMPITAN WARGA {$namaDusun} | BULAN {$namaBulan} {$tahun}");
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', $judulText);
        $this->styleJudul($sheet, "A1:{$lastCol}1");

        // ── Helper: tulis 2 baris header mulai dari $r1 ──────────────────────
        $writeHeader = function (int $r1) use (
            $sheet, $lastCol, $colTglStart, $colTglEnd,
            $colTotal, $colTarget, $colMinus, $jumlahHari, $colStart
        ) {
            $r2 = $r1 + 1;
            $sheet->mergeCells("A{$r1}:A{$r2}");   $sheet->setCellValue("A{$r1}", 'NO');
            $sheet->mergeCells("B{$r1}:B{$r2}");   $sheet->setCellValue("B{$r1}", 'NAMA WARGA');
            $sheet->mergeCells("{$colTglStart}{$r1}:{$colTglEnd}{$r1}");
            $sheet->setCellValue("{$colTglStart}{$r1}", 'TANGGAL');
            $sheet->mergeCells("{$colTotal}{$r1}:{$colTotal}{$r2}");
            $sheet->setCellValue("{$colTotal}{$r1}", 'TOTAL');
            $sheet->mergeCells("{$colTarget}{$r1}:{$colTarget}{$r2}");
            $sheet->setCellValue("{$colTarget}{$r1}", 'TARGET');
            $sheet->mergeCells("{$colMinus}{$r1}:{$colMinus}{$r2}");
            $sheet->setCellValue("{$colMinus}{$r1}", 'MINUS');
            for ($d = 1; $d <= $jumlahHari; $d++) {
                $col = $this->colLetter($colStart + $d - 1);
                $sheet->setCellValue("{$col}{$r2}", $d);
            }
            $this->styleHeader($sheet, "A{$r1}:{$lastCol}{$r2}");
            foreach ([$colTotal, $colTarget, $colMinus] as $sc) {
                $sheet->getStyle("{$sc}{$r1}:{$sc}{$r2}")
                      ->getBorders()->getAllBorders()
                      ->setBorderStyle(Border::BORDER_MEDIUM)
                      ->getColor()->setARGB('FF000000');
            }
            $sheet->getRowDimension($r1)->setRowHeight(18);
            $sheet->getRowDimension($r2)->setRowHeight(16);
        };

        // Header pertama di baris 2–3
        $writeHeader(2);

        // ── Isi data RT ──────────────────────────────────────────────────────
        $currentRow     = 4;
        $rtSubtotalCols = [];
        $isFirstRt      = true;

        foreach ($wargaPerRt as $rt => $wargaList) {
            $rtPad   = str_pad($rt, 2, '0', STR_PAD_LEFT);
            $rtLabel = "RT {$rtPad}";

            // Sebelum RT ke-2+: sisipkan judul ulang + header ulang
            if (!$isFirstRt) {
                // Judul ulang untuk seksi RT ini
                $judulRtText = strtoupper("AGENDA JIMPITAN WARGA {$namaDusun} | BULAN {$namaBulan} {$tahun}");
                $sheet->mergeCells("A{$currentRow}:{$lastCol}{$currentRow}");
                $sheet->setCellValue("A{$currentRow}", $judulRtText);
                $this->styleJudul($sheet, "A{$currentRow}:{$lastCol}{$currentRow}");
                $sheet->getRowDimension($currentRow)->setRowHeight(22);
                $currentRow++;

                // Header kolom ulang
                $writeHeader($currentRow);
                $currentRow += 2;
            }
            $isFirstRt = false;

            // Label RT
            $sheet->mergeCells("A{$currentRow}:{$lastCol}{$currentRow}");
            $sheet->setCellValue("A{$currentRow}", $rtLabel);
            $this->styleRtLabel($sheet, "A{$currentRow}:{$lastCol}{$currentRow}", (string)$rt);
            $currentRow++;

            $no            = 1;
            $startWargaRow = $currentRow;

            foreach ($wargaList as $warga) {
                $wargaId = $warga['id'];
                $sheet->setCellValue("A{$currentRow}", $no++);
                $sheet->setCellValue("B{$currentRow}", strtoupper($warga['nama']));

                for ($d = 1; $d <= $jumlahHari; $d++) {
                    $col  = $this->colLetter($colStart + $d - 1);
                    $cell = "{$col}{$currentRow}";

                    $nominal  = $txIndex[$wargaId][$d] ?? null;
                    $isAbsent = $absentIndex[$wargaId][$d] ?? false;

                    $dateCell = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                    $todayWIB = (new \DateTime('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
                    if ($nominal === null && !$isAbsent && $dateCell < $todayWIB) {
                        $isAbsent = true;
                    }

                    if ($nominal !== null && $nominal > 0) {
                        $sheet->setCellValue($cell, $nominal);
                        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0');
                        $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)
                              ->getStartColor()->setARGB(self::CLR_WHITE);
                        $sheet->getStyle($cell)->getFont()->setColor(new Color('FF000000'));
                    } elseif ($isAbsent) {
                        $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)
                              ->getStartColor()->setARGB(self::CLR_RED);
                    } else {
                        $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)
                              ->getStartColor()->setARGB(self::CLR_NONE);
                    }
                    $this->applyBorder($sheet->getStyle($cell));
                    $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // TOTAL, TARGET, MINUS per warga
                $sheet->setCellValue("{$colTotal}{$currentRow}",  "=SUM({$firstDayCol}{$currentRow}:{$lastDayCol}{$currentRow})");
                $sheet->setCellValue("{$colTarget}{$currentRow}", $targetVal);
                $sheet->setCellValue("{$colMinus}{$currentRow}",  "=MAX(0, {$colTarget}{$currentRow}-{$colTotal}{$currentRow})");

                foreach ([$colTotal, $colTarget, $colMinus] as $sc) {
                    $sheet->getStyle("{$sc}{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle("{$sc}{$currentRow}")->getBorders()->getAllBorders()
                          ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setARGB('FF000000');
                    $sheet->getStyle("{$sc}{$currentRow}")->getFill()->setFillType(Fill::FILL_SOLID)
                          ->getStartColor()->setARGB(self::CLR_WHITE);
                    $sheet->getStyle("{$sc}{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $this->styleDataRow($sheet, "A{$currentRow}:B{$currentRow}");
                $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $currentRow++;
            }

            $endWargaRow = $currentRow - 1;

            // Subtotal RT
            $sheet->setCellValue("A{$currentRow}", "JUMLAH TOTAL {$rtLabel}");
            $sheet->mergeCells("A{$currentRow}:B{$currentRow}");

            for ($d = 1; $d <= $jumlahHari; $d++) {
                $col = $this->colLetter($colStart + $d - 1);
                $sheet->setCellValue("{$col}{$currentRow}", "=SUM({$col}{$startWargaRow}:{$col}{$endWargaRow})");
                $sheet->getStyle("{$col}{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("{$col}{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $rtSubtotalCols[$col][] = "{$col}{$currentRow}";
            }

            $sheet->setCellValue("{$colTotal}{$currentRow}",  "=SUM({$colTotal}{$startWargaRow}:{$colTotal}{$endWargaRow})");
            $sheet->setCellValue("{$colTarget}{$currentRow}", "=SUM({$colTarget}{$startWargaRow}:{$colTarget}{$endWargaRow})");
            $sheet->setCellValue("{$colMinus}{$currentRow}",  "=SUM({$colMinus}{$startWargaRow}:{$colMinus}{$endWargaRow})");
            $rtSubtotalCols[$colTotal][]  = "{$colTotal}{$currentRow}";
            $rtSubtotalCols[$colTarget][] = "{$colTarget}{$currentRow}";
            $rtSubtotalCols[$colMinus][]  = "{$colMinus}{$currentRow}";

            foreach ([$colTotal, $colTarget, $colMinus] as $sc) {
                $sheet->getStyle("{$sc}{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
            }

            $this->styleSubtotal($sheet, "A{$currentRow}:{$lastCol}{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            foreach ([$colTotal, $colTarget, $colMinus] as $sc) {
                $sheet->getStyle("{$sc}{$currentRow}")->getBorders()->getAllBorders()
                      ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setARGB('FF000000');
                $sheet->getStyle("{$sc}{$currentRow}")->getFill()->setFillType(Fill::FILL_SOLID)
                      ->getStartColor()->setARGB('FFF5ED00');
            }

            $currentRow += 2;
        }

        // ── Grand Total ──────────────────────────────────────────────────────
        $sheet->setCellValue("A{$currentRow}", 'TOTAL SELURUH RT');
        $sheet->mergeCells("A{$currentRow}:B{$currentRow}");

        for ($d = 1; $d <= $jumlahHari; $d++) {
            $col      = $this->colLetter($colStart + $d - 1);
            $subCells = $rtSubtotalCols[$col] ?? [];
            $sheet->setCellValue("{$col}{$currentRow}", !empty($subCells) ? "=SUM(" . implode(',', $subCells) . ")" : 0);
            $sheet->getStyle("{$col}{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("{$col}{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        foreach (['Total' => $colTotal, 'Target' => $colTarget, 'Minus' => $colMinus] as $key => $sc) {
            $cells = $rtSubtotalCols[$sc] ?? [];
            $sheet->setCellValue("{$sc}{$currentRow}", !empty($cells) ? "=SUM(" . implode(',', $cells) . ")" : 0);
            $sheet->getStyle("{$sc}{$currentRow}")->getNumberFormat()->setFormatCode('#,##0');
        }

        $this->styleSubtotal($sheet, "A{$currentRow}:{$lastCol}{$currentRow}");
        $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        foreach ([$colTotal, $colTarget, $colMinus] as $sc) {
            $sheet->getStyle("{$sc}{$currentRow}")->getBorders()->getAllBorders()
                  ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setARGB('FF000000');
            $sheet->getStyle("{$sc}{$currentRow}")->getFill()->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setARGB('FFF5ED00');
        }

        // ── Lebar kolom ──────────────────────────────────────────────────────
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(28);
        for ($d = 1; $d <= $jumlahHari; $d++) {
            $sheet->getColumnDimension($this->colLetter($colStart + $d - 1))->setWidth(6);
        }
        $sheet->getColumnDimension($colTotal)->setWidth(12);
        $sheet->getColumnDimension($colTarget)->setWidth(12);
        $sheet->getColumnDimension($colMinus)->setWidth(12);

        // ── Freeze: hanya kolom A–B (nama tidak scroll kanan, baris bebas) ──
        $sheet->freezePane('C1');

        return $spreadsheet;
    }

    // ────────────────────────────────────────────────────────────────────────
    // HELPERS
    // ────────────────────────────────────────────────────────────────────────

    private function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)) . $letter;
            $index  = (int) ($index / 26);
        }
        return $letter;
    }

    private function namaBulan(int $bulan): string
    {
        return [
            1=>'JANUARI', 2=>'FEBRUARI', 3=>'MARET',    4=>'APRIL',
            5=>'MEI',     6=>'JUNI',     7=>'JULI',     8=>'AGUSTUS',
            9=>'SEPTEMBER',10=>'OKTOBER',11=>'NOVEMBER',12=>'DESEMBER',
        ][$bulan] ?? (string)$bulan;
    }

    private function styleJudul(Worksheet $sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->setSize(13)->setColor(new Color('FFFFFFFF'));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::CLR_JUDUL);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)
                              ->setVertical(Alignment::VERTICAL_CENTER);
        $this->applyBorder($style);
        $sheet->getRowDimension(1)->setRowHeight(22);
    }

    private function styleHeader(Worksheet $sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->setColor(new Color('FF000000'));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::CLR_HEADER);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)
                              ->setVertical(Alignment::VERTICAL_CENTER)
                              ->setWrapText(false);
        $this->applyBorder($style);
    }

    private function styleRtLabel(Worksheet $sheet, string $range, string $rt = '00'): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->setColor(new Color('FF000000'));
        $rtColors = ['01' => 'FFF5ED00', '02' => 'FF3C78D8'];
        $bgColor  = $rtColors[str_pad($rt, 2, '0', STR_PAD_LEFT)] ?? 'FFE2EFDA';
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($bgColor);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $this->applyBorder($style);
    }

    private function styleDataRow(Worksheet $sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::CLR_DATA);
        $this->applyBorder($style);
    }

    private function styleSubtotal(Worksheet $sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::CLR_JUDUL);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $this->applyBorder($style);
    }

    private function applyBorder(\PhpOffice\PhpSpreadsheet\Style\Style $style): void
    {
        $style->getBorders()->getAllBorders()
              ->setBorderStyle(Border::BORDER_THIN)
              ->getColor()->setARGB('FF000000');
    }
}
