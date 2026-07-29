<?php
// Script sementara untuk update settings kelurahan & kecamatan
// Jalankan: php update_settings.php (dari folder backend)

define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);

require_once 'vendor/autoload.php';

$app = \Config\Services::request();

$db = \Config\Database::connect();
$builder = $db->table('settings');

$existing = $builder->where('id', 1)->get()->getRowArray();

if ($existing) {
    $builder->where('id', 1)->update([
        'kelurahan' => 'Kepatihan',
        'kecamatan' => 'Selogiri',
    ]);
    echo "Settings updated: kelurahan=Kepatihan, kecamatan=Selogiri\n";
} else {
    echo "Baris settings ID=1 tidak ditemukan. Pastikan settings sudah ada.\n";
}
