<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function requireAdmin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: /admin/login.php");
        exit;
    }
}
