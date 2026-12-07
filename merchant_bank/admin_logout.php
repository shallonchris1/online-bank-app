<?php
session_start();

// Clear all session data
$_SESSION = [];

// Destroy the session cookie as well
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

session_destroy();

// Clear admin-related cookies
setcookie('admin_auth', '', time() - 3600, '/');
setcookie('admin_user', '', time() - 3600, '/');

// Remove any stale admin session file
if (file_exists('admin_session.txt')) {
    @unlink('admin_session.txt');
}

header('Location: admin_login.php?logout=success');
exit();
