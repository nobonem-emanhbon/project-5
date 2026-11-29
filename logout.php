<?php
require_once __DIR__ . '/functions.php';
start_secure_session();

// Require POST with valid CSRF token to prevent Logout CSRF attacks.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid($_POST['csrf_token'] ?? '')) {
    header('Location: ' . (is_logged_in() ? 'manage.php' : 'login.php'));
    exit;
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

start_secure_session();
flash_set('success', 'You have been signed out.');
header('Location: login.php');
exit;
