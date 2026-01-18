<?php

/**
 * File: dashboard.php
 * Purpose:
 *   - Role-based hub page (Student/Professor) with quick navigation cards.
 * Access:
 *   - Requires login
 * Notes:
 *   - Shows different UI/actions depending on role_id.
 */

require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/config/app.php';

$pageTitle = "Dashboard";
require_once __DIR__ . '/includes/header.php';

$role_id = (int)$_SESSION['role_id'];
$roleText = ($role_id === 1) ? "Student" : "Professor";
?>

<div class="page-head">
  <div>
    <h1>Dashboard</h1>
    <p>Καλώς ήρθες, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>. Ρόλος: <strong><?= $roleText ?></strong></p>
  </div>
  <span class="badge primary">role_id: <?= $role_id ?></span>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
  <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
  <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<?php if ($role_id === 1): ?>
  <!-- STUDENT MENU -->
  <div class="card-grid">
    <div class="card mini-card">
      <div class="title">My Courses</div>
      <p class="desc">Δες όλα τα courses και κάνε enroll/unenroll.</p>
      <div class="actions">
        <a class="btn btn-primary" href="<?= BASE_URL ?>/student/courses.php">Open</a>
      </div>
    </div>

    <div class="card mini-card">
      <div class="title">Assignments</div>
      <p class="desc">Εργασίες από τα enrolled courses και υποβολές.</p>
      <div class="actions">
        <a class="btn btn-primary" href="<?= BASE_URL ?>/student/assignments.php">Open</a>
      </div>
    </div>

    <div class="card mini-card">
      <div class="title">Grades</div>
      <p class="desc">Δες βαθμούς και feedback από τον καθηγητή.</p>
      <div class="actions">
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/student/grades.php">Open</a>
      </div>
    </div>
  </div>

<?php else: ?>
  <!-- PROFESSOR MENU -->
  <div class="card-grid">
    <div class="card mini-card">
      <div class="title">Manage Courses</div>
      <p class="desc">Δημιουργία και διαχείριση μαθημάτων.</p>
      <div class="actions">
        <a class="btn btn-primary" href="<?= BASE_URL ?>/professor/courses_manage.php">Open</a>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/professor/course_create.php">New</a>
      </div>
    </div>

    <div class="card mini-card">
      <div class="title">Manage Assignments</div>
      <p class="desc">Δημιουργία εργασιών ανά μάθημα.</p>
      <div class="actions">
        <a class="btn btn-primary" href="<?= BASE_URL ?>/professor/assignments_manage.php">Open</a>
      </div>
    </div>

    <div class="card mini-card">
      <div class="title">Submissions</div>
      <p class="desc">Δες υποβολές φοιτητών και βάλε grade/feedback.</p>
      <div class="actions">
        <a class="btn btn-primary" href="<?= BASE_URL ?>/professor/submissions.php">Open</a>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>