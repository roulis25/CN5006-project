<?php
/**
 * auth_guard.php
 * -------------
 * Ensures user is logged in.
 * If not logged in -> redirect to login page.
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/app.php';

if (!isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role_id'])) {
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}
