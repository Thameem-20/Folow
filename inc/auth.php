<?php
require_once __DIR__ . '/jwt_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in()
{
    // Only check JWT token from cookie
    $jwt_token = get_jwt_from_cookie();
    if ($jwt_token) {
        $decoded = verify_jwt_token($jwt_token);
        if ($decoded && isset($decoded['user_id'])) {
            // Update session with JWT data for backward compatibility
            $_SESSION['user_id'] = $decoded['user_id'];
            $_SESSION['full_name'] = $decoded['full_name'];
            $_SESSION['role'] = $decoded['role'];
            return true;
        }
    }

    // No valid JWT token found
    return false;
}

function require_login()
{
    if (!is_logged_in()) {
        header('Location: /login/');
        exit();
    }
}

function is_admin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function is_member()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'member';
}

function require_admin()
{
    if (!is_admin()) {
        header('Location: /dashboard/');
        exit();
    }
}

function require_member()
{
    if (!is_member()) {
        header('Location: /dashboard/');
        exit();
    }
}

function logout()
{
    // Clear JWT cookie
    clear_jwt_cookie();

    // Clear session completely
    session_unset();
    session_destroy();

    // Also clear any session cookies
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }

    header('Location: /remeetfinal/login/');
    exit();
}
