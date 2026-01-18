<?php

/**
 * File: student/grades.php
 * Purpose:
 *   - Display student grades + feedback for all submissions.
 * Access:
 *   - Student (role_id=1)
 * UI:
 *   - DataTables + badges.
 */
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/rbac.php';
require_role(1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = "Grades";
require_once __DIR__ . '/../includes/header.php';

$student_id = (int)$_SESSION['user_id'];

$sql = "
  SELECT
    c.title AS course_title,
    a.title AS assignment_title,
    s.submitted_at,
    s.grade,
    s.feedback
  FROM submissions s
  JOIN assignments a ON a.id = s.assignment_id
  JOIN courses c ON c.id = a.course_id
  WHERE s.student_id = ?
  ORDER BY s.submitted_at DESC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $student_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
?>

<div class="page-head">
  <div>
    <h1>Grades</h1>
    <p>Βλέπεις τους βαθμούς και feedback για τις υποβολές σου.</p>
  </div>
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/dashboard.php">Back</a>
</div>

<div class="card">
  <?php if (mysqli_num_rows($res) === 0): ?>
    <p class="muted">Δεν υπάρχουν υποβολές/βαθμοί ακόμη.</p>
  <?php else: ?>
    <table class="table datatable">
      <thead>
        <tr>
          <th>Course</th>
          <th>Assignment</th>
          <th>Submitted</th>
          <th>Grade</th>
          <th>Feedback</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($r = mysqli_fetch_assoc($res)): ?>
          <tr>
            <td class="muted"><?= htmlspecialchars($r['course_title']) ?></td>
            <td><strong><?= htmlspecialchars($r['assignment_title']) ?></strong></td>
            <td class="muted"><?= htmlspecialchars($r['submitted_at']) ?></td>
            <td>
              <?php if ($r['grade'] !== null): ?>
                <span class="badge ok"><?= htmlspecialchars($r['grade']) ?></span>
              <?php else: ?>
                <span class="badge">Pending</span>
              <?php endif; ?>
            </td>
            <td class="muted"><?= htmlspecialchars($r['feedback'] ?? '') ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>