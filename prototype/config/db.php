<?php

/**
 * db.php
 * ----------
 * Database connection (MySQL/MariaDB) using mysqli.
 * This file creates $conn which is used across the app.
 */
$db_host = "localhost";
$db_user = "root";
$db_pass = "";  // XAMPP default: empty password
$db_name = "cn5006_university";

// Stop execution if DB connection fails
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$conn) {
    die("DB connection failed: " . mysqli_connect_error());
}
// Ensure correct encoding (Greek/UTF-8 text)
mysqli_set_charset($conn, "utf8mb4");
