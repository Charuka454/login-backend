<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

if (!function_exists('generateJWT')) {
    function generateJWT($userId, $email)
    {
        $key = 'your-secret-key-change-this-in-production'; // Change this to a secure key
        $issuedAt = time();
        $expirationTime = $issuedAt + 3600; // JWT valid for 1 hour
        
        $payload = [
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'userId' => $userId,
            'email' => $email
        ];
        
        return JWT::encode($payload, $key, 'HS256');
    }
}

if (!function_exists('validateJWT')) {
    function validateJWT($token)
    {
        $key = 'your-secret-key-change-this-in-production'; // Same key as above
        
        try {
            $decoded = JWT::decode($token, new Key($key, 'HS256'));
            return [
                'success' => true,
                'data' => $decoded
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Invalid or expired token'
            ];
        }
    }
}