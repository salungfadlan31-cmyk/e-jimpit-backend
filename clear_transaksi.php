<?php
$pdo = new PDO('mysql:host=localhost;dbname=e_jimpit;charset=utf8', 'root', '');
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
$deleted = $pdo->exec('DELETE FROM transaksi_jimpit');
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
echo "Dihapus: {$deleted} baris\n";
