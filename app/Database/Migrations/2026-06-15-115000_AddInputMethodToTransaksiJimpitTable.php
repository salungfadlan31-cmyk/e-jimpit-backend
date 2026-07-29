<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInputMethodToTransaksiJimpitTable extends Migration
{
    public function up()
    {
        $fields = [
            'input_method' => [
                'type'       => 'ENUM',
                'constraint' => ['qr', 'manual'],
                'default'    => 'qr',
                'after'      => 'status'
            ]
        ];
        
        $this->forge->addColumn('transaksi_jimpit', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('transaksi_jimpit', 'input_method');
    }
}
