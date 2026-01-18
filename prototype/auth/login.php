<?php
/**
 * login.php
 * ----------
 * Login page:
 * - Validates email/password
 * - If email does NOT exist -> shows "no account" message
 * - If email exists but password wrong -> shows "wrong password"
 * - On success -> sets session variables and redirects to dashboard
 */
$pageTitle = "Login";
$pageClass = "auth-page";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Μη έγκυρο email.";
    if ($password === '') $errors[] = "Ο κωδικός είναι υποχρεωτικός.";

    // Prepared statement to prevent SQL injection
    if (!$errors) {
        $sql = "SELECT id, username, password_hash, role_id FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);

        // If no user row -> email not registered
        if (!$row) {
            $errors[] = "Δεν υπάρχει λογαριασμός με αυτό το email. Κάνε πρώτα εγγραφή (Register).";
        }
        // Email exists but password is wrong
        elseif (!password_verify($password, $row['password_hash'])) {
            $errors[] = "Λάθος κωδικός πρόσβασης.";
        }
        // Successful login
        else {
            // Assignment requirement: store these in session
            $_SESSION['user_id']  = (int)$row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role_id']  = (int)$row['role_id'];

            // Security: prevent session fixation
            session_regenerate_id(true);

            header("Location: " . BASE_URL . "/dashboard.php");
            exit;
        }
    }
}
?>

<div class="card">
  <h1>Login</h1>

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
      <label>Email</label>
      <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    </div>

    <div class="field">
      <label>Password</label>
      <input type="password" name="password" required>
    </div>

    <button class="btn" type="submit">Log in</button>
  </form>

  <p>Δεν έχεις λογαριασμό; <a href="<?= BASE_URL ?>/auth/register.php">Register</a></p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
