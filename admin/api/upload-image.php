<?php
require_once dirname(__DIR__) . '/auth.php';
require_admin_login(true);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$uploadDir = dirname(__DIR__, 2) . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
$uploaded = [];

$files = $_FILES['files'] ?? null;
if (!$files) {
    http_response_code(400);
    echo json_encode(['error' => 'No files received']);
    exit;
}

$names = is_array($files['name']) ? $files['name'] : [$files['name']];
$tmps  = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
$errs  = is_array($files['error']) ? $files['error'] : [$files['error']];

foreach ($names as $i => $origName) {
    if (($errs[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        continue;
    }
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        continue;
    }
    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($origName, PATHINFO_FILENAME));
    $newName  = $safeBase . '-' . time() . '-' . mt_rand(100, 999) . '.' . $ext;
    if (move_uploaded_file($tmps[$i], $uploadDir . '/' . $newName)) {
        // Relative URL that works from both /index.php and /admin/builder.php
        $uploaded[] = ['src' => '/page-builder-demo/uploads/' . $newName, 'name' => $origName];
    }
}

echo json_encode(['data' => $uploaded]);
