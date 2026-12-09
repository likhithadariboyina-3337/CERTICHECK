<?php
/**
 * CertiCheck – Admin Manage Users Page
 */
require_once __DIR__ . '/includes/layout.php';

$admin = require_admin('login.php');
$pdo = get_db();
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $userId = (int) ($_POST['user_id'] ?? 0);
    $newStatus = ($_POST['new_status'] ?? '') === 'disabled' ? 'disabled' : 'active';
    if ($userId > 0) {
        $stmt = $pdo->prepare('UPDATE users SET status = ? WHERE id = ?');
        $stmt->execute([$newStatus, $userId]);
        set_flash('success', 'User account status updated to "' . ucfirst($newStatus) . '".');
        header('Location: users.php');
        exit;
    }
}

$users = $pdo->query(
    'SELECT u.id, u.full_name, u.email, u.organization, u.status, u.created_at,
            COUNT(c.id) AS cert_count
     FROM users u
     LEFT JOIN certificates c ON c.user_id = u.id OR c.holder_email = u.email
     GROUP BY u.id
     ORDER BY u.created_at DESC'
)->fetchAll();

render_admin_header('Manage Users', 'users', $admin);
?>

<?php if ($flash): ?>
  <div class="alert alert-success"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="admin-card">
  <div class="admin-card-header">
    <h2>Registered Users (<?= count($users) ?>)</h2>
  </div>

  <?php if (empty($users)): ?>
    <p style="color: var(--text-muted);">No users have registered yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Full Name</th>
            <th>Email</th>
            <th>Organization</th>
            <th>Certificates</th>
            <th>Status</th>
            <th>Joined</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><strong><?= e($u['full_name']) ?></strong></td>
              <td><?= e($u['email']) ?></td>
              <td><?= e($u['organization'] ?: '—') ?></td>
              <td><?= (int) $u['cert_count'] ?></td>
              <td><span class="badge badge-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
              <td><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
              <td>
                <form method="POST" action="users.php" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                  <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>" />
                  <?php if ($u['status'] === 'active'): ?>
                    <input type="hidden" name="new_status" value="disabled" />
                    <button type="submit" class="btn btn-reject btn-xs">Disable</button>
                  <?php else: ?>
                    <input type="hidden" name="new_status" value="active" />
                    <button type="submit" class="btn btn-approve btn-xs">Activate</button>
                  <?php endif; ?>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php render_admin_footer(); ?>
