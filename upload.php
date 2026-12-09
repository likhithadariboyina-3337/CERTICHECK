<?php
/**
 * CertiCheck – Admin Upload Certificate Page
 */
require_once __DIR__ . '/includes/layout.php';

$admin = require_admin('login.php');
$pdo = get_db();

$errors = [];
$certCode = '';
$holderName = '';
$holderEmail = '';
$courseTitle = '';
$issuerName = 'CertiCheck Verified Academy';
$issueDate = date('Y-m-d');
$status = 'approved';
$remarks = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $certCode = strtoupper(trim($_POST['certificate_id'] ?? ''));
        $holderName = trim($_POST['holder_name'] ?? '');
        $holderEmail = trim($_POST['holder_email'] ?? '');
        $courseTitle = trim($_POST['course_title'] ?? '');
        $issuerName = trim($_POST['issuer_name'] ?? 'CertiCheck Verified Academy');
        $issueDate = trim($_POST['issue_date'] ?? '');
        $status = $_POST['status'] ?? 'approved';
        $remarks = trim($_POST['remarks'] ?? '');

        if ($certCode === '' || !preg_match('/^[A-Za-z0-9\-_]{4,64}$/', $certCode)) {
            $errors[] = 'Certificate ID must be 4–64 characters (letters, numbers, hyphens, underscores).';
        }
        if ($holderName === '') {
            $errors[] = 'Student / holder name is required.';
        }
        if ($holderEmail !== '' && !filter_var($holderEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please provide a valid holder email address or leave it blank.';
        }
        if ($courseTitle === '') {
            $errors[] = 'Course or certificate title is required.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $issueDate)) {
            $errors[] = 'Please enter a valid issue date.';
        }
        if (!in_array($status, ['approved', 'pending', 'rejected'], true)) {
            $status = 'pending';
        }

        $uploadResult = ['ok' => true, 'filename' => null, 'original_name' => null];
        if (!empty($_FILES['certificate_file']) && ($_FILES['certificate_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = validate_and_store_upload($_FILES['certificate_file']);
            if (!$uploadResult['ok']) {
                $errors[] = $uploadResult['error'];
            }
        }

        if (empty($errors)) {
            $dup = $pdo->prepare('SELECT id FROM certificates WHERE certificate_id = ? LIMIT 1');
            $dup->execute([$certCode]);
            if ($dup->fetch()) {
                $errors[] = 'Certificate ID "' . $certCode . '" already exists.';
            } else {
                // Match existing user by email if provided
                $matchedUserId = null;
                if ($holderEmail !== '') {
                    $uStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                    $uStmt->execute([$holderEmail]);
                    $uRow = $uStmt->fetch();
                    if ($uRow) {
                        $matchedUserId = (int) $uRow['id'];
                    }
                }

                $ins = $pdo->prepare(
                    'INSERT INTO certificates (certificate_id, user_id, holder_name, holder_email, course_title, issuer_name, issue_date, file_path, file_original_name, status, remarks, uploaded_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $certCode,
                    $matchedUserId,
                    $holderName,
                    $holderEmail !== '' ? $holderEmail : null,
                    $courseTitle,
                    $issuerName !== '' ? $issuerName : 'CertiCheck Verified Academy',
                    $issueDate,
                    $uploadResult['filename'],
                    $uploadResult['original_name'],
                    $status,
                    $remarks !== '' ? $remarks : null,
                    (int) $admin['id'],
                ]);

                set_flash('success', 'Certificate "' . $certCode . '" uploaded and saved successfully.');
                header('Location: certificates.php');
                exit;
            }
        }
    }
}

render_admin_header('Upload Certificates', 'upload', $admin);
?>

<div class="admin-card" style="max-width: 820px;">
  <div class="admin-card-header">
    <h2>Issue &amp; Upload New Certificate</h2>
    <a href="certificates.php" class="btn btn-outline btn-xs">All Certificates</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <?php foreach ($errors as $err): ?>
        <div><?= e($err) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="upload.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

    <div class="form-grid-2">
      <div class="form-group">
        <label for="certificate_id" class="form-label">Certificate ID *</label>
        <input type="text" id="certificate_id" name="certificate_id" class="form-control" value="<?= e($certCode) ?>" placeholder="e.g., CC-2026-1055" required />
      </div>

      <div class="form-group">
        <label for="issue_date" class="form-label">Issue Date *</label>
        <input type="date" id="issue_date" name="issue_date" class="form-control" value="<?= e($issueDate) ?>" required />
      </div>
    </div>

    <div class="form-grid-2">
      <div class="form-group">
        <label for="holder_name" class="form-label">Student / Holder Name *</label>
        <input type="text" id="holder_name" name="holder_name" class="form-control" value="<?= e($holderName) ?>" placeholder="Full name on certificate" required />
      </div>

      <div class="form-group">
        <label for="holder_email" class="form-label">Holder Email (Optional – links to user account)</label>
        <input type="email" id="holder_email" name="holder_email" class="form-control" value="<?= e($holderEmail) ?>" placeholder="student@example.com" />
      </div>
    </div>

    <div class="form-grid-2">
      <div class="form-group">
        <label for="course_title" class="form-label">Course / Certificate Title *</label>
        <input type="text" id="course_title" name="course_title" class="form-control" value="<?= e($courseTitle) ?>" placeholder="e.g., Full-Stack Web Engineering" required />
      </div>

      <div class="form-group">
        <label for="issuer_name" class="form-label">Issuing Institution</label>
        <input type="text" id="issuer_name" name="issuer_name" class="form-control" value="<?= e($issuerName) ?>" />
      </div>
    </div>

    <div class="form-grid-2">
      <div class="form-group">
        <label for="status" class="form-label">Initial Verification Status</label>
        <select id="status" name="status" class="form-control">
          <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved (Valid)</option>
          <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending Verification</option>
          <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
      </div>

      <div class="form-group">
        <label for="certificate_file" class="form-label">Certificate Document (PDF, PNG, JPG – Max 5MB)</label>
        <input type="file" id="certificate_file" name="certificate_file" class="form-control" accept=".pdf,.png,.jpg,.jpeg" style="padding-top: 8px;" />
      </div>
    </div>

    <div class="form-group">
      <label for="remarks" class="form-label">Registrar Remarks (Optional)</label>
      <textarea id="remarks" name="remarks" class="form-control" placeholder="Notes visible on verification record..."><?= e($remarks) ?></textarea>
    </div>

    <div class="action-group">
      <button type="submit" class="btn btn-teal">Save &amp; Upload Certificate</button>
      <a href="dashboard.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php render_admin_footer(); ?>
