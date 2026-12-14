<?php
require_once dirname(__DIR__) . '/auth.php';
require_admin_login(true);

header('Content-Type: application/json; charset=utf-8');

$rawType  = (string)($_GET['type'] ?? 'page');
$itemType = in_array($rawType, ['header', 'footer'], true) ? $rawType : 'page';
$slug     = sanitize_slug((string)($_GET['page'] ?? ($itemType === 'page' ? 'home' : 'default')));
$folder   = $itemType === 'header' ? '/data/headers' : ($itemType === 'footer' ? '/data/footers' : '/data/pages');
$dataDir  = dirname(__DIR__, 2) . $folder;
$revDir   = dirname(__DIR__, 2) . '/data/revisions/' . ($itemType === 'page' ? $slug : $itemType . '_' . $slug);
$pageFile = $dataDir . '/' . $slug . '.json';

if (!is_dir($dataDir)) mkdir($dataDir, 0755, true);
if (!is_dir($revDir))  mkdir($revDir, 0755, true);

$action = $_GET['action'] ?? ($_SERVER['REQUEST_METHOD'] === 'POST' ? 'save' : 'load');

// 1. LOAD current page JSON + list of revision backups
if ($action === 'load') {
    $page = file_exists($pageFile) ? json_decode(file_get_contents($pageFile), true) : [];
    $revisions = [];
    foreach (glob($revDir . '/*.json') ?: [] as $f) {
        $revisions[] = basename($f);
    }
    rsort($revisions);
    echo json_encode([
        'status' => 'ok',
        'page' => $page,
        'revisions' => array_slice($revisions, 0, 5)
    ]);
    exit;
}

// 2. RESTORE a previous revision backup
if ($action === 'restore' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $revName = basename($input['revision'] ?? '');
    $revFile = $revDir . '/' . $revName;

    if (!$revName || !file_exists($revFile)) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Revision not found']);
        exit;
    }

    $content = file_get_contents($revFile);
    file_put_contents($pageFile, $content, LOCK_EX);
    echo json_encode(['status' => 'ok', 'message' => 'Restored revision ' . $revName]);
    exit;
}

// 3. SAVE updated page JSON + auto-backup previous version
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON payload']);
        exit;
    }

    // Auto-backup existing version before overwriting
    if (file_exists($pageFile)) {
        $backupName = date('Y-m-d_H-i-s') . '.json';
        @copy($pageFile, $revDir . '/' . $backupName);

        // Keep only the latest 5 revisions
        $allRevs = glob($revDir . '/*.json') ?: [];
        rsort($allRevs);
        foreach (array_slice($allRevs, 5) as $oldRev) {
            @unlink($oldRev);
        }
    }

    $existingData = file_exists($pageFile) ? json_decode(file_get_contents($pageFile), true) : [];
    $payload = [
        'slug'       => $slug,
        'title'      => trim((string)($input['title'] ?? ucfirst($slug))),
        'updated_at' => date('Y-m-d H:i:s'),
        'html'       => (string)($input['html'] ?? ''),
        'css'        => (string)($input['css'] ?? ''),
        'gjs_data'   => $input['gjs_data'] ?? null
    ];
    if ($itemType === 'page' && is_array($existingData)) {
        if (isset($existingData['header_slug'])) $payload['header_slug'] = $existingData['header_slug'];
        if (isset($existingData['footer_slug'])) $payload['footer_slug'] = $existingData['footer_slug'];
    }

    $written = file_put_contents(
        $pageFile,
        json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );

    if ($written === false) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to write ' . $slug . '.json']);
        exit;
    }

    echo json_encode([
        'status' => 'ok',
        'message' => 'Saved & published to ' . $slug . '.json',
        'updated_at' => $payload['updated_at']
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Unsupported action']);
