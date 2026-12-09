<?php
/**
 * CertiCheck – Protected Certificate File Endpoint
 * Serves uploaded certificate files only to authorized admins or the owning user.
 */

require_once __DIR__ . '/auth.php';

$certId = trim($_GET['cert_id'] ?? '');
if ($certId === '') {
    http_response_code(400);
    exit('Certificate ID is required.');
}

$admin = current_admin();
$user = current_user();

if (!$admin && !$user) {
    http_response_code(403);
    exit('Unauthorized: Please log in to access uploaded certificate files.');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, certificate_id, user_id, holder_email, file_path, file_original_name FROM certificates WHERE certificate_id = ? LIMIT 1');
$stmt->execute([$certId]);
$cert = $stmt->fetch();

if (!$cert || empty($cert['file_path'])) {
    http_response_code(404);
    exit('Certificate file not found.');
}

// Non-admin users may only access certificates linked to their account or email
if (!$admin) {
    $ownsById = !empty($cert['user_id']) && (int) $cert['user_id'] === (int) $user['id'];
    $ownsByEmail = !empty($cert['holder_email']) && strcasecmp($cert['holder_email'], $user['email']) === 0;
    if (!$ownsById && !$ownsByEmail) {
        http_response_code(403);
        exit('Access denied: You are not authorized to download this certificate file.');
    }
}

$safeBasename = basename($cert['file_path']);
$fullPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeBasename;

if (!is_file($fullPath)) {
    http_response_code(404);
    exit('Stored file could not be located.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($fullPath) ?: 'application/octet-stream';
$downloadName = $cert['file_original_name'] ?: $safeBasename;

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: inline; filename="' . str_replace('"', '', $downloadName) . '"');
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
