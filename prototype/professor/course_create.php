<?php

/**
 * File: professor/course_create.php
 * Purpose:
 *   - Create a new course for the logged-in professor.
 * Access:
 *   - Professor (role_id=2)
 * Inputs:
 *   - POST: title, description
 */
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/rbac.php';
require_role(2);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pageTitle = "Create Course";
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $professor_id = (int)$_SESSION['user_id'];

    if ($title === '') $errors[] = "Το title είναι υποχρεωτικό.";

    if (!$errors) {
        $sql = "INSERT INTO courses (title, description, professor_id) VALUES (?,?,?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssi", $title, $description, $professor_id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: " . BASE_URL . "/professor/courses_manage.php");
            exit;
        } else {
            $errors[] = "Σφάλμα κατά τη δημιουργία μαθήματος.";
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h1>Create Course</h1>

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
        <div class="field">
            <label>Course Title</label>
            <input name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
        </div>

        <div class="field">
            <label>Description</label>
            <input name="description" value="<?= htmlspecialchars($_POST['description'] ?? '') ?>">
            <div class="help">Προαιρετικό</div>
        </div>

        <button class="btn btn-primary" type="submit">Create</button>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/professor/courses_manage.php">Back</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>