<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddIndexToTransaksiJimpitTable extends Migration
{
    public function up()
    {
        // Menambahkan index pada kolom tanggal dan status untuk mempercepat query dashboard / laporan
        $this->db->query('ALTER TABLE `transaksi_jimpit` ADD INDEX `idx_tanggal` (`tanggal`)');
        $this->db->query('ALTER TABLE `transaksi_jimpit` ADD INDEX `idx_status` (`status`)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `transaksi_jimpit` DROP INDEX `idx_tanggal`');
        $this->db->query('ALTER TABLE `transaksi_jimpit` DROP INDEX `idx_status`');
    }
}
