<?php
require_once __DIR__ . '/auth.php';
require_admin_login();

$rootDir    = dirname(__DIR__);
$pagesDir   = $rootDir . '/data/pages';
$revBaseDir = $rootDir . '/data/revisions';
$uploadsDir = $rootDir . '/uploads';

if (!is_dir($pagesDir))   mkdir($pagesDir, 0755, true);
if (!is_dir($revBaseDir)) mkdir($revBaseDir, 0755, true);
if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);

$flashMsg  = '';
$flashType = 'success';

// Handle Dashboard POST actions (Create Page, Delete Page, Delete Media)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'create_page') {
        $title   = trim((string)($_POST['title'] ?? ''));
        $rawSlug = trim((string)($_POST['slug'] ?? ''));
        $slug    = sanitize_slug($rawSlug !== '' ? $rawSlug : $title);

        if ($title === '') {
            $flashMsg  = 'Please enter a page title.';
            $flashType = 'error';
        } elseif (file_exists($pagesDir . '/' . $slug . '.json')) {
            $flashMsg  = 'A page with slug "' . $slug . '" already exists.';
            $flashType = 'error';
        } else {
            $baseCss = '* { box-sizing: border-box; } body { margin: 0; font-family: \'Inter\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', sans-serif; color: #0f172a; background: #ffffff; line-height: 1.6; } a { text-decoration: none; } .pb-wrap { max-width: 1140px; margin: 0 auto; padding: 0 24px; } .pb-hero { padding: 100px 0; background: linear-gradient(135deg, rgba(15,23,42,0.82), rgba(37,99,235,0.72)), url("https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1600&q=80") center/cover no-repeat; color: #ffffff; text-align: center; } .pb-hero-inner { max-width: 780px; } .pb-pill { display: inline-block; padding: 6px 14px; border-radius: 999px; background: rgba(255,255,255,0.16); color: #ffffff; font-size: 12px; font-weight: 700; letter-spacing: 0.8px; margin-bottom: 18px; } .pb-hero h1 { margin: 0 0 18px; font-size: clamp(32px, 4.5vw, 52px); line-height: 1.15; font-weight: 800; } .pb-hero p { margin: 0 auto 28px; max-width: 640px; font-size: 18px; color: #e2e8f0; } .pb-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 14px; } .pb-btn-primary { display: inline-block; background: #2563eb; color: #ffffff; padding: 14px 26px; border-radius: 10px; font-weight: 600; font-size: 15px; } .pb-btn-outline { display: inline-block; background: transparent; color: #ffffff; border: 1.5px solid rgba(255,255,255,0.65); padding: 14px 26px; border-radius: 10px; font-weight: 600; font-size: 15px; } .pb-section { padding: 80px 0; background: #ffffff; } .pb-heading { text-align: center; max-width: 660px; margin: 0 auto 48px; } .pb-heading h2 { margin: 0 0 10px; font-size: 34px; font-weight: 800; color: #0f172a; } .pb-heading p { margin: 0; color: #64748b; font-size: 17px; } .pb-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; } .pb-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 36px; align-items: center; } .pb-card { padding: 28px; border: 1px solid #e2e8f0; border-radius: 16px; background: #f8fafc; } .pb-card h3 { margin: 0 0 10px; font-size: 20px; font-weight: 700; color: #0f172a; } .pb-card p { margin: 0; color: #475569; font-size: 15px; } .pb-cta { padding: 64px 0; background: #1e3a8a; color: #ffffff; } .pb-cta-inner { display: flex; align-items: center; justify-content: space-between; gap: 24px; flex-wrap: wrap; } .pb-cta h2 { margin: 0 0 6px; font-size: 28px; font-weight: 800; } .pb-cta p { margin: 0; color: #bfdbfe; font-size: 16px; } .pb-btn-light { display: inline-block; background: #ffffff; color: #1e3a8a; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 15px; } .pb-footer { padding: 32px 0; background: #0f172a; color: #94a3b8; text-align: center; font-size: 14px; } .pb-footer p { margin: 0; } @media (max-width: 820px) { .pb-grid-3, .pb-grid-2 { grid-template-columns: 1fr; } }';

            $starterPayload = [
                'slug'       => $slug,
                'title'      => $title . ' — Cystar',
                'updated_at' => date('Y-m-d H:i:s'),
                'html'       => '',
                'css'        => $baseCss,
                'gjs_data'   => null
            ];
            file_put_contents(
                $pagesDir . '/' . $slug . '.json',
                json_encode($starterPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                LOCK_EX
            );

            header('Location: builder.php?page=' . urlencode($slug));
            exit;
        }
    } elseif ($postAction === 'delete_page') {
        $slug = sanitize_slug((string)($_POST['slug'] ?? ''));
        if ($slug === 'home') {
            $flashMsg  = 'The primary Home page cannot be deleted.';
            $flashType = 'error';
        } else {
            $target = $pagesDir . '/' . $slug . '.json';
            if (file_exists($target)) {
                @unlink($target);
                $flashMsg  = 'Page "' . $slug . '" was deleted.';
                $flashType = 'success';
            }
        }
    } elseif ($postAction === 'delete_media') {
        $file   = basename((string)($_POST['file'] ?? ''));
        $target = $uploadsDir . '/' . $file;
        if ($file !== '' && file_exists($target) && is_file($target)) {
            @unlink($target);
            $flashMsg  = 'Media asset "' . $file . '" deleted.';
            $flashType = 'success';
        }
    }
}

