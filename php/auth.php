<?php

require_once __DIR__ . '/session.php';

function requireAdmin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: /admin/login.php");
        exit;
    }
}
