
<?php
/**
 * CertiCheck – User Dashboard
 * Authenticated users can view their certificates
 * and submit certificates for administrator review.
 */

require_once __DIR__ . '/php/layout_public.php';

$user = require_user();
$pdo = get_db();

$errors = [];
$flash = get_flash();

// Handle certificate submission
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'submit_certificate'
) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $certCode = strtoupper(trim($_POST['certificate_id'] ?? ''));
        $courseTitle = trim($_POST['course_title'] ?? '');
        $issuerName = trim($_POST['issuer_name'] ?? '');
        $issueDate = trim($_POST['issue_date'] ?? '');

        // Validate Certificate ID
        if (
            $certCode === '' ||
            !preg_match('/^[A-Za-z0-9\-_]{4,64}$/', $certCode)
        ) {
            $errors[] = 'Certificate ID must be 4–64 characters (letters, numbers, hyphens, underscores).';
        }

        // Validate course title
        if ($courseTitle === '') {
            $errors[] = 'Please enter the course or certificate title.';
        }

        // Validate issuing organization
        if ($issuerName === '') {
            $issuerName = 'CertiCheck Verified Academy';
        }

        // Validate issue date
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $issueDate)) {
            $errors[] = 'Please provide a valid issue date.';
        }

        // Certificate file is compulsory
        $uploadResult = [
            'ok' => false,
            'filename' => null,
            'original_name' => null
        ];

        if (
            !isset($_FILES['certificate_file']) ||
            $_FILES['certificate_file']['error'] === UPLOAD_ERR_NO_FILE
        ) {
            $errors[] = 'Please upload your certificate file.';
        } elseif (
            $_FILES['certificate_file']['error'] !== UPLOAD_ERR_OK
        ) {
            $errors[] = 'Certificate upload failed. Please try again.';
        } else {
            $uploadResult = validate_and_store_upload(
                $_FILES['certificate_file']
            );

            if (!$uploadResult['ok']) {
                $errors[] = $uploadResult['error'];
            }
        }

        // Insert only when every validation succeeds
        if (empty($errors)) {

            // Check duplicate Certificate ID
            $dupStmt = $pdo->prepare(
                'SELECT id FROM certificates
                 WHERE certificate_id = ?
                 LIMIT 1'
            );

            $dupStmt->execute([$certCode]);

            if ($dupStmt->fetch()) {
                $errors[] = 'A certificate with ID "' .
                    $certCode .
                    '" already exists in the registry.';
            } else {

                // Store certificate details in database
                $insStmt = $pdo->prepare(
                    'INSERT INTO certificates
                    (
                        certificate_id,
                        user_id,
                        holder_name,
                        holder_email,
                        course_title,
                        issuer_name,
                        issue_date,
                        file_path,
                        file_original_name,
                        status,
                        remarks
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );

                $insStmt->execute([
                    $certCode,
                    (int) $user['id'],
                    $user['full_name'],
                    $user['email'],
                    $courseTitle,
                    $issuerName,
                    $issueDate,
                    $uploadResult['filename'],
                    $uploadResult['original_name'],
                    'pending',
                    'Submitted by user; awaiting administrator review.'
                ]);

                set_flash(
                    'success',
                    'Certificate "' . $certCode .
                    '" submitted and queued for administrator verification.'
                );

                header('Location: dashboard.php');
                exit;
            }
        }
    }
}

// Fetch user's certificates
$certStmt = $pdo->prepare(
    'SELECT
        id,
        certificate_id,
        holder_name,
        course_title,
        issuer_name,
        issue_date,
        file_path,
        status,
        created_at
     FROM certificates
     WHERE user_id = ? OR holder_email = ?
     ORDER BY created_at DESC'
);

$certStmt->execute([
    (int) $user['id'],
    $user['email']
]);

$certificates = $certStmt->fetchAll();

// Calculate certificate statistics
$totalCount = count($certificates);
$approvedCount = 0;
$pendingCount = 0;
$rejectedCount = 0;

foreach ($certificates as $c) {
    if ($c['status'] === 'approved') {
        $approvedCount++;
    } elseif ($c['status'] === 'pending') {
        $pendingCount++;
    } elseif ($c['status'] === 'rejected') {
        $rejectedCount++;
    }
}

render_public_head('User Dashboard – CertiCheck');
render_public_navbar();
?>