// Collect all pages
$pages = [];
$totalRevisions = 0;
foreach (glob($pagesDir . '/*.json') ?: [] as $filePath) {
    $slug     = basename($filePath, '.json');
    $decoded  = json_decode(file_get_contents($filePath), true);
    $revFiles = glob($revBaseDir . '/' . $slug . '/*.json') ?: [];
    $revCount = count($revFiles);
    $totalRevisions += $revCount;

    $pages[] = [
        'slug'       => $slug,
        'title'      => $decoded['title'] ?? ucfirst($slug),
        'updated_at' => $decoded['updated_at'] ?? date('Y-m-d H:i:s', filemtime($filePath)),
        'revisions'  => $revCount,
        'size_kb'    => round(filesize($filePath) / 1024, 1)
    ];
}

usort($pages, function ($a, $b) {
    if ($a['slug'] === 'home') return -1;
    if ($b['slug'] === 'home') return 1;
    return strcmp($a['slug'], $b['slug']);
});

// Collect uploaded media
$mediaFiles = [];
foreach (glob($uploadsDir . '/*.{jpg,jpeg,png,webp,gif,svg}', GLOB_BRACE) ?: [] as $imgPath) {
    $mediaFiles[] = [
        'name'       => basename($imgPath),
        'url'        => '../uploads/' . basename($imgPath),
        'public_url' => '/page-builder-demo/uploads/' . basename($imgPath),
        'size'       => round(filesize($imgPath) / 1024, 1),
        'time'       => filemtime($imgPath)
    ];
}
usort($mediaFiles, fn($a, $b) => $b['time'] <=> $a['time']);

