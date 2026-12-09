<?php
/**
 * CertiCheck – Certificate Details Page
 */
require_once __DIR__ . '/php/layout_public.php';

$certId = trim($_GET['cert_id'] ?? '');
$record = null;

if ($certId !== '') {
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT id, certificate_id, user_id, holder_name, holder_email, course_title, issuer_name, issue_date, file_path, file_original_name, status, remarks, created_at
         FROM certificates
         WHERE certificate_id = ?
         LIMIT 1'
    );
    $stmt->execute([$certId]);
    $record = $stmt->fetch();
}

$admin = current_admin();
$user = current_user();
$canAccessFile = false;
if ($record && !empty($record['file_path'])) {
    if ($admin) {
        $canAccessFile = true;
    } elseif ($user) {
        $ownsId = !empty($record['user_id']) && (int) $record['user_id'] === (int) $user['id'];
        $ownsEmail = !empty($record['holder_email']) && strcasecmp($record['holder_email'], $user['email']) === 0;
        $canAccessFile = $ownsId || $ownsEmail;
    }
}

$verifyUrl = $record
    ? app_base_url() . '/verify.php?cert_id=' . rawurlencode($record['certificate_id']) . '&src=qr'
    : '';

render_public_head('Certificate Details – CertiCheck', true);
render_public_navbar('verify');
?>

<main class="page-shell">
  <div class="container">
    <?php if (!$record): ?>
      <div class="verify-card" style="text-align: center;">
        <span class="status-badge status-invalid" style="margin-bottom: 14px;">INVALID CERTIFICATE</span>
        <h1 style="font-size: 1.75rem; margin-bottom: 10px;">Certificate Record Not Found</h1>
        <p style="color: var(--text-body); margin-bottom: 24px;">
          We could not find a certificate record matching the requested ID.
        </p>
        <a href="verify.php" class="btn btn-primary">Go to Verification Page</a>
      </div>
    <?php else: ?>
      <?php
      $statusLabels = [
          'approved' => ['label' => 'VALID CERTIFICATE', 'class' => 'approved'],
          'pending' => ['label' => 'PENDING VERIFICATION', 'class' => 'pending'],
          'rejected' => ['label' => 'REJECTED CERTIFICATE', 'class' => 'rejected'],
      ];
      $st = $statusLabels[$record['status']] ?? ['label' => strtoupper($record['status']), 'class' => 'invalid'];
      ?>

      <div class="certificate-detail-card">
        <div class="cert-header" style="margin-bottom: 28px;">
          <div class="cert-issuer-brand">
            <img src="images/certicheck-seal.png" alt="CertiCheck Seal" class="cert-issuer-logo" />
            <div>
              <div class="cert-issuer-label">Official Digital Record</div>
              <div class="cert-issuer-name"><?= e($record['issuer_name']) ?></div>
            </div>
          </div>
          <span class="status-badge status-<?= e($st['class']) ?>"><?= e($st['label']) ?></span>
        </div>

        <div class="cert-body" style="margin-bottom: 28px;">
          <div class="cert-doc-type">Certificate Title</div>
          <h1 style="font-size: clamp(1.5rem, 3vw, 2rem); font-weight: 800; margin-bottom: 22px;">
            <?= e($record['course_title']) ?>
          </h1>

          <div class="cert-holder-block" style="margin-bottom: 24px;">
            <div class="cert-meta-caption">Issued To</div>
            <div class="cert-holder-name" style="font-size: 1.25rem;"><?= e($record['holder_name']) ?></div>
          </div>

          <div class="detail-grid">
            <div>
              <div class="detail-item-label">Certificate ID</div>
              <div class="detail-item-value"><?= e($record['certificate_id']) ?></div>
            </div>
            <div>
              <div class="detail-item-label">Issue Date</div>
              <div class="detail-item-value"><?= e(date('F j, Y', strtotime($record['issue_date']))) ?></div>
            </div>
            <div>
              <div class="detail-item-label">Registry Status</div>
              <div class="detail-item-value"><?= e(ucfirst($record['status'])) ?></div>
            </div>
            <div>
              <div class="detail-item-label">Registered On</div>
              <div class="detail-item-value"><?= e(date('F j, Y', strtotime($record['created_at']))) ?></div>
            </div>
          </div>

          <?php if (!empty($record['remarks'])): ?>
            <div style="margin-top: 20px; padding: 14px 16px; background: var(--bg-light); border-radius: 8px; font-size: 0.92rem; color: var(--text-body);">
              <strong style="color: var(--navy);">Verification Notes:</strong> <?= e($record['remarks']) ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="cert-footer" style="padding-top: 22px;">
          <div>
            <img src="images/certicheck-logo.png" alt="CertiCheck Logo" style="height: 52px; width: auto; margin-bottom: 6px;" />
            <div style="font-size: 0.8rem; color: var(--text-muted);">Digital Trust. Verified Confidence.</div>
          </div>

          <div class="cert-qr-box" style="padding: 12px 14px;">
            <div data-qr-url="<?= e($verifyUrl) ?>" data-qr-size="96"></div>
            <div class="cert-qr-text">
              <strong>QR Verification URL</strong>
              Scan to validate authenticity online
            </div>
          </div>
        </div>

        <div class="result-actions no-print">
          <a href="verify.php?cert_id=<?= urlencode($record['certificate_id']) ?>" class="btn btn-primary">Verify Status</a>
          <button type="button" class="btn btn-outline-dark" onclick="window.print()">Print Record</button>
          <?php if ($canAccessFile): ?>
            <a href="php/view_file.php?cert_id=<?= urlencode($record['certificate_id']) ?>" target="_blank" class="btn btn-navy">View Uploaded Document</a>
          <?php endif; ?>
          <?php if ($user): ?>
            <a href="dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php render_public_footer(); ?>
