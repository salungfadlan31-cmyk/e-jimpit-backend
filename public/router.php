<?php

/**
 * PHP Built-in Server Router
 * Digunakan saat menjalankan: php -S localhost:8080 -t public router.php
 *
 * Script ini menambahkan header CORS untuk file statis (gambar, dll.)
 * yang tidak melewati CodeIgniter framework.
 */

// Tambahkan CORS header untuk semua request
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Max-Age: 7200');

// Jika request OPTIONS (preflight), langsung return 200
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Dapatkan path file yang diminta
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$filePath = __DIR__ . $uri;

// Jika file statis ada (gambar, css, js, dll), serve langsung dengan CORS header
if ($uri !== '/' && file_exists($filePath) && is_file($filePath)) {
    // Tentukan MIME type berdasarkan ekstensi file
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeTypes = [
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'json' => 'application/json',
        'pdf'  => 'application/pdf',
        'woff' => 'font/woff',
        'woff2'=> 'font/woff2',
        'ttf'  => 'font/ttf',
    ];

    if (isset($mimeTypes[$ext])) {
        header('Content-Type: ' . $mimeTypes[$ext]);
    }

    readfile($filePath);
    return true;
}

// Untuk semua request lain, teruskan ke CodeIgniter (index.php)
require __DIR__ . '/index.php';
