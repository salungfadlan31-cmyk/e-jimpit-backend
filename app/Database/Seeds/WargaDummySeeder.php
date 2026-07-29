<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * WargaDummySeeder
 *
 * Membuat data dummy:
 * - 2 petugas (jika belum ada)
 * - 26 warga RT 01
 * - 24 warga RT 02
 *
 * Jalankan: php spark db:seed WargaDummySeeder
 */
class WargaDummySeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // ── 1. Petugas (insert ke tabel users + petugas) ───────────────────
        // Cek apakah sudah ada petugas
        $existingPetugas = $this->db->table('petugas')->countAllResults();
        $petugasIds = [];

        if ($existingPetugas === 0) {
            // Buat 2 user petugas
            $userPetugas = [
                [
                    'nama'         => 'Budi Santoso',
                    'username'     => 'petugas01',
                    'password'     => password_hash('petugas123', PASSWORD_DEFAULT),
                    'role'         => 'petugas',
                    'no_hp'        => '081234000001',
                    'status_aktif' => 1,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ],
                [
                    'nama'         => 'Slamet Riyadi',
                    'username'     => 'petugas02',
                    'password'     => password_hash('petugas123', PASSWORD_DEFAULT),
                    'role'         => 'petugas',
                    'no_hp'        => '081234000002',
                    'status_aktif' => 1,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ],
            ];

            foreach ($userPetugas as $up) {
                $this->db->table('users')->insert($up);
                $userId = $this->db->insertID();

                $this->db->table('petugas')->insert([
                    'user_id'    => $userId,
                    'kelompok_id'=> ($userId % 2 === 0) ? 2 : 1, // 1=Senin, 2=Selasa
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $petugasIds[] = $this->db->insertID();
            }
        } else {
            // Ambil ID petugas yang sudah ada
            $rows = $this->db->table('petugas')->select('id')->get()->getResultArray();
            foreach ($rows as $r) {
                $petugasIds[] = $r['id'];
            }
        }

        // Pastikan minimal ada 1 petugas id
        if (empty($petugasIds)) {
            echo "Tidak ada petugas ditemukan. Batalkan seeding.\n";
            return;
        }

        // ── 2. Data Warga ─────────────────────────────────────────────────
        // Cek apakah DUMMY warga sudah ada (cek berdasarkan prefix nomor_warga)
        $existingDummy = $this->db->table('warga')
            ->like('nomor_warga', 'WRG', 'after')
            ->countAllResults();
        if ($existingDummy > 0) {
            echo "Dummy warga sudah ada ({$existingDummy} data). Lewati warga seeder.\n";
        } else {
            $wargaRt01 = $this->buildWargaRt01($now);
            $wargaRt02 = $this->buildWargaRt02($now);

            $allWarga = array_merge($wargaRt01, $wargaRt02);
            $this->db->table('warga')->insertBatch($allWarga);

            echo count($allWarga) . " data warga berhasil dimasukkan.\n";
        }
    }

    // ── Nama warga RT 01 (menyerupai gambar referensi) ─────────────────────
    private function buildWargaRt01(string $now): array
    {
        $names = [
            'KUNCINO', 'KASWO', 'SURAT', 'SARDI / MBAH SENEN',
            'RT MULYADI - MUMUN', 'PUTRI NGONTRAK', 'SUTARJO KASMIN',
            'BIBIT NARTO', 'BAYAN SETIYAWAN', 'SUKATO',
            'ANDI / SARWINI', 'PARMI', 'PARKEM', 'SUDIRMAN / WAN',
            'KASMIN / BIDIK', 'HERI / SRI MULYANI', 'ENDANG / PURWANTO',
            'JOKO PURWANTO / ANY', 'KANTHI', 'SRIYANTO / AGUSTINA',
            'SISRI MARNO / NURDIN', 'SUGINO / KARSH', 'SULINEM / JIMI',
            'SUYATHI', 'BAMINO', 'PUJIEM / BUKANG SAMINO',
        ];

        $data = [];
        foreach ($names as $i => $nama) {
            $noRumahInt = $i + 1;
            $noStr = str_pad($noRumahInt, 3, '0', STR_PAD_LEFT);
            $nomorWarga = "WRG01{$noStr}";
            $data[] = [
                'nomor_warga'  => $nomorWarga,
                'nama'         => $nama,
                'rt'           => '01',
                'no_rumah'     => (string)$noRumahInt,
                'qr_code'      => $nomorWarga,
                'status_aktif' => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }
        return $data;
    }

    // ── Nama warga RT 02 ────────────────────────────────────────────────────
    private function buildWargaRt02(string $now): array
    {
        $names = [
            'SUNARYO', 'WAGIYEM', 'KARTO PAWIRO', 'SITI AMINAH',
            'PONIRAN / SUMIATI', 'HARYONO', 'WAGINAH', 'SUPRIYANTO',
            'MARTO UTOMO', 'SUYITNO / NARTI', 'DALIMAN', 'SARJONO',
            'JUMINEM', 'WARSITO', 'PAIJO / RUKIYEM', 'SUTINEM',
            'HARJONO', 'MULYONO', 'WAHYUDI / SARI', 'SAMSURI',
            'PARTINI', 'TUGIMIN', 'PURWANTO / SRININGSIH', 'SURATNO',
        ];

        $data = [];
        foreach ($names as $i => $nama) {
            $noRumahInt = $i + 1;
            $noStr = str_pad($noRumahInt, 3, '0', STR_PAD_LEFT);
            $nomorWarga = "WRG02{$noStr}";
            $data[] = [
                'nomor_warga'  => $nomorWarga,
                'nama'         => $nama,
                'rt'           => '02',
                'no_rumah'     => (string)$noRumahInt,
                'qr_code'      => $nomorWarga,
                'status_aktif' => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }
        return $data;
    }
}
