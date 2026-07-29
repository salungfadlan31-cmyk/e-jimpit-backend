<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ModifyWargaTableRtNoHp extends Migration
{
    public function up()
    {
        // Tambah kolom rt
        $this->forge->addColumn('warga', [
            'rt' => [
                'type'       => 'ENUM',
                'constraint' => ['01', '02'],
                'null'       => true,
                'after'      => 'nama',
            ],
        ]);

        // Hapus kolom alamat dan no_hp
        $this->forge->dropColumn('warga', 'alamat');
        $this->forge->dropColumn('warga', 'no_hp');
    }

    public function down()
    {
        // Kembalikan ke semula
        $this->forge->dropColumn('warga', 'rt');
        $this->forge->addColumn('warga', [
            'alamat' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'nama',
            ],
            'no_hp' => [
                'type'       => 'VARCHAR',
                'constraint' => '20',
                'null'       => true,
                'after'      => 'no_rumah',
            ],
        ]);
    }
}
