<?php

namespace App\Services;

use App\Models\SettingsModel;

class SettingsService
{
    protected $settingsModel;

    public function __construct()
    {
        $this->settingsModel = new SettingsModel();
    }

    /**
     * Mengambil data settings tunggal (Singleton, ID = 1).
     * Jika belum ada di database, akan dibuatkan baris default terlebih dahulu.
     */
    public function getSettings(): array
    {
        $settings = $this->settingsModel->find(1);

        if (!$settings) {
            // Membuat data default jika baris pertama kosong
            $defaultData = [
                'id'              => 1,
                'nama_aplikasi'   => 'E-Jimpit',
                'nama_dusun'      => 'Dusun Contoh',
                'kelurahan'       => 'Kelurahan',
                'kecamatan'       => 'Kecamatan',
                'rt'              => '01',
                'rw'              => '02',
                'nominal_default' => 1000.00,
                'catatan_qr'      => 'Tempelkan kartu ini di depan rumah untuk memudahkan petugas jimpitan.',
                'logo'            => null,
                'tahun_aktif'     => (int) date('Y')
            ];
            
            $this->settingsModel->insert($defaultData);
            $settings = $this->settingsModel->find(1);
        }

        return $settings;
    }

    /**
     * Memperbarui data settings tunggal (ID = 1)
     */
    public function updateSettings(array $data): array
    {
        // Pastikan data baris ke-1 sudah ada
        $this->getSettings();

        // Lakukan update pada baris ke-1
        $this->settingsModel->update(1, $data);

        return $this->getSettings();
    }

    /**
     * Mengambil nominal jimpitan default langsung (akan digunakan saat transaksi jimpitan nanti)
     */
    public function getNominalDefault(): float
    {
        $settings = $this->getSettings();
        return (float) $settings['nominal_default'];
    }
}
