<?php

namespace App\Services;

use App\Models\UserModel;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class AuthService
{
    protected $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Autentikasi user dan mengembalikan token beserta detail user
     */
    public function login(string $username, string $password): array
    {
        $user = $this->userModel->where('username', $username)->first();

        if (!$user) {
            throw new Exception('Username atau password salah');
        }

        if ((int)$user['status_aktif'] !== 1) {
            throw new Exception('Akun Anda tidak aktif. Silakan hubungi admin.');
        }

        if (!password_verify($password, $user['password'])) {
            throw new Exception('Username atau password salah');
        }

        // Generate JWT Token
        $token = $this->generateToken($user);

        // Update last login
        $this->userModel->update($user['id'], [
            'last_login' => date('Y-m-d H:i:s')
        ]);

        return [
            'token'    => $token,
            'nama'     => $user['nama'],
            'username' => $user['username'],
            'role'     => $user['role']
        ];
    }

    /**
     * Membuat JWT Token
     */
    public function generateToken(array $user): string
    {
        $secretKey = env('JWT_SECRET', 'fallback_secret');
        $expiration = (int) env('JWT_EXPIRATION', 28800);
        $issuedAt = time();
        $expire = $issuedAt + $expiration;

        $payload = [
            'iss'  => base_url(),
            'aud'  => base_url(),
            'iat'  => $issuedAt,
            'exp'  => $expire,
            'sub'  => $user['id'],
            'data' => [
                'id'       => $user['id'],
                'nama'     => $user['nama'],
                'username' => $user['username'],
                'role'     => $user['role']
            ]
        ];

        return JWT::encode($payload, $secretKey, 'HS256');
    }

    /**
     * Decode dan validasi JWT Token
     */
    public function validateToken(string $token): array
    {
        $secretKey = env('JWT_SECRET', 'fallback_secret');
        try {
            $decoded = JWT::decode($token, new Key($secretKey, 'HS256'));
            return (array) $decoded->data;
        } catch (Exception $e) {
            throw new Exception('Token tidak valid atau telah kedaluwarsa: ' . $e->getMessage());
        }
    }
}
