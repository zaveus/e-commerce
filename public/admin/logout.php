<?php
session_start();

$token = $_POST['csrf_token'] ?? '';

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !is_string($token) ||
    !isset($_SESSION['logout_csrf_token']) ||
    !hash_equals($_SESSION['logout_csrf_token'], $token)
) {
    http_response_code(403);
    exit("Invalid logout request.");
}

unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
unset($_SESSION['logout_csrf_token']);

session_regenerate_id(true);

header("Location: login.php");
exit;
