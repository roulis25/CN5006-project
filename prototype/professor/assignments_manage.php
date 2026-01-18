<?php

/**
 * File: professor/assignments_manage.php
 * Purpose:
 *   - List assignments for professor courses with counts:
 *       submissions_count, graded_count
 * Access:
 *   - Professor (role_id=2)
 * Inputs:
 *   - GET: course_id (optional filter)
 * UI:
 *   - DataTables + Due/Overdue badges
 */
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/rbac.php';
require_role(2);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = "Manage Assignments";
require_once __DIR__ . '/../includes/header.php';

function fmt_date_gr(?string $date): string {
  if (!$date) return '-';
  $ts = strtotime($date);
  return $ts ? date('d/m/Y', $ts) : $date;
}

function is_overdue(?string $date): bool {
  if (!$date) return false;
  $due = strtotime($date . ' 00:00:00');
  if ($due === false) return false;
  $today = strtotime(date('Y-m-d') . ' 00:00:00');
  return $due < $today;
}

$professor_id = (int)($_SESSION['user_id'] ?? 0);
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

/** Courses list (for dropdown) */
$sqlCourses = "SELECT id, title FROM courses WHERE professor_id = ? ORDER BY title ASC";
$stmtC = mysqli_prepare($conn, $sqlCourses);
mysqli_stmt_bind_param($stmtC, "i", $professor_id);
mysqli_stmt_execute($stmtC);
$coursesRes = mysqli_stmt_get_result($stmtC);

/** Read courses into array so we can use them multiple times */
$courses = [];
while ($c = mysqli_fetch_assoc($coursesRes)) {
  $courses[] = $c;
}

/** Assignments + counts */
$sql = "
SELECT
  a.id,
  a.title,
  a.description,
  a.due_date,
  a.created_at,
  c.id AS course_id,
  c.title AS course_title,
  COUNT(s.id) AS submissions_count,
  SUM(CASE WHEN s.grade IS NOT NULL THEN 1 ELSE 0 END) AS graded_count
FROM assignments a
JOIN courses c ON c.id = a.course_id
LEFT JOIN submissions s ON s.assignment_id = a.id
WHERE c.professor_id = ?
" . ($course_id > 0 ? " AND c.id = ? " : "") . "
GROUP BY a.id, a.title, a.description, a.due_date, a.created_at, c.id, c.title
ORDER BY a.created_at DESC
";

$stmt = mysqli_prepare($conn, $sql);
if ($course_id > 0) {
  mysqli_stmt_bind_param($stmt, "ii", $professor_id, $course_id);
} else {
  mysqli_stmt_bind_param($stmt, "i", $professor_id);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
?>

<div class="page-head">
  <div>
    <h1>Manage Assignments</h1>
    <p class="muted">Δημιούργησε εργασίες και δες υποβολές/βαθμολογίες.</p>
  </div>

  <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/dashboard.php">Back</a>
  </div>
</div>

<div class="card">

  <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap; margin-bottom:14px;">
    <!-- Filter -->
    <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
      <div class="field" style="min-width:260px;">
        <label>Filter by course</label>
        <select name="course_id" onchange="this.form.submit()">
          <option value="0">All my courses</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= ($course_id === (int)$c['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['title']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <noscript><button class="btn btn-ghost" type="submit">Apply</button></noscript>
    </form>

    <!-- New assignment -->
    <?php if ($course_id > 0): ?>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/professor/assignment_create.php?course_id=<?= $course_id ?>">
        New assignment
      </a>
    <?php else: ?>
      <span class="muted">Διάλεξε μάθημα για να φτιάξεις νέα εργασία.</span>
    <?php endif; ?>
  </div>

  <?php if (mysqli_num_rows($res) === 0): ?>
    <p class="muted">Δεν υπάρχουν εργασίες ακόμη.</p>
  <?php else: ?>
    <table class="table datatable">
      <thead>
        <tr>
          <th>Course</th>
          <th>Assignment</th>
          <th>Due</th>
          <th>Submissions</th>
          <th>Graded</th>
          <th class="td-actions">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($a = mysqli_fetch_assoc($res)): ?>
          <tr>
            <td class="muted"><?= htmlspecialchars($a['course_title']) ?></td>

            <td>
              <strong><?= htmlspecialchars($a['title']) ?></strong>
              <?php if (!empty($a['description'])): ?>
                <div class="muted"><?= htmlspecialchars($a['description']) ?></div>
              <?php endif; ?>
            </td>

            <td>
              <?php if (empty($a['due_date'])): ?>
                <span class="badge">No due date</span>
              <?php else: ?>
                <?php if (is_overdue($a['due_date'])): ?>
                  <span class="badge overdue">Overdue</span>
                <?php else: ?>
                  <span class="badge due">Due</span>
                <?php endif; ?>
                <span class="muted"><?= fmt_date_gr($a['due_date']) ?></span>
              <?php endif; ?>
            </td>

            <td>
              <span class="badge ok"><?= (int)$a['submissions_count'] ?></span>
            </td>

            <td>
              <span class="badge primary"><?= (int)$a['graded_count'] ?></span>
            </td>

            <td class="td-actions">
              <a class="btn btn-ghost" href="<?= BASE_URL ?>/professor/submissions.php?assignment_id=<?= (int)$a['id'] ?>">
                Submissions
              </a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
