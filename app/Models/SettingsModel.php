<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingsModel extends Model
{
    protected $table            = 'settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'nama_aplikasi',
        'nama_dusun',
        'kelurahan',
        'kecamatan',
        'rt',
        'rw',
        'nominal_default',
        'catatan_qr',
        'logo',
        'tahun_aktif'
    ];
}
