<?php

/**
 * File: professor/submissions.php
 * Purpose:
 *   - Show all submissions for professor assignments and allow grading.
 * Access:
 *   - Professor (role_id=2)
 * Inputs:
 *   - GET: assignment_id (optional filter)
 * Actions:
 *   - Download via download.php?id=...
 *   - Grade via grade.php?submission_id=...
 * UI:
 *   - DataTables, feedback preview, Pending/Graded badges
 */
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/rbac.php';
require_role(2);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = "Submissions";
require_once __DIR__ . '/../includes/header.php';

$professor_id  = (int)($_SESSION['user_id'] ?? 0);
$assignment_id = isset($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : 0;

$assignmentTitle = "";
$courseTitle = "";

/**
 * If filtered by assignment_id, confirm it belongs to this professor.
 * Otherwise ignore filter.
 */
if ($assignment_id > 0) {
    $sqlA = "
    SELECT a.title AS assignment_title, c.title AS course_title
    FROM assignments a
    JOIN courses c ON c.id = a.course_id
    WHERE a.id = ? AND c.professor_id = ?
    LIMIT 1
  ";
    $stmtA = mysqli_prepare($conn, $sqlA);
    mysqli_stmt_bind_param($stmtA, "ii", $assignment_id, $professor_id);
    mysqli_stmt_execute($stmtA);
    $resA = mysqli_stmt_get_result($stmtA);
    $rowA = mysqli_fetch_assoc($resA);

    if ($rowA) {
        $assignmentTitle = (string)$rowA['assignment_title'];
        $courseTitle = (string)$rowA['course_title'];
    } else {
        $assignment_id = 0; // ignore invalid filter
    }
}

/**
 * Fetch submissions for this professor (optionally filtered by assignment)
 */
$sql = "
SELECT
  s.id AS submission_id,
  s.submitted_at,
  s.grade,
  s.feedback,
  s.student_comment,

  u.username AS student_username,

  a.id AS assignment_id,
  a.title AS assignment_title,

  c.title AS course_title
FROM submissions s
JOIN users u ON u.id = s.student_id
JOIN assignments a ON a.id = s.assignment_id
JOIN courses c ON c.id = a.course_id
WHERE c.professor_id = ?
" . ($assignment_id > 0 ? " AND a.id = ? " : "") . "
ORDER BY s.submitted_at DESC
";

$stmt = mysqli_prepare($conn, $sql);
if ($assignment_id > 0) {
    mysqli_stmt_bind_param($stmt, "ii", $professor_id, $assignment_id);
} else {
    mysqli_stmt_bind_param($stmt, "i", $professor_id);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

/** Helper for short feedback */
function short_text(?string $text, int $max = 60): string
{
    $text = trim((string)$text);
    if ($text === '') return '—';
    if (mb_strlen($text) <= $max) return $text;
    return mb_substr($text, 0, $max) . '…';
}
?>

<div class="page-head">
    <div>
        <h1>Submissions</h1>
        <?php if ($assignment_id > 0): ?>
            <p class="muted">
                Filter: <strong><?= htmlspecialchars($courseTitle) ?></strong> /
                <strong><?= htmlspecialchars($assignmentTitle) ?></strong>
            </p>
        <?php else: ?>
            <p class="muted">Όλες οι υποβολές για τις εργασίες σου.</p>
        <?php endif; ?>
    </div>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/professor/assignments_manage.php">Back</a>
        <?php if ($assignment_id > 0): ?>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/professor/submissions.php">Clear filter</a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <?php if (mysqli_num_rows($res) === 0): ?>
        <p class="muted">Δεν υπάρχουν υποβολές ακόμη.</p>
    <?php else: ?>
        <table class="table datatable">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Course / Assignment</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <th>Feedback</th>
                    <th class="td-actions">Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($row = mysqli_fetch_assoc($res)): ?>
                    <?php
                    $isGraded = ($row['grade'] !== null);
                    $feedbackFull = (string)($row['feedback'] ?? '');
                    $feedbackShort = short_text($feedbackFull, 70);
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($row['student_username']) ?></strong>
                            <?php if (!empty($row['student_comment'])): ?>
                                <div class="muted">Comment: <?= htmlspecialchars($row['student_comment']) ?></div>
                            <?php endif; ?>
                        </td>

                        <td class="muted">
                            <?= htmlspecialchars($row['course_title']) ?><br>
                            <strong><?= htmlspecialchars($row['assignment_title']) ?></strong>
                        </td>

                        <td class="muted"><?= htmlspecialchars($row['submitted_at']) ?></td>

                        <td>
                            <?php if ($isGraded): ?>
                                <span class="badge ok">Graded: <?= htmlspecialchars($row['grade']) ?></span>
                            <?php else: ?>
                                <span class="badge primary">Pending</span>
                            <?php endif; ?>
                        </td>

                        <td class="muted" title="<?= htmlspecialchars($feedbackFull ?: '') ?>">
                            <?= htmlspecialchars($feedbackShort) ?>
                        </td>

                        <td class="td-actions">
                            <a class="btn btn-ghost" href="<?= BASE_URL ?>/download.php?id=<?= (int)$row['submission_id'] ?>">
                                Download
                            </a>

                            <a class="btn btn-primary"
                                href="<?= BASE_URL ?>/professor/grade.php?submission_id=<?= (int)$row['submission_id'] ?>">
                                Grade
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>