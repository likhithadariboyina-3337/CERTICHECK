<?php
/**
 * CertiCheck – User Registration Page (Stage 2)
 */
require_once __DIR__ . '/php/layout_public.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$fullName = '';
$email = '';
$organization = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $organization = trim($_POST['organization'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors[] = 'Please enter your full name (at least 2 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $pdo = get_db();
            $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $checkStmt->execute([$email]);

            if ($checkStmt->fetch()) {
                $errors[] = 'An account with this email address already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insertStmt = $pdo->prepare(
                    'INSERT INTO users (full_name, email, organization, password_hash, status) VALUES (?, ?, ?, ?, ?)'
                );
                $insertStmt->execute([$fullName, $email, $organization !== '' ? $organization : null, $hash, 'active']);
                $userId = (int) $pdo->lastInsertId();

                // Link any pre-existing certificates issued to this holder email
                $linkStmt = $pdo->prepare('UPDATE certificates SET user_id = ? WHERE holder_email = ? AND user_id IS NULL');
                $linkStmt->execute([$userId, $email]);

                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => $userId,
                    'full_name' => $fullName,
                    'email' => $email,
                    'organization' => $organization,
                ];

                set_flash('success', 'Welcome to CertiCheck! Your account has been created.');
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}

render_public_head('Register – CertiCheck');
render_public_navbar();
?>

<main class="auth-wrapper">
  <div class="auth-card auth-card-wide">
    <div class="auth-brand">
      <img src="images/certicheck-logo.png" alt="CertiCheck Logo" />
      <h1>Create Your Account</h1>
      <p>Register to view your certificates, verification statuses, and QR codes.</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" role="alert">
        <div>
          <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <form method="POST" action="register.php" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

      <div class="form-group">
        <label for="full_name" class="form-label">Full Name</label>
        <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($fullName) ?>" placeholder="e.g., Alex Morgan" required />
      </div>

      <div class="form-group">
        <label for="email" class="form-label">Email Address</label>
        <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="name@example.com" required />
      </div>

      <div class="form-group">
        <label for="organization" class="form-label">Institution / Organization (Optional)</label>
        <input type="text" id="organization" name="organization" class="form-control" value="<?= e($organization) ?>" placeholder="University or Company Name" />
      </div>

      <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="Minimum 6 characters" required />
      </div>

      <div class="form-group">
        <label for="confirm_password" class="form-label">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-enter your password" required />
      </div>

      <button type="submit" class="btn btn-primary btn-full">Create Account</button>
    </form>

    <div class="auth-footer">
      <span>Already have an account? <a href="login.php">Sign In</a></span>
      <span>Are you an administrator? <a href="admin/login.php">Admin Login</a></span>
    </div>
  </div>
</main>

<?php render_public_footer(); ?>
