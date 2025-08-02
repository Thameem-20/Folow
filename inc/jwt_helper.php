<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// JWT secret key - in production, this should be stored securely
define('JWT_SECRET', 'your-secret-key-change-this-in-production');
define('JWT_ALGORITHM', 'HS256');
define('JWT_EXPIRY', 3600 * 24 * 7); // 7 days

function create_jwt_token($user_data)
{
    $payload = [
        'user_id' => $user_data['id'],
        'full_name' => $user_data['full_name'],
        'role' => $user_data['role'],
        'email' => $user_data['email'],
        'iat' => time(),
        'exp' => time() + JWT_EXPIRY
    ];

    return JWT::encode($payload, JWT_SECRET, JWT_ALGORITHM);
}

function verify_jwt_token($token)
{
    try {
        $decoded = JWT::decode($token, new Key(JWT_SECRET, JWT_ALGORITHM));
        return (array) $decoded;
    } catch (Exception $e) {
        return false;
    }
}

function set_jwt_cookie($token)
{
    setcookie('jwt_token', $token, time() + JWT_EXPIRY, '/', '', false, true);
}

function get_jwt_from_cookie()
{
    return isset($_COOKIE['jwt_token']) ? $_COOKIE['jwt_token'] : null;
}

function clear_jwt_cookie()
{
    setcookie('jwt_token', '', time() - 3600, '/');
}