<main class="page-shell">
    <div class="container">

        <div class="dashboard-header">
            <div>
                <h1>Welcome, <?= e($user['full_name']) ?></h1>

                <p>
                    <?= e($user['email']) ?>
                    <?= !empty($user['organization'])
                        ? ' &middot; ' . e($user['organization'])
                        : '' ?>
                </p>
            </div>

            <div style="display: flex; gap: 10px;">
                <a href="verify.php" class="btn btn-outline-dark">
                    Verify Any ID
                </a>

                <a href="logout.php" class="btn btn-navy">
                    Logout
                </a>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Certificate Statistics -->
        <div class="stats-row">

            <div class="stat-box">
                <div class="stat-box-label">My Certificates</div>
                <div class="stat-box-value">
                    <?= $totalCount ?>
                </div>
            </div>

            <div class="stat-box">
                <div class="stat-box-label">Approved &amp; Valid</div>
                <div class="stat-box-value" style="color: var(--green);">
                    <?= $approvedCount ?>
                </div>
            </div>

            <div class="stat-box">
                <div class="stat-box-label">Pending Review</div>
                <div class="stat-box-value" style="color: #D97706;">
                    <?= $pendingCount ?>
                </div>
            </div>

            <div class="stat-box">
                <div class="stat-box-label">Rejected</div>
                <div class="stat-box-value" style="color: #DC2626;">
                    <?= $rejectedCount ?>
                </div>
            </div>

        </div>

        <div class="user-grid">

            <!-- Certificates List -->
            <section class="panel-card">

                <div class="panel-card-title">
                    <span>Your Certificate Records</span>
                </div>

                <?php if (empty($certificates)): ?>

                    <p style="color: var(--text-body);">
                        No certificates are linked to your account yet.
                        Use the form on the right to submit a certificate
                        for verification.
                    </p>

                <?php else: ?>

                    <div class="table-wrap">
                        <table class="data-table">

                            <thead>
                                <tr>
                                    <th>Certificate ID</th>
                                    <th>Course / Title</th>
                                    <th>Issue Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($certificates as $cert): ?>

                                    <tr>
                                        <td>
                                            <strong>
                                                <?= e($cert['certificate_id']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= e($cert['course_title']) ?>

                                            <div style="font-size: 0.78rem; color: var(--text-muted);">
                                                <?= e($cert['issuer_name']) ?>
                                            </div>
                                        </td>

                                        <td>
                                            <?= e(date(
                                                'M j, Y',
                                                strtotime($cert['issue_date'])
                                            )) ?>
                                        </td>

                                        <td>
                                            <span class="status-badge status-<?= e($cert['status']) ?>">
                                                <?= e(ucfirst($cert['status'])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">

                                                <a
                                                    href="certificate.php?cert_id=<?= urlencode($cert['certificate_id']) ?>"
                                                    class="btn btn-outline-dark btn-sm">
                                                    Details &amp; QR
                                                </a>

                                                <?php if (!empty($cert['file_path'])): ?>
                                                    <a
                                                        href="php/view_file.php?cert_id=<?= urlencode($cert['certificate_id']) ?>"
                                                        target="_blank"
                                                        class="btn btn-navy btn-sm">
                                                        File
                                                    </a>
                                                <?php endif; ?>

                                            </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>

            </section>

            <!-- Submit Certificate Form -->
            <section class="panel-card">

                <div class="panel-card-title">
                    <span>Submit Certificate for Review</span>
                </div>

                <form
                    method="POST"
                    action="dashboard.php"
                    enctype="multipart/form-data">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrf_token()) ?>"
                    />

                    <input
                        type="hidden"
                        name="action"
                        value="submit_certificate"
                    />

                    <div class="form-group">
                        <label for="certificate_id" class="form-label">
                            Certificate ID
                        </label>

                        <input
                            type="text"
                            id="certificate_id"
                            name="certificate_id"
                            class="form-control"
                            placeholder="e.g., CC-2026-2050"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label for="course_title" class="form-label">
                            Course / Certificate Title
                        </label>

                        <input
                            type="text"
                            id="course_title"
                            name="course_title"
                            class="form-control"
                            placeholder="e.g., Applied Data Science"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label for="issuer_name" class="form-label">
                            Issuing Organization
                        </label>

                        <input
                            type="text"
                            id="issuer_name"
                            name="issuer_name"
                            class="form-control"
                            value="CertiCheck Verified Academy"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label for="issue_date" class="form-label">
                            Issue Date
                        </label>

                        <input
                            type="date"
                            id="issue_date"
                            name="issue_date"
                            class="form-control"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label for="certificate_file" class="form-label">
                            Certificate File (PDF, PNG, JPG – Max 5MB)
                        </label>

                        <input
                            type="file"
                            id="certificate_file"
                            name="certificate_file"
                            class="form-control"
                            accept=".pdf,.png,.jpg,.jpeg"
                            required
                            style="padding-top: 9px;"
                        />
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary btn-full">
                        Submit for Admin Approval
                    </button>

                </form>

            </section>

        </div>
    </div>
</main>

<?php render_public_footer(); ?>
