<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class KelompokSeeder extends Seeder
{
    public function run()
    {
        $data = [
            ['nama_kelompok' => 'Senin'],
            ['nama_kelompok' => 'Selasa'],
            ['nama_kelompok' => 'Rabu'],
            ['nama_kelompok' => 'Kamis'],
            ['nama_kelompok' => 'Jumat'],
            ['nama_kelompok' => 'Sabtu'],
            ['nama_kelompok' => 'Minggu'],
        ];

        // Memasukkan data kelompok hari menggunakan Query Builder
        $this->db->table('kelompok')->insertBatch($data);
    }
}
