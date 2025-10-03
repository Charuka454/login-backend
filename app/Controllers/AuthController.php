<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\RESTful\ResourceController;

class AuthController extends ResourceController
{
    protected $modelName = 'App\Models\UserModel';
    protected $format = 'json';

    public function __construct()
    {
        helper('jwt');
    }

    // Register new user
    public function register()
    {
        $rules = [
            'username' => 'required|min_length[3]',
            'email' => 'required|valid_email|is_unique[users.email]',
            'password' => 'required|min_length[6]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors()
            ], 400);
        }

        $data = [
            'username' => $this->request->getVar('username'),
            'email' => $this->request->getVar('email'),
            'password' => $this->request->getVar('password')
        ];

        $userModel = new UserModel();
        
        if ($userModel->createUser($data)) {
            return $this->respond([
                'success' => true,
                'message' => 'User registered successfully'
            ], 201);
        } else {
            return $this->respond([
                'success' => false,
                'message' => 'Failed to register user'
            ], 500);
        }
    }

    // Login
    public function login()
    {
        $rules = [
            'email' => 'required|valid_email',
            'password' => 'required'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors()
            ], 400);
        }

        $email = $this->request->getVar('email');
        $password = $this->request->getVar('password');

        $userModel = new UserModel();
        $user = $userModel->getUserByEmail($email);

        if (!$user) {
            return $this->respond([
                'success' => false,
                'message' => 'Invalid email or password'
            ], 401);
        }

        if (!$userModel->verifyPassword($password, $user['password'])) {
            return $this->respond([
                'success' => false,
                'message' => 'Invalid email or password'
            ], 401);
        }

        // Generate JWT token
        $token = generateJWT($user['id'], $user['email']);

        return $this->respond([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email']
            ]
        ], 200);
    }

    // Verify token (optional - for protected routes)
    public function verify()
    {
        $token = $this->request->getHeaderLine('Authorization');
        
        if (!$token) {
            return $this->respond([
                'success' => false,
                'message' => 'Token not provided'
            ], 401);
        }

        // Remove "Bearer " prefix if present
        $token = str_replace('Bearer ', '', $token);

        $validation = validateJWT($token);

        if ($validation['success']) {
            return $this->respond([
                'success' => true,
                'message' => 'Token is valid',
                'data' => $validation['data']
            ], 200);
        } else {
            return $this->respond([
                'success' => false,
                'message' => $validation['message']
            ], 401);
        }
    }
}