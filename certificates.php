<?php
/**
 * CertiCheck – Admin Manage Certificates Page
 */
require_once __DIR__ . '/includes/layout.php';

$admin = require_admin('login.php');
$pdo = get_db();

$flash = get_flash();
$error = '';

// Handle status changes or deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0 && in_array($action, ['approve', 'reject', 'pending'], true)) {
            $statusMap = ['approve' => 'approved', 'reject' => 'rejected', 'pending' => 'pending'];
            $newStatus = $statusMap[$action];
            $stmt = $pdo->prepare('UPDATE certificates SET status = ? WHERE id = ?');
            $stmt->execute([$newStatus, $id]);
            set_flash('success', 'Certificate status updated to "' . ucfirst($newStatus) . '".');
            header('Location: certificates.php');
            exit;
        } elseif ($id > 0 && $action === 'delete') {
            $fStmt = $pdo->prepare('SELECT file_path FROM certificates WHERE id = ? LIMIT 1');
            $fStmt->execute([$id]);
            $row = $fStmt->fetch();
            if ($row && !empty($row['file_path'])) {
                $path = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($row['file_path']);
                if (is_file($path)) {
                    @unlink($path);
                }
            }
            $delStmt = $pdo->prepare('DELETE FROM certificates WHERE id = ?');
            $delStmt->execute([$id]);
            set_flash('success', 'Certificate record deleted.');
            header('Location: certificates.php');
            exit;
        }
    }
}

$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$sql = 'SELECT id, certificate_id, holder_name, holder_email, course_title, issuer_name, issue_date, file_path, status, created_at FROM certificates WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (certificate_id LIKE ? OR holder_name LIKE ? OR course_title LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (in_array($statusFilter, ['approved', 'pending', 'rejected'], true)) {
    $sql .= ' AND status = ?';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$certificates = $stmt->fetchAll();

render_admin_header('Manage Certificates', 'certificates', $admin, true);
?>

<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="admin-card">
  <div class="admin-card-header">
    <h2>Certificate Records (<?= count($certificates) ?>)</h2>
    <div class="action-group">
      <form method="GET" action="certificates.php" class="filter-bar">
        <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search ID, holder, or course..." />
        <select name="status" class="form-control" style="min-width: 150px;">
          <option value="">All Statuses</option>
          <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
          <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
          <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
        <button type="submit" class="btn btn-navy">Filter</button>
      </form>
      <a href="upload.php" class="btn btn-teal">+ Upload Certificate</a>
    </div>
  </div>

  <?php if (empty($certificates)): ?>
    <p style="color: var(--text-muted);">No matching certificates found.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Certificate ID</th>
            <th>Holder</th>
            <th>Course Title</th>
            <th>Issue Date</th>
            <th>QR</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($certificates as $cert): ?>
            <?php $qrUrl = app_base_url() . '/verify.php?cert_id=' . rawurlencode($cert['certificate_id']) . '&src=qr'; ?>
            <tr>
              <td>
                <strong><?= e($cert['certificate_id']) ?></strong>
                <?php if (!empty($cert['file_path'])): ?>
                  <div><a href="../php/view_file.php?cert_id=<?= urlencode($cert['certificate_id']) ?>" target="_blank" style="font-size: 0.78rem; color: var(--teal-dark); font-weight: 600;">View File</a></div>
                <?php endif; ?>
              </td>
              <td>
                <?= e($cert['holder_name']) ?>
                <?php if (!empty($cert['holder_email'])): ?>
                  <div style="font-size: 0.78rem; color: var(--text-muted);"><?= e($cert['holder_email']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= e($cert['course_title']) ?></td>
              <td><?= e(date('M j, Y', strtotime($cert['issue_date']))) ?></td>
              <td>
                <div data-qr-url="<?= e($qrUrl) ?>" data-qr-size="48" title="Verification QR for <?= e($cert['certificate_id']) ?>"></div>
              </td>
              <td><span class="badge badge-<?= e($cert['status']) ?>"><?= e($cert['status']) ?></span></td>
              <td>
                <div class="action-group">
                  <?php if ($cert['status'] !== 'approved'): ?>
                    <form method="POST" action="certificates.php" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                      <input type="hidden" name="id" value="<?= (int) $cert['id'] ?>" />
                      <input type="hidden" name="action" value="approve" />
                      <button type="submit" class="btn btn-approve btn-xs">Approve</button>
                    </form>
                  <?php endif; ?>
                  <?php if ($cert['status'] !== 'rejected'): ?>
                    <form method="POST" action="certificates.php" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                      <input type="hidden" name="id" value="<?= (int) $cert['id'] ?>" />
                      <input type="hidden" name="action" value="reject" />
                      <button type="submit" class="btn btn-reject btn-xs">Reject</button>
                    </form>
                  <?php endif; ?>
                  <a href="../certificate.php?cert_id=<?= urlencode($cert['certificate_id']) ?>" target="_blank" class="btn btn-outline btn-xs">Details</a>
                  <form method="POST" action="certificates.php" style="display:inline;" onsubmit="return confirm('Delete this certificate record permanently?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                    <input type="hidden" name="id" value="<?= (int) $cert['id'] ?>" />
                    <input type="hidden" name="action" value="delete" />
                    <button type="submit" class="btn btn-outline btn-xs">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php render_admin_footer(); ?>
