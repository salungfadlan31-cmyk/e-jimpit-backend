<?php

namespace App\Models;

use CodeIgniter\Model;

class TransaksiJimpitModel extends Model
{
    protected $table            = 'transaksi_jimpit';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'warga_id',
        'petugas_id',
        'tanggal',
        'nominal',
        'status',
        'input_method',
        'jam_scan'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
