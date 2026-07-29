<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Services\AuthService;
use Exception;

class JWTFilter implements FilterInterface
{
    /**
     * Eksekusi filter sebelum request masuk ke controller
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $authHeader = $request->getHeaderLine('Authorization');
        $tokenQuery = $request->getGet('token');

        if (empty($authHeader) && empty($tokenQuery)) {
            return service('response')
                ->setStatusCode(ResponseInterface::HTTP_UNAUTHORIZED)
                ->setJSON([
                    'status'  => 401,
                    'error'   => 401,
                    'messages' => [
                        'error' => 'Token JWT dibutuhkan untuk mengakses resource ini'
                    ]
                ]);
        }

        // Format header: "Bearer <token>"
        $token = null;
        if (!empty($authHeader) && preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            $token = $matches[1];
        } else if (!empty($tokenQuery)) {
            $token = $tokenQuery;
        }

        if (!$token) {
            return service('response')
                ->setStatusCode(ResponseInterface::HTTP_UNAUTHORIZED)
                ->setJSON([
                    'status'  => 401,
                    'error'   => 401,
                    'messages' => [
                        'error' => 'Format token JWT harus berupa "Bearer <token>"'
                    ]
                ]);
        }

        try {
            $authService = new AuthService();
            $decodedData = $authService->validateToken($token);

            // Simpan data user ke objek request agar bisa diakses di controller
            $request->user = $decodedData;

        } catch (Exception $e) {
            return service('response')
                ->setStatusCode(ResponseInterface::HTTP_UNAUTHORIZED)
                ->setJSON([
                    'status'  => 401,
                    'error'   => 401,
                    'messages' => [
                        'error' => $e->getMessage()
                    ]
                ]);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak melakukan apa-apa setelah request
    }
}
