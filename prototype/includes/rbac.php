<?php
/**
 * rbac.php
 * --------
 * Role Based Access Control helper.
 * If wrong role -> show "Forbidden Action".
 */

function require_role(int $required_role_id): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();

    if (!isset($_SESSION['role_id']) || (int)$_SESSION['role_id'] !== $required_role_id) {
        http_response_code(403);
        echo "<h1>Forbidden Action</h1>";
        exit;
    }
}
