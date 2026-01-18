<?php
/**
 * register.php
 * ----------
 * Registration page:
 * - Validates user fields
 * - Checks role code (STUD2025 / PROF2025)
 * - Inserts user with hashed password
 * - AUTO-LOGIN after successful registration (no need to go to login page)
 *
 * IMPORTANT:
 * - We process POST before outputting HTML, so header("Location: ...") works.
 */
$pageClass = "auth-page";
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$pageTitle = "Register";
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? '';
    $code     = trim($_POST['reg_code'] ?? '');

    // Validation
    if ($username === '') $errors[] = "Το username είναι υποχρεωτικό.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Μη έγκυρο email.";
    if (strlen($password) < 6) $errors[] = "Ο κωδικός πρέπει να είναι τουλάχιστον 6 χαρακτήρες.";
    if (!in_array($role, ['student','professor'], true)) $errors[] = "Επίλεξε έγκυρο ρόλο.";

    // Role code -> role_id
    $role_id = null;
    if ($role === 'student') {
        if ($code !== STUDENT_CODE) $errors[] = "Λάθος κωδικός εγγραφής για φοιτητή.";
        else $role_id = 1;
    } elseif ($role === 'professor') {
        if ($code !== PROF_CODE) $errors[] = "Λάθος κωδικός εγγραφής για καθηγητή.";
        else $role_id = 2;
    }

    if (!$errors) {
        // Check if email exists
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if (mysqli_fetch_assoc($res)) {
            $errors[] = "Υπάρχει ήδη χρήστης με αυτό το email.";
        } else {
            // Hash password
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert user
            $sql = "INSERT INTO users (username, email, password_hash, role_id) VALUES (?,?,?,?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssi", $username, $email, $hash, $role_id);

            if (mysqli_stmt_execute($stmt)) {
                // AUTO LOGIN
                $newUserId = mysqli_insert_id($conn);

                $_SESSION['user_id']  = (int)$newUserId;
                $_SESSION['username'] = $username;
                $_SESSION['role_id']  = (int)$role_id;

                session_regenerate_id(true);

                $_SESSION['flash_success'] = "Έγινε εγγραφή και σύνδεση επιτυχώς!";

                header("Location: " . BASE_URL . "/dashboard.php");
                exit;
            } else {
                $errors[] = "Σφάλμα κατά την εγγραφή. Δοκίμασε ξανά.";
            }
        }
    }
}

// Now output HTML
require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
  <h1>Register</h1>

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
      <label>Username</label>
      <input name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
    </div>

    <div class="field">
      <label>Email</label>
      <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    </div>

    <div class="field">
      <label>Password</label>
      <input type="password" name="password" required>
      <div class="help">Τουλάχιστον 6 χαρακτήρες.</div>
    </div>

    <div class="field">
      <label>Ρόλος</label>
      <select name="role" required>
        <option value="">-- Επιλογή --</option>
        <option value="student" <?= (($_POST['role'] ?? '') === 'student') ? 'selected' : '' ?>>Φοιτητής</option>
        <option value="professor" <?= (($_POST['role'] ?? '') === 'professor') ? 'selected' : '' ?>>Καθηγητής</option>
      </select>
    </div>

    <div class="field">
      <label>Ειδικός κωδικός εγγραφής</label>
      <input name="reg_code" placeholder="STUD2025 ή PROF2025" value="<?= htmlspecialchars($_POST['reg_code'] ?? '') ?>" required>
    </div>

    <button class="btn btn-primary" type="submit">Create account</button>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/auth/login.php">I already have an account</a>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>