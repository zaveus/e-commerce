<?php
    require_once dirname(__DIR__, 2) . '/php/session.php';

    $baseDir = dirname(__DIR__, 2);
    require_once "$baseDir/php/dbConnect.php";

    require_once "$baseDir/php/rateLimit.php";

    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: ../admin/login.php");
        exit;
    }

    // Validate CSRF token
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !isset($_SESSION['login_csrf_token']) ||
        !hash_equals($_SESSION['login_csrf_token'], $token)
    ) {
        http_response_code(403);
        exit("Invalid security token.");
    }

    try {
    if (!allowRequest($dbConnect, 'admin_login', 10)) {
        http_response_code(429);
        exit('Too many login attempts. Please try again later.');
    }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(503);
        exit('Service temporarily unavailable.');
    }

    // Retrieve submitted credentials
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (
        !is_string($username) ||
        !is_string($password) ||
        empty($username) ||
        empty($password)
    ) {
        header("Location: ../admin/login.php?error=1");
        exit;
    }

    // Retrieve administrator account
    $stmt = $dbConnect->prepare(
        "SELECT id, username, password_hash
        FROM accounts
        WHERE username = :username"
    );

    $stmt->execute(['username' => $username]);

    $account = $stmt->fetch();

    // Verify credentials
    if (!$account || !password_verify($password, $account['password_hash'])) {
        header("Location: ../admin/login.php?error=1");
        exit;
    }

    // Regenerate session ID
    session_regenerate_id(true);

    // Establish administrator session
    $_SESSION['admin_id'] = $account['id'];
    $_SESSION['admin_username'] = $account['username'];

    unset($_SESSION['login_csrf_token']);

    // Redirect to administrator dashboard
    header("Location: ../admin/index.php");
    exit;
