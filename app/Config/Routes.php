<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->post('login', 'AuthController::login');
$routes->options('login', static function () {});
$routes->options('(:any)', static function () {});
$routes->get('me', 'AuthController::me', ['filter' => 'jwt']);

// Route untuk melayani file upload dengan header CORS (static files bypass CodeIgniter CORS)
$routes->get('uploads/(.*)', 'UploadsController::serve/$1');
$routes->get('api/uploads/(.*)', 'UploadsController::serve/$1');

// Settings REST API (Protected by JWT)
$routes->get('settings', 'SettingsController::index');
$routes->put('settings', 'SettingsController::update', ['filter' => 'jwt']);
$routes->post('settings', 'SettingsController::update', ['filter' => 'jwt']); // untuk multipart/form-data logo upload

// Warga REST API (Protected by JWT)
$routes->get('warga/by-no-rumah/(:any)', 'WargaController::getByNoRumah/$1', ['filter' => 'jwt']);
$routes->get('warga/(:num)/qr', 'WargaController::downloadQr/$1', ['filter' => 'jwt']);
$routes->resource('warga', [
    'controller' => 'WargaController',
    'filter'     => 'jwt',
    'except'     => 'new,edit'
]);

// Petugas REST API (Protected by JWT)
$routes->resource('petugas', [
    'controller' => 'PetugasController',
    'filter'     => 'jwt',
    'except'     => 'new,edit'
]);

// Bendahara REST API (Protected by JWT)
$routes->resource('bendahara', [
    'controller' => 'BendaharaController',
    'filter'     => 'jwt',
    'except'     => 'new,edit'
]);

// Transaksi Jimpitan REST API (Protected by JWT)
$routes->get('jimpitan/manual-list', 'TransaksiJimpitController::getManualList', ['filter' => 'jwt']);
$routes->post('jimpitan/manual-save', 'TransaksiJimpitController::saveManual', ['filter' => 'jwt']);
$routes->resource('jimpitan', [
    'controller' => 'TransaksiJimpitController',
    'filter'     => 'jwt',
    'except'     => 'new,edit,update,delete'
]);

// Dashboard REST API (Protected by JWT)
$routes->get('dashboard/admin', 'DashboardController::getAdminDashboard', ['filter' => 'jwt']);
$routes->get('dashboard/petugas', 'DashboardController::getPetugasDashboard', ['filter' => 'jwt']);
$routes->get('dashboard/bendahara', 'DashboardController::getBendaharaDashboard', ['filter' => 'jwt']);

// Laporan REST API (Protected by JWT) - akses admin & bendahara
$routes->group('laporan', ['filter' => 'jwt'], function($routes) {
    $routes->get('harian', 'LaporanController::laporanHarian');
    $routes->get('harian/export', 'LaporanController::exportHarian');
    $routes->get('bulanan', 'LaporanController::laporanBulanan');
    $routes->get('bulanan/export', 'LaporanController::exportBulanan');
    $routes->get('tahunan', 'LaporanController::laporanTahunan');
    $routes->get('tahunan/export', 'LaporanController::exportTahunan');
    $routes->get('agenda/export', 'LaporanController::exportAgenda');
    // Endpoint baru (additive)
    $routes->get('per-rt', 'LaporanController::laporanPerRt');
    $routes->get('harian/per-rt', 'LaporanController::laporanHarianPerRt');
    $routes->get('tahunan/per-rt', 'LaporanController::laporanTahunanPerRt');
    $routes->get('per-warga', 'LaporanController::laporanPerWarga');
    $routes->get('warga', 'LaporanController::getDaftarWarga');
});

// Profile REST API (Protected by JWT)
$routes->get('profile', 'ProfileController::showProfile', ['filter' => 'jwt']);
$routes->put('profile', 'ProfileController::updateProfile', ['filter' => 'jwt']);
$routes->patch('profile', 'ProfileController::updateProfile', ['filter' => 'jwt']);

// Pengeluaran Kas REST API (Protected by JWT)
$routes->get('pengeluaran-kas', 'CashExpenseController::index', ['filter' => 'jwt']);
$routes->post('pengeluaran-kas', 'CashExpenseController::create', ['filter' => 'jwt']);
$routes->get('pengeluaran-kas/(:num)', 'CashExpenseController::show/$1', ['filter' => 'jwt']);
$routes->put('pengeluaran-kas/(:num)', 'CashExpenseController::update/$1', ['filter' => 'jwt']);
$routes->delete('pengeluaran-kas/(:num)', 'CashExpenseController::delete/$1', ['filter' => 'jwt']);
