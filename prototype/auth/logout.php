<?php
/**
 * logout.php
 * ----------
 * Destroys the current session and redirects to the public home page.
 */
require_once __DIR__ . '/../config/app.php';
session_start();
session_unset();
session_destroy();

header("Location: " . BASE_URL . "/index.php");
exit;
