<?php

/**
 * Custom PHP Built-in Server Router untuk Development
 *
 * Masalah: php spark serve / php -S melayani file statis (gambar, dll)
 * LANGSUNG tanpa melewati CodeIgniter, sehingga CORS filter tidak berjalan.
 *
 * Solusi: Router ini menangkap SEMUA request, menambahkan header CORS,
 * lalu melayani file statis sendiri atau meneruskan ke CodeIgniter.
 *
 * Cara pakai (ganti perintah `php spark serve` dengan):
 *   php -S localhost:8080 -t public public/server.php
 */

// ── CORS Headers untuk SEMUA response ─────────────────────────────────────
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
header('Access-Control-Allow-Headers: Origin, Content-Type, Accept, Authorization, X-Requested-With');

// ── Handle OPTIONS preflight ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ── Parse URI ─────────────────────────────────────────────────────────────
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// ── Layani file statis dengan CORS header ─────────────────────────────────
$filePath = __DIR__ . $uri;
if ($uri !== '/' && file_exists($filePath) && is_file($filePath)) {
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

    $mimes = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'pdf'  => 'application/pdf',
        'txt'  => 'text/plain',
        'json' => 'application/json',
    ];

    $mime = $mimes[$ext]
        ?? (function_exists('mime_content_type') ? mime_content_type($filePath) : 'application/octet-stream');

    header('Content-Type: ' . $mime);
    header('Cache-Control: public, max-age=86400');
    readfile($filePath);
    exit;
}

// ── Teruskan semua request lain ke CodeIgniter ────────────────────────────
chdir(__DIR__);
include 'index.php';
