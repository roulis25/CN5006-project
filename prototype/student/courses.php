<?php

/**
 * File: student/courses.php
 * Purpose:
 *   - List all courses and allow enroll/unenroll for the logged-in student.
 * Access:
 *   - Student (role_id=1)
 * Inputs:
 *   - POST: action=enroll|unenroll, course_id
 * Outputs:
 *   - Updates enrollments table and renders updated list.
 * Security:
 *   - Prepared statements, student_id from session, confirm dialogs via JS.
 */

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/rbac.php';
require_role(1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = "Courses";
require_once __DIR__ . '/../includes/header.php';

$student_id = (int)$_SESSION['user_id'];
$errors = [];
$success = "";

/**
 * Enroll / Unenroll actions
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  $course_id = (int)($_POST['course_id'] ?? 0);

  if ($course_id <= 0) $errors[] = "Invalid course.";

  if (!$errors) {
    if ($action === 'enroll') {
      $sql = "INSERT INTO enrollments (course_id, student_id) VALUES (?, ?)";
      $stmt = mysqli_prepare($conn, $sql);
      mysqli_stmt_bind_param($stmt, "ii", $course_id, $student_id);

      if (!mysqli_stmt_execute($stmt)) {
        // Probably duplicate
        $errors[] = "Already enrolled or enroll failed.";
      } else {
        $success = "Enrolled successfully!";
      }
    }

    if ($action === 'unenroll') {
      $sql = "DELETE FROM enrollments WHERE course_id = ? AND student_id = ?";
      $stmt = mysqli_prepare($conn, $sql);
      mysqli_stmt_bind_param($stmt, "ii", $course_id, $student_id);

      if (!mysqli_stmt_execute($stmt)) {
        $errors[] = "Unenroll failed.";
      } else {
        $success = "Unenrolled successfully!";
      }
    }
  }
}

/**
 * All courses + is_enrolled for this student
 */
$sql = "
  SELECT
    c.id,
    c.title,
    c.description,
    u.username AS professor_name,
    CASE WHEN e.id IS NULL THEN 0 ELSE 1 END AS is_enrolled
  FROM courses c
  JOIN users u ON u.id = c.professor_id
  LEFT JOIN enrollments e
    ON e.course_id = c.id AND e.student_id = ?
  ORDER BY c.created_at DESC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $student_id);
mysqli_stmt_execute($stmt);
$coursesRes = mysqli_stmt_get_result($stmt);
?>

<div class="page-head">
  <div>
    <h1>Courses</h1>
    <p>Δες όλα τα διαθέσιμα μαθήματα και κάνε <strong>enroll / unenroll</strong>.</p>
  </div>
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/dashboard.php">Back</a>
</div>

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

<div class="card">
  <?php if (mysqli_num_rows($coursesRes) === 0): ?>
    <p class="muted">Δεν υπάρχουν μαθήματα ακόμη.</p>
  <?php else: ?>

    <div class="courses-toolbar">
      <div class="muted">Tip: μπορείς να φιλτράρεις μόνο τα enrolled.</div>

      <label class="toggle">
        <input type="checkbox" id="onlyEnrolled" >
        <span class="toggle-track" aria-hidden="true"></span>
        <span class="toggle-label">Only enrolled</span>
      </label>
    </div>

    <table id="coursesTable" class="table datatable">
      <thead>
        <tr>
          <th>Course</th>
          <th>Professor</th>
          <th>Description</th>
          <th>Status</th>
          <th class="td-actions">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($c = mysqli_fetch_assoc($coursesRes)): ?>
          <tr data-enrolled="<?= (int)$c['is_enrolled'] ?>">
            <td><strong><?= htmlspecialchars($c['title']) ?></strong></td>
            <td class="muted"><?= htmlspecialchars($c['professor_name']) ?></td>
            <td class="muted"><?= htmlspecialchars($c['description'] ?? '') ?></td>
            <td>
              <?php if ((int)$c['is_enrolled'] === 1): ?>
                <span class="badge ok">Enrolled</span>
              <?php else: ?>
                <span class="badge">Not enrolled</span>
              <?php endif; ?>
            </td>
            <td class="td-actions">
              <?php if ((int)$c['is_enrolled'] === 1): ?>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
                  <input type="hidden" name="action" value="unenroll">
                  <button class="btn btn-danger" type="submit" data-confirm="Θες σίγουρα να κάνεις unenroll?;">Unenroll</button>
                </form>
                <a class="btn btn-ghost" href="<?= BASE_URL ?>/student/assignments.php">Assignments</a>
              <?php else: ?>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
                  <input type="hidden" name="action" value="enroll">
                  <button class="btn btn-primary" type="submit" data-confirm="Θες σίγουρα να κάνεις enroll?">Enroll</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>