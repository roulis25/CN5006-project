<?php

/**
 * File: professor/assignment_create.php
 * Purpose:
 *   - Create a new assignment for a selected course.
 * Access:
 *   - Professor (role_id=2)
 * Inputs:
 *   - GET: course_id (required)
 *   - POST: title, description, due_date (YYYY-MM-DD)
 * Notes:
 *   - due_date should be stored as DATE (MySQL).
 */
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/rbac.php';
require_role(2);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = "Create Assignment";
$errors = [];

$professor_id = (int)$_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : (int)($_POST['course_id'] ?? 0);
if ($course_id <= 0) {
  header("Location: " . BASE_URL . "/professor/assignments_manage.php");
  exit;
}

// Validate that course belongs to this professor
$sql = "SELECT id, title FROM courses WHERE id = ? AND professor_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $course_id, $professor_id);
mysqli_stmt_execute($stmt);
$courseRes = mysqli_stmt_get_result($stmt);
$course = mysqli_fetch_assoc($courseRes);

if (!$course) {
  http_response_code(403);
  echo "<h1>Forbidden Action</h1>";
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title = trim($_POST['title'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $due_date = trim($_POST['due_date'] ?? '');

  if ($title === '') $errors[] = "Το title είναι υποχρεωτικό.";

  // allow empty
  if ($due_date !== '') {
    // If user typed DD-MM-YYYY, convert to YYYY-MM-DD
    if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $due_date)) {
      [$d, $m, $y] = explode('-', $due_date);
      $due_date = $y . '-' . $m . '-' . $d;
    }

    // final validation YYYY-MM-DD
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date)) {
      $errors[] = "Η ημερομηνία πρέπει να είναι YYYY-MM-DD (π.χ. 2026-02-01).";
    }
  }

  if (!$errors) {
    $sql = "INSERT INTO assignments (course_id, title, description, due_date) VALUES (?,?,?,?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "isss", $course_id, $title, $description, $due_date);

    if (mysqli_stmt_execute($stmt)) {
      header("Location: " . BASE_URL . "/professor/assignments_manage.php?course_id=" . $course_id);
      exit;
    } else {
      $errors[] = "Database error: " . mysqli_error($conn);
    }
  }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <h1>Create Assignment</h1>
  <p class="muted">Course: <strong><?= htmlspecialchars($course['title']) ?></strong></p>

  <?php if ($errors): ?>
    <div class="alert alert-error">
      <ul>
        <?php foreach ($errors as $e): ?>
          <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form class="form" method="post">
    <input type="hidden" name="course_id" value="<?= (int)$course_id ?>">

    <div class="field">
      <label>Assignment Title</label>
      <input name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
    </div>

    <div class="field">
      <label>Description</label>
      <input name="description" value="<?= htmlspecialchars($_POST['description'] ?? '') ?>">
      <div class="help">Προαιρετικό</div>
    </div>

    <div class="field">
      <label>Due date (DD-MM-YYYY)</label>
      <input name="due_date" placeholder="01-02-2026" value="<?= htmlspecialchars($_POST['due_date'] ?? '') ?>">
      <div class="help">Προαιρετικό</div>
    </div>

    <button class="btn btn-primary" type="submit">Create</button>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/professor/assignments_manage.php?course_id=<?= (int)$course_id ?>">Back</a>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>