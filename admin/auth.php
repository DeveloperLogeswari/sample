<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Default Admin Credentials (change these for production!)
define('PB_ADMIN_USER', 'admin');
define('PB_ADMIN_PASS', 'admin123');

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['pb_admin_logged_in']) && $_SESSION['pb_admin_logged_in'] === true;
}

function require_admin_login(bool $jsonResponse = false): void
{
    if (is_admin_logged_in()) {
        return;
    }

    if ($jsonResponse) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized. Please log in.']);
        exit;
    }

    header('Location: login.php');
    exit;
}

function sanitize_slug(string $slug): string
{
    $slug = strtolower(trim($slug));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'home';
}
