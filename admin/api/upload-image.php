<?php
require_once dirname(__DIR__) . '/auth.php';
require_admin_login(true);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error' => 'Method not allowed']);
    exit;
}

$uploadDir = dirname(__DIR__, 2) . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Compute base web path dynamically (works on both /page-builder-demo/ and root /)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')); // e.g. /page-builder-demo/admin/api or /admin/api
$basePath  = preg_replace('#/admin/api$#', '', $scriptDir);
$uploadsUrlBase = rtrim($basePath, '/') . '/uploads/';

$allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
$uploaded = [];
$errors   = [];

$files = $_FILES['files'] ?? null;
if (!$files) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'No files received']);
    exit;
}

$names = is_array($files['name']) ? $files['name'] : [$files['name']];
$tmps  = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
$errs  = is_array($files['error']) ? $files['error'] : [$files['error']];
$sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

// Cap to 5 files per request (aligned with WAF policy)
$count = min(count($names), 5);

for ($i = 0; $i < $count; $i++) {
    $origName = (string)($names[$i] ?? '');
    if (($errs[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errors[] = $origName . ': upload error';
        continue;
    }
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        $errors[] = $origName . ': unsupported file type';
        continue;
    }
    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($origName, PATHINFO_FILENAME));
    $safeBase = trim($safeBase, '-') ?: 'image';
    $newName  = $safeBase . '-' . time() . '-' . mt_rand(100, 999) . '.' . $ext;
    if (move_uploaded_file($tmps[$i], $uploadDir . '/' . $newName)) {
        $uploaded[] = [
            'src'     => $uploadsUrlBase . $newName,
            'rel_url' => '../uploads/' . $newName,
            'file'    => $newName,
            'name'    => $origName,
            'size_kb' => round(($sizes[$i] ?? 0) / 1024, 1)
        ];
    } else {
        $errors[] = $origName . ': failed to save file';
    }
}

echo json_encode([
    'status' => count($uploaded) > 0 ? 'ok' : 'error',
    'data'   => $uploaded,
    'errors' => $errors
]);
