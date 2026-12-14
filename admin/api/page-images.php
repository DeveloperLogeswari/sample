<?php
require_once dirname(__DIR__) . '/auth.php';
require_admin_login(true);

header('Content-Type: application/json; charset=utf-8');

$slug      = sanitize_slug((string)($_GET['page'] ?? 'home'));
$rootDir   = dirname(__DIR__, 2);
$pageFile  = $rootDir . '/data/pages/' . $slug . '.json';
$revDir    = $rootDir . '/data/revisions/' . $slug;
$uploadDir = $rootDir . '/uploads';

if (!file_exists($pageFile)) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Page not found']);
    exit;
}

$pageData = json_decode(file_get_contents($pageFile), true);
if (!is_array($pageData)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Invalid page JSON']);
    exit;
}

// Compute dynamic /uploads/ URL prefix
$scriptDir      = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath       = preg_replace('#/admin/api$#', '', $scriptDir);
$uploadsUrlBase = rtrim($basePath, '/') . '/uploads/';

// GET: List all unique <img> and CSS background-image photo URLs used on this page
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $html   = (string)($pageData['html'] ?? '');
    $css    = (string)($pageData['css'] ?? '');
    $images = [];
    $seen   = [];

    // 1. Scan <img> tags
    if (preg_match_all('/<img\b[^>]*>/i', $html, $matches)) {
        foreach ($matches[0] as $tag) {
            $src = '';
            $alt = '';
            if (preg_match('/\bsrc=["\']([^"\']+)["\']/i', $tag, $mSrc)) {
                $src = trim($mSrc[1]);
            }
            if (preg_match('/\balt=["\']([^"\']*)["\']/i', $tag, $mAlt)) {
                $alt = trim($mAlt[1]);
            }
            if ($src === '' || stripos($src, 'data:image/') === 0) {
                continue;
            }
            if (!isset($seen[$src])) {
                $seen[$src] = true;
                $fallbackLabel = basename(parse_url($src, PHP_URL_PATH) ?: $src);
                $images[] = [
                    'src'   => $src,
                    'alt'   => $alt !== '' ? $alt : $fallbackLabel,
                    'kind'  => 'Photo'
                ];
            }
        }
    }

    // 2. Scan CSS background-image url(...) in inline HTML styles and page CSS
    $combinedCssSources = $html . "\n" . $css;
    if (preg_match_all('/url\(\s*["\']?([^"\'\)]+\.(?:jpg|jpeg|png|webp|gif|svg)(?:\?[^"\'\)]*)?)["\']?\s*\)/i', $combinedCssSources, $bgMatches)) {
        foreach ($bgMatches[1] as $bgUrl) {
            $bgUrl = trim($bgUrl);
            if ($bgUrl === '' || stripos($bgUrl, 'data:') === 0) {
                continue;
            }
            if (!isset($seen[$bgUrl])) {
                $seen[$bgUrl] = true;
                $fallbackLabel = basename(parse_url($bgUrl, PHP_URL_PATH) ?: $bgUrl);
                $images[] = [
                    'src'   => $bgUrl,
                    'alt'   => 'Background: ' . $fallbackLabel,
                    'kind'  => 'Background'
                ];
            }
        }
    }

    echo json_encode([
        'status' => 'ok',
        'slug'   => $slug,
        'title'  => $pageData['title'] ?? ucfirst($slug),
        'images' => $images
    ]);
    exit;
}

// POST: Replace an existing image src on this page (via direct file upload or Media Library URL)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldSrc = trim((string)($_POST['old_src'] ?? ''));
    $newSrc = trim((string)($_POST['new_src'] ?? ''));

    if ($oldSrc === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing target image URL']);
        exit;
    }

    $uploadedMeta = null;

    // If a file was uploaded directly, save it into /uploads/
    if (!empty($_FILES['file']) && ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $origName   = (string)$_FILES['file']['name'];
        $ext        = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
        if (!in_array($ext, $allowedExt, true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Unsupported image type. Allowed: jpg, jpeg, png, webp, gif, svg']);
            exit;
        }
        $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($origName, PATHINFO_FILENAME));
        $safeBase = trim($safeBase, '-') ?: 'image';
        $newName  = $safeBase . '-' . time() . '-' . mt_rand(100, 999) . '.' . $ext;
        $destPath = $uploadDir . '/' . $newName;
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $destPath)) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to save uploaded image']);
            exit;
        }
        $newSrc = $uploadsUrlBase . $newName;
        $uploadedMeta = [
            'name'       => $newName,
            'public_url' => $newSrc,
            'rel_url'    => '../uploads/' . $newName,
            'size_kb'    => round(@filesize($destPath) / 1024, 1)
        ];
    }

    if ($newSrc === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Please upload a photo or pick one from the Media Library']);
        exit;
    }

    // Backup previous page revision before overwriting
    if (!is_dir($revDir)) mkdir($revDir, 0755, true);
    @copy($pageFile, $revDir . '/' . date('Y-m-d_H-i-s') . '.json');
    $allRevs = glob($revDir . '/*.json') ?: [];
    rsort($allRevs);
    foreach (array_slice($allRevs, 5) as $oldRev) {
        @unlink($oldRev);
    }

    // Replace in HTML, CSS, and gjs_data (if present)
    $replacedHtml = 0;
    $replacedCss  = 0;
    $pageData['html'] = str_replace($oldSrc, $newSrc, (string)($pageData['html'] ?? ''), $replacedHtml);
    $pageData['css']  = str_replace($oldSrc, $newSrc, (string)($pageData['css'] ?? ''), $replacedCss);

    if (!empty($pageData['gjs_data'])) {
        $gjsJson = json_encode($pageData['gjs_data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($gjsJson !== false && strpos($gjsJson, $oldSrc) !== false) {
            $gjsJson    = str_replace($oldSrc, $newSrc, $gjsJson);
            $decodedGjs = json_decode($gjsJson, true);
            if (is_array($decodedGjs)) {
                $pageData['gjs_data'] = $decodedGjs;
            }
        }
    }
    $pageData['updated_at'] = date('Y-m-d H:i:s');

    file_put_contents(
        $pageFile,
        json_encode($pageData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );

    echo json_encode([
        'status'   => 'ok',
        'message'  => 'Photo updated on "' . $slug . '"',
        'old_src'  => $oldSrc,
        'new_src'  => $newSrc,
        'replaced' => $replacedHtml + $replacedCss,
        'uploaded' => $uploadedMeta
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
