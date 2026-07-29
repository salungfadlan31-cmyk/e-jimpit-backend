<?php

namespace App\Services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use App\Models\WargaModel;
use App\Services\SettingsService;
use Exception;

class QrService
{
    protected $wargaModel;
    protected $settingsService;

    public function __construct()
    {
        $this->wargaModel = new WargaModel();
        $this->settingsService = new SettingsService();
    }

    /**
     * Membuat kartu QR Code warga dalam bentuk gambar PNG.
     * Layout: Kartu Jimpitan | Dusun + RT/RW | Kelurahan, Kecamatan | QR | Detail | Tarif | Catatan
     */
    public function generateQrCard(int $wargaId): string
    {
        $warga = $this->wargaModel->find($wargaId);
        if (!$warga) {
            throw new Exception('Data warga tidak ditemukan');
        }

        $settings = $this->settingsService->getSettings();

        // ── 1. Generate QR Code image ─────────────────────────────────────
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel'        => EccLevel::M,
            'scale'           => 7,
            'returnResource'  => true,
        ]);

        $qrcode = new QRCode($options);
        $qrImg  = $qrcode->render($warga['qr_code']);

        if (!($qrImg instanceof \GdImage)) {
            throw new Exception('Gagal memproses gambar QR Code: output bukan GdImage');
        }

        // ── 2. Kanvas utama 500 x 720 piksel ─────────────────────────────
        $W = 500;
        $H = 720;
        $card = imagecreatetruecolor($W, $H);

        // Warna dasar
        $white     = imagecolorallocate($card, 255, 255, 255);
        $black     = imagecolorallocate($card,  30,  30,  30);
        $gray      = imagecolorallocate($card, 120, 144, 156);
        $lightGray = imagecolorallocate($card, 236, 240, 241);

        // Tema warna berdasarkan RT (Lebih cerah / terang)
        $rtWarga  = $warga['rt'] ?? ($settings['rt'] ?? '01');
        if ($rtWarga === '01' || $rtWarga === '1') {
            $headerBg   = imagecolorallocate($card, 239,  68,  68); // Merah Terang (Vivid Red)
            $headerLine = imagecolorallocate($card, 252, 165, 165); // Merah lebih muda untuk garis
            $tarifBg    = imagecolorallocate($card, 254, 242, 242); // Merah sangat muda
            $tarifBdr   = imagecolorallocate($card, 239,  68,  68);
        } else {
            $headerBg   = imagecolorallocate($card,  59, 130, 246); // Biru Terang (Vivid Blue)
            $headerLine = imagecolorallocate($card, 147, 197, 253); // Biru lebih muda untuk garis
            $tarifBg    = imagecolorallocate($card, 239, 246, 255); // Biru sangat muda
            $tarifBdr   = imagecolorallocate($card,  59, 130, 246);
        }

        imagefill($card, 0, 0, $white);

        // ── 3. Header warna RT ────────────────────────────────────────────
        imagefilledrectangle($card, 0, 0, $W, 108, $headerBg);

        // Judul: KARTU JIMPITAN
        $this->drawCenteredString($card, 5, 'KARTU JIMPITAN', 22, $white);

        // Dusun saja (tanpa RT/RW)
        $dusun    = strtoupper($settings['nama_dusun'] ?? '-');
        $this->drawCenteredString($card, 4, $dusun, 50, $white);

        // Kelurahan, Kecamatan
        $kelurahan = strtoupper($settings['kelurahan'] ?? '');
        $kecamatan = strtoupper($settings['kecamatan'] ?? '');
        $lokasi    = trim($kelurahan . ($kecamatan ? ', ' . $kecamatan : ''));
        if (!empty($lokasi)) {
            $this->drawCenteredString($card, 3, $lokasi, 74, $white);
        }

        // Garis dekoratif di bawah header
        imagesetthickness($card, 2);
        imageline($card, 20, 104, 480, 104, $headerLine);
        imagesetthickness($card, 1);

        // ── 4. QR Code dengan border dashed ──────────────────────────────
        $qrW   = imagesx($qrImg);
        $qrH   = imagesy($qrImg);
        $qrX   = (int)(($W - $qrW) / 2);
        $qrY   = 128;
        $pad   = 12;

        $this->drawDashedRect(
            $card,
            $qrX - $pad, $qrY - $pad,
            $qrX + $qrW + $pad, $qrY + $qrH + $pad,
            $gray, 8, 4
        );
        imagecopy($card, $qrImg, $qrX, $qrY, 0, 0, $qrW, $qrH);
        imagedestroy($qrImg);

        // ── 5. Divider ────────────────────────────────────────────────────
        $divY = $qrY + $qrH + $pad + 16;
        imageline($card, 40, $divY, 460, $divY, $lightGray);

        // ── 6. Nama Warga ─────────────────────────────────────────────────
        $nameY = $divY + 20;
        $this->drawCenteredString($card, 5, strtoupper($warga['nama']), $nameY, $black);

        // ── 7. No. Rumah & ID Warga ───────────────────────────────────────
        $detailY = $nameY + 30;
        $noRumah = 'No. Rumah: ' . ($warga['no_rumah'] ?: '-');
        $idWarga = 'ID: ' . ($warga['nomor_warga'] ?? '-');
        $this->drawCenteredString($card, 3, $noRumah . '   |   ' . $idWarga, $detailY, $gray);

        // ── 8. Box Tarif ──────────────────────────────────────────────────
        $tarifY   = $detailY + 30;
        $nominal  = (float)($settings['nominal_default'] ?? 0);
        $tarifStr = 'Tarif: Rp ' . number_format($nominal, 0, ',', '.') . ' / hari';
        $boxW     = 230;
        $boxX1    = (int)(($W - $boxW) / 2);
        $boxX2    = $boxX1 + $boxW;
        imagefilledrectangle($card, $boxX1, $tarifY, $boxX2, $tarifY + 30, $tarifBg);
        imagerectangle($card, $boxX1, $tarifY, $boxX2, $tarifY + 30, $tarifBdr);
        $this->drawCenteredString($card, 3, $tarifStr, $tarifY + 11, $headerBg);

        // ── 9. Box Catatan QR ─────────────────────────────────────────────
        $catatanTop = $tarifY + 48;
        $catatan    = $settings['catatan_qr'] ?? '';
        if (!empty($catatan)) {
            imagefilledrectangle($card, 30, $catatanTop, 470, $catatanTop + 60, $lightGray);
            imagerectangle($card, 30, $catatanTop, 470, $catatanTop + 60, $gray);
            $lines = explode("\n", wordwrap($catatan, 52, "\n"));
            $lineY = $catatanTop + 12;
            foreach ($lines as $line) {
                if ($lineY < $catatanTop + 52) {
                    $this->drawCenteredString($card, 2, trim($line), $lineY, $black);
                    $lineY += 14;
                }
            }
        }

        // Branding kecil
        $this->drawCenteredString($card, 2, 'Sistem e-Jimpit Warga', $H - 18, $gray);

        // ── 10. Output PNG ─────────────────────────────────────────────────
        ob_start();
        imagepng($card);
        $imageData = ob_get_clean();
        imagedestroy($card);

        return $imageData;
    }

    /** Tulis teks di tengah horizontal kanvas */
    private function drawCenteredString($image, $font, $text, $y, $color)
    {
        $fontWidths = [1 => 5, 2 => 6, 3 => 7, 4 => 8, 5 => 9];
        $charWidth  = $fontWidths[$font] ?? 8;
        $x = (imagesx($image) - strlen($text) * $charWidth) / 2;
        imagestring($image, $font, $x, $y, $text, $color);
    }

    /** Persegi panjang dengan border dashed */
    private function drawDashedRect($image, $x1, $y1, $x2, $y2, $color, $dash, $gap)
    {
        $this->drawDashedLine($image, $x1, $y1, $x2, $y1, $color, $dash, $gap);
        $this->drawDashedLine($image, $x2, $y1, $x2, $y2, $color, $dash, $gap);
        $this->drawDashedLine($image, $x2, $y2, $x1, $y2, $color, $dash, $gap);
        $this->drawDashedLine($image, $x1, $y2, $x1, $y1, $color, $dash, $gap);
    }

    private function drawDashedLine($image, $x1, $y1, $x2, $y2, $color, $dash, $gap)
    {
        $dx  = $x2 - $x1;
        $dy  = $y2 - $y1;
        $len = sqrt($dx * $dx + $dy * $dy);
        if ($len == 0) return;
        $ux  = $dx / $len;
        $uy  = $dy / $len;
        $pos = 0;
        $on  = true;
        while ($pos < $len) {
            $seg = $on ? min($dash, $len - $pos) : min($gap, $len - $pos);
            if ($on) {
                $sx = (int)($x1 + $ux * $pos);
                $sy = (int)($y1 + $uy * $pos);
                $ex = (int)($x1 + $ux * ($pos + $seg));
                $ey = (int)($y1 + $uy * ($pos + $seg));
                imageline($image, $sx, $sy, $ex, $ey, $color);
            }
            $pos += $seg;
            $on   = !$on;
        }
    }
}
