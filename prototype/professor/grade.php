<?php

/**
 * File: professor/grade.php
 * Purpose:
 *   - Assign grade + feedback to a submission.
 * Access:
 *   - Professor (role_id=2) only if submission belongs to professor course.
 * Inputs:
 *   - GET/POST: submission_id
 *   - POST: grade (number), feedback (optional)
 * Security:
 *   - Verifies ownership through courses.professor_id before UPDATE.
 */
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/rbac.php';
require_role(2);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = "Grade Submission";
$errors = [];
$success = "";

$professor_id = (int)$_SESSION['user_id'];
$submission_id = isset($_GET['submission_id']) ? (int)$_GET['submission_id'] : (int)($_POST['submission_id'] ?? 0);

if ($submission_id <= 0) {
    echo "<h1>Invalid submission</h1>";
    exit;
}

// Fetch submission info ONLY if it belongs to professor course (security)
$sql = "
  SELECT
    s.id AS submission_id,
    s.file_path,
    s.student_comment,
    s.submitted_at,
    s.grade,
    s.feedback,

    u.username AS student_name,

    a.title AS assignment_title,
    c.title AS course_title

  FROM submissions s
  JOIN users u ON u.id = s.student_id
  JOIN assignments a ON a.id = s.assignment_id
  JOIN courses c ON c.id = a.course_id

  WHERE s.id = ? AND c.professor_id = ?
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $submission_id, $professor_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$sub = mysqli_fetch_assoc($res);

if (!$sub) {
    http_response_code(403);
    echo "<h1>Forbidden Action</h1>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $grade = trim($_POST['grade'] ?? '');
    $feedback = trim($_POST['feedback'] ?? '');

    if ($grade === '') $errors[] = "Το grade είναι υποχρεωτικό.";
    if ($grade !== '' && !is_numeric($grade)) $errors[] = "Το grade πρέπει να είναι αριθμός.";

    if (!$errors) {
        $grade_val = (float)$grade;

        $sql = "UPDATE submissions SET grade = ?, feedback = ?, graded_at = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "dsi", $grade_val, $feedback, $submission_id);

        if (mysqli_stmt_execute($stmt)) {
            $success = "✅ Saved!";
            // refresh data
            $sub['grade'] = $grade_val;
            $sub['feedback'] = $feedback;
        } else {
            $errors[] = "Update failed.";
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <h1>Grade Submission</h1>

  <p class="muted">
    Student: <strong><?= htmlspecialchars($sub['student_name']) ?></strong><br>
    Course: <strong><?= htmlspecialchars($sub['course_title']) ?></strong><br>
    Assignment: <strong><?= htmlspecialchars($sub['assignment_title']) ?></strong><br>
    Submitted: <?= htmlspecialchars($sub['submitted_at']) ?>
  </p>

  <?php if (!empty($sub['file_path'])): ?>
    <p>
      <a class="btn btn-ghost" target="_blank" href="<?= BASE_URL ?>/<?= htmlspecialchars($sub['file_path']) ?>">Open file</a>
    </p>
  <?php endif; ?>

  <?php if (!empty($sub['student_comment'])): ?>
    <div class="card" style="margin-top:14px;">
      <h2>Student Comment</h2>
      <p class="muted"><?= htmlspecialchars($sub['student_comment']) ?></p>
    </div>
  <?php endif; ?>

  <?php if ($errors): ?>
    <div class="alert alert-error">
      <ul>
        <?php foreach ($errors as $e): ?>
          <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <form class="form" method="post">
    <input type="hidden" name="submission_id" value="<?= (int)$submission_id ?>">

    <div class="field">
      <label>Grade (number)</label>
      <input name="grade" value="<?= htmlspecialchars($_POST['grade'] ?? ($sub['grade'] ?? '')) ?>" required>
      <div class="help">Παράδειγμα: 85 ή 9.5</div>
    </div>

    <div class="field">
      <label>Feedback (optional)</label>
      <input name="feedback" value="<?= htmlspecialchars($_POST['feedback'] ?? ($sub['feedback'] ?? '')) ?>">
    </div>

    <button class="btn btn-primary" type="submit">Save</button>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/professor/submissions.php">Back</a>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
