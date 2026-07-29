<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call('KelompokSeeder');
        $this->call('UserSeeder');
        // Data dummy — jalankan manual jika diperlukan:
        // $this->call('WargaDummySeeder');
        // $this->call('TransaksiJimpitDummySeeder');
    }
}
