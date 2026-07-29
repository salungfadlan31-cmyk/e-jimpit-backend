<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class UploadsController extends BaseController
{
    /**
     * Melayani file dari folder public/uploads/ dengan header CORS.
     * File statis yang diakses langsung melewati CORS filter CI4,
     * sehingga kita perlu route ini agar header CORS selalu ada.
     *
     * GET /uploads/{path}
     */
    public function serve(...$segments): ResponseInterface
    {
        $path = implode('/', $segments);
        // Keamanan: cegah path traversal (../../etc/passwd)
        $path = str_replace(['../', '..\\', '..'], '', $path);
        $filePath = ROOTPATH . 'public/uploads/' . $path;

        if (!file_exists($filePath) || !is_file($filePath)) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON(['error' => 'File tidak ditemukan']);
        }

        // Tentukan MIME type berdasarkan ekstensi file
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'svg'  => 'image/svg+xml',
            'pdf'  => 'application/pdf',
        ];
        $mimeType = $mimeTypes[$extension] ?? 'application/octet-stream';

        // Kirim file dengan header CORS
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Access-Control-Allow-Methods', 'GET, OPTIONS')
            ->setHeader('Access-Control-Allow-Headers', 'Origin, Content-Type, Accept, Authorization')
            ->setHeader('Content-Type', $mimeType)
            ->setHeader('Cache-Control', 'public, max-age=86400') // cache 1 hari
            ->setBody(file_get_contents($filePath));
    }
}
