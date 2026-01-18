<?php

/**
 * File: professor/courses_manage.php
 * Purpose:
 *   - View/manage professor courses (list).
 * Access:
 *   - Professor (role_id=2)
 */
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/rbac.php';
require_role(2);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = "Manage Courses";
require_once __DIR__ . '/../includes/header.php';

$professor_id = (int)$_SESSION['user_id'];

// Fetch professor courses
$sql = "SELECT id, title, created_at FROM courses WHERE professor_id = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $professor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<div class="card">
    <h1>Manage Courses</h1>
    <p class="muted">Εδώ βλέπεις/διαχειρίζεσαι τα μαθήματά σου.</p>

    <p>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/professor/course_create.php">+ New Course</a>
    </p>

    <div class="card" style="margin-top:14px;">
        <h2>My Courses</h2>

        <?php if (mysqli_num_rows($result) === 0): ?>
            <p class="muted">Δεν έχεις δημιουργήσει ακόμα μάθημα.</p>
        <?php else: ?>
            <table class="table datatable">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['title']) ?></strong></td>
                            <td class="muted"><?= htmlspecialchars($row['created_at']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>