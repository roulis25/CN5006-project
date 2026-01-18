<?php

/**
 * header.php
 * ----------
 * Shared header + navigation for all pages.
 * - Starts session (if not already started)
 * - Reads BASE_URL from config
 * - Shows different nav items depending on login status
 * - Adds "active" class on current page link
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/app.php';
$isLoggedIn = isset($_SESSION['user_id']);
// Current file name (used for active menu styling)
$current = basename($_SERVER['PHP_SELF']);
function is_active($name, $current)
{
  return $current === $name ? 'active' : '';
}
?>
<!doctype html>
<html lang="el">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : "University App" ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
  <link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.dataTables.min.css">
</head>

<body class="<?= isset($pageClass) ? htmlspecialchars($pageClass) : '' ?>">
  <header class="site-header">
    <div class="container header-row">
      <a class="brand" href="<?= BASE_URL ?>/index.php"><span class="dot"></span>Mitropolitiko College</a>

      <button class="burger" id="burger" aria-label="Menu" aria-expanded="false">☰</button>
      <nav class="nav" id="nav">
        <a class="<?= is_active('index.php', $current) ?>" href="<?= BASE_URL ?>/index.php">Αρχική</a>

        <?php if (!$isLoggedIn): ?>
          <a class="<?= is_active('login.php', $current) ?>" href="<?= BASE_URL ?>/auth/login.php">Login</a>
          <a class="btn btn-primary <?= is_active('register.php', $current) ?>" href="<?= BASE_URL ?>/auth/register.php">Register</a>
        <?php else: ?>
          <a class="<?= is_active('dashboard.php', $current) ?>" href="<?= BASE_URL ?>/dashboard.php">Dashboard</a>
          <a class="btn btn-danger" href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="container">
