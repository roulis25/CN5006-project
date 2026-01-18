<?php

/**
 * File: student/assignments.php
 * Purpose:
 *   - Show assignments for enrolled courses + submission status + grade.
 * Access:
 *   - Student (role_id=1)
 * Inputs:
 *   - GET: course_id (optional filter)
 * Notes:
 *   - Uses LEFT JOIN to keep ALL assignments visible even if not submitted.
 * UI:
 *   - DataTables + Due/Overdue badges.
 */
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/rbac.php';
require_role(1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = "Assignments";
require_once __DIR__ . '/../includes/header.php';

function fmt_date_gr(?string $date): string
{
  if (!$date) return '-';
  $ts = strtotime($date);
  return $ts ? date('d/m/Y', $ts) : $date;
}

function is_overdue(?string $date): bool
{
  if (!$date) return false;
  $due = strtotime($date . ' 00:00:00');
  $today = strtotime(date('Y-m-d') . ' 00:00:00');
  return $due < $today;
}

$student_id = (int)$_SESSION['user_id'] ?? 0;
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

$sql = "
  SELECT
    c.id AS course_id,
    c.title AS course_title,
    a.id AS assignment_id,
    a.title AS assignment_title,
    a.description,
    a.due_date,
    s.id AS submission_id,
    s.submitted_at,
    s.grade,
    s.feedback
  FROM enrollments e
  JOIN courses c ON c.id = e.course_id
  JOIN assignments a ON a.course_id = c.id
  LEFT JOIN submissions s
    ON s.assignment_id = a.id AND s.student_id = e.student_id
  WHERE e.student_id = ?
  " . ($course_id > 0 ? " AND c.id = ?" : "") . "
  ORDER BY c.title ASC, a.created_at DESC
";

$stmt = mysqli_prepare($conn, $sql);

if ($course_id > 0) {
  mysqli_stmt_bind_param($stmt, "ii", $student_id, $course_id);
} else {
  mysqli_stmt_bind_param($stmt, "i", $student_id);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
?>

<div class="page-head">
  <div>
    <h1>Assignments</h1>
    <p>Εργασίες από τα μαθήματα που έχεις κάνει enroll. Υποβολή + προβολή βαθμού.</p>
  </div>
  <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/student/courses.php">Courses</a>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/dashboard.php">Back</a>
  </div>
</div>

<div class="card">
  <?php if (mysqli_num_rows($res) === 0): ?>
    <p class="muted">Δεν υπάρχουν εργασίες (ή δεν έχεις κάνει enroll σε μάθημα).</p>
  <?php else: ?>
    <table id="assignmentsTable" class="table datatable">
      <thead>
        <tr>
          <th>Course</th>
          <th>Assignment</th>
          <th>Due</th>
          <th>Status</th>
          <th>Grade</th>
          <th class="td-actions">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = mysqli_fetch_assoc($res)): ?>
          <tr data-due="<?= htmlspecialchars($row['due_date'] ?? '') ?>"
            data-submitted="<?= !empty($row['submission_id']) ? 1 : 0 ?>">
            <td class="muted"><?= htmlspecialchars($row['course_title']) ?></td>

            <td>
              <strong><?= htmlspecialchars($row['assignment_title']) ?></strong>
              <?php if (!empty($row['description'])): ?>
                <div class="muted"><?= htmlspecialchars($row['description']) ?></div>
              <?php endif; ?>
            </td>

            <td>
              <?php if (empty($row['due_date'])): ?>
                <span class="badge">No due date</span>
              <?php else: ?>
                <?php if (is_overdue($row['due_date'])): ?>
                  <span class="badge overdue">Overdue</span>
                <?php else: ?>
                  <span class="badge due">Due</span>
                <?php endif; ?>
                <span class="muted"><?= fmt_date_gr($row['due_date']) ?></span>
              <?php endif; ?>
            </td>

            <td>
              <?php if (!empty($row['submission_id'])): ?>
                <span class="badge ok">Submitted</span>
              <?php else: ?>
                <span class="badge">Not submitted</span>
              <?php endif; ?>
            </td>

            <td>
              <?php if ($row['grade'] !== null): ?>
                <span class="badge due"><?= htmlspecialchars($row['grade']) ?></span>
              <?php else: ?>
                <span class="muted">-</span>
              <?php endif; ?>
            </td>

            <td class="td-actions">
              <?php if (!empty($row['submission_id'])): ?>
                <a class="btn btn-ghost" href="<?= BASE_URL ?>/download.php?id=<?= (int)$row['submission_id'] ?>">Download</a>
              <?php else: ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/student/submit.php?assignment_id=<?= (int)$row['assignment_id'] ?>">Submit</a>
              <?php endif; ?>

            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>