<?php

/**
 * File: student/submit.php
 * Purpose:
 *   - Upload submission file for a specific assignment.
 * Access:
 *   - Student (role_id=1)
 * Inputs:
 *   - GET: assignment_id
 *   - POST: file upload + optional comment
 * Outputs:
 *   - Saves file to uploads/submissions and inserts row in submissions table.
 * Security:
 *   - Validates assignment belongs to student's enrolled courses.
 *   - Uses move_uploaded_file and stores a safe filename.
 */
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/rbac.php';
require_role(1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = "Submit Assignment";
require_once __DIR__ . '/../includes/header.php';

$student_id = (int)$_SESSION['user_id'];
$errors = [];
$success = "";

$assignment_id = isset($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : (int)($_POST['assignment_id'] ?? 0);
if ($assignment_id <= 0) {
    echo "<h1>Invalid assignment</h1>";
    exit;
}

/**
 * Security: student can submit ONLY if enrolled in the course of this assignment
 */
$sql = "
  SELECT a.id, a.title, c.id AS course_id, c.title AS course_title
  FROM assignments a
  JOIN courses c ON c.id = a.course_id
  JOIN enrollments e ON e.course_id = c.id
  WHERE a.id = ? AND e.student_id = ?
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $assignment_id, $student_id);
mysqli_stmt_execute($stmt);
$infoRes = mysqli_stmt_get_result($stmt);
$assignment = mysqli_fetch_assoc($infoRes);

if (!$assignment) {
    http_response_code(403);
    echo "<h1>Forbidden Action</h1>";
    exit;
}

// Check if already submitted
$sql = "SELECT id FROM submissions WHERE assignment_id = ? AND student_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $assignment_id, $student_id);
mysqli_stmt_execute($stmt);
$alreadyRes = mysqli_stmt_get_result($stmt);
if (mysqli_fetch_assoc($alreadyRes)) {
    echo "<h1>Already submitted</h1><p><a href='".BASE_URL."/student/assignments.php'>Back</a></p>";
    exit;
}

/**
 * Handle submission POST
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comment = trim($_POST['student_comment'] ?? '');

    // Basic file upload checks
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Πρέπει να ανεβάσεις αρχείο.";
    } else {
        $allowed = ['pdf','doc','docx','zip','png','jpg','jpeg'];
        $maxSize = 8 * 1024 * 1024; // 8MB

        $originalName = $_FILES['file']['name'];
        $tmpPath = $_FILES['file']['tmp_name'];
        $size = (int)$_FILES['file']['size'];

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed, true)) {
            $errors[] = "Μη επιτρεπτός τύπος αρχείου.";
        }
        if ($size > $maxSize) {
            $errors[] = "Το αρχείο είναι πολύ μεγάλο (max 8MB).";
        }

        if (!$errors) {
            // Create safe unique filename
            $safeName = "A{$assignment_id}_S{$student_id}_" . time() . "." . $ext;
            $destDir = __DIR__ . "/../uploads/submissions/";
            $destPath = $destDir . $safeName;

            if (!is_dir($destDir)) {
                mkdir($destDir, 0777, true);
            }

            if (!move_uploaded_file($tmpPath, $destPath)) {
                $errors[] = "Αποτυχία αποθήκευσης αρχείου.";
            } else {
                // Store relative path in DB
                $relativePath = "uploads/submissions/" . $safeName;

                $sql = "INSERT INTO submissions (assignment_id, student_id, file_path, student_comment) VALUES (?,?,?,?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "iiss", $assignment_id, $student_id, $relativePath, $comment);

                if (mysqli_stmt_execute($stmt)) {
                    $success = "✅ Υποβολή επιτυχής!";
                } else {
                    $errors[] = "Σφάλμα κατά την αποθήκευση στη βάση.";
                }
            }
        }
    }
}
?>

<div class="card">
  <h1>Submit Assignment</h1>
  <p class="muted">
    Course: <strong><?= htmlspecialchars($assignment['course_title']) ?></strong><br>
    Assignment: <strong><?= htmlspecialchars($assignment['title']) ?></strong>
  </p>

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
    <div class="alert alert-success">
      <?= htmlspecialchars($success) ?>
    </div>
    <p><a class="btn btn-primary" href="<?= BASE_URL ?>/student/assignments.php">Back to assignments</a></p>
  <?php else: ?>
    <form class="form" method="post" enctype="multipart/form-data">
      <input type="hidden" name="assignment_id" value="<?= (int)$assignment_id ?>">

      <div class="field">
        <label>Upload file</label>
        <input type="file" name="file" required>
        <div class="help">Allowed: pdf, doc, docx, zip, png, jpg (max 8MB)</div>
      </div>

      <div class="field">
        <label>Comment (optional)</label>
        <input name="student_comment" value="<?= htmlspecialchars($_POST['student_comment'] ?? '') ?>">
      </div>

      <button class="btn btn-primary" type="submit">Submit</button>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/student/assignments.php">Cancel</a>
    </form>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
