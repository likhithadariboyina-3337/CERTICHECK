<?php
/**
 * CertiCheck – User Login Page (Stage 2)
 */
require_once __DIR__ . '/php/layout_public.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Please enter a valid email address and password.';
        } else {
            $pdo = get_db();
            $stmt = $pdo->prepare('SELECT id, full_name, email, organization, password_hash, status FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Invalid email address or password.';
            } elseif ($user['status'] !== 'active') {
                $error = 'Your account has been disabled. Please contact an administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'organization' => $user['organization'],
                ];

                set_flash('success', 'Signed in successfully.');
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}

render_public_head('Login – CertiCheck');
render_public_navbar();
?>

<main class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-brand">
      <img src="images/certicheck-logo.png" alt="CertiCheck Logo" />
      <h1>Welcome Back</h1>
      <p>Sign in to access your CertiCheck user dashboard and certificates.</p>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="alert">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

      <div class="form-group">
        <label for="email" class="form-label">Email Address</label>
        <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="name@example.com" required />
      </div>

      <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required />
      </div>

      <button type="submit" class="btn btn-primary btn-full">Login</button>
    </form>

    <div class="auth-footer">
      <span>Don't have an account? <a href="register.php">Get Started</a></span>
      <span>Administrator access? <a href="admin/login.php">Admin Portal Login</a></span>
    </div>
  </div>
</main>

<?php render_public_footer(); ?>
