<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Services\AuthService;
use Exception;

/**
 * @property object $request
 */
class AuthController extends ResourceController
{
    protected $format = 'json';
    protected $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * Menangani request Login (POST)
     */
    public function login()
    {
        $this->response->setHeader('Content-Type', 'application/json');

        // Ambil data baik dari POST form-data maupun JSON body
        $jsonInput = $this->request->getJSON(true);
        $username = $this->request->getVar('username') ?? ($jsonInput['username'] ?? '');
        $password = $this->request->getVar('password') ?? ($jsonInput['password'] ?? '');

        // Aturan Validasi
        $rules = [
            'username' => [
                'rules'  => 'required|alpha_numeric_punct',
                'errors' => [
                    'required'            => 'Username wajib diisi',
                    'alpha_numeric_punct' => 'Username hanya boleh berisi huruf, angka, atau karakter umum'
                ]
            ],
            'password' => [
                'rules'  => 'required',
                'errors' => [
                    'required' => 'Password wajib diisi'
                ]
            ]
        ];

        // Set data manual ke request agar validator CI4 dapat memvalidasi data JSON
        $this->request->setGlobal('post', [
            'username' => $username,
            'password' => $password
        ]);

        // Validasi input data request
        if (!$this->validate($rules)) {
            return $this->respond([
                'status'   => 400,
                'error'    => 400,
                'messages' => $this->validator->getErrors()
            ], 400);
        }

        try {
            $result = $this->authService->login($username, $password);

            return $this->respond([
                'status'  => 200,
                'error'   => null,
                'message' => 'Login berhasil',
                'data'    => [
                    'token'    => $result['token'],
                    'nama'     => $result['nama'],
                    'username' => $result['username'],
                    'role'     => $result['role']
                ]
            ]);
        } catch (Exception $e) {
            return $this->respond([
                'status'   => 401,
                'error'    => 401,
                'messages' => [
                    'error' => $e->getMessage()
                ]
            ], 401);
        }
    }

    /**
     * Mengambil data user yang sedang login (untuk testing JWT filter)
     */
    public function me()
    {
        // Data ini disuntikkan oleh JWTFilter ke dalam request object
        $userData = $this->request->user;

        return $this->respond([
            'status'  => 200,
            'error'   => null,
            'message' => 'Token JWT valid',
            'data'    => $userData
        ]);
    }
}
