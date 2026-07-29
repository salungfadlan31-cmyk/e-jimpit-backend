<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddKelurahanKecamatanToSettings extends Migration
{
    public function up()
    {
        $this->forge->addColumn('settings', [
            'kelurahan' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'default'    => null,
                'after'      => 'nama_dusun',
            ],
            'kecamatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'default'    => null,
                'after'      => 'kelurahan',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('settings', 'kelurahan');
        $this->forge->dropColumn('settings', 'kecamatan');
    }
}
