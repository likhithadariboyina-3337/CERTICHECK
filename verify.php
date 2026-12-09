
<?php
/**
 * CertiCheck – Certificate Verification Page
 * Certificate ID verification + QR camera and image scanning.
 */

require_once __DIR__ . '/php/layout_public.php';

$certId = trim($_GET['cert_id'] ?? '');
$method = (($_GET['src'] ?? '') === 'qr') ? 'qr' : 'id';

$record = null;
$outcome = null;

if ($certId !== '') {
    $pdo = get_db();

    $stmt = $pdo->prepare(
        'SELECT id, certificate_id, holder_name, course_title, issuer_name,
                issue_date, status, remarks, file_path, created_at
         FROM certificates
         WHERE certificate_id = ?
         LIMIT 1'
    );

    $stmt->execute([$certId]);
    $record = $stmt->fetch();

    if (!$record) {
        $outcome = 'invalid';
    } elseif ($record['status'] === 'approved') {
        $outcome = 'valid';
    } elseif ($record['status'] === 'pending') {
        $outcome = 'pending';
    } else {
        $outcome = 'rejected';
    }

    // Save verification history.
    $logStmt = $pdo->prepare(
        'INSERT INTO verification_records
        (certificate_code, certificate_ref_id, result_status,
         verification_method, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?)'
    );

    $logStmt->execute([
        mb_substr($certId, 0, 64),
        $record ? (int) $record['id'] : null,
        $outcome,
        $method,
        $_SERVER['REMOTE_ADDR'] ?? null,
        mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

$verifyQrUrl = $certId !== ''
    ? app_base_url() . '/verify.php?cert_id=' .
        rawurlencode($record ? $record['certificate_id'] : $certId) .
        '&src=qr'
    : '';

render_public_head('Verify Certificate – CertiCheck', true);
render_public_navbar('verify');
?>

<main class="page-shell">
  <div class="container">

    <!-- Certificate ID Verification -->
    <div class="verify-card">
      <div class="verify-header">
        <span class="section-tag">Official Registry Lookup</span>
        <h2>Check Certificate Authenticity</h2>
        <p>
          Enter a unique Certificate ID or scan a CertiCheck QR code
          to confirm issuance and approval status.
        </p>
      </div>

      <form class="verify-form" id="verifyForm"
            action="verify.php" method="GET" novalidate>

        <div class="verify-input-wrap">
          <span class="verify-input-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
          </span>

          <input
            type="text"
            id="certificateIdInput"
            name="cert_id"
            class="verify-input"
            value="<?= e($certId) ?>"
            placeholder="Enter Certificate ID (e.g., CC-2026-1042)"
            autocomplete="off"
            aria-label="Certificate ID"
            required
          />
        </div>

        <button type="submit" class="btn btn-primary verify-submit">
          Verify Now
        </button>
      </form>

      <div class="verify-feedback" id="verifyFeedback"
           role="status" aria-live="polite"></div>
    </div>

    <!-- QR SCANNER SECTION -->
    <section id="qr-scan"
             class="verify-card"
             style="margin-top:30px; scroll-margin-top:100px;">

      <div class="verify-header">
        <span class="section-tag">QR Code Verification</span>
        <h2>Scan Certificate QR Code</h2>
        <p>
          Use your camera or upload a QR code image to verify
          a certificate.
        </p>
      </div>

      <div style="display:flex; justify-content:center;
                  gap:12px; flex-wrap:wrap; margin:25px 0;">

        <button type="button" id="scanQrCameraBtn"
                class="btn btn-primary">
          Start Camera Scanner
        </button>

        <button type="button" id="scanQrFileBtn"
                class="btn btn-outline-dark">
          Upload QR Image
        </button>

        <input type="file"
               id="scanQrFileInput"
               accept="image/*"
               hidden />
      </div>

      <div id="qrScannerPanel"
           style="display:none; max-width:550px; margin:20px auto;
                  text-align:center;">

        <video id="qrVideo"
               autoplay
               muted
               playsinline
               style="width:100%; max-height:400px;
                      background:#061B2B; border-radius:12px;">
        </video>

        <p id="qrScanStatus"
           role="status"
           aria-live="polite"
           style="margin:15px 0; color:var(--text-body);">
          Starting camera...
        </p>

        <button type="button" id="stopQrCameraBtn"
                class="btn btn-outline-dark">
          Stop Camera
        </button>
      </div>

      <p style="text-align:center; margin-top:20px;
                color:var(--text-body); font-size:0.9rem;">
        Allow camera access when your browser requests permission.
      </p>

    </section>

    <!-- VERIFICATION RESULT -->
    <?php if ($outcome !== null): ?>

      <section class="result-panel" aria-label="Verification Result">

        <?php
        $bannerMap = [
            'valid' => [
                'title' => 'VALID CERTIFICATE',
                'desc' => 'This certificate exists in the official CertiCheck registry and has been approved as authentic.',
                'badge' => 'Approved & Authentic',
            ],
            'pending' => [
                'title' => 'PENDING VERIFICATION',
                'desc' => 'This certificate record exists in our system and is currently awaiting administrator approval.',
                'badge' => 'Pending Review',
            ],
            'rejected' => [
                'title' => 'REJECTED CERTIFICATE',
                'desc' => 'This certificate record was reviewed and rejected by an authorized administrator.',
                'badge' => 'Rejected',
            ],
            'invalid' => [
                'title' => 'INVALID CERTIFICATE',
                'desc' => 'No certificate matching "' . $certId . '" was found in the CertiCheck registry.',
                'badge' => 'Not Found',
            ],
        ];

        $meta = $bannerMap[$outcome];
        ?>

        <div class="result-banner <?= e($outcome) ?>">

          <div class="result-heading">
            <div class="result-icon" aria-hidden="true">

              <?php if ($outcome === 'valid'): ?>
                <svg width="24" height="24" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="3">
                  <polyline points="20 6 9 17 4 12"></polyline>
                </svg>

              <?php elseif ($outcome === 'pending'): ?>
                <svg width="24" height="24" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="2.5">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 16 14"></polyline>
                </svg>

              <?php else: ?>
                <svg width="24" height="24" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="2.8">
                  <line x1="18" y1="6" x2="6" y2="18"></line>
                  <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
              <?php endif; ?>

            </div>

            <div>
              <h2><?= e($meta['title']) ?></h2>
              <p><?= e($meta['desc']) ?></p>
            </div>
          </div>

          <span class="status-badge status-<?= e($outcome) ?>">
            <?= e($meta['badge']) ?>
          </span>
        </div>

        <?php if ($record): ?>

          <div class="result-body">

            <div>
              <div class="detail-grid">

                <div>
                  <div class="detail-item-label">Certificate ID</div>
                  <div class="detail-item-value">
                    <?= e($record['certificate_id']) ?>
                  </div>
                </div>

                <div>
                  <div class="detail-item-label">Holder Name</div>
                  <div class="detail-item-value">
                    <?= e($record['holder_name']) ?>
                  </div>
                </div>

                <div>
                  <div class="detail-item-label">Course / Certificate Title</div>
                  <div class="detail-item-value">
                    <?= e($record['course_title']) ?>
                  </div>
                </div>

                <div>
                  <div class="detail-item-label">Issuing Institution</div>
                  <div class="detail-item-value">
                    <?= e($record['issuer_name']) ?>
                  </div>
                </div>

                <div>
                  <div class="detail-item-label">Issue Date</div>
                  <div class="detail-item-value">
                    <?= e(date('F j, Y', strtotime($record['issue_date']))) ?>
                  </div>
                </div>

                <div>
                  <div class="detail-item-label">Verification Method</div>
                  <div class="detail-item-value">
                    <?= $method === 'qr' ? 'QR Code Scan' : 'Certificate ID Lookup' ?>
                  </div>
                </div>

              </div>

              <?php if (!empty($record['remarks'])): ?>
                <div style="margin-top:18px; padding:12px 14px;
                            background:var(--bg-light); border-radius:8px;
                            font-size:0.9rem; color:var(--text-body);">
                  <strong style="color:var(--navy);">Registrar Notes:</strong>
                  <?= e($record['remarks']) ?>
                </div>
              <?php endif; ?>

              <div class="result-actions">
                <a href="certificate.php?cert_id=<?= urlencode($record['certificate_id']) ?>"
                   class="btn btn-navy">
                  View Certificate Details
                </a>

                <a href="verify.php" class="btn btn-outline-dark">
                  Verify Another ID
                </a>
              </div>
            </div>

            <div class="qr-panel">
              <div class="qr-panel-box"
                   data-qr-url="<?= e($verifyQrUrl) ?>"
                   data-qr-size="148">
              </div>

              <p>
                <strong>Official Verification QR</strong><br />
                Scan to open this certificate verification page directly.
              </p>
            </div>

          </div>

        <?php else: ?>

          <div style="padding:28px 32px;">
            <p style="color:var(--text-body); margin-bottom:18px;">
              Please double-check the Certificate ID on your document
              for typos or contact the issuing institution if you believe
              this credential should be registered.
            </p>

            <a href="verify.php" class="btn btn-outline-dark">
              Try Another Certificate ID
            </a>
          </div>

        <?php endif; ?>

      </section>

    <?php endif; ?>

  </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const cameraBtn = document.getElementById('scanQrCameraBtn');
    const fileBtn = document.getElementById('scanQrFileBtn');
    const fileInput = document.getElementById('scanQrFileInput');
    const scannerPanel = document.getElementById('qrScannerPanel');
    const video = document.getElementById('qrVideo');
    const stopBtn = document.getElementById('stopQrCameraBtn');
    const status = document.getElementById('qrScanStatus');

    let stream = null;
    let scanning = false;
    let detector = null;
    let lastScanTime = 0;

    if (!cameraBtn || !fileInput || !video) return;

    function showStatus(message) {
        status.textContent = message;
    }

    function stopCamera() {
        scanning = false;

        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }

        video.srcObject = null;
        scannerPanel.style.display = 'none';
    }

    function openVerification(qrValue) {

        if (!qrValue) return;

        let target;

        try {
            target = new URL(qrValue, window.location.href);
        } catch (error) {
            showStatus('The QR code does not contain a valid URL.');
            return;
        }

        // Accept only verification URLs belonging to this application.
        if (
            target.origin !== window.location.origin ||
            !target.pathname.endsWith('/verify.php')
        ) {
            showStatus('This QR code is not a valid CertiCheck verification link.');
            return;
        }

        const id = target.searchParams.get('cert_id');

        if (!id) {
            showStatus('No certificate ID was found in this QR code.');
            return;
        }

        stopCamera();

        window.location.href =
            'verify.php?cert_id=' + encodeURIComponent(id) + '&src=qr';
    }

    function initializeDetector() {

        if (!('BarcodeDetector' in window)) {
            showStatus(
                'QR scanning is not supported by this browser. Try a recent version of Chrome.'
            );
            return false;
        }

        try {
            detector = new BarcodeDetector({
                formats: ['qr_code']
            });
            return true;
        } catch (error) {
            showStatus('Could not initialize the QR scanner.');
            return false;
        }
    }

    async function scanVideo() {

        if (!scanning || !detector) return;

        try {
            if (video.readyState >= 2) {
                const codes = await detector.detect(video);

                if (codes.length > 0) {
                    openVerification(codes[0].rawValue);
                    return;
                }
            }
        } catch (error) {
            // Continue scanning if one camera frame cannot be read.
        }

        if (scanning) {
            requestAnimationFrame(scanVideo);
        }
    }

    cameraBtn.addEventListener('click', async function () {

        if (!initializeDetector()) return;

        if (!navigator.mediaDevices ||
            !navigator.mediaDevices.getUserMedia) {
            showStatus('Camera access is not available in this browser.');
            scannerPanel.style.display = 'block';
            return;
        }

        scannerPanel.style.display = 'block';
        showStatus('Requesting camera permission...');

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: { ideal: 'environment' }
                },
                audio: false
            });

            video.srcObject = stream;
            await video.play();

            scanning = true;
            showStatus('Camera active. Point it at a CertiCheck QR code.');

            scanVideo();

        } catch (error) {
            stopCamera();

            scannerPanel.style.display = 'block';

            if (error.name === 'NotAllowedError') {
                showStatus('Camera permission was denied. Allow camera access in browser settings.');
            } else {
                showStatus('Unable to open the camera. Check that a camera is connected.');
            }
        }
    });

    stopBtn.addEventListener('click', stopCamera);

    fileBtn.addEventListener('click', function () {
        fileInput.click();
    });

    fileInput.addEventListener('change', async function () {

        const file = fileInput.files[0];

        if (!file) return;

        if (!initializeDetector()) return;

        showStatus('Reading uploaded QR image...');
        scannerPanel.style.display = 'block';

        let imageBitmap;

        try {
            imageBitmap = await createImageBitmap(file);

            const codes = await detector.detect(imageBitmap);

            imageBitmap.close();

            if (codes.length > 0) {
                openVerification(codes[0].rawValue);
            } else {
                showStatus('No QR code was detected in this image. Try another clear image.');
            }

        } catch (error) {
            if (imageBitmap) imageBitmap.close();

            showStatus('Unable to read this image. Please try another image.');
        }

        fileInput.value = '';
    });

    // Automatically open the QR scanner section when linked from homepage.
    if (window.location.hash === '#qr-scan') {
        setTimeout(function () {
            document.getElementById('qr-scan').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }, 200);
    }

    window.addEventListener('beforeunload', stopCamera);
});
</script>

<?php render_public_footer(); ?>
