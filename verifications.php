<?php
/**
 * CertiCheck – Admin Verify Records (Audit Log)
 */
require_once __DIR__ . '/includes/layout.php';

$admin = require_admin('login.php');
$pdo = get_db();

$resultFilter = $_GET['result'] ?? '';
$methodFilter = $_GET['method'] ?? '';

$sql = 'SELECT v.id, v.certificate_code, v.result_status, v.verification_method, v.ip_address, v.verified_at, c.holder_name, c.course_title
        FROM verification_records v
        LEFT JOIN certificates c ON v.certificate_ref_id = c.id
        WHERE 1=1';
$params = [];

if (in_array($resultFilter, ['valid', 'pending', 'rejected', 'invalid'], true)) {
    $sql .= ' AND v.result_status = ?';
    $params[] = $resultFilter;
}
if (in_array($methodFilter, ['id', 'qr'], true)) {
    $sql .= ' AND v.verification_method = ?';
    $params[] = $methodFilter;
}

$sql .= ' ORDER BY v.verified_at DESC LIMIT 100';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

render_admin_header('Verify Records', 'verifications', $admin);
?>

<div class="admin-card">
  <div class="admin-card-header">
    <h2>Verification Audit Trail (<?= count($records) ?>)</h2>
    <form method="GET" action="verifications.php" class="filter-bar">
      <select name="result" class="form-control" style="min-width: 150px;">
        <option value="">All Outcomes</option>
        <option value="valid" <?= $resultFilter === 'valid' ? 'selected' : '' ?>>Valid</option>
        <option value="pending" <?= $resultFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
        <option value="rejected" <?= $resultFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        <option value="invalid" <?= $resultFilter === 'invalid' ? 'selected' : '' ?>>Invalid</option>
      </select>
      <select name="method" class="form-control" style="min-width: 130px;">
        <option value="">All Methods</option>
        <option value="id" <?= $methodFilter === 'id' ? 'selected' : '' ?>>ID Lookup</option>
        <option value="qr" <?= $methodFilter === 'qr' ? 'selected' : '' ?>>QR Scan</option>
      </select>
      <button type="submit" class="btn btn-navy">Filter</button>
    </form>
  </div>

  <?php if (empty($records)): ?>
    <p style="color: var(--text-muted);">No verification records match the current filter.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Certificate ID Queried</th>
            <th>Holder</th>
            <th>Course</th>
            <th>Method</th>
            <th>Outcome</th>
            <th>IP Address</th>
            <th>Verified At</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($records as $r): ?>
            <tr>
              <td><?= (int) $r['id'] ?></td>
              <td><strong><?= e($r['certificate_code']) ?></strong></td>
              <td><?= e($r['holder_name'] ?: '—') ?></td>
              <td><?= e($r['course_title'] ?: '—') ?></td>
              <td><?= strtoupper(e($r['verification_method'])) ?></td>
              <td><span class="badge badge-<?= e($r['result_status']) ?>"><?= e($r['result_status']) ?></span></td>
              <td><?= e($r['ip_address'] ?: '—') ?></td>
              <td><?= e(date('M j, Y H:i:s', strtotime($r['verified_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php render_admin_footer(); ?>
