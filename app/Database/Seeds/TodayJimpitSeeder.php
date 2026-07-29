<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TodayJimpitSeeder extends Seeder
{
    public function run()
    {
        $wargaList = $this->db->table('warga')
            ->where('status_aktif', 1)
            ->where('deleted_at IS NULL')
            ->get()
            ->getResultArray();

        $petugasList = $this->db->table('petugas')
            ->where('deleted_at IS NULL')
            ->get()
            ->getResultArray();

        if (empty($wargaList) || empty($petugasList)) {
            echo "Warga atau petugas kosong.\n";
            return;
        }

        $petugasId = $petugasList[0]['id'];
        $tanggal = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        
        $batch = [];
        foreach ($wargaList as $warga) {
            // Check if already exists for today
            $exists = $this->db->table('transaksi_jimpit')
                ->where('warga_id', $warga['id'])
                ->where('tanggal', $tanggal)
                ->countAllResults();

            if ($exists == 0) {
                $batch[] = [
                    'warga_id'     => $warga['id'],
                    'petugas_id'   => $petugasId,
                    'tanggal'      => $tanggal,
                    'nominal'      => 500, // assuming default nominal
                    'status'       => 'ada',
                    'input_method' => 'manual',
                    'jam_scan'     => date('H:i:s'),
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ];
            } else {
                // Update existing record to 'ada'
                $this->db->table('transaksi_jimpit')
                    ->where('warga_id', $warga['id'])
                    ->where('tanggal', $tanggal)
                    ->update([
                        'status' => 'ada',
                        'nominal' => 500,
                        'input_method' => 'manual',
                        'jam_scan' => date('H:i:s'),
                        'updated_at' => $now,
                    ]);
            }
        }

        if (!empty($batch)) {
            $this->db->table('transaksi_jimpit')->insertBatch($batch);
        }

        echo "Selesai menambahkan jimpitan 'ada' untuk semua warga pada hari ini ($tanggal).\n";
    }
}
