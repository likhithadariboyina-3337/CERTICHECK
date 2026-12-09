<?php
/**
 * CertiCheck – Admin Settings Page
 */
require_once __DIR__ . '/includes/layout.php';

$admin = require_admin('login.php');
$pdo = get_db();

$flash = get_flash();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';

        if ($fullName === '') {
            $errors[] = 'Full name is required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email address is required.';
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $admin['id']]);
        $row = $stmt->fetch();

        $updatePassword = false;
        if ($newPassword !== '') {
            if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
                $errors[] = 'Current password is incorrect.';
            } elseif (strlen($newPassword) < 6) {
                $errors[] = 'New password must be at least 6 characters.';
            } else {
                $updatePassword = true;
            }
        }

        if (empty($errors)) {
            if ($updatePassword) {
                $upd = $pdo->prepare('UPDATE admins SET full_name = ?, email = ?, password_hash = ? WHERE id = ?');
                $upd->execute([$fullName, $email, password_hash($newPassword, PASSWORD_DEFAULT), (int) $admin['id']]);
            } else {
                $upd = $pdo->prepare('UPDATE admins SET full_name = ?, email = ? WHERE id = ?');
                $upd->execute([$fullName, $email, (int) $admin['id']]);
            }

            $_SESSION['admin']['full_name'] = $fullName;
            $_SESSION['admin']['email'] = $email;
            set_flash('success', 'Administrator settings updated successfully.');
            header('Location: settings.php');
            exit;
        }
    }
}

render_admin_header('Settings', 'settings', $admin);
?>

<?php if ($flash): ?>
  <div class="alert alert-success"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <?php foreach ($errors as $err): ?>
      <div><?= e($err) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="admin-card" style="max-width: 680px;">
  <div class="admin-card-header">
    <h2>Administrator Account Settings</h2>
  </div>

  <form method="POST" action="settings.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

    <div class="form-group">
      <label class="form-label">Username</label>
      <input type="text" class="form-control" value="<?= e($admin['username']) ?>" disabled />
    </div>

    <div class="form-group">
      <label for="full_name" class="form-label">Full Name</label>
      <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($admin['full_name']) ?>" required />
    </div>

    <div class="form-group">
      <label for="email" class="form-label">Email Address</label>
      <input type="email" id="email" name="email" class="form-control" value="<?= e($admin['email']) ?>" required />
    </div>

    <hr style="border: none; border-top: 1px solid var(--border); margin: 24px 0;" />

    <div class="form-group">
      <label for="current_password" class="form-label">Current Password (only required to change password)</label>
      <input type="password" id="current_password" name="current_password" class="form-control" />
    </div>

    <div class="form-group">
      <label for="new_password" class="form-label">New Password (leave blank to keep current)</label>
      <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Minimum 6 characters" />
    </div>

    <button type="submit" class="btn btn-teal">Save Changes</button>
  </form>
</div>

<?php render_admin_footer(); ?>
