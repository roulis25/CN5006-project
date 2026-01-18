<?php

/**
 * File: download.php
 * Purpose:
 *   - Securely serve submission files (no direct /uploads links).
 * Access:
 *   - Student can download own submission.
 *   - Professor can download submissions for own courses.
 * Inputs:
 *   - GET: id (submission_id)
 * Security:
 *   - RBAC checks + path traversal protection (realpath inside /uploads).
 * Output:
 *   - Sends file with headers (Content-Disposition: attachment).
 */
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$user_id  = (int)($_SESSION['user_id'] ?? 0);
$role_id  = (int)($_SESSION['role_id'] ?? 0);
$sub_id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0 || $role_id <= 0 || $sub_id <= 0) {
  http_response_code(400);
  echo "<h1>Bad Request</h1>";
  exit;
}

/**
 * Fetch submission + permission context
 * We need: student_id, course.professor_id, file_path
 */
$sql = "
  SELECT
    s.id,
    s.student_id,
    s.file_path,
    s.submitted_at,
    s.grade,
    a.id AS assignment_id,
    c.professor_id
  FROM submissions s
  JOIN assignments a ON a.id = s.assignment_id
  JOIN courses c ON c.id = a.course_id
  WHERE s.id = ?
  LIMIT 1
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $sub_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$sub = mysqli_fetch_assoc($res);

if (!$sub) {
  http_response_code(404);
  echo "<h1>Not Found</h1>";
  exit;
}

/**
 * RBAC check:
 * - Student (1): must own the submission
 * - Professor (2): must own the course (via professor_id)
 */
$allowed = false;

if ($role_id === 1) {
  $allowed = ((int)$sub['student_id'] === $user_id);
} elseif ($role_id === 2) {
  $allowed = ((int)$sub['professor_id'] === $user_id);
} else {
  $allowed = false;
}

if (!$allowed) {
  http_response_code(403);
  echo "<h1>Forbidden Action</h1>";
  exit;
}

/**
 * Resolve file path safely
 * We assume file_path in DB is a relative path like:
 *   uploads/submissions/xxxx.pdf
 */
$fileRel = (string)($sub['file_path'] ?? '');
$fileRel = ltrim($fileRel, "/\\"); // ensure relative

if ($fileRel === '') {
  http_response_code(404);
  echo "<h1>No file</h1>";
  exit;
}

/**
 * Base directory where uploads live
 * Change this only if your uploads folder is elsewhere.
 */
$baseDir = realpath(__DIR__ . '/uploads');
if ($baseDir === false) {
  http_response_code(500);
  echo "<h1>Server error: uploads folder missing</h1>";
  exit;
}

/**
 * Real path to requested file
 */
$fileAbs = realpath(__DIR__ . '/' . $fileRel);
if ($fileAbs === false || !is_file($fileAbs)) {
  http_response_code(404);
  echo "<h1>File not found</h1>";
  exit;
}

/**
 * Prevent path traversal: file must be inside /uploads
 */
if (strpos($fileAbs, $baseDir) !== 0) {
  http_response_code(403);
  echo "<h1>Forbidden Action</h1>";
  exit;
}

/**
 * Send download headers
 */
$filename = basename($fileAbs);
$mime = function_exists('mime_content_type') ? mime_content_type($fileAbs) : 'application/octet-stream';

header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($fileAbs));
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

readfile($fileAbs);
exit;