$adminUser = $_SESSION['pb_admin_user'] ?? 'admin';
$initials  = strtoupper(substr($adminUser, 0, 2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cystar Admin Portal — Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f6f8fb;
            --surface: #ffffff;
            --border: #e2e8f0;
            --border-subtle: #f1f5f9;
            --text: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-soft: #eff6ff;
            --success: #059669;
            --success-soft: #ecfdf5;
            --danger: #dc2626;
            --danger-soft: #fef2f2;
            --shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.04);
            --shadow-md: 0 4px 16px rgba(15, 23, 42, 0.06);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            -webkit-font-smoothing: antialiased;
        }
        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #ffffff 0%, #f8faff 100%);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
        }
        .sidebar-brand {
            padding: 20px;
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 60%, #0ea5e9 100%);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.28);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            flex-shrink: 0;
        }
        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
        }
        .brand-name {
            font-size: 16px;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: #ffffff;
        }
        .brand-sub {
            font-size: 11px;
            font-weight: 600;
            color: #dbeafe;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            margin-top: 2px;
        }
        .sidebar-nav {
            padding: 18px 14px;
            flex: 1;
            overflow-y: auto;
        }
        .nav-section-label {
            font-size: 11px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 0 10px;
            margin: 14px 0 8px;
        }
        .nav-section-label:first-child { margin-top: 0; }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 9px;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 4px;
            transition: all 0.15s ease;
        }
        .nav-link svg {
            width: 17px;
            height: 17px;
            color: #64748b;
            flex-shrink: 0;
        }
        .nav-link:hover {
            background: #f8fafc;
            color: var(--text);
        }
        .nav-link:hover svg { color: var(--text); }
        .nav-link.active {
            background: var(--primary-soft);
            color: var(--primary);
        }
        .nav-link.active svg { color: var(--primary); }
        .nav-count {
            margin-left: auto;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
        }
        .nav-link.active .nav-count {
            background: #dbeafe;
            color: var(--primary);
        }
        .sidebar-footer {
            padding: 16px 14px;
            border-top: 1px solid var(--border);
            background: #fafcff;
        }
        .user-card {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            padding: 6px;
        }
        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 999px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 13px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .user-meta {
            min-width: 0;
        }
        .user-name {
            font-size: 13px;
            font-weight: 700;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .user-role {
            font-size: 11.5px;
            color: var(--text-muted);
        }

        /* Content Shell */
        .content-wrap {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .topbar {
            height: 68px;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 0 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            color: var(--text-muted);
        }
        .breadcrumb strong {
            color: var(--text);
            font-weight: 700;
        }
        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .main {
            padding: 28px 32px 48px;
            max-width: 1320px;
            width: 100%;
            margin: 0 auto;
        }
        .page-intro {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
            padding: 24px 28px;
            border-radius: 16px;
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 55%, #0ea5e9 100%);
            color: #ffffff;
            box-shadow: 0 10px 26px rgba(37, 99, 235, 0.18);
        }
        .page-intro h1 {
            margin: 0 0 5px;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.3px;
            color: #ffffff;
        }
        .page-intro p {
            margin: 0;
            font-size: 14px;
            color: #dbeafe;
        }
        .btn-banner {
            background: #ffffff;
            border-color: #ffffff;
            color: #1e3a8a;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
        }
        .btn-banner:hover {
            background: #eff6ff;
            border-color: #eff6ff;
            color: #1d4ed8;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 15px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .btn svg { width: 15px; height: 15px; }
        .btn:hover { background: #f8fafc; border-color: #94a3b8; color: var(--text); }
        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
            box-shadow: 0 1px 2px rgba(37, 99, 235, 0.2);
        }
        .btn-primary:hover { background: var(--primary-hover); border-color: var(--primary-hover); color: #ffffff; }
        .btn-ghost-danger {
            background: transparent;
            border-color: #fecaca;
            color: var(--danger);
        }
        .btn-ghost-danger:hover {
            background: var(--danger-soft);
            border-color: #fca5a5;
            color: #b91c1c;
        }
        .btn-sm {
            padding: 6px 11px;
            font-size: 12.5px;
            border-radius: 7px;
        }

        /* Flash Alert */
        .flash {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .flash.success {
            background: var(--success-soft);
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        .flash.error {
            background: var(--danger-soft);
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        /* KPI Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 26px;
        }
        .kpi-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-top: 3px solid #2563eb;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        .kpi-card.accent-blue    { border-top-color: #2563eb; background: linear-gradient(180deg, #f8fbff 0%, #ffffff 45%); }
        .kpi-card.accent-violet  { border-top-color: #7c3aed; background: linear-gradient(180deg, #faf8ff 0%, #ffffff 45%); }
        .kpi-card.accent-amber   { border-top-color: #f59e0b; background: linear-gradient(180deg, #fffdf5 0%, #ffffff 45%); }
        .kpi-card.accent-emerald { border-top-color: #10b981; background: linear-gradient(180deg, #f5fdf9 0%, #ffffff 45%); }
        .kpi-label {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 8px;
        }
        .kpi-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--text);
            line-height: 1.1;
        }
        .kpi-sub {
            margin-top: 6px;
            font-size: 12px;
            color: var(--text-muted);
        }
        .kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .kpi-icon.blue   { background: #eff6ff; color: #2563eb; }
        .kpi-icon.emerald{ background: #ecfdf5; color: #059669; }
        .kpi-icon.violet { background: #f5f3ff; color: #7c3aed; }
        .kpi-icon.amber  { background: #fffbeb; color: #d97706; }

        /* Panels */
        .panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 26px;
            overflow: hidden;
        }
        .panel-header {
            padding: 18px 22px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .panel-title-group h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: var(--text);
        }
        .panel-title-group p {
            margin: 3px 0 0;
            font-size: 12.5px;
            color: var(--text-muted);
        }
        .search-box {
            position: relative;
            width: 260px;
        }
        .search-box svg {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            width: 15px;
            height: 15px;
            color: #94a3b8;
        }
        .search-box input {
            width: 100%;
            padding: 8px 12px 8px 34px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            color: var(--text);
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .search-box input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 14px 22px;
            text-align: left;
            border-bottom: 1px solid var(--border-subtle);
            font-size: 13.5px;
            vertical-align: middle;
        }
        th {
            background: #f8fafc;
            color: var(--text-muted);
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            border-bottom: 1px solid var(--border);
        }
        tbody tr:hover td { background: #f8fafc; }
        tbody tr:last-child td { border-bottom: none; }
        .page-title-cell {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            color: var(--text);
        }
        .home-tag {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 999px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .slug-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 9px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #334155;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            background: var(--success-soft);
            color: #065f46;
            font-size: 12px;
            font-weight: 600;
        }
        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #10b981;
        }
        .actions-cell {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* Media Grid */
        .panel-body { padding: 22px; }
        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            gap: 16px;
        }
        .media-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
            transition: box-shadow 0.15s ease, transform 0.15s ease;
        }
        .media-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }
        .media-thumb {
            height: 120px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .media-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .media-info {
            padding: 12px;
            font-size: 12px;
        }
        .media-name {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: var(--text);
            font-weight: 600;
            margin-bottom: 4px;
        }
        .media-meta {
            color: var(--text-muted);
            margin-bottom: 10px;
        }
        .media-actions {
            display: flex;
            gap: 6px;
        }
        .empty-state {
            text-align: center;
            padding: 36px 20px;
            color: var(--text-muted);
            font-size: 13.5px;
        }

        /* Modal */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(2px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 100;
        }
        .modal-backdrop.open { display: flex; }
        .modal {
            width: 100%;
            max-width: 460px;
            background: var(--surface);
            border-radius: 16px;
            box-shadow: 0 24px 48px rgba(15, 23, 42, 0.18);
            border: 1px solid var(--border);
            overflow: hidden;
        }
        .modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .modal-header h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
        }
        .modal-close {
            background: none;
            border: none;
            font-size: 22px;
            line-height: 1;
            color: var(--text-muted);
            cursor: pointer;
        }
        .modal-body { padding: 22px 24px; }
        .form-field { margin-bottom: 16px; }
        .form-field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-field input {
            width: 100%;
            padding: 10px 13px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            font-size: 14px;
            font-family: inherit;
            color: var(--text);
            outline: none;
        }
        .form-field input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .form-help {
            margin-top: 5px;
            font-size: 12px;
            color: var(--text-muted);
        }
        .modal-footer {
            padding: 16px 24px;
            background: #f8fafc;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        /* Toast */
        .toast {
            position: fixed;
            right: 24px;
            bottom: 24px;
            background: #0f172a;
            color: #ffffff;
            padding: 10px 16px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.25);
            opacity: 0;
            transform: translateY(12px);
            pointer-events: none;
            transition: all 0.2s ease;
            z-index: 200;
        }
        .toast.show { opacity: 1; transform: translateY(0); }

        @media (max-width: 900px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; height: auto; position: static; border-right: none; border-bottom: 1px solid var(--border); }
            .topbar { padding: 0 20px; }
            .main { padding: 20px; }
            .search-box { width: 100%; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                </svg>
            </div>
            <div class="brand-text">
                <span class="brand-name">CYSTAR</span>
                <span class="brand-sub">Admin Portal</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-label">Workspace</div>
            <a class="nav-link active" href="#overview">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                Dashboard
            </a>
            <a class="nav-link" href="#pages">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                Pages
                <span class="nav-count"><?php echo count($pages); ?></span>
            </a>
            <a class="nav-link" href="#media">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                Media Library
                <span class="nav-count"><?php echo count($mediaFiles); ?></span>
            </a>

            <div class="nav-section-label">Quick Links</div>
            <a class="nav-link" href="builder.php?page=home">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                Visual Builder
            </a>
            <a class="nav-link" href="../index.php" target="_blank">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                View Live Website
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-card">
                <div class="avatar"><?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="user-meta">
                    <div class="user-name"><?php echo htmlspecialchars($adminUser, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="user-role">Cystar Administrator</div>
                </div>
            </div>
            <a class="btn btn-ghost-danger" style="width:100%;" href="logout.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Sign Out
            </a>
        </div>
    </aside>

    <div class="content-wrap">
        <header class="topbar">
            <div class="breadcrumb">
                <span>Cystar CMS</span>
                <span>/</span>
                <strong>Dashboard</strong>
            </div>
            <div class="topbar-actions">
                <a class="btn" href="../index.php" target="_blank">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    Live Site
                </a>
                <button type="button" class="btn btn-primary" id="btnOpenModal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    New Page
                </button>
            </div>
        </header>

        <main class="main" id="overview">
            <div class="page-intro">
                <div>
                    <h1>Welcome back, <?php echo htmlspecialchars(ucfirst($adminUser), ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p>Manage Cystar website pages, visual layouts, revision backups, and media assets.</p>
                </div>
                <button type="button" class="btn btn-banner" onclick="document.getElementById('btnOpenModal').click()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Create New Page
                </button>
            </div>

            <?php if ($flashMsg !== ''): ?>
                <div class="flash <?php echo $flashType; ?>">
                    <?php echo htmlspecialchars($flashMsg, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <!-- KPI Overview -->
            <section class="kpi-grid">
                <div class="kpi-card accent-blue">
                    <div>
                        <div class="kpi-label">Total Pages</div>
                        <div class="kpi-value" style="color:#1d4ed8;"><?php echo count($pages); ?></div>
                        <div class="kpi-sub">Published flat-file JSON</div>
                    </div>
                    <div class="kpi-icon blue">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    </div>
                </div>
                <div class="kpi-card accent-violet">
                    <div>
                        <div class="kpi-label">Revision Backups</div>
                        <div class="kpi-value" style="color:#6d28d9;"><?php echo $totalRevisions; ?></div>
                        <div class="kpi-sub">Auto-saved on every publish</div>
                    </div>
                    <div class="kpi-icon violet">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                    </div>
                </div>
                <div class="kpi-card accent-amber">
                    <div>
                        <div class="kpi-label">Media Assets</div>
                        <div class="kpi-value" style="color:#d97706;"><?php echo count($mediaFiles); ?></div>
                        <div class="kpi-sub">Stored in /uploads</div>
                    </div>
                    <div class="kpi-icon amber">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </div>
                </div>
                <div class="kpi-card accent-emerald">
                    <div>
                        <div class="kpi-label">Site Status</div>
                        <div class="kpi-value" style="font-size:20px;color:#059669;padding-top:4px;">Online</div>
                        <div class="kpi-sub">Zero-database engine</div>
                    </div>
                    <div class="kpi-icon emerald">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                </div>
            </section>

            <!-- Pages Panel -->
            <section class="panel" id="pages">
                <div class="panel-header">
                    <div class="panel-title-group">
                        <h2>Website Pages</h2>
                        <p>Select any page to launch the Cystar Visual Page Builder.</p>
                    </div>
                    <div class="search-box">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" id="pageSearch" placeholder="Search pages by title or slug...">
                    </div>
                </div>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Page Title</th>
                                <th>Slug</th>
                                <th>Status</th>
                                <th>Last Updated</th>
                                <th>Backups</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="pagesTableBody">
                            <?php foreach ($pages as $p): ?>
                                <?php
                                    $liveHref = $p['slug'] === 'home'
                                        ? '../index.php'
                                        : '../index.php?page=' . urlencode($p['slug']);
                                ?>
                                <tr data-search="<?php echo htmlspecialchars(strtolower($p['title'] . ' ' . $p['slug']), ENT_QUOTES, 'UTF-8'); ?>">
                                    <td>
                                        <div class="page-title-cell">
                                            <span><?php echo htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php if ($p['slug'] === 'home'): ?>
                                                <span class="home-tag">Primary</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="slug-pill">/<?php echo htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </td>
                                    <td>
                                        <span class="status-pill"><span class="status-dot"></span>Published</span>
                                    </td>
                                    <td style="color:var(--text-muted);">
                                        <?php echo htmlspecialchars($p['updated_at'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td style="color:var(--text-secondary);">
                                        <?php echo (int)$p['revisions']; ?> saved
                                    </td>
                                    <td>
                                        <div class="actions-cell" style="justify-content:flex-end;">
                                            <a class="btn btn-primary btn-sm" href="builder.php?page=<?php echo urlencode($p['slug']); ?>">
                                                Edit Visually
                                            </a>
                                            <a class="btn btn-sm" href="<?php echo $liveHref; ?>" target="_blank">
                                                Preview
                                            </a>
                                            <?php if ($p['slug'] !== 'home'): ?>
                                                <form method="POST" action="index.php" style="margin:0;" onsubmit="return confirm('Delete page &quot;<?php echo htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8'); ?>&quot;?');">
                                                    <input type="hidden" name="action" value="delete_page">
                                                    <input type="hidden" name="slug" value="<?php echo htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <button type="submit" class="btn btn-ghost-danger btn-sm">Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Media Library Panel -->
            <section class="panel" id="media">
                <div class="panel-header">
                    <div class="panel-title-group">
                        <h2>Media Library</h2>
                        <p>Images uploaded inside the Visual Builder are stored here.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <?php if (empty($mediaFiles)): ?>
                        <div class="empty-state">
                            No media assets uploaded yet. Double-click any image inside the Visual Builder to upload photos directly to Cystar.
                        </div>
                    <?php else: ?>
                        <div class="media-grid">
                            <?php foreach ($mediaFiles as $m): ?>
                                <div class="media-card">
                                    <div class="media-thumb">
                                        <img src="<?php echo htmlspecialchars($m['url'], ENT_QUOTES, 'UTF-8'); ?>" alt="">
                                    </div>
                                    <div class="media-info">
                                        <div class="media-name" title="<?php echo htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="media-meta"><?php echo $m['size']; ?> KB</div>
                                        <div class="media-actions">
                                            <button type="button" class="btn btn-sm" style="flex:1;" onclick="copyUrl('<?php echo htmlspecialchars($m['public_url'], ENT_QUOTES, 'UTF-8'); ?>')">Copy URL</button>
                                            <form method="POST" action="index.php" style="margin:0;" onsubmit="return confirm('Delete this image?');">
                                                <input type="hidden" name="action" value="delete_media">
                                                <input type="hidden" name="file" value="<?php echo htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <button type="submit" class="btn btn-ghost-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>

    <!-- Create New Page Modal -->
    <div class="modal-backdrop" id="createModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal">
            <div class="modal-header">
                <h3 id="modalTitle">Create New Cystar Page</h3>
                <button type="button" class="modal-close" id="btnCloseModal" aria-label="Close">&times;</button>
            </div>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="create_page">
                <div class="modal-body">
                    <div class="form-field">
                        <label for="newTitle">Page Title</label>
                        <input type="text" id="newTitle" name="title" placeholder="e.g. About Cystar" required>
                    </div>
                    <div class="form-field" style="margin-bottom:0;">
                        <label for="newSlug">URL Slug</label>
                        <input type="text" id="newSlug" name="slug" placeholder="e.g. about-cystar">
                        <div class="form-help">Creates the page and opens the Visual Builder where you can pick a template or add sections.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" id="btnCancelModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Page</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast" id="toast">Copied to clipboard</div>

    <script>
        // Modal controls
        const modal = document.getElementById('createModal');
        const openBtn = document.getElementById('btnOpenModal');
        const closeBtn = document.getElementById('btnCloseModal');
        const cancelBtn = document.getElementById('btnCancelModal');
        const titleInput = document.getElementById('newTitle');
        const slugInput = document.getElementById('newSlug');

        function openModal() {
            modal.classList.add('open');
            setTimeout(() => titleInput.focus(), 50);
        }
        function closeModal() {
            modal.classList.remove('open');
        }
        openBtn.addEventListener('click', openModal);
        closeBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });

        // Auto-generate slug
        let slugEdited = false;
        slugInput.addEventListener('input', () => { slugEdited = slugInput.value.trim() !== ''; });
        titleInput.addEventListener('input', () => {
            if (!slugEdited) {
                slugInput.value = titleInput.value
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
            }
        });

        // Live table search
        const searchInput = document.getElementById('pageSearch');
        const rows = document.querySelectorAll('#pagesTableBody tr');
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();
            rows.forEach(row => {
                const hay = row.getAttribute('data-search') || '';
                row.style.display = hay.includes(q) ? '' : 'none';
            });
        });

        // Copy media URL
        const toast = document.getElementById('toast');
        function copyUrl(url) {
            navigator.clipboard.writeText(url).then(() => {
                toast.textContent = 'Copied: ' + url;
                toast.classList.add('show');
                setTimeout(() => toast.classList.remove('show'), 2200);
            });
        }
    </script>
</body>
</html>
