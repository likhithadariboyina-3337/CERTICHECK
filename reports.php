<?php
/**
 * CertiCheck – Admin Reports & CSV Export
 */
require_once __DIR__ . '/includes/layout.php';

$admin = require_admin('login.php');
$pdo = get_db();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="certicheck_certificates_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Certificate ID', 'Holder Name', 'Holder Email', 'Course Title', 'Issuer Name', 'Issue Date', 'Status', 'Created At']);

    $rows = $pdo->query('SELECT certificate_id, holder_name, holder_email, course_title, issuer_name, issue_date, status, created_at FROM certificates ORDER BY created_at DESC');
    while ($row = $rows->fetch()) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

$certSummary = $pdo->query(
    "SELECT status, COUNT(*) AS total FROM certificates GROUP BY status"
)->fetchAll();

$verSummary = $pdo->query(
    "SELECT result_status, verification_method, COUNT(*) AS total FROM verification_records GROUP BY result_status, verification_method ORDER BY total DESC"
)->fetchAll();

$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalVerifications = (int) $pdo->query('SELECT COUNT(*) FROM verification_records')->fetchColumn();

render_admin_header('Reports', 'reports', $admin);
?>

<div class="admin-card">
  <div class="admin-card-header">
    <h2>Verification &amp; Registry Reports</h2>
    <div class="action-group">
      <a href="reports.php?export=csv" class="btn btn-teal">Download Certificates CSV</a>
      <button type="button" class="btn btn-outline" onclick="window.print()">Print Report</button>
    </div>
  </div>

  <div class="kpi-grid" style="margin-bottom: 0;">
    <div class="kpi-card">
      <div>
        <div class="kpi-label">Registered Users</div>
        <div class="kpi-value"><?= $totalUsers ?></div>
      </div>
    </div>
    <div class="kpi-card">
      <div>
        <div class="kpi-label">Total Verification Checks</div>
        <div class="kpi-value" style="color: var(--teal-dark);"><?= $totalVerifications ?></div>
      </div>
    </div>
    <?php
    $statusMap = ['approved' => 0, 'pending' => 0, 'rejected' => 0];
    foreach ($certSummary as $cs) {
        $statusMap[$cs['status']] = (int) $cs['total'];
    }
    ?>
    <div class="kpi-card">
      <div>
        <div class="kpi-label">Approval Rate</div>
        <?php $sumCerts = array_sum($statusMap); ?>
        <div class="kpi-value" style="color: var(--green);">
          <?= $sumCerts > 0 ? round(($statusMap['approved'] / $sumCerts) * 100) : 0 ?>%
        </div>
      </div>
    </div>
    <div class="kpi-card">
      <div>
        <div class="kpi-label">Pending Queue</div>
        <div class="kpi-value" style="color: #D97706;"><?= $statusMap['pending'] ?></div>
      </div>
    </div>
  </div>
</div>

<div class="admin-card">
  <div class="admin-card-header">
    <h2>Verification Checks Breakdown</h2>
  </div>

  <?php if (empty($verSummary)): ?>
    <p style="color: var(--text-muted);">No verification checks have been logged yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Result Status</th>
            <th>Verification Method</th>
            <th>Total Lookups</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($verSummary as $vs): ?>
            <tr>
              <td><span class="badge badge-<?= e($vs['result_status']) ?>"><?= e($vs['result_status']) ?></span></td>
              <td><?= strtoupper(e($vs['verification_method'])) ?></td>
              <td><strong><?= (int) $vs['total'] ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php render_admin_footer(); ?>
