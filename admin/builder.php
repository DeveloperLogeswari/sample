<?php
require_once __DIR__ . '/auth.php';
require_admin_login();

$rawType  = (string)($_GET['type'] ?? 'page');
$itemType = in_array($rawType, ['header', 'footer'], true) ? $rawType : 'page';
$pageSlug = sanitize_slug((string)($_GET['page'] ?? ($itemType === 'page' ? 'home' : 'default')));
$liveUrl  = $itemType !== 'page'
    ? '../index.php'
    : ($pageSlug === 'home' ? '../index.php' : '../index.php?page=' . urlencode($pageSlug));

// Collect all site pages, headers, or footers for the topbar Switcher
$allPages = [];
$scanFolder = $itemType === 'header' ? '/data/headers/*.json' : ($itemType === 'footer' ? '/data/footers/*.json' : '/data/pages/*.json');
$labelPrefix = $itemType === 'header' ? 'Header: ' : ($itemType === 'footer' ? 'Footer: ' : '');
foreach (glob(dirname(__DIR__) . $scanFolder) ?: [] as $pf) {
    $pslug = basename($pf, '.json');
    $pdec  = json_decode(file_get_contents($pf), true);
    $allPages[] = [
        'slug'  => $pslug,
        'label' => $labelPrefix . ucwords(str_replace('-', ' ', $pslug)),
        'title' => is_array($pdec) ? ($pdec['title'] ?? ucfirst($pslug)) : ucfirst($pslug)
    ];
}
usort($allPages, function ($a, $b) use ($itemType) {
    $first = $itemType === 'page' ? 'home' : 'default';
    if ($a['slug'] === $first) return -1;
    if ($b['slug'] === $first) return 1;
    return strcmp($a['slug'], $b['slug']);
});

// Pre-load all uploaded media assets so they are immediately available across every page in GrapesJS
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath  = preg_replace('#/admin$#', '', $scriptDir);
$uploadsUrlBase = rtrim($basePath, '/') . '/uploads/';
$preloadedAssets = [];
foreach (glob(dirname(__DIR__) . '/uploads/*.{jpg,jpeg,png,webp,gif,svg}', GLOB_BRACE) ?: [] as $imgPath) {
    $preloadedAssets[] = [
        'src'  => $uploadsUrlBase . basename($imgPath),
        'name' => basename($imgPath)
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cystar Visual Builder — <?php echo htmlspecialchars($pageSlug, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="https://unpkg.com/grapesjs/dist/css/grapes.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            height: 100%;
            overflow: hidden;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f6f8fb;
        }
        /* Topbar */
        .pb-topbar {
            height: 56px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 16px;
            gap: 12px;
            color: #0f172a;
        }
        .pb-topbar-left,
        .pb-topbar-center,
        .pb-topbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .pb-logo {
            font-weight: 800;
            font-size: 13.5px;
            letter-spacing: 0.4px;
            color: #2563eb;
            white-space: nowrap;
            padding: 0 4px;
        }
        .pb-title-input {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            border-radius: 7px;
            padding: 6px 10px;
            font-size: 13px;
            font-weight: 600;
            width: 220px;
            outline: none;
        }
        .pb-title-input:focus {
            border-color: #2563eb;
            background: #ffffff;
        }
        .pb-btn {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            border-radius: 7px;
            padding: 6px 11px;
            font-size: 12.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .pb-btn:hover { background: #f1f5f9; border-color: #94a3b8; color: #0f172a; }
        .pb-btn.is-active {
            background: #eff6ff;
            border-color: #2563eb;
            color: #2563eb;
        }
        .pb-btn-save {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
            font-weight: 700;
            padding: 7px 15px;
        }
        .pb-btn-save:hover { background: #1d4ed8; border-color: #1d4ed8; color: #ffffff; }
        .pb-rev-select {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #334155;
            border-radius: 7px;
            padding: 6px 8px;
            font-size: 12px;
            max-width: 160px;
        }
        .pb-page-select {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            border-radius: 7px;
            padding: 6px 10px;
            font-size: 12.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            max-width: 170px;
        }
        .pb-page-select:focus {
            outline: none;
            border-color: #2563eb;
        }

        /* Workspace Layout (Left Sidebar + GrapesJS Canvas) */
        .pb-workspace {
            display: flex;
            height: calc(100vh - 56px);
            width: 100%;
            position: relative;
        }
        .pb-left-panel {
            width: 280px;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            transition: width 0.2s ease, opacity 0.2s ease;
            overflow: hidden;
        }
        .pb-left-panel.collapsed {
            width: 0;
            border-right: none;
            opacity: 0;
        }
        .pb-left-body {
            flex: 1;
            overflow-y: auto;
            padding: 14px;
        }
        .pb-left-group-title {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #2563eb;
            margin: 14px 0 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .pb-left-group-title:first-child { margin-top: 0; }
        .pb-left-dd {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
            margin-bottom: 10px;
            overflow: hidden;
        }
        .pb-left-dd-head {
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 12px;
            background: #f8fafc;
            cursor: pointer;
            user-select: none;
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .pb-left-dd-head::-webkit-details-marker { display: none; }
        .pb-left-dd-head:hover {
            background: #eff6ff;
            color: #2563eb;
        }
        .pb-left-dd[open] .pb-left-dd-head {
            background: #eff6ff;
            color: #1d4ed8;
            border-bottom: 1px solid #dbeafe;
        }
        .pb-left-dd-chevron {
            transition: transform 0.18s ease;
            color: #64748b;
            flex-shrink: 0;
        }
        .pb-left-dd[open] .pb-left-dd-chevron {
            transform: rotate(180deg);
            color: #2563eb;
        }
        .pb-left-dd-body {
            padding: 10px;
            background: #ffffff;
        }
        /* Elementor-Style 2-Column Widget Grid */
        .pb-widget-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
        }
        .pb-widget-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 12px 8px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            color: #1e293b;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            text-align: center;
        }
        .pb-widget-tile svg {
            color: #475569;
            transition: color 0.15s ease, transform 0.15s ease;
        }
        .pb-widget-tile:hover {
            border-color: #2563eb;
            background: #eff6ff;
            color: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.1);
        }
        .pb-widget-tile:hover svg {
            color: #2563eb;
            transform: scale(1.08);
        }
        .pb-tpl-mini-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 14px;
        }
        .pb-tpl-mini {
            border: 1px solid #dbeafe;
            background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
            border-radius: 9px;
            padding: 9px 10px;
            text-align: left;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s ease;
        }
        .pb-tpl-mini:hover {
            border-color: #2563eb;
            background: #dbeafe;
            transform: translateY(-1px);
        }
        .pb-tpl-mini strong {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 2px;
        }
        .pb-tpl-mini span {
            font-size: 10.5px;
            color: #475569;
            display: block;
        }
        .pb-item-card {
            width: 100%;
            text-align: left;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #2563eb;
            border-radius: 8px;
            padding: 8px 10px;
            margin-bottom: 7px;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s ease;
            display: block;
        }
        .pb-item-card:hover {
            border-color: #2563eb;
            background: #f8fbff;
            box-shadow: 0 3px 10px rgba(37, 99, 235, 0.08);
            transform: translateY(-1px);
        }
        .pb-item-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
        }
        .pb-item-badge {
            font-size: 10px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 999px;
            background: #eff6ff;
            color: #2563eb;
        }
        .pb-item-desc {
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
            line-height: 1.35;
        }

        /* Canvas container + Empty-Page Template Picker Overlay */
        .pb-canvas-wrap {
            flex: 1;
            position: relative;
            min-width: 0;
            height: 100%;
        }
        #gjs {
            height: 100%;
            width: 100%;
        }
        .pb-empty-picker {
            position: absolute;
            inset: 0;
            background: rgba(246, 248, 251, 0.96);
            z-index: 30;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 28px;
            overflow-y: auto;
        }
        .pb-empty-picker.visible { display: flex; }
        .pb-picker-box {
            max-width: 760px;
            width: 100%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
        }
        .pb-picker-box h2 {
            margin: 0 0 6px;
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
        }
        .pb-picker-box p {
            margin: 0 0 22px;
            font-size: 14px;
            color: #64748b;
        }
        .pb-picker-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }
        .pb-tpl-card {
            text-align: left;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s ease;
        }
        .pb-tpl-card:hover {
            border-color: #2563eb;
            background: #eff6ff;
            transform: translateY(-2px);
        }
        .pb-tpl-preview {
            height: 58px;
            border-radius: 8px;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 60%, #38bdf8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.6px;
        }
        .pb-tpl-card h4 {
            margin: 0 0 4px;
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }
        .pb-tpl-card span {
            font-size: 12px;
            color: #64748b;
            line-height: 1.4;
            display: block;
        }

        .pb-toast {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%) translateY(80px);
            background: #0f172a;
            color: #f8fafc;
            padding: 10px 18px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.3);
            transition: transform 0.22s ease;
            z-index: 99999;
        }
        .pb-toast.show { transform: translateX(-50%) translateY(0); }

        /* Clean, User-Friendly Light Theme for GrapesJS Right Panel */
        .gjs-one-bg { background-color: #ffffff; }
        .gjs-two-color { color: #334155; }
        .gjs-three-bg { background-color: #2563eb; color: #ffffff; }
        .gjs-four-color, .gjs-four-color-h:hover { color: #2563eb; }

        .gjs-pn-views-container {
            width: 290px !important;
            background: #ffffff !important;
            border-left: 1px solid #e2e8f0 !important;
            padding: 108px 0 0 !important;
            box-shadow: -2px 0 12px rgba(15, 23, 42, 0.04);
        }
        .gjs-pn-views {
            width: 290px !important;
            height: 46px !important;
            background: #f8fafc !important;
            border-bottom: 1px solid #e2e8f0 !important;
            border-left: 1px solid #e2e8f0 !important;
            padding: 4px 6px !important;
        }
        /* Friendly Selected-Element Status Bar inside Right Panel */
        .pb-selected-bar {
            position: absolute;
            top: 46px;
            right: 0;
            width: 290px;
            height: 62px;
            background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 100%);
            border-left: 1px solid #e2e8f0;
            border-bottom: 1px solid #dbeafe;
            padding: 8px 12px;
            z-index: 15;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 5px;
        }
        .pb-sel-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .pb-sel-name {
            font-size: 12px;
            font-weight: 700;
            color: #1e3a8a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pb-sel-actions {
            display: flex;
            gap: 5px;
        }
        .pb-sel-btn {
            border: 1px solid #bfdbfe;
            background: #ffffff;
            color: #1d4ed8;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 7px;
            border-radius: 5px;
            cursor: pointer;
        }
        .pb-sel-btn:hover { background: #dbeafe; }
        .pb-sel-btn.danger {
            border-color: #fecaca;
            color: #dc2626;
        }
        .pb-sel-btn.danger:hover { background: #fee2e2; }
        .pb-sel-hint {
            font-size: 11px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        /* Right-Side Direct Image Changer (auto-shown when any Image is selected) */
        @keyframes pbBuilderSpin { to { transform: rotate(360deg); } }
        .pb-img-active .pb-selected-bar {
            height: 222px;
            justify-content: flex-start;
            padding: 10px 12px;
            gap: 8px;
        }
        .pb-img-active .gjs-pn-views-container {
            padding-top: 268px !important;
        }
        .pb-sel-img-box {
            display: none;
            flex-direction: column;
            gap: 8px;
            margin-top: 2px;
        }
        .pb-img-active .pb-sel-img-box { display: flex; }
        .pb-img-active .pb-sel-hint { display: none; }
        .pb-sel-img-preview {
            position: relative;
            width: 100%;
            height: 116px;
            border-radius: 9px;
            overflow: hidden;
            border: 1.5px dashed #93c5fd;
            background: #ffffff;
            cursor: pointer;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .pb-sel-img-preview:hover,
        .pb-sel-img-preview.drag-over {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        }
        .pb-sel-img-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .pb-sel-img-overlay {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.56);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            font-size: 11.5px;
            font-weight: 700;
            opacity: 0;
            transition: opacity 0.16s ease;
        }
        .pb-sel-img-preview:hover .pb-sel-img-overlay,
        .pb-sel-img-preview.drag-over .pb-sel-img-overlay { opacity: 1; }
        .pb-sel-img-plus {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            background: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .pb-sel-img-loading {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.8);
            color: #ffffff;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 700;
            z-index: 4;
        }
        .pb-sel-img-preview.is-loading .pb-sel-img-loading { display: flex; }
        .pb-sel-img-spinner {
            width: 22px;
            height: 22px;
            border: 2.5px solid rgba(255, 255, 255, 0.3);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: pbBuilderSpin 0.7s linear infinite;
        }
        .pb-sel-img-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
        }
        .pb-sel-img-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 7px 8px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .pb-sel-img-btn:hover { background: #f1f5f9; border-color: #94a3b8; }
        .pb-sel-img-btn.primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }
        .pb-sel-img-btn.primary:hover { background: #1d4ed8; }

        /* Right-Side Live Style Inspector (shows existing text, size, color & background) */
        .pb-style-active .pb-selected-bar {
            height: auto;
            justify-content: flex-start;
            padding: 10px 12px;
            gap: 8px;
        }
        .pb-qs-textarea {
            width: 100%;
            min-height: 54px;
            max-height: 110px;
            resize: vertical;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 6px 8px;
            font-family: inherit;
            font-size: 12px;
            line-height: 1.4;
            color: #0f172a;
            background: #ffffff;
            outline: none;
        }
        .pb-qs-textarea:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.14);
        }
        .pb-sel-style-box {
            display: none;
            flex-direction: column;
            gap: 8px;
            margin-top: 2px;
        }
        .pb-style-active .pb-sel-style-box { display: flex; }
        .pb-style-active .pb-sel-hint { display: none; }
        .pb-qs-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .pb-qs-field {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .pb-qs-label {
            font-size: 10.5px;
            font-weight: 700;
            color: #475569;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .pb-qs-color-wrap {
            display: flex;
            align-items: center;
            gap: 5px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 3px 6px;
            height: 32px;
        }
        .pb-qs-color-wrap input[type="color"] {
            width: 22px;
            height: 22px;
            border: none;
            padding: 0;
            background: none;
            cursor: pointer;
            border-radius: 4px;
            flex-shrink: 0;
        }
        .pb-qs-hex {
            width: 100%;
            min-width: 0;
            border: none;
            outline: none;
            font-size: 11px;
            font-weight: 600;
            font-family: ui-monospace, Menlo, Consolas, monospace;
            color: #0f172a;
            background: transparent;
        }
        .pb-qs-clear {
            border: none;
            background: #f1f5f9;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            border-radius: 4px;
            padding: 1px 5px;
            cursor: pointer;
            flex-shrink: 0;
        }
        .pb-qs-clear:hover { background: #fee2e2; color: #dc2626; }
        .pb-qs-stepper {
            display: flex;
            align-items: center;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            height: 32px;
            overflow: hidden;
        }
        .pb-qs-step-btn {
            width: 28px;
            height: 100%;
            border: none;
            background: #f8fafc;
            color: #0f172a;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            flex-shrink: 0;
        }
        .pb-qs-step-btn:hover { background: #e0e7ff; color: #2563eb; }
        .pb-qs-size-input {
            width: 100%;
            min-width: 0;
            border: none;
            outline: none;
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
            font-family: inherit;
        }
        .pb-qs-unit {
            font-size: 10.5px;
            font-weight: 600;
            color: #64748b;
            padding-right: 4px;
        }
        .pb-qs-select {
            width: 100%;
            height: 32px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #ffffff;
            color: #0f172a;
            font-size: 11.5px;
            font-weight: 600;
            font-family: inherit;
            padding: 0 6px;
            outline: none;
        }
        .pb-qs-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }
        .pb-qs-align-group {
            display: flex;
            gap: 4px;
        }
        .pb-qs-align-btn {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 6px;
            cursor: pointer;
        }
        .pb-qs-align-btn.active,
        .pb-qs-align-btn:hover {
            border-color: #2563eb;
            background: #eff6ff;
            color: #2563eb;
        }
        /* Elementor-Style Section & Inner-Section Layout Controls */
        .pb-qs-layout-box {
            display: none;
            flex-direction: column;
            gap: 7px;
            padding-top: 7px;
            border-top: 1px solid #dbeafe;
        }
        .pb-qs-layout-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }
        .pb-qs-seg {
            display: inline-flex;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            overflow: hidden;
        }
        .pb-qs-seg button {
            border: none;
            background: transparent;
            color: #475569;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 8px;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .pb-qs-seg button:not(:last-child) { border-right: 1px solid #e2e8f0; }
        .pb-qs-seg button:hover { background: #eff6ff; color: #2563eb; }
        .pb-qs-seg button.active { background: #2563eb; color: #ffffff; }
        .pb-qs-width-ctrl {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .pb-qs-range {
            flex: 1;
            min-width: 0;
            accent-color: #2563eb;
            cursor: pointer;
        }
        .pb-qs-winput-wrap {
            display: flex;
            align-items: center;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow: hidden;
            height: 26px;
            flex-shrink: 0;
        }
        .pb-qs-winput {
            width: 48px;
            border: none;
            outline: none;
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            color: #0f172a;
            font-family: inherit;
        }
        .pb-qs-wunit {
            border: none;
            border-left: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #1d4ed8;
            font-size: 10.5px;
            font-weight: 700;
            padding: 0 5px;
            height: 100%;
            cursor: pointer;
            font-family: inherit;
        }
        .pb-qs-wunit:hover { background: #eff6ff; }
        .pb-qs-inner-btn {
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 7px;
            border: 1px dashed #2563eb;
            background: #eff6ff;
            color: #1d4ed8;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .pb-qs-inner-btn:hover { background: #2563eb; color: #ffffff; }
        .pb-bg-mini-actions {
            display: flex;
            gap: 5px;
            align-items: center;
        }
        .pb-bg-mini-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 4px 8px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .pb-bg-mini-btn:hover { background: #eff6ff; border-color: #2563eb; color: #1d4ed8; }
        .pb-bg-mini-btn.primary { background: #2563eb; border-color: #2563eb; color: #ffffff; }
        .pb-bg-mini-btn.primary:hover { background: #1d4ed8; color: #ffffff; }
        /* Make GrapesJS built-in Color Picker Swatch crisp and visible */
        .gjs-field-colorp {
            border-left: 1px solid #cbd5e1 !important;
            background: #f8fafc !important;
            cursor: pointer !important;
        }
        .gjs-field-color-picker {
            border-radius: 4px !important;
            box-shadow: inset 0 0 0 1px rgba(15, 23, 42, 0.2) !important;
        }
        .gjs-sm-property__background-image .gjs-field {
            display: flex !important;
            align-items: center;
            gap: 4px;
        }

        /* Elementor-Style Floating "+ Add Section" Structure Bar at Bottom of Canvas */
        .pb-el-addbar {
            position: absolute;
            left: calc((100% - 290px) / 2);
            bottom: 14px;
            transform: translateX(-50%);
            z-index: 18;
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(15, 23, 42, 0.92);
            backdrop-filter: blur(8px);
            padding: 6px 8px;
            border-radius: 999px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .pb-el-addbar-label {
            color: #94a3b8;
            font-size: 11px;
            font-weight: 700;
            padding: 0 6px 0 8px;
            letter-spacing: 0.3px;
            white-space: nowrap;
        }
        .pb-el-struct-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 11px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.08);
            color: #f8fafc;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .pb-el-struct-btn:hover {
            background: #2563eb;
            border-color: #3b82f6;
            color: #ffffff;
            transform: translateY(-1px);
        }

        /* Elementor-Style Top-Center Floating Handle Above Each Section */
        .pb-sec-handle {
            position: absolute;
            z-index: 25;
            display: none;
            align-items: center;
            gap: 2px;
            background: #2563eb;
            color: #ffffff;
            padding: 3px 5px;
            border-radius: 8px 8px 0 0;
            box-shadow: 0 -2px 12px rgba(37, 99, 235, 0.28);
            transform: translate(-50%, -100%);
            pointer-events: auto;
            white-space: nowrap;
        }
        .pb-sec-handle.visible { display: inline-flex; }
        .pb-sec-hbtn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            border: none;
            background: transparent;
            color: #ffffff;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 7px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.14s ease;
        }
        .pb-sec-hbtn:hover { background: rgba(255, 255, 255, 0.2); }
        .pb-sec-hbtn.danger:hover { background: #dc2626; }
        .pb-sec-hsep {
            width: 1px;
            height: 14px;
            background: rgba(255, 255, 255, 0.28);
            margin: 0 1px;
        }
        .pb-sec-popover {
            position: absolute;
            top: calc(100% + 4px);
            left: 50%;
            transform: translateX(-50%);
            background: #0f172a;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 10px;
            padding: 6px;
            display: none;
            align-items: center;
            gap: 5px;
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.32);
        }
        .pb-sec-popover.open { display: inline-flex; }
        .gjs-pn-views .gjs-pn-buttons {
            display: grid !important;
            grid-template-columns: repeat(4, 1fr);
            gap: 4px;
            width: 100%;
        }
        .gjs-pn-views .gjs-pn-btn {
            font-size: 11px !important;
            font-weight: 700 !important;
            font-family: 'Inter', sans-serif !important;
            padding: 6px 4px !important;
            border-radius: 7px !important;
            color: #475569 !important;
            height: 36px !important;
            display: flex !important;
            align-items: center;
            justify-content: center;
            gap: 4px;
            margin: 0 !important;
        }
        .gjs-pn-views .gjs-pn-btn:hover {
            background: #e2e8f0 !important;
            color: #0f172a !important;
        }
        .gjs-pn-views .gjs-pn-btn.gjs-pn-active {
            background: #eff6ff !important;
            color: #2563eb !important;
            box-shadow: inset 0 0 0 1px #bfdbfe !important;
        }
        .gjs-cv-canvas {
            width: calc(100% - 290px) !important;
            top: 0 !important;
            height: 100% !important;
            background: #eef2f7 !important;
        }
        .gjs-pn-options, .gjs-pn-commands, .gjs-pn-devices-c {
            display: none !important;
        }

        /* Hide confusing developer CSS Classes / State bar */
        .gjs-clm-tags { display: none !important; }

        /* Friendly Accordion Sectors */
        .gjs-sm-sector {
            border-bottom: 1px solid #e2e8f0 !important;
        }
        .gjs-sm-sector-title {
            background: #f8fafc !important;
            color: #0f172a !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            padding: 12px 14px !important;
            border-bottom: 1px solid #f1f5f9 !important;
            letter-spacing: 0 !important;
        }
        .gjs-sm-sector-title:hover {
            background: #f1f5f9 !important;
        }
        .gjs-sm-properties {
            padding: 12px 14px !important;
            background: #ffffff !important;
        }
        .gjs-sm-property {
            margin-bottom: 12px !important;
            padding: 0 4px !important;
        }
        .gjs-sm-label {
            font-family: 'Inter', sans-serif !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            color: #475569 !important;
            margin-bottom: 5px !important;
        }
        .gjs-field {
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 7px !important;
            color: #0f172a !important;
            box-shadow: none !important;
        }
        .gjs-field:focus-within {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12) !important;
        }
        .gjs-field input,
        .gjs-field select {
            color: #0f172a !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 12.5px !important;
            padding: 6px 8px !important;
        }
        .gjs-field-select select {
            padding-right: 24px !important;
        }
        .gjs-d-s-arrow {
            border-top-color: #64748b !important;
            right: 8px !important;
        }
        .gjs-btn-prim {
            background: #eff6ff !important;
            color: #2563eb !important;
            border: 1px solid #bfdbfe !important;
            border-radius: 7px !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 12.5px !important;
            font-weight: 600 !important;
            padding: 7px 12px !important;
        }
        .gjs-btn-prim:hover {
            background: #dbeafe !important;
        }
        .gjs-trt-traits {
            padding: 12px 14px !important;
        }
        .gjs-trt-trait {
            margin-bottom: 12px !important;
        }
        .gjs-trt-trait .gjs-label-wrp {
            width: 100% !important;
            margin-bottom: 5px !important;
        }
        .gjs-trt-trait .gjs-field-wrp {
            width: 100% !important;
        }
        .gjs-trt-trait .gjs-label {
            font-family: 'Inter', sans-serif !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            color: #475569 !important;
        }
        .gjs-block {
            background: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 9px !important;
            color: #0f172a !important;
            box-shadow: none !important;
            min-height: 62px !important;
        }
        .gjs-block:hover {
            border-color: #2563eb !important;
            background: #eff6ff !important;
            color: #2563eb !important;
        }
        .gjs-block-category .gjs-title {
            background: #f8fafc !important;
            color: #0f172a !important;
            border-bottom: 1px solid #e2e8f0 !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 12.5px !important;
            font-weight: 700 !important;
        }
        .gjs-layer-title {
            background: #ffffff !important;
            border-bottom: 1px solid #f1f5f9 !important;
            color: #334155 !important;
        }
        .gjs-layer.gjs-selected > .gjs-layer-title {
            background: #eff6ff !important;
            color: #2563eb !important;
        }
        /* Icon / SVG Picker Modal */
        .pb-svg-modal-bg {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(3px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 99998;
            padding: 20px;
        }
        .pb-svg-modal-bg.open { display: flex; }
        .pb-svg-modal {
            width: 100%;
            max-width: 580px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 24px 50px rgba(15, 23, 42, 0.2);
            overflow: hidden;
            color: #0f172a;
        }
        .pb-svg-mhead {
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .pb-svg-mhead h3 { margin: 0; font-size: 16px; font-weight: 700; }
        .pb-svg-mclose {
            background: none;
            border: none;
            font-size: 22px;
            color: #64748b;
            cursor: pointer;
            line-height: 1;
        }
        .pb-svg-mbody { padding: 18px 20px; max-height: 75vh; overflow-y: auto; }
        .pb-icon-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 8px;
            margin-bottom: 18px;
        }
        .pb-icon-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 10px 6px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            color: #1e293b;
            cursor: pointer;
            font-family: inherit;
            font-size: 10.5px;
            font-weight: 600;
            transition: all 0.15s ease;
        }
        .pb-icon-btn:hover {
            border-color: #2563eb;
            background: #eff6ff;
            color: #2563eb;
            transform: translateY(-1px);
        }
        .pb-svg-code {
            width: 100%;
            height: 96px;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-family: ui-monospace, Menlo, Consolas, monospace;
            font-size: 12px;
            color: #0f172a;
            resize: vertical;
            outline: none;
        }
        .pb-svg-code:focus { border-color: #2563eb; }
        .pb-svg-mfoot {
            margin-top: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="pb-topbar">
        <div class="pb-topbar-left">
            <a class="pb-btn" href="index.php">&larr; Dashboard</a>
            <button type="button" class="pb-btn is-active" id="btnToggleLeft" title="Show/Hide Sections & Templates">&#9776; Sections</button>
            <select id="pageSwitcher" class="pb-page-select" title="Switch <?php echo htmlspecialchars($itemType, ENT_QUOTES, 'UTF-8'); ?> to edit" onchange="if(this.value) window.location.href='builder.php?<?php echo $itemType !== 'page' ? 'type=' . urlencode($itemType) . '&' : ''; ?>page=' + encodeURIComponent(this.value);">
                <?php foreach ($allPages as $ap): ?>
                    <option value="<?php echo htmlspecialchars($ap['slug'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $ap['slug'] === $pageSlug ? 'selected' : ''; ?>>
                        &#9733; <?php echo htmlspecialchars($ap['label'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" id="pageTitle" class="pb-title-input" placeholder="Page Title">
        </div>

        <div class="pb-topbar-center">
            <button type="button" class="pb-btn is-active" data-device="Desktop">Desktop</button>
            <button type="button" class="pb-btn" data-device="Tablet">Tablet</button>
            <button type="button" class="pb-btn" data-device="Mobile">Mobile</button>
            <button type="button" class="pb-btn" id="btnBgImage" title="Set background image for selected section">&#128444; BG Image</button>
            <button type="button" class="pb-btn" id="btnChangeSvg" title="Change selected SVG icon">&#9733; Icon / SVG</button>
            <button type="button" class="pb-btn" id="btnUndo" title="Undo">&#8630;</button>
            <button type="button" class="pb-btn" id="btnRedo" title="Redo">&#8631;</button>
        </div>

        <div class="pb-topbar-right">
            <select id="revSelect" class="pb-rev-select" title="Restore previous backup">
                <option value="">Revisions (0)</option>
            </select>
            <a class="pb-btn" href="<?php echo $liveUrl; ?>" target="_blank">View Live &#8599;</a>
            <button type="button" class="pb-btn pb-btn-save" id="btnSave">Save &amp; Publish</button>
        </div>
    </div>

    <div class="pb-workspace">
        <!-- Left Sidebar: Elementor-Style Widgets + Collapsible Dropdowns -->
        <aside class="pb-left-panel" id="leftPanel">
            <div class="pb-left-body">
                <details class="pb-left-dd" open>
                    <summary class="pb-left-dd-head">
                        <span>Widgets</span>
                        <svg class="pb-left-dd-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                    </summary>
                    <div class="pb-left-dd-body">
                        <div class="pb-widget-grid" id="widgetList"></div>
                    </div>
                </details>

                <details class="pb-left-dd">
                    <summary class="pb-left-dd-head">
                        <span>+ Add Section</span>
                        <svg class="pb-left-dd-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                    </summary>
                    <div class="pb-left-dd-body">
                        <div id="sectionList"></div>
                    </div>
                </details>

                <details class="pb-left-dd">
                    <summary class="pb-left-dd-head">
                        <span>Page Templates</span>
                        <svg class="pb-left-dd-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                    </summary>
                    <div class="pb-left-dd-body">
                        <div class="pb-tpl-mini-grid" id="templateList" style="margin-bottom:0;"></div>
                    </div>
                </details>
            </div>
        </aside>

        <!-- GrapesJS Visual Canvas + Empty Page Template Picker -->
        <div class="pb-canvas-wrap">
            <div id="gjs"></div>

            <!-- Friendly "Currently Editing" Helper Bar at top of Right Panel -->
            <div class="pb-selected-bar" id="selectedBar">
                <div class="pb-sel-row">
                    <span class="pb-sel-name" id="selName">Click any item on the page</span>
                    <div class="pb-sel-actions" id="selActions" style="display:none;">
                        <button type="button" class="pb-sel-btn" id="selBtnSvg" title="Change SVG Icon" style="display:none;background:#eff6ff;border-color:#4f46e5;color:#4f46e5;">SVG</button>
                        <button type="button" class="pb-sel-btn" id="selBtnBg" title="Change Background Photo">BG</button>
                        <button type="button" class="pb-sel-btn" id="selBtnDup" title="Duplicate Selected">Copy</button>
                        <button type="button" class="pb-sel-btn danger" id="selBtnDel" title="Delete Selected">Del</button>
                    </div>
                </div>
                <div class="pb-sel-hint" id="selHint">Tip: Use Style for colors &amp; Motion for Parallax / Scroll FX</div>

                <!-- Right-Side Direct Image Upload & Library Swapper (shown when an Image is selected) -->
                <div class="pb-sel-img-box" id="selImgBox">
                    <input type="file" id="selImgFileInput" accept=".jpg,.jpeg,.png,.webp,.gif,.svg,image/*" style="display:none;">
                    <div class="pb-sel-img-preview" id="selImgPreviewWrap" title="Click or drag &amp; drop a new photo to replace">
                        <img id="selImgPreview" src="" alt="Selected photo">
                        <div class="pb-sel-img-overlay">
                            <div class="pb-sel-img-plus">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </div>
                            <span>Click or Drop New Photo</span>
                        </div>
                        <div class="pb-sel-img-loading">
                            <div class="pb-sel-img-spinner"></div>
                            <span id="selImgLoadText">Uploading...</span>
                        </div>
                    </div>
                    <div class="pb-sel-img-actions">
                        <button type="button" class="pb-sel-img-btn primary" id="selBtnUploadImg">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Upload Photo
                        </button>
                        <button type="button" class="pb-sel-img-btn" id="selBtnLibImg">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                            Library
                        </button>
                    </div>
                </div>

                <!-- Right-Side Live Quick Style Inspector (shows existing text, size, color & background) -->
                <div class="pb-sel-style-box" id="selStyleBox">
                    <div class="pb-qs-field" id="qsTextField" style="display:none;">
                        <span class="pb-qs-label">Text Content</span>
                        <textarea id="qsTextContent" class="pb-qs-textarea" placeholder="Type text here..."></textarea>
                    </div>
                    <div class="pb-qs-grid">
                        <div class="pb-qs-field">
                            <span class="pb-qs-label">Text Color</span>
                            <div class="pb-qs-color-wrap">
                                <input type="color" id="qsTextColor" value="#0f172a" title="Pick text color">
                                <input type="text" id="qsTextColorHex" class="pb-qs-hex" value="#0f172a" maxlength="7">
                            </div>
                        </div>
                        <div class="pb-qs-field">
                            <span class="pb-qs-label">Background</span>
                            <div class="pb-qs-color-wrap">
                                <input type="color" id="qsBgColor" value="#ffffff" title="Pick background color">
                                <input type="text" id="qsBgColorHex" class="pb-qs-hex" value="none" maxlength="11">
                                <button type="button" class="pb-qs-clear" id="qsBgClear" title="Transparent background">&times;</button>
                            </div>
                        </div>
                        <div class="pb-qs-field">
                            <span class="pb-qs-label">Frame / Border</span>
                            <div class="pb-qs-color-wrap">
                                <input type="color" id="qsBorderColor" value="#cbd5e1" title="Pick border / frame color">
                                <input type="text" id="qsBorderColorHex" class="pb-qs-hex" value="none" maxlength="11">
                                <button type="button" class="pb-qs-clear" id="qsBorderClear" title="Remove border color">&times;</button>
                            </div>
                        </div>
                        <div class="pb-qs-field">
                            <span class="pb-qs-label">Text Size</span>
                            <div class="pb-qs-stepper">
                                <button type="button" class="pb-qs-step-btn" id="qsSizeMinus" title="Decrease font size">&minus;</button>
                                <input type="number" id="qsFontSize" class="pb-qs-size-input" min="8" max="160" value="16">
                                <span class="pb-qs-unit">px</span>
                                <button type="button" class="pb-qs-step-btn" id="qsSizePlus" title="Increase font size">+</button>
                            </div>
                        </div>
                        <div class="pb-qs-field">
                            <span class="pb-qs-label">Weight</span>
                            <select id="qsFontWeight" class="pb-qs-select">
                                <option value="400">Regular (400)</option>
                                <option value="500">Medium (500)</option>
                                <option value="600">SemiBold (600)</option>
                                <option value="700">Bold (700)</option>
                                <option value="800">ExtraBold (800)</option>
                            </select>
                        </div>
                    </div>
                    <div class="pb-qs-bottom">
                        <div class="pb-qs-align-group">
                            <button type="button" class="pb-qs-align-btn" data-qs-align="left">Left</button>
                            <button type="button" class="pb-qs-align-btn" data-qs-align="center">Center</button>
                            <button type="button" class="pb-qs-align-btn" data-qs-align="right">Right</button>
                        </div>
                        <button type="button" class="pb-sel-btn" id="qsResetBtn" title="Reset style edits on this element">Reset</button>
                    </div>

                    <!-- Button Hover Colors (shown automatically when any Button / Link is selected) -->
                    <div class="pb-qs-layout-box" id="qsBtnHoverBox">
                        <div class="pb-qs-grid">
                            <div class="pb-qs-field">
                                <span class="pb-qs-label">Hover BG</span>
                                <div class="pb-qs-color-wrap">
                                    <input type="color" id="qsHoverBg" value="#1d4ed8" title="Pick button hover background color">
                                    <input type="text" id="qsHoverBgHex" class="pb-qs-hex" value="#1d4ed8" maxlength="7">
                                </div>
                            </div>
                            <div class="pb-qs-field">
                                <span class="pb-qs-label">Hover Text</span>
                                <div class="pb-qs-color-wrap">
                                    <input type="color" id="qsHoverText" value="#ffffff" title="Pick button hover text color">
                                    <input type="text" id="qsHoverTextHex" class="pb-qs-hex" value="#ffffff" maxlength="7">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Elementor-Style Section & Inner-Section Layout Controls -->
                    <div class="pb-qs-layout-box" id="qsLayoutBox">
                        <div class="pb-qs-layout-row">
                            <span class="pb-qs-label">Width</span>
                            <div class="pb-qs-seg">
                                <button type="button" data-qs-width="boxed">Boxed</button>
                                <button type="button" data-qs-width="full">Full Width</button>
                            </div>
                        </div>
                        <div class="pb-qs-width-ctrl">
                            <input type="range" id="qsWidthRange" class="pb-qs-range" min="320" max="1920" step="10" value="1180" title="Drag to adjust section width">
                            <div class="pb-qs-winput-wrap">
                                <input type="number" id="qsWidthVal" class="pb-qs-winput" min="20" max="2400" value="1180">
                                <button type="button" id="qsWidthUnit" class="pb-qs-wunit" title="Click to toggle px / %">px</button>
                            </div>
                        </div>
                        <div class="pb-qs-layout-row">
                            <span class="pb-qs-label">Columns</span>
                            <div class="pb-qs-seg">
                                <button type="button" data-qs-cols="1">1</button>
                                <button type="button" data-qs-cols="2">2</button>
                                <button type="button" data-qs-cols="3">3</button>
                                <button type="button" data-qs-cols="4">4</button>
                            </div>
                        </div>
                        <div class="pb-qs-layout-row">
                            <span class="pb-qs-label">Padding</span>
                            <div class="pb-qs-seg">
                                <button type="button" data-qs-pad="0px">0</button>
                                <button type="button" data-qs-pad="32px">S</button>
                                <button type="button" data-qs-pad="64px">M</button>
                                <button type="button" data-qs-pad="96px">L</button>
                            </div>
                        </div>
                        <div class="pb-qs-layout-row">
                            <span class="pb-qs-label">BG Photo</span>
                            <div class="pb-bg-mini-actions">
                                <input type="file" id="qsBgFileInput" accept=".jpg,.jpeg,.png,.webp,.gif,.svg,image/*" style="display:none;">
                                <button type="button" class="pb-bg-mini-btn primary" id="qsBgUploadBtn" title="Upload background photo from computer">+ Upload</button>
                                <button type="button" class="pb-bg-mini-btn" id="qsBgLibBtn" title="Choose background photo from Library">Library</button>
                                <button type="button" class="pb-bg-mini-btn" id="qsBgImgClearBtn" title="Remove background photo">&times;</button>
                            </div>
                        </div>
                        <button type="button" class="pb-qs-inner-btn" id="qsAddInnerSecBtn">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Add Inner Section
                        </button>
                    </div>
                </div>
            </div>

            <!-- Elementor-Style Top-Center Section Handle (floats above hovered/selected section, never saved in HTML) -->
            <div class="pb-sec-handle" id="pbSecHandle">
                <button type="button" class="pb-sec-hbtn" id="pbSecAddAboveBtn" title="Add a new section above this section">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Add
                </button>
                <span class="pb-sec-hsep"></span>
                <button type="button" class="pb-sec-hbtn" id="pbSecInnerBtn" title="Add Inner Section inside this section">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
                    Inner Section
                </button>
                <span class="pb-sec-hsep"></span>
                <button type="button" class="pb-sec-hbtn" id="pbSecDupBtn" title="Duplicate section">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                </button>
                <button type="button" class="pb-sec-hbtn danger" id="pbSecDelBtn" title="Delete section">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
                <div class="pb-sec-popover" id="pbSecAddPopover">
                    <button type="button" class="pb-el-struct-btn" data-sec-above="full">Full Width</button>
                    <button type="button" class="pb-el-struct-btn" data-sec-above="1">1 Col</button>
                    <button type="button" class="pb-el-struct-btn" data-sec-above="2">2 Cols</button>
                    <button type="button" class="pb-el-struct-btn" data-sec-above="3">3 Cols</button>
                    <button type="button" class="pb-el-struct-btn" data-sec-above="4">4 Cols</button>
                </div>
            </div>

            <!-- Elementor-Style Bottom Canvas "+ Add Section" Structure Bar -->
            <div class="pb-el-addbar" aria-label="Add new section structure">
                <span class="pb-el-addbar-label">+ SECTION</span>
                <button type="button" class="pb-el-struct-btn" data-el-struct="full">Full Width</button>
                <button type="button" class="pb-el-struct-btn" data-el-struct="1">1 Col</button>
                <button type="button" class="pb-el-struct-btn" data-el-struct="2">2 Cols</button>
                <button type="button" class="pb-el-struct-btn" data-el-struct="3">3 Cols</button>
                <button type="button" class="pb-el-struct-btn" data-el-struct="4">4 Cols</button>
            </div>

            <div class="pb-empty-picker" id="emptyPicker">
                <div class="pb-picker-box">
                    <h2>Start designing your Cystar page</h2>
                    <p>Pick a ready-made template below, or start blank and click <strong>+ Add Section</strong> on the left.</p>
                    <div class="pb-picker-grid" id="emptyTemplateGrid"></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                        <button type="button" class="pb-btn" id="btnStartBlank">Start with Blank Page</button>
                        <span style="font-size:12px;color:#64748b;">Tip: You can switch templates or add sections anytime from the left panel.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="pbToast" class="pb-toast">Saved!</div>

    <!-- Icon / SVG Picker & Custom SVG Editor Modal -->
    <div class="pb-svg-modal-bg" id="svgModalBg" role="dialog" aria-modal="true">
        <div class="pb-svg-modal">
            <div class="pb-svg-mhead">
                <h3>Change Icon / SVG</h3>
                <button type="button" class="pb-svg-mclose" id="svgModalClose">&times;</button>
            </div>
            <div class="pb-svg-mbody">
                <div style="font-size:12px;font-weight:700;color:#475569;margin-bottom:8px;">Pick a Built-in Icon (1-click swap)</div>
                <div class="pb-icon-grid" id="pbIconGrid"></div>

                <div style="font-size:12px;font-weight:700;color:#475569;margin-bottom:6px;">Or Paste Custom SVG Code / Upload .svg File</div>
                <textarea id="pbSvgCodeInput" class="pb-svg-code" placeholder="<svg viewBox=&quot;0 0 24 24&quot; ...>...</svg>"></textarea>
                <div class="pb-svg-mfoot">
                    <label class="pb-btn" style="cursor:pointer;">
                        Upload .svg File
                        <input type="file" id="pbSvgFileInput" accept=".svg,image/svg+xml" style="display:none;">
                    </label>
                    <button type="button" class="pb-btn pb-btn-save" id="pbApplySvgBtn">Apply Custom SVG</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/grapesjs"></script>
    <script>
        const toastEl = document.getElementById('pbToast');
        function showToast(msg) {
            toastEl.textContent = msg;
            toastEl.classList.add('show');
            setTimeout(() => toastEl.classList.remove('show'), 2600);
        }

        const BASE_CSS = `* { box-sizing: border-box; } body { margin: 0; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #0f172a; background: #ffffff; line-height: 1.6; } a { text-decoration: none; } .pb-wrap { max-width: 1140px; margin: 0 auto; padding: 0 24px; } .pb-hero { padding: 100px 0; background: linear-gradient(135deg, rgba(15,23,42,0.82), rgba(37,99,235,0.72)), url("https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1600&q=80") center/cover no-repeat; color: #ffffff; text-align: center; } .pb-hero-inner { max-width: 780px; } .pb-pill { display: inline-block; padding: 6px 14px; border-radius: 999px; background: rgba(255,255,255,0.16); color: #ffffff; font-size: 12px; font-weight: 700; letter-spacing: 0.8px; margin-bottom: 18px; } .pb-hero h1 { margin: 0 0 18px; font-size: clamp(32px, 4.5vw, 52px); line-height: 1.15; font-weight: 800; } .pb-hero p { margin: 0 auto 28px; max-width: 640px; font-size: 18px; color: #e2e8f0; } .pb-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 14px; } .pb-btn-primary { display: inline-block; background: #2563eb; color: #ffffff; padding: 14px 26px; border-radius: 10px; font-weight: 600; font-size: 15px; } .pb-btn-outline { display: inline-block; background: transparent; color: #ffffff; border: 1.5px solid rgba(255,255,255,0.65); padding: 14px 26px; border-radius: 10px; font-weight: 600; font-size: 15px; } .pb-section { padding: 76px 0; background: #ffffff; } .pb-section-alt { padding: 76px 0; background: #f8fafc; } .pb-heading { text-align: center; max-width: 660px; margin: 0 auto 44px; } .pb-heading h2 { margin: 0 0 10px; font-size: 34px; font-weight: 800; color: #0f172a; } .pb-heading p { margin: 0; color: #64748b; font-size: 17px; } .pb-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; } .pb-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 36px; align-items: center; } .pb-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; text-align: center; } .pb-stat-num { font-size: 36px; font-weight: 800; color: #2563eb; margin: 0 0 4px; } .pb-stat-lbl { font-size: 14px; color: #64748b; margin: 0; } .pb-card { padding: 28px; border: 1px solid #e2e8f0; border-radius: 16px; background: #ffffff; } .pb-card h3 { margin: 0 0 10px; font-size: 20px; font-weight: 700; color: #0f172a; } .pb-card p { margin: 0; color: #475569; font-size: 15px; } .pb-cta { padding: 64px 0; background: #1e3a8a; color: #ffffff; } .pb-cta-inner { display: flex; align-items: center; justify-content: space-between; gap: 24px; flex-wrap: wrap; } .pb-cta h2 { margin: 0 0 6px; font-size: 28px; font-weight: 800; } .pb-cta p { margin: 0; color: #bfdbfe; font-size: 16px; } .pb-btn-light { display: inline-block; background: #ffffff; color: #1e3a8a; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 15px; } .pb-footer { padding: 32px 0; background: #0f172a; color: #94a3b8; text-align: center; font-size: 14px; } .pb-footer p { margin: 0; } @media (max-width: 820px) { .pb-grid-3, .pb-grid-2, .pb-stats { grid-template-columns: 1fr; } }`;

        const SECTIONS = [
            {
                id: 'hero-bg',
                title: 'Hero Banner (BG Image)',
                badge: 'Hero',
                desc: 'Full-width hero with background photo, headline & 2 buttons.',
                html: `<section class="pb-hero" data-aos="fade-in"><div class="pb-wrap pb-hero-inner"><span class="pb-pill">CYSTAR</span><h1>Build Modern Experiences Faster</h1><p>Click this section and use "BG Image" in the top bar to swap the background photo anytime.</p><div class="pb-actions"><a class="pb-btn-primary" href="#" data-hover="lift">Get Started</a><a class="pb-btn-outline" href="#" data-hover="lift">Learn More</a></div></div></section>`
            },
            {
                id: 'parallax-banner',
                title: 'Parallax Scroll Banner',
                badge: 'Parallax',
                desc: 'Full-width depth parallax banner that stays fixed as visitors scroll.',
                html: `<section class="pb-hero" data-parallax="bg-fixed" data-aos="fade-in" style="padding:120px 0;background-image:linear-gradient(135deg,rgba(15,23,42,0.72),rgba(37,99,235,0.62)),url('https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=1600&q=80');background-size:cover;background-position:center;background-attachment:fixed;color:#ffffff;text-align:center;"><div class="pb-wrap pb-hero-inner"><span class="pb-pill">PARALLAX EFFECT</span><h2 style="font-size:40px;margin:0 0 14px;font-weight:800;">Smooth Depth As You Scroll</h2><p style="color:#e2e8f0;margin:0 auto 24px;max-width:600px;">Swap this background image or adjust the Parallax speed in the Motion tab on the right.</p><a class="pb-btn-light" href="#" data-hover="lift">Explore More &rarr;</a></div></section>`
            },
            {
                id: 'one-col',
                title: '1-Column Content',
                badge: 'Layout',
                desc: 'Clean single-column text & button section.',
                html: `<section class="pb-section" data-aos="fade-up"><div class="pb-wrap" style="max-width:820px;"><h2 style="font-size:32px;margin:0 0 14px;">Section Title</h2><p style="color:#475569;font-size:16px;margin:0 0 20px;">Write your overview, announcement, or detailed content here. Customize typography or background color from the right panel.</p><a class="pb-btn-primary" href="#">Read More</a></div></section>`
            },
            {
                id: 'two-col',
                title: '2-Column Cards',
                badge: 'Layout',
                desc: 'Side-by-side two-column layout with slide animations.',
                html: `<section class="pb-section-alt"><div class="pb-wrap pb-grid-2"><div class="pb-card" data-aos="fade-right"><h3>Left Column</h3><p>Click to edit text, add buttons, or adjust spacing and borders.</p></div><div class="pb-card" data-aos="fade-left"><h3>Right Column</h3><p>Each column animates smoothly on scroll and stacks cleanly on mobile.</p></div></div></section>`
            },
            {
                id: 'three-cards',
                title: '3-Column Feature Cards',
                badge: 'Layout',
                desc: 'Heading + 3 animated cards for features or services.',
                html: `<section class="pb-section"><div class="pb-wrap"><div class="pb-heading" data-aos="fade-up"><h2>Key Capabilities</h2><p>Highlight your top three offerings with staggered scroll animations.</p></div><div class="pb-grid-3"><div class="pb-card" data-aos="fade-up" data-aos-delay="0"><h3>Fast Performance</h3><p>Lightweight architecture built for instant page loads.</p></div><div class="pb-card" data-aos="fade-up" data-aos-delay="150"><h3>Custom Design</h3><p>Edit layouts, colors, fonts, and buttons without touching code.</p></div><div class="pb-card" data-aos="fade-up" data-aos-delay="300"><h3>Scroll Animations</h3><p>Choose Fade, Slide, Zoom, or Flip animations per block.</p></div></div></div></section>`
            },
            {
                id: 'split-media',
                title: 'Split Text + Image',
                badge: 'Media',
                desc: 'Text & CTA button on left, uploadable photo on right.',
                html: `<section class="pb-section"><div class="pb-wrap pb-grid-2"><div data-aos="fade-right"><h2 style="margin:0 0 12px;font-size:32px;">Feature Spotlight</h2><p style="color:#475569;font-size:16px;margin:0 0 22px;">Double-click the photo on the right to upload your own image directly to the server.</p><a class="pb-btn-primary" href="#">Explore Solution</a></div><div data-aos="fade-left"><img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=900&q=80" alt="Feature" style="width:100%;border-radius:16px;display:block;"></div></div></section>`
            },
            {
                id: 'stats-bar',
                title: 'Stats / Metrics Bar',
                badge: 'Metrics',
                desc: '4-column animated numbers row for trust & milestones.',
                html: `<section class="pb-section-alt" data-aos="fade-up"><div class="pb-wrap pb-stats"><div><p class="pb-stat-num">150+</p><p class="pb-stat-lbl">Projects Delivered</p></div><div><p class="pb-stat-num">99.9%</p><p class="pb-stat-lbl">Uptime Reliability</p></div><div><p class="pb-stat-num">24/7</p><p class="pb-stat-lbl">Dedicated Support</p></div><div><p class="pb-stat-num">10+</p><p class="pb-stat-lbl">Years Experience</p></div></div></section>`
            },
            {
                id: 'cta-banner',
                title: 'CTA Banner',
                badge: 'Action',
                desc: 'High-contrast call-to-action strip with button.',
                html: `<section class="pb-cta" data-aos="zoom-in"><div class="pb-wrap pb-cta-inner"><div><h2>Ready to work with Cystar?</h2><p>Let us help you build and scale your next digital project.</p></div><a class="pb-btn-light" href="#">Contact Us &rarr;</a></div></section>`
            },
            {
                id: 'contact-section',
                title: 'Contact Info Section',
                badge: 'Contact',
                desc: '2-column contact details & quick inquiry card.',
                html: `<section class="pb-section"><div class="pb-wrap pb-grid-2"><div data-aos="fade-right"><h2 style="font-size:32px;margin:0 0 12px;">Get in Touch</h2><p style="color:#475569;margin:0 0 20px;">Reach out to the Cystar team for consultations, support, or partnerships.</p><p style="margin:6px 0;"><strong>Email:</strong> hello@cystar.com</p><p style="margin:6px 0;"><strong>Phone:</strong> +1 (800) 555-0199</p><p style="margin:6px 0;"><strong>Office:</strong> Innovation Park, Suite 400</p></div><div class="pb-card" data-aos="fade-left"><h3>Start a Conversation</h3><p style="margin-bottom:18px;">Click the button below to schedule a call or email our team directly.</p><a class="pb-btn-primary" href="mailto:hello@cystar.com">Send an Email &rarr;</a></div></div></section>`
            },
            {
                id: 'footer-bar',
                title: 'Footer',
                badge: 'Footer',
                desc: 'Clean dark footer bar with Cystar copyright.',
                html: `<footer class="pb-footer"><div class="pb-wrap"><p>&copy; 2026 Cystar. All rights reserved.</p></div></footer>`
            }
        ];

        const TEMPLATES = [
            {
                id: 'landing',
                title: 'Corporate Landing',
                tag: 'HERO + 3-COL + CTA',
                desc: 'Full Cystar homepage/landing layout with BG image & scroll animations.',
                html: SECTIONS[0].html + SECTIONS[3].html + SECTIONS[4].html + SECTIONS[6].html + SECTIONS[8].html
            },
            {
                id: 'about',
                title: 'About Cystar',
                tag: 'HERO + STORY + STATS',
                desc: 'Company overview with mission split, metrics bar, and CTA.',
                html: SECTIONS[0].html + SECTIONS[4].html + SECTIONS[5].html + SECTIONS[6].html + SECTIONS[8].html
            },
            {
                id: 'services',
                title: 'Services & Solutions',
                tag: 'HERO + CARDS + 2-COL',
                desc: 'Showcase services with 3-column animated cards and 2-column details.',
                html: SECTIONS[0].html + SECTIONS[3].html + SECTIONS[2].html + SECTIONS[6].html + SECTIONS[8].html
            },
            {
                id: 'contact',
                title: 'Contact Page',
                tag: 'HERO + CONTACT INFO',
                desc: 'Clean hero banner paired with contact details & inquiry card.',
                html: SECTIONS[0].html + SECTIONS[7].html + SECTIONS[8].html
            }
        ];

        const editor = grapesjs.init({
            container: '#gjs',
            height: '100%',
            width: 'auto',
            storageManager: false,
            canvas: {
                styles: [
                    'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&family=Space+Grotesk:wght@600;700&display=swap'
                ]
            },
            assetManager: {
                upload: 'api/upload-image.php',
                uploadName: 'files',
                autoAdd: true,
                assets: <?php echo json_encode($preloadedAssets, JSON_UNESCAPED_SLASHES); ?>
            },
            deviceManager: {
                devices: [
                    { name: 'Desktop', width: '' },
                    { name: 'Tablet', width: '768px', widthMedia: '992px' },
                    { name: 'Mobile', width: '390px', widthMedia: '480px' }
                ]
            },
            styleManager: {
                sectors: [
                    {
                        name: 'Colors & Background',
                        open: true,
                        properties: [
                            { property: 'background-color', name: 'Background Color', type: 'color', defaults: 'transparent' },
                            { property: 'background-image', name: 'Background Photo', type: 'file', functionName: 'url' },
                            { property: 'background-size', name: 'Photo Fit', type: 'select', defaults: 'cover', options: [
                                { id: 'cover', label: 'Fill (Cover)' },
                                { id: 'contain', label: 'Fit Inside' },
                                { id: 'auto', label: 'Original Size' }
                            ]},
                            { property: 'background-position', name: 'Photo Align', type: 'select', defaults: 'center center', options: [
                                { id: 'center center', label: 'Center' },
                                { id: 'top center', label: 'Top' },
                                { id: 'bottom center', label: 'Bottom' },
                                { id: 'left center', label: 'Left' },
                                { id: 'right center', label: 'Right' }
                            ]}
                        ]
                    },
                    {
                        name: 'Text & Font',
                        open: false,
                        properties: [
                            { property: 'color', name: 'Text Color', type: 'color', defaults: '#0f172a' },
                            { property: 'font-size', name: 'Text Size' },
                            { property: 'font-weight', name: 'Boldness', type: 'select', defaults: '400', options: [
                                { id: '400', label: 'Regular' },
                                { id: '500', label: 'Medium' },
                                { id: '600', label: 'Semi Bold' },
                                { id: '700', label: 'Bold' },
                                { id: '800', label: 'Extra Bold' }
                            ]},
                            { property: 'text-align', name: 'Alignment', type: 'radio', defaults: 'left', options: [
                                { id: 'left', label: 'Left' },
                                { id: 'center', label: 'Center' },
                                { id: 'right', label: 'Right' }
                            ]},
                            { property: 'line-height', name: 'Line Spacing' }
                        ]
                    },
                    {
                        name: 'Button & Corners',
                        open: false,
                        properties: [
                            { property: 'border-radius', name: 'Rounded Corners' },
                            { property: 'border', name: 'Border' },
                            { property: 'box-shadow', name: 'Shadow' },
                            { property: 'opacity', name: 'Transparency' }
                        ]
                    },
                    {
                        name: 'Columns & Rows Size',
                        open: true,
                        properties: [
                            { property: 'grid-template-columns', name: 'Column Split', type: 'select', defaults: '', options: [
                                { id: '', label: 'Default / Auto' },
                                { id: '1fr', label: '1 Column (100%)' },
                                { id: 'repeat(2, minmax(0, 1fr))', label: '2 Equal (50 / 50)' },
                                { id: 'repeat(3, minmax(0, 1fr))', label: '3 Equal (33 / 33 / 33)' },
                                { id: 'repeat(4, minmax(0, 1fr))', label: '4 Equal (25% each)' },
                                { id: '1.6fr 1fr', label: 'Wide Left (62 / 38)' },
                                { id: '1fr 1.6fr', label: 'Wide Right (38 / 62)' },
                                { id: '0.42fr 0.58fr', label: 'Split (42 / 58)' },
                                { id: '0.3fr 0.7fr', label: 'Sidebar Left (30 / 70)' },
                                { id: '0.7fr 0.3fr', label: 'Sidebar Right (70 / 30)' }
                            ]},
                            { property: 'gap', name: 'Column / Row Gap' },
                            { property: 'width', name: 'Column Width' },
                            { property: 'max-width', name: 'Max Width' },
                            { property: 'height', name: 'Row Height' },
                            { property: 'min-height', name: 'Min Row Height' },
                            { property: 'align-items', name: 'Vertical Align', type: 'select', defaults: 'stretch', options: [
                                { id: 'stretch', label: 'Stretch Full Height' },
                                { id: 'flex-start', label: 'Top' },
                                { id: 'center', label: 'Center' },
                                { id: 'flex-end', label: 'Bottom' }
                            ]}
                        ]
                    },
                    {
                        name: 'Spacing & Margin',
                        open: false,
                        properties: [
                            { property: 'padding', name: 'Inner Space (Padding)' },
                            { property: 'margin', name: 'Outer Space (Margin)' }
                        ]
                    }
                ]
            }
        });

        // Enable Visual Drag-to-Resize handles + Scroll Animation / Parallax / Hover FX on every component
        const defaultType = editor.DomComponents.getType('default');
        const defaultModel = defaultType.model;
        editor.DomComponents.addType('default', {
            model: {
                defaults: {
                    ...defaultModel.prototype.defaults,
                    resizable: {
                        tl: 0,
                        tc: 1,
                        tr: 0,
                        cl: 1,
                        cr: 1,
                        bl: 0,
                        bc: 1,
                        br: 1,
                        minDim: 24,
                        keyWidth: 'width',
                        keyHeight: 'min-height'
                    },
                    traits: [
                        ...(defaultModel.prototype.defaults.traits || []),
                        {
                            type: 'select',
                            name: 'data-aos',
                            label: 'Scroll Entrance',
                            options: [
                                { id: '', name: 'None (Static)' },
                                { id: 'fade-up', name: 'Fade Up' },
                                { id: 'fade-down', name: 'Fade Down' },
                                { id: 'fade-left', name: 'Slide From Right' },
                                { id: 'fade-right', name: 'Slide From Left' },
                                { id: 'fade-up-right', name: 'Fade Up-Right' },
                                { id: 'fade-up-left', name: 'Fade Up-Left' },
                                { id: 'zoom-in', name: 'Zoom In' },
                                { id: 'zoom-in-up', name: 'Zoom In Up' },
                                { id: 'zoom-out', name: 'Zoom Out' },
                                { id: 'flip-up', name: '3D Flip Up' },
                                { id: 'flip-left', name: '3D Flip Left' }
                            ]
                        },
                        {
                            type: 'select',
                            name: 'data-parallax',
                            label: 'Parallax Scroll',
                            options: [
                                { id: '', name: 'Off' },
                                { id: 'bg-fixed', name: 'Fixed BG Image Parallax' },
                                { id: 'slow', name: 'Smooth Float (Slow)' },
                                { id: 'medium', name: 'Smooth Float (Medium)' },
                                { id: 'fast', name: 'Smooth Float (Strong)' }
                            ]
                        },
                        {
                            type: 'select',
                            name: 'data-hover',
                            label: 'Mouse Hover Effect',
                            options: [
                                { id: '', name: 'None' },
                                { id: 'lift', name: 'Lift Up Gently' },
                                { id: 'zoom', name: 'Zoom Slightly' },
                                { id: 'glow', name: 'Soft Blue Glow' }
                            ]
                        },
                        {
                            type: 'select',
                            name: 'data-aos-delay',
                            label: 'Start Delay',
                            options: [
                                { id: '', name: '0ms (Instant)' },
                                { id: '100', name: '100ms' },
                                { id: '200', name: '200ms' },
                                { id: '300', name: '300ms' },
                                { id: '500', name: '500ms' }
                            ]
                        },
                        {
                            type: 'select',
                            name: 'data-aos-duration',
                            label: 'Animation Speed',
                            options: [
                                { id: '', name: 'Normal (750ms)' },
                                { id: '450', name: 'Fast (450ms)' },
                                { id: '1000', name: 'Smooth (1000ms)' },
                                { id: '1400', name: 'Slow & Dramatic (1400ms)' }
                            ]
                        }
                    ]
                }
            }
        });

        // Keep basic drag-and-drop elements in GrapesJS right Blocks tab
        const bm = editor.BlockManager;
        bm.add('basic-heading', { label: 'Heading', category: 'Elements', content: '<h2 data-aos="fade-up" style="font-size:30px;margin:12px 0;">New Heading</h2>' });
        bm.add('basic-text', { label: 'Paragraph', category: 'Elements', content: '<p data-aos="fade-up" style="font-size:16px;color:#475569;margin:10px 0;">Click here to write your paragraph text...</p>' });
        bm.add('basic-image', { label: 'Image', category: 'Elements', content: { type: 'image' } });
        bm.add('basic-button', { label: 'Primary Button', category: 'Elements', content: '<a class="pb-btn-primary" href="#" style="display:inline-block;margin:8px 0;">Click Here</a>' });
        bm.add('outline-button', { label: 'Outline Button', category: 'Elements', content: '<a class="pb-btn-outline" href="#" style="display:inline-block;margin:8px 0;color:#2563eb;border-color:#2563eb;">Learn More</a>' });

        // Add clear text labels to the 4 right-panel tabs & open Style by default
        editor.on('load', () => {
            const labels = {
                'open-sm': 'Style',
                'open-tm': 'Motion',
                'open-layers': 'Layers',
                'open-blocks': 'Elements'
            };
            Object.entries(labels).forEach(([id, label]) => {
                const btn = editor.Panels.getButton('views', id);
                if (btn) {
                    btn.set('className', '');
                    btn.set('label', label);
                }
            });
            const openSmBtn = editor.Panels.getButton('views', 'open-sm');
            if (openSmBtn) openSmBtn.set('active', 1);
        });

        // Update friendly "Currently Editing" bar whenever user selects an element
        const selNameEl = document.getElementById('selName');
        const selHintEl = document.getElementById('selHint');
        const selActionsEl = document.getElementById('selActions');

        const FRIENDLY_NAMES = {
            section: 'Section Block',
            header: 'Header Bar',
            footer: 'Footer Bar',
            h1: 'Main Heading',
            h2: 'Section Heading',
            h3: 'Card Heading',
            p: 'Paragraph Text',
            a: 'Button / Link',
            img: 'Image',
            svg: 'SVG Icon',
            path: 'SVG Icon',
            polygon: 'SVG Icon',
            circle: 'SVG Icon',
            rect: 'SVG Icon',
            polyline: 'SVG Icon',
            div: 'Container Box'
        };

        function findTargetSvg(comp) {
            if (!comp) return null;
            let cur = comp;
            while (cur) {
                const t = (cur.get('tagName') || '').toLowerCase();
                if (t === 'svg') return cur;
                cur = cur.parent && cur.parent();
            }
            // Or if user clicked the wrapper span/div containing an <svg>
            const inner = comp.find && comp.find('svg');
            if (inner && inner.length > 0) return inner[0];
            return null;
        }

        const selBtnSvg         = document.getElementById('selBtnSvg');
        const canvasWrapEl      = document.querySelector('.pb-canvas-wrap');
        const selImgPreviewWrap = document.getElementById('selImgPreviewWrap');
        const selImgPreview     = document.getElementById('selImgPreview');
        const selImgFileInput   = document.getElementById('selImgFileInput');
        const selImgLoadText    = document.getElementById('selImgLoadText');
        let activeImgComp       = null;

        function resolveBuilderImgSrc(src) {
            if (!src) return '';
            if (src.startsWith('http') || src.startsWith('/') || src.startsWith('data:')) return src;
            return '../' + src;
        }

        function setRightImagePanel(imgComp) {
            activeImgComp = imgComp || null;
            if (activeImgComp) {
                const curSrc = (activeImgComp.getAttributes && activeImgComp.getAttributes().src) || activeImgComp.get('src') || '';
                selImgPreview.src = resolveBuilderImgSrc(curSrc);
                canvasWrapEl.classList.add('pb-img-active');
            } else {
                canvasWrapEl.classList.remove('pb-img-active');
            }
            setTimeout(syncRightPanelOffset, 0);
        }

        function uploadSelectedImageFile(file) {
            if (!file || !activeImgComp) return;
            selImgPreviewWrap.classList.add('is-loading');
            selImgLoadText.textContent = 'Uploading... 0%';

            const fd = new FormData();
            fd.append('files[]', file);

            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'api/upload-image.php', true);
            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable) {
                    const pct = Math.min(95, Math.round((e.loaded / e.total) * 100));
                    selImgLoadText.textContent = 'Uploading... ' + pct + '%';
                }
            };
            xhr.onload = () => {
                selImgPreviewWrap.classList.remove('is-loading');
                let data = {};
                try { data = JSON.parse(xhr.responseText || '{}'); } catch (err) {}
                if (xhr.status >= 200 && xhr.status < 300 && data.data && data.data[0] && data.data[0].src) {
                    const newUrl = data.data[0].src;
                    activeImgComp.set('src', newUrl);
                    activeImgComp.addAttributes({ src: newUrl });
                    selImgPreview.src = resolveBuilderImgSrc(newUrl);
                    editor.AssetManager.add({ src: newUrl, name: data.data[0].file || file.name });
                    showToast('Photo replaced! Click "Save & Publish" to save.');
                } else {
                    showToast('Upload failed: ' + (data.errors ? data.errors.join(', ') : (data.error || 'Try another image')));
                }
            };
            xhr.onerror = () => {
                selImgPreviewWrap.classList.remove('is-loading');
                showToast('Network error while uploading photo');
            };
            xhr.send(fd);
        }

        document.getElementById('selBtnUploadImg').addEventListener('click', () => selImgFileInput.click());
        selImgPreviewWrap.addEventListener('click', () => {
            if (!selImgPreviewWrap.classList.contains('is-loading')) selImgFileInput.click();
        });
        selImgFileInput.addEventListener('change', () => {
            const f = selImgFileInput.files && selImgFileInput.files[0];
            selImgFileInput.value = '';
            if (f) uploadSelectedImageFile(f);
        });
        selImgPreviewWrap.addEventListener('dragover', (e) => { e.preventDefault(); selImgPreviewWrap.classList.add('drag-over'); });
        selImgPreviewWrap.addEventListener('dragleave', () => selImgPreviewWrap.classList.remove('drag-over'));
        selImgPreviewWrap.addEventListener('drop', (e) => {
            e.preventDefault();
            selImgPreviewWrap.classList.remove('drag-over');
            const f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (f) uploadSelectedImageFile(f);
        });
        document.getElementById('selBtnLibImg').addEventListener('click', () => {
            if (!activeImgComp) return;
            editor.AssetManager.open({
                select(asset, complete) {
                    const url = asset.getSrc();
                    if (activeImgComp && url) {
                        activeImgComp.set('src', url);
                        activeImgComp.addAttributes({ src: url });
                        selImgPreview.src = resolveBuilderImgSrc(url);
                        showToast('Photo updated from Library!');
                    }
                    if (complete) editor.AssetManager.close();
                }
            });
        });

        // Right-Side Live Style Inspector (reads real computed text, size, color & background)
        const selectedBarEl  = document.getElementById('selectedBar');
        const qsTextField    = document.getElementById('qsTextField');
        const qsTextContent  = document.getElementById('qsTextContent');
        const qsTextColor    = document.getElementById('qsTextColor');
        const qsTextColorHex = document.getElementById('qsTextColorHex');
        const qsBgColor      = document.getElementById('qsBgColor');
        const qsBgColorHex   = document.getElementById('qsBgColorHex');
        const qsBgClear      = document.getElementById('qsBgClear');
        const qsBorderColor    = document.getElementById('qsBorderColor');
        const qsBorderColorHex = document.getElementById('qsBorderColorHex');
        const qsBorderClear    = document.getElementById('qsBorderClear');
        const qsFontSize     = document.getElementById('qsFontSize');
        const qsSizeMinus    = document.getElementById('qsSizeMinus');
        const qsSizePlus     = document.getElementById('qsSizePlus');
        const qsFontWeight   = document.getElementById('qsFontWeight');
        const qsAlignBtns    = document.querySelectorAll('[data-qs-align]');
        const qsResetBtn     = document.getElementById('qsResetBtn');
        const qsLayoutBox    = document.getElementById('qsLayoutBox');
        const qsBtnHoverBox  = document.getElementById('qsBtnHoverBox');
        const qsHoverBg      = document.getElementById('qsHoverBg');
        const qsHoverBgHex   = document.getElementById('qsHoverBgHex');
        const qsHoverText    = document.getElementById('qsHoverText');
        const qsHoverTextHex = document.getElementById('qsHoverTextHex');
        const qsWidthBtns    = document.querySelectorAll('[data-qs-width]');
        const qsWidthRange   = document.getElementById('qsWidthRange');
        const qsWidthVal     = document.getElementById('qsWidthVal');
        const qsWidthUnit    = document.getElementById('qsWidthUnit');
        const qsColsBtns     = document.querySelectorAll('[data-qs-cols]');
        const qsPadBtns      = document.querySelectorAll('[data-qs-pad]');
        const qsAddInnerSec  = document.getElementById('qsAddInnerSecBtn');
        let activeStyleComp  = null;

        function syncRightPanelOffset() {
            const viewsContainer = document.querySelector('.gjs-pn-views-container');
            if (!viewsContainer || !selectedBarEl) return;
            const h = selectedBarEl.offsetHeight || 62;
            viewsContainer.style.setProperty('padding-top', (46 + h) + 'px', 'important');
        }

        function isDirectlyEditableText(comp) {
            if (!comp) return false;
            const tag = (comp.get('tagName') || '').toLowerCase();
            const textTags = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'a', 'button', 'li', 'label', 'strong', 'em', 'small', 'b', 'i', 'blockquote', 'figcaption', 'td', 'th'];
            const el = comp.getEl && comp.getEl();
            if (!el) return false;
            // Don't treat containers with images/svgs/block sections as plain text
            if (el.querySelector && el.querySelector('img, svg, section, article, ul, ol, table, form, iframe')) {
                return false;
            }
            if (textTags.includes(tag)) return true;
            // Also allow leaf divs that only hold text (no child element tags)
            if (tag === 'div' && el.children && el.children.length === 0 && (el.textContent || '').trim() !== '') {
                return true;
            }
            return false;
        }

        qsTextContent.addEventListener('input', () => {
            if (!activeStyleComp) return;
            activeStyleComp.components(qsTextContent.value);
        });

        function rgbToHex(rgbStr) {
            if (!rgbStr) return null;
            const s = rgbStr.trim().toLowerCase();
            if (s === 'transparent' || s === 'rgba(0, 0, 0, 0)') return 'transparent';
            if (s.startsWith('#')) {
                if (s.length === 4) return '#' + s[1]+s[1] + s[2]+s[2] + s[3]+s[3];
                return s.slice(0, 7);
            }
            const m = s.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?\s*\)/);
            if (!m) return null;
            if (m[4] !== undefined && parseFloat(m[4]) === 0) return 'transparent';
            const hex = (n) => parseInt(n, 10).toString(16).padStart(2, '0');
            return '#' + hex(m[1]) + hex(m[2]) + hex(m[3]);
        }

        function extractBgColorFromComputed(cs) {
            const solid = rgbToHex(cs.backgroundColor);
            if (solid && solid !== 'transparent') return solid;
            const bgImg = cs.backgroundImage || '';
            if (bgImg && bgImg.includes('gradient')) {
                const m = bgImg.match(/rgba?\(\s*\d+\s*,\s*\d+\s*,\s*\d+(?:\s*,\s*[\d.]+)?\s*\)|#[0-9a-fA-F]{3,6}/);
                if (m) {
                    const gradHex = rgbToHex(m[0]);
                    if (gradHex && gradHex !== 'transparent') return gradHex;
                }
            }
            return 'transparent';
        }

        function resolveColorTarget(comp) {
            if (!comp) return null;
            const classes = comp.getClasses ? comp.getClasses() : [];
            if (classes.includes('cy-iso-stage') || classes.includes('cy-iso-stack')) {
                const l3 = comp.find && comp.find('.cy-iso-l3');
                if (l3 && l3.length) return l3[0];
            }
            return comp;
        }

        function setElementBgColor(val) {
            const target = resolveColorTarget(activeStyleComp);
            if (!target) return;
            const el = target.getEl && target.getEl();
            const win = editor.Canvas.getWindow();
            let hasGradient = false;
            if (el && win && win.getComputedStyle) {
                const bgImg = win.getComputedStyle(el).backgroundImage || '';
                hasGradient = bgImg.includes('gradient');
            }
            if (val === 'transparent') {
                target.addStyle(hasGradient ? { 'background-color': 'transparent', 'background-image': 'none' } : { 'background-color': 'transparent' });
            } else {
                // Clear CSS gradient overlay so the newly chosen solid color is immediately visible
                target.addStyle(hasGradient ? { 'background-color': val, 'background-image': 'none' } : { 'background-color': val });
            }
        }

        function findNormalColorsFromSheets(comp, el) {
            const out = { bg: null, color: null, border: null };
            const cid = comp.getId && comp.getId();
            if (cid) {
                const ownRule = editor.CssComposer.getRule('#' + cid);
                if (ownRule) {
                    const st = ownRule.getStyle() || {};
                    if (st['background-color']) out.bg = rgbToHex(st['background-color']);
                    if (st['color']) out.color = rgbToHex(st['color']);
                    if (st['border-color']) out.border = rgbToHex(st['border-color']);
                }
            }
            const doc = editor.Canvas.getDocument && editor.Canvas.getDocument();
            if (doc && doc.styleSheets && el) {
                try {
                    for (const sheet of Array.from(doc.styleSheets)) {
                        let rules;
                        try { rules = sheet.cssRules; } catch (e) { continue; }
                        if (!rules) continue;
                        for (const r of Array.from(rules)) {
                            if (!r.selectorText || !r.style) continue;
                            const parts = r.selectorText.split(',');
                            let matched = false;
                            for (const rawSel of parts) {
                                const s = rawSel.trim();
                                if (!s || s.includes(':hover') || s.includes('::')) continue;
                                try {
                                    if (el.matches(s)) { matched = true; break; }
                                } catch (e) {}
                            }
                            if (!matched) continue;
                            const sBg = extractBgColorFromComputed(r.style);
                            if (sBg && sBg !== 'transparent' && !out.bg) out.bg = sBg;
                            const sCol = rgbToHex(r.style.color);
                            if (sCol && sCol !== 'transparent' && !out.color) out.color = sCol;
                            const sBrd = rgbToHex(r.style.borderTopColor || r.style.borderColor);
                            if (sBrd && sBrd !== 'transparent' && !out.border) out.border = sBrd;
                        }
                    }
                } catch (e) {}
            }
            return out;
        }

        function setRightStylePanel(comp) {
            activeStyleComp = comp || null;
            if (!activeStyleComp) {
                canvasWrapEl.classList.remove('pb-style-active');
                qsTextField.style.display = 'none';
                setTimeout(syncRightPanelOffset, 0);
                return;
            }
            canvasWrapEl.classList.remove('pb-img-active');
            canvasWrapEl.classList.add('pb-style-active');

            const el = activeStyleComp.getEl && activeStyleComp.getEl();
            if (isDirectlyEditableText(activeStyleComp) && el) {
                qsTextField.style.display = 'flex';
                qsTextContent.value = (el.innerText || el.textContent || '').trim();
            } else {
                qsTextField.style.display = 'none';
            }

            // Show Button Hover Color controls for buttons and links
            const tagLower = (activeStyleComp.get('tagName') || '').toLowerCase();
            const isBtnEl = tagLower === 'a' || tagLower === 'button';
            qsBtnHoverBox.style.display = isBtnEl ? 'flex' : 'none';

            // Show Elementor Section / Inner-Section Layout Controls for container elements
            const isLayoutContainer = ['section', 'div', 'article', 'main', 'header', 'footer'].includes(tagLower) && !isDirectlyEditableText(activeStyleComp);
            qsLayoutBox.style.display = isLayoutContainer ? 'flex' : 'none';
            if (isLayoutContainer && el && editor.Canvas.getWindow()) {
                const csL = editor.Canvas.getWindow().getComputedStyle(el);
                const mw = csL.maxWidth || 'none';
                const isFull = mw === 'none' || mw === '100%';
                qsWidthBtns.forEach(b => b.classList.toggle('active', b.getAttribute('data-qs-width') === (isFull ? 'full' : 'boxed')));
                if (isFull) {
                    qsWidthUnit.textContent = '%';
                    qsWidthRange.min = '20';
                    qsWidthRange.max = '100';
                    qsWidthRange.step = '1';
                    qsWidthRange.value = '100';
                    qsWidthVal.value = '100';
                } else {
                    const pxVal = Math.round(parseFloat(mw) || el.offsetWidth || 1180);
                    qsWidthUnit.textContent = 'px';
                    qsWidthRange.min = '320';
                    qsWidthRange.max = '1920';
                    qsWidthRange.step = '10';
                    qsWidthRange.value = String(Math.min(1920, Math.max(320, pxVal)));
                    qsWidthVal.value = String(pxVal);
                }
                qsColsBtns.forEach(b => b.classList.remove('active'));
                qsPadBtns.forEach(b => b.classList.remove('active'));
            }

            const win = editor.Canvas.getWindow();
            if (el && win && win.getComputedStyle) {
                const cs = win.getComputedStyle(el);
                const isHoveredNow = el.matches && el.matches(':hover');
                const normalFromCss = isHoveredNow ? findNormalColorsFromSheets(activeStyleComp, el) : {};

                const tHex = (isHoveredNow && normalFromCss.color) || rgbToHex(cs.color) || '#0f172a';
                qsTextColor.value    = tHex === 'transparent' ? '#0f172a' : tHex;
                qsTextColorHex.value = tHex;

                const colorTarget = resolveColorTarget(activeStyleComp);
                const colorEl = (colorTarget && colorTarget.getEl && colorTarget.getEl()) || el;
                const colorCs = win.getComputedStyle(colorEl);
                const bHex = (isHoveredNow && normalFromCss.bg) || extractBgColorFromComputed(colorCs);
                if (!bHex || bHex === 'transparent') {
                    qsBgColor.value    = '#ffffff';
                    qsBgColorHex.value = 'none';
                } else {
                    qsBgColor.value    = bHex;
                    qsBgColorHex.value = bHex;
                }

                const bw = parseFloat(cs.borderTopWidth) || parseFloat(cs.borderWidth) || 0;
                const brdHex = bw > 0 ? ((isHoveredNow && normalFromCss.border) || rgbToHex(cs.borderTopColor || cs.borderColor)) : null;
                if (!brdHex || brdHex === 'transparent') {
                    qsBorderColor.value    = '#cbd5e1';
                    qsBorderColorHex.value = 'none';
                } else {
                    qsBorderColor.value    = brdHex;
                    qsBorderColorHex.value = brdHex;
                }

                const px = Math.round(parseFloat(cs.fontSize) || 16);
                qsFontSize.value = px;

                const wNum = parseInt(cs.fontWeight, 10) || 400;
                const nearest = [400, 500, 600, 700, 800].reduce((prev, curr) =>
                    Math.abs(curr - wNum) < Math.abs(prev - wNum) ? curr : prev
                );
                qsFontWeight.value = String(nearest);

                const align = (cs.textAlign || 'left').replace('start', 'left').replace('end', 'right');
                qsAlignBtns.forEach(b => b.classList.toggle('active', b.getAttribute('data-qs-align') === align));
            }
            if (isBtnEl && el) {
                const hoverDefaults = findExistingHoverColors(activeStyleComp, el);
                qsHoverBg.value      = hoverDefaults.bg;
                qsHoverBgHex.value   = hoverDefaults.bg;
                qsHoverText.value    = hoverDefaults.color;
                qsHoverTextHex.value = hoverDefaults.color;
            }
            setTimeout(syncRightPanelOffset, 0);
        }

        function applyQuickStyle(prop, value) {
            if (!activeStyleComp) return;
            activeStyleComp.addStyle({ [prop]: value });
        }

        qsTextColor.addEventListener('input', () => {
            qsTextColorHex.value = qsTextColor.value;
            applyQuickStyle('color', qsTextColor.value);
        });
        qsTextColorHex.addEventListener('change', () => {
            const val = qsTextColorHex.value.trim();
            if (/^#[0-9a-fA-F]{6}$/.test(val)) {
                qsTextColor.value = val;
                applyQuickStyle('color', val);
            }
        });
        qsBgColor.addEventListener('input', () => {
            qsBgColorHex.value = qsBgColor.value;
            setElementBgColor(qsBgColor.value);
        });
        qsBgColorHex.addEventListener('change', () => {
            const val = qsBgColorHex.value.trim().toLowerCase();
            if (val === 'none' || val === 'transparent') {
                setElementBgColor('transparent');
            } else if (/^#[0-9a-fA-F]{6}$/.test(val)) {
                qsBgColor.value = val;
                setElementBgColor(val);
            }
        });
        qsBgClear.addEventListener('click', () => {
            qsBgColorHex.value = 'none';
            setElementBgColor('transparent');
        });
        qsBorderColor.addEventListener('input', () => {
            qsBorderColorHex.value = qsBorderColor.value;
            applyQuickStyle('border-color', qsBorderColor.value);
            const el = activeStyleComp && activeStyleComp.getEl && activeStyleComp.getEl();
            const win = editor.Canvas.getWindow();
            if (el && win && win.getComputedStyle) {
                const bw = parseFloat(win.getComputedStyle(el).borderTopWidth) || 0;
                if (bw === 0) applyQuickStyle('border', '1.5px solid ' + qsBorderColor.value);
            }
        });
        qsBorderColorHex.addEventListener('change', () => {
            const val = qsBorderColorHex.value.trim().toLowerCase();
            if (val === 'none' || val === 'transparent') {
                applyQuickStyle('border-color', 'transparent');
            } else if (/^#[0-9a-fA-F]{6}$/.test(val)) {
                qsBorderColor.value = val;
                applyQuickStyle('border-color', val);
            }
        });
        qsBorderClear.addEventListener('click', () => {
            qsBorderColorHex.value = 'none';
            applyQuickStyle('border-color', 'transparent');
        });
        function updateFontSize(px) {
            const clamped = Math.max(8, Math.min(160, parseInt(px, 10) || 16));
            qsFontSize.value = clamped;
            applyQuickStyle('font-size', clamped + 'px');
        }
        qsFontSize.addEventListener('input', () => updateFontSize(qsFontSize.value));
        qsSizeMinus.addEventListener('click', () => updateFontSize((parseInt(qsFontSize.value, 10) || 16) - 2));
        qsSizePlus.addEventListener('click', () => updateFontSize((parseInt(qsFontSize.value, 10) || 16) + 2));
        qsFontWeight.addEventListener('change', () => applyQuickStyle('font-weight', qsFontWeight.value));
        qsAlignBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const a = btn.getAttribute('data-qs-align');
                qsAlignBtns.forEach(b => b.classList.toggle('active', b === btn));
                applyQuickStyle('text-align', a);
            });
        });
        function findExistingHoverColors(comp, el) {
            let bg = qsBgColor.value || '#1d4ed8';
            let color = qsTextColor.value || '#ffffff';
            const cid = comp.getId && comp.getId();
            // 1. Check if user already set a custom :hover rule in GrapesJS
            if (cid) {
                const rule = editor.CssComposer.getRule('#' + cid + ':hover');
                if (rule) {
                    const st = rule.getStyle() || {};
                    if (st['background-color']) bg = rgbToHex(st['background-color']) || bg;
                    if (st['color']) color = rgbToHex(st['color']) || color;
                    return { bg, color };
                }
            }
            // 2. Otherwise inspect existing page stylesheet :hover rules targeting THIS element directly (not child elements!)
            const doc = editor.Canvas.getDocument && editor.Canvas.getDocument();
            if (doc && doc.styleSheets && el) {
                try {
                    for (const sheet of Array.from(doc.styleSheets)) {
                        let rules;
                        try { rules = sheet.cssRules; } catch (e) { continue; }
                        if (!rules) continue;
                        for (const r of Array.from(rules)) {
                            if (!r.selectorText || !r.selectorText.includes(':hover') || !r.style) continue;
                            const parts = r.selectorText.split(',');
                            let matchesSelf = false;
                            for (const rawSel of parts) {
                                const s = rawSel.trim();
                                // Must end with :hover (skip descendant rules like ".cy-sec-btn:hover .cy-btn-well" or "::after")
                                if (!s.endsWith(':hover') || s.includes('::')) continue;
                                const baseSel = s.slice(0, -6).trim();
                                if (!baseSel) continue;
                                try {
                                    if (el.matches(baseSel)) { matchesSelf = true; break; }
                                } catch (e) {}
                            }
                            if (matchesSelf) {
                                const hBg = extractBgColorFromComputed(r.style);
                                if (hBg && hBg !== 'transparent') bg = hBg;
                                const hCol = rgbToHex(r.style.color);
                                if (hCol && hCol !== 'transparent') color = hCol;
                            }
                        }
                    }
                } catch (e) {}
            }
            return { bg, color };
        }

        function applyButtonHoverStyle(prop, val) {
            if (!activeStyleComp) return;
            const cid = activeStyleComp.getId();
            if (!cid) return;
            const sel = '#' + cid + ':hover';
            const existing = editor.CssComposer.getRule(sel);
            const nextStyle = existing ? Object.assign({}, existing.getStyle()) : {};
            if (prop === 'background-color') {
                nextStyle['background-color'] = val;
                nextStyle['background-image'] = 'none';
            } else {
                nextStyle[prop] = val;
            }
            editor.CssComposer.setRule(sel, nextStyle);
        }

        qsHoverBg.addEventListener('input', () => {
            qsHoverBgHex.value = qsHoverBg.value;
            applyButtonHoverStyle('background-color', qsHoverBg.value);
        });
        qsHoverBgHex.addEventListener('change', () => {
            const val = qsHoverBgHex.value.trim();
            if (/^#[0-9a-fA-F]{6}$/.test(val)) {
                qsHoverBg.value = val;
                applyButtonHoverStyle('background-color', val);
            }
        });
        qsHoverText.addEventListener('input', () => {
            qsHoverTextHex.value = qsHoverText.value;
            applyButtonHoverStyle('color', qsHoverText.value);
        });
        qsHoverTextHex.addEventListener('change', () => {
            const val = qsHoverTextHex.value.trim();
            if (/^#[0-9a-fA-F]{6}$/.test(val)) {
                qsHoverText.value = val;
                applyButtonHoverStyle('color', val);
            }
        });

        qsResetBtn.addEventListener('click', () => {
            if (!activeStyleComp) return;
            activeStyleComp.setStyle({});
            const cid = activeStyleComp.getId && activeStyleComp.getId();
            if (cid) {
                const hoverRule = editor.CssComposer.getRule('#' + cid + ':hover');
                if (hoverRule) editor.CssComposer.remove(hoverRule);
            }
            setTimeout(() => setRightStylePanel(activeStyleComp), 40);
            showToast('Reset custom styles on selected element');
        });

        // Elementor-Style Right-Side Layout Actions (Full Width / Boxed + Custom Width Slider, Columns, Padding, + Inner Section)
        function applyCustomSectionWidth(val, unit, isFullMode) {
            if (!activeStyleComp) return;
            const targetVal = val + unit;
            const styleObj = isFullMode
                ? { 'width': '100%', 'max-width': '100%', 'margin-left': '0', 'margin-right': '0' }
                : { 'width': '100%', 'max-width': targetVal, 'margin-left': 'auto', 'margin-right': 'auto' };

            activeStyleComp.addStyle(styleObj);

            // If user selected a <section> that wraps an inner container (.cy-wrap / .pb-wrap / inner-section), apply width to it too
            const tag = (activeStyleComp.get('tagName') || '').toLowerCase();
            if (tag === 'section') {
                const children = activeStyleComp.components ? activeStyleComp.components().models : [];
                if (children.length === 1) {
                    const inner = children[0];
                    const innerTag = (inner.get('tagName') || '').toLowerCase();
                    if (innerTag === 'div') {
                        inner.addStyle(styleObj);
                    }
                }
            }
        }

        qsWidthBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                if (!activeStyleComp) return;
                const mode = btn.getAttribute('data-qs-width');
                qsWidthBtns.forEach(b => b.classList.toggle('active', b === btn));
                if (mode === 'full') {
                    qsWidthUnit.textContent = '%';
                    qsWidthRange.min = '20';
                    qsWidthRange.max = '100';
                    qsWidthRange.step = '1';
                    qsWidthRange.value = '100';
                    qsWidthVal.value = '100';
                    applyCustomSectionWidth(100, '%', true);
                    showToast('Set to Full Width (100%)');
                } else {
                    qsWidthUnit.textContent = 'px';
                    qsWidthRange.min = '320';
                    qsWidthRange.max = '1920';
                    qsWidthRange.step = '10';
                    qsWidthRange.value = '1180';
                    qsWidthVal.value = '1180';
                    applyCustomSectionWidth(1180, 'px', false);
                    showToast('Set to Boxed (1180px centered)');
                }
            });
        });

        qsWidthRange.addEventListener('input', () => {
            const val  = qsWidthRange.value;
            const unit = qsWidthUnit.textContent.trim();
            qsWidthVal.value = val;
            const isFull = unit === '%' && Number(val) >= 100;
            qsWidthBtns.forEach(b => b.classList.toggle('active', b.getAttribute('data-qs-width') === (isFull ? 'full' : 'boxed')));
            applyCustomSectionWidth(val, unit, isFull);
        });

        qsWidthVal.addEventListener('input', () => {
            const unit = qsWidthUnit.textContent.trim();
            const num  = parseInt(qsWidthVal.value, 10);
            if (!num || num < 20) return;
            qsWidthRange.value = String(Math.min(Number(qsWidthRange.max), Math.max(Number(qsWidthRange.min), num)));
            const isFull = unit === '%' && num >= 100;
            qsWidthBtns.forEach(b => b.classList.toggle('active', b.getAttribute('data-qs-width') === (isFull ? 'full' : 'boxed')));
            applyCustomSectionWidth(num, unit, isFull);
        });

        qsWidthUnit.addEventListener('click', () => {
            const isPx = qsWidthUnit.textContent.trim() === 'px';
            if (isPx) {
                qsWidthUnit.textContent = '%';
                qsWidthRange.min = '20';
                qsWidthRange.max = '100';
                qsWidthRange.step = '1';
                qsWidthRange.value = '100';
                qsWidthVal.value = '100';
                applyCustomSectionWidth(100, '%', true);
            } else {
                qsWidthUnit.textContent = 'px';
                qsWidthRange.min = '320';
                qsWidthRange.max = '1920';
                qsWidthRange.step = '10';
                qsWidthRange.value = '1180';
                qsWidthVal.value = '1180';
                applyCustomSectionWidth(1180, 'px', false);
            }
        });

        qsColsBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                if (!activeStyleComp) return;
                const n = parseInt(btn.getAttribute('data-qs-cols'), 10) || 1;
                qsColsBtns.forEach(b => b.classList.toggle('active', b === btn));
                activeStyleComp.addStyle({
                    'display': 'grid',
                    'grid-template-columns': `repeat(${n}, minmax(0, 1fr))`,
                    'gap': '24px'
                });
                showToast('Switched layout to ' + n + ' column' + (n > 1 ? 's' : ''));
            });
        });

        qsPadBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                if (!activeStyleComp) return;
                const pad = btn.getAttribute('data-qs-pad');
                qsPadBtns.forEach(b => b.classList.toggle('active', b === btn));
                activeStyleComp.addStyle({ 'padding-top': pad, 'padding-bottom': pad });
                showToast('Section padding set to ' + pad);
            });
        });

        const INNER_SECTION_HTML = '<div data-el="inner-section" style="width:100%;max-width:1180px;margin:20px auto;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:24px;"><div data-el="column" style="padding:20px;border:1px dashed #cbd5e1;border-radius:12px;background:#ffffff;"><h3 style="margin:0 0 8px;font-size:20px;font-weight:700;color:#0f172a;">Inner Column 1</h3><p style="margin:0;font-size:15px;color:#111111;line-height:1.6;">Click here to edit or add Title, Paragraph, or Image widgets.</p></div><div data-el="column" style="padding:20px;border:1px dashed #cbd5e1;border-radius:12px;background:#ffffff;"><h3 style="margin:0 0 8px;font-size:20px;font-weight:700;color:#0f172a;">Inner Column 2</h3><p style="margin:0;font-size:15px;color:#111111;line-height:1.6;">Click here to edit or add Title, Paragraph, or Image widgets.</p></div></div>';

        qsAddInnerSec.addEventListener('click', () => {
            if (!activeStyleComp) return;
            const res = activeStyleComp.append(INNER_SECTION_HTML);
            const added = Array.isArray(res) ? res[0] : res;
            if (added) {
                editor.select(added);
                const el = added.getEl && added.getEl();
                if (el && el.scrollIntoView) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            showToast('Added Inner Section inside selected section!');
        });

        // Direct Background Photo Upload + Library + Clear for any selected Section / Box
        const qsBgFileInput   = document.getElementById('qsBgFileInput');
        const qsBgUploadBtn   = document.getElementById('qsBgUploadBtn');
        const qsBgLibBtn      = document.getElementById('qsBgLibBtn');
        const qsBgImgClearBtn = document.getElementById('qsBgImgClearBtn');

        qsBgUploadBtn.addEventListener('click', () => qsBgFileInput.click());
        qsBgFileInput.addEventListener('change', () => {
            const file = qsBgFileInput.files && qsBgFileInput.files[0];
            qsBgFileInput.value = '';
            if (!file || !activeStyleComp) return;
            qsBgUploadBtn.textContent = 'Uploading...';
            qsBgUploadBtn.disabled = true;

            const fd = new FormData();
            fd.append('files[]', file);
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'api/upload-image.php', true);
            xhr.onload = () => {
                qsBgUploadBtn.textContent = '+ Upload';
                qsBgUploadBtn.disabled = false;
                let data = {};
                try { data = JSON.parse(xhr.responseText || '{}'); } catch (e) {}
                if (xhr.status >= 200 && xhr.status < 300 && data.data && data.data[0] && data.data[0].src) {
                    const url = data.data[0].src;
                    activeStyleComp.addStyle({
                        'background-image': `url("${url}")`,
                        'background-size': 'cover',
                        'background-position': 'center center',
                        'background-repeat': 'no-repeat'
                    });
                    editor.AssetManager.add({ src: url, name: data.data[0].file || file.name });
                    showToast('Background photo uploaded & applied!');
                } else {
                    showToast('Upload failed: ' + (data.errors ? data.errors.join(', ') : (data.error || 'Try another image')));
                }
            };
            xhr.onerror = () => {
                qsBgUploadBtn.textContent = '+ Upload';
                qsBgUploadBtn.disabled = false;
                showToast('Network error while uploading background photo');
            };
            xhr.send(fd);
        });

        qsBgLibBtn.addEventListener('click', () => {
            if (!activeStyleComp) return;
            editor.AssetManager.open({
                select(asset, complete) {
                    const url = asset.getSrc();
                    if (activeStyleComp && url) {
                        activeStyleComp.addStyle({
                            'background-image': `url("${url}")`,
                            'background-size': 'cover',
                            'background-position': 'center center',
                            'background-repeat': 'no-repeat'
                        });
                        showToast('Background photo updated from Library!');
                    }
                    if (complete) editor.AssetManager.close();
                }
            });
        });

        qsBgImgClearBtn.addEventListener('click', () => {
            if (!activeStyleComp) return;
            activeStyleComp.addStyle({ 'background-image': 'none' });
            showToast('Background photo removed');
        });

        // Elementor-Style Bottom Canvas Structure Bar + Inline Dashed "+ Add New Section" Box Above Footer
        function insertSectionBeforeFooter(html) {
            const wrapper = editor.getWrapper();
            const children = wrapper && wrapper.components ? wrapper.components().models : [];
            let footerIdx = -1;
            for (let i = children.length - 1; i >= 0; i--) {
                const tag = (children[i].get('tagName') || '').toLowerCase();
                if (tag === 'footer') {
                    footerIdx = i;
                    break;
                }
            }
            if (footerIdx !== -1) {
                const res = wrapper.components().add(html, { at: footerIdx });
                return Array.isArray(res) ? res[0] : res;
            }
            const res = editor.addComponents(html);
            return Array.isArray(res) ? res[0] : res;
        }

        function createStructureSection(type) {
            hideEmptyPicker();
            ensureBaseCss();
            let html = '';
            if (type === 'full') {
                html = '<section data-el="section-full" style="width:100%;padding:64px 32px;background:#f8fafc;"><div data-el="inner-section" style="width:100%;max-width:100%;"><h2 style="margin:0 0 12px;font-size:34px;font-weight:800;color:#0f172a;">Full-Width Section</h2><p style="margin:0;font-size:16px;color:#111111;line-height:1.65;">Full-width edge-to-edge section. Use the right panel to switch Width, Columns, Background, or add an Inner Section.</p></div></section>';
            } else {
                const cols = parseInt(type, 10) || 1;
                const colBoxes = Array.from({ length: cols }).map((_, i) =>
                    `<div data-el="column" style="padding:22px;border:1px dashed #cbd5e1;border-radius:12px;background:#ffffff;"><h3 style="margin:0 0 8px;font-size:20px;font-weight:700;color:#0f172a;">Column ${i + 1}</h3><p style="margin:0;font-size:15px;color:#111111;line-height:1.6;">Click to edit or insert Title, Paragraph, or Image.</p></div>`
                ).join('');
                html = `<section data-el="section" style="width:100%;padding:64px 24px;background:#ffffff;"><div data-el="inner-section" style="width:100%;max-width:1180px;margin:0 auto;display:grid;grid-template-columns:repeat(${cols},minmax(0,1fr));gap:24px;">${colBoxes}</div></section>`;
            }
            const added = insertSectionBeforeFooter(html);
            if (added) {
                editor.select(added);
                const el = added.getEl && added.getEl();
                if (el && el.scrollIntoView) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            setTimeout(ensureCanvasEndAddBox, 80);
            showToast(type === 'full' ? 'Added Full-Width Section' : ('Added ' + type + '-Column Section'));
        }

        // Inject Elementor-style dashed "+ Add New Section" box inside canvas right above <footer> (editor-only, never saved!)
        function ensureCanvasEndAddBox() {
            if (currentType !== 'page') return;
            const doc = editor.Canvas.getDocument && editor.Canvas.getDocument();
            if (!doc || !doc.body) return;

            let styleEl = doc.getElementById('pb-end-add-style');
            if (!styleEl) {
                styleEl = doc.createElement('style');
                styleEl.id = 'pb-end-add-style';
                styleEl.textContent = `
                    #pbCanvasEndAdd {
                        max-width: 1120px;
                        margin: 28px auto;
                        padding: 28px 20px;
                        border: 2px dashed #93c5fd;
                        border-radius: 16px;
                        background: linear-gradient(180deg, #f8fbff 0%, #eff6ff 100%);
                        text-align: center;
                        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        gap: 12px;
                        transition: border-color 0.16s ease, box-shadow 0.16s ease;
                    }
                    #pbCanvasEndAdd:hover {
                        border-color: #2563eb;
                        box-shadow: 0 8px 24px rgba(37, 99, 235, 0.1);
                    }
                    #pbCanvasEndAdd .pb-ea-head {
                        display: flex;
                        align-items: center;
                        gap: 9px;
                        font-size: 14px;
                        font-weight: 800;
                        color: #1e3a8a;
                    }
                    #pbCanvasEndAdd .pb-ea-plus {
                        width: 30px;
                        height: 30px;
                        border-radius: 999px;
                        background: #2563eb;
                        color: #ffffff;
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 18px;
                        font-weight: 700;
                        line-height: 1;
                    }
                    #pbCanvasEndAdd .pb-ea-btns {
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 8px;
                        flex-wrap: wrap;
                    }
                    #pbCanvasEndAdd .pb-ea-btn {
                        padding: 8px 14px;
                        border-radius: 999px;
                        border: 1px solid #bfdbfe;
                        background: #ffffff;
                        color: #1d4ed8;
                        font-family: inherit;
                        font-size: 12.5px;
                        font-weight: 700;
                        cursor: pointer;
                        transition: all 0.14s ease;
                    }
                    #pbCanvasEndAdd .pb-ea-btn:hover {
                        background: #2563eb;
                        border-color: #2563eb;
                        color: #ffffff;
                        transform: translateY(-1px);
                    }
                `;
                doc.head.appendChild(styleEl);
            }

            let box = doc.getElementById('pbCanvasEndAdd');
            if (!box) {
                box = doc.createElement('div');
                box.id = 'pbCanvasEndAdd';
                box.setAttribute('data-gjs-highlightable', 'false');
                box.setAttribute('data-gjs-selectable', 'false');
                box.setAttribute('data-gjs-hoverable', 'false');
                box.innerHTML = `
                    <div class="pb-ea-head"><span class="pb-ea-plus">+</span><span>Add New Section</span></div>
                    <div class="pb-ea-btns">
                        <button type="button" class="pb-ea-btn" data-ea="full">+ Full Width</button>
                        <button type="button" class="pb-ea-btn" data-ea="1">+ 1 Column</button>
                        <button type="button" class="pb-ea-btn" data-ea="2">+ 2 Columns</button>
                        <button type="button" class="pb-ea-btn" data-ea="3">+ 3 Columns</button>
                        <button type="button" class="pb-ea-btn" data-ea="4">+ 4 Columns</button>
                    </div>`;
                box.querySelectorAll('[data-ea]').forEach(b => {
                    b.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        createStructureSection(b.getAttribute('data-ea'));
                    });
                });
            }

            const footerEl = doc.body.querySelector('footer');
            if (footerEl && footerEl.parentNode) {
                footerEl.parentNode.insertBefore(box, footerEl);
            } else {
                doc.body.appendChild(box);
            }
        }

        editor.on('canvas:frame:load', () => setTimeout(ensureCanvasEndAddBox, 180));
        editor.on('component:add', () => setTimeout(ensureCanvasEndAddBox, 120));

        document.querySelectorAll('[data-el-struct]').forEach(btn => {
            btn.addEventListener('click', () => createStructureSection(btn.getAttribute('data-el-struct')));
        });

        // Elementor-Style Top-Center Floating Handle Above Every <section>
        const pbSecHandle     = document.getElementById('pbSecHandle');
        const pbSecAddPopover = document.getElementById('pbSecAddPopover');
        let activeHandleSec   = null;
        let hideHandleTimer   = null;

        function buildStructureHtml(type) {
            if (type === 'full') {
                return '<section data-el="section-full" style="width:100%;padding:64px 32px;background:#f8fafc;"><div data-el="inner-section" style="width:100%;max-width:100%;"><h2 style="margin:0 0 12px;font-size:34px;font-weight:800;color:#0f172a;">Full-Width Section</h2><p style="margin:0;font-size:16px;color:#111111;line-height:1.65;">Full-width edge-to-edge section. Use the right panel to customize Width, Columns, Background, or add an Inner Section.</p></div></section>';
            }
            const cols = parseInt(type, 10) || 1;
            const colBoxes = Array.from({ length: cols }).map((_, i) =>
                `<div data-el="column" style="padding:22px;border:1px dashed #cbd5e1;border-radius:12px;background:#ffffff;"><h3 style="margin:0 0 8px;font-size:20px;font-weight:700;color:#0f172a;">Column ${i + 1}</h3><p style="margin:0;font-size:15px;color:#111111;line-height:1.6;">Click to edit or insert Title, Paragraph, or Image.</p></div>`
            ).join('');
            return `<section data-el="section" style="width:100%;padding:64px 24px;background:#ffffff;"><div data-el="inner-section" style="width:100%;max-width:1180px;margin:0 auto;display:grid;grid-template-columns:repeat(${cols},minmax(0,1fr));gap:24px;">${colBoxes}</div></section>`;
        }

        function findParentSection(comp) {
            let cur = comp;
            while (cur) {
                const tag = (cur.get('tagName') || '').toLowerCase();
                if (tag === 'section') return cur;
                cur = cur.parent && cur.parent();
            }
            return null;
        }

        function positionSectionHandle(secComp) {
            if (!secComp) {
                pbSecHandle.classList.remove('visible');
                pbSecAddPopover.classList.remove('open');
                return;
            }
            const el = secComp.getEl && secComp.getEl();
            const frameEl = editor.Canvas.getFrameEl && editor.Canvas.getFrameEl();
            if (!el || !frameEl) return;

            const elRect    = el.getBoundingClientRect();
            const frameRect = frameEl.getBoundingClientRect();
            const wrapRect  = canvasWrapEl.getBoundingClientRect();

            const topPos  = (frameRect.top - wrapRect.top) + elRect.top;
            const leftPos = (frameRect.left - wrapRect.left) + elRect.left + (elRect.width / 2);

            if (topPos < -40 || topPos > wrapRect.height + 20) {
                pbSecHandle.classList.remove('visible');
                return;
            }
            pbSecHandle.style.top  = Math.max(28, topPos) + 'px';
            pbSecHandle.style.left = Math.max(120, Math.min(wrapRect.width - 320, leftPos)) + 'px';
            pbSecHandle.classList.add('visible');
        }

        function showHandleForSection(secComp) {
            if (!secComp) return;
            clearTimeout(hideHandleTimer);
            activeHandleSec = secComp;
            positionSectionHandle(secComp);
        }

        function scheduleHideHandle() {
            clearTimeout(hideHandleTimer);
            hideHandleTimer = setTimeout(() => {
                if (!pbSecHandle.matches(':hover')) {
                    const selSec = findParentSection(editor.getSelected());
                    if (selSec) {
                        activeHandleSec = selSec;
                        positionSectionHandle(selSec);
                    } else {
                        pbSecHandle.classList.remove('visible');
                        pbSecAddPopover.classList.remove('open');
                    }
                }
            }, 260);
        }

        editor.on('component:hovered', (comp) => {
            const sec = findParentSection(comp);
            if (sec) showHandleForSection(sec);
        });
        editor.on('component:selected', (comp) => {
            const sec = findParentSection(comp);
            if (sec) showHandleForSection(sec);
            else scheduleHideHandle();
        });
        editor.on('canvas:frame:load', () => {
            const win = editor.Canvas.getWindow();
            if (win) {
                win.addEventListener('scroll', () => {
                    if (activeHandleSec && pbSecHandle.classList.contains('visible')) {
                        positionSectionHandle(activeHandleSec);
                    }
                }, { passive: true });
            }
        });
        pbSecHandle.addEventListener('mouseenter', () => clearTimeout(hideHandleTimer));
        pbSecHandle.addEventListener('mouseleave', scheduleHideHandle);

        document.getElementById('pbSecAddAboveBtn').addEventListener('click', () => {
            pbSecAddPopover.classList.toggle('open');
        });
        document.querySelectorAll('[data-sec-above]').forEach(btn => {
            btn.addEventListener('click', () => {
                if (!activeHandleSec || !activeHandleSec.parent()) return;
                const type = btn.getAttribute('data-sec-above');
                const idx  = activeHandleSec.index();
                const res  = activeHandleSec.parent().components().add(buildStructureHtml(type), { at: idx });
                const added = Array.isArray(res) ? res[0] : res;
                pbSecAddPopover.classList.remove('open');
                if (added) {
                    editor.select(added);
                    showHandleForSection(added);
                    const el = added.getEl && added.getEl();
                    if (el && el.scrollIntoView) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                showToast(type === 'full' ? 'Added Full-Width Section above' : ('Added ' + type + '-Col Section above'));
            });
        });

        document.getElementById('pbSecInnerBtn').addEventListener('click', () => {
            if (!activeHandleSec) return;
            pbSecAddPopover.classList.remove('open');
            const res = activeHandleSec.append(INNER_SECTION_HTML);
            const added = Array.isArray(res) ? res[0] : res;
            if (added) {
                editor.select(added);
                const el = added.getEl && added.getEl();
                if (el && el.scrollIntoView) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            showToast('Added Inner Section inside this section');
        });

        document.getElementById('pbSecDupBtn').addEventListener('click', () => {
            if (!activeHandleSec || !activeHandleSec.parent()) return;
            pbSecAddPopover.classList.remove('open');
            const clone = activeHandleSec.clone();
            const idx   = activeHandleSec.index();
            activeHandleSec.parent().components().add(clone, { at: idx + 1 });
            editor.select(clone);
            showHandleForSection(clone);
            showToast('Section duplicated!');
        });

        document.getElementById('pbSecDelBtn').addEventListener('click', () => {
            if (!activeHandleSec) return;
            pbSecAddPopover.classList.remove('open');
            if (confirm('Delete this section?')) {
                activeHandleSec.remove();
                activeHandleSec = null;
                pbSecHandle.classList.remove('visible');
                showToast('Section deleted');
            }
        });

        editor.on('component:selected', (comp) => {
            const tag = (comp.get('tagName') || 'element').toLowerCase();
            const isImg = tag === 'img' || comp.get('type') === 'image';
            const svgTarget = findTargetSvg(comp);
            const niceName = FRIENDLY_NAMES[tag] || (comp.getName ? comp.getName() : tag.toUpperCase());
            selNameEl.textContent = 'Editing: ' + (svgTarget && (tag === 'svg' || tag === 'path' || tag === 'polygon' || tag === 'circle' || tag === 'rect' || tag === 'polyline') ? 'SVG Icon' : niceName);
            selActionsEl.style.display = 'flex';
            selBtnSvg.style.display = svgTarget ? 'inline-flex' : 'none';

            if (isImg) {
                setRightStylePanel(null);
                setRightImagePanel(comp);
                selHintEl.textContent = 'Upload a new photo or pick from Library above';
            } else {
                setRightImagePanel(null);
                setRightStylePanel(comp);
                if (svgTarget) {
                    selHintEl.textContent = 'Click "SVG" above or "Icon / SVG" in top bar to swap icon';
                } else if (tag === 'a') {
                    selHintEl.textContent = 'Open "Motion" tab to set Link URL, Hover & Scroll FX';
                } else if (tag === 'section' || tag === 'div') {
                    selHintEl.textContent = 'Click "BG" for photo, or "Motion" for Parallax Scroll';
                } else {
                    selHintEl.textContent = 'Double-click text to type, or use Style & Motion tabs';
                }
            }
        });

        editor.on('component:deselected', () => {
            if (!editor.getSelected()) {
                selNameEl.textContent = 'Click any item on the page';
                selActionsEl.style.display = 'none';
                selBtnSvg.style.display = 'none';
                setRightImagePanel(null);
                setRightStylePanel(null);
                selHintEl.textContent = 'Tip: Use Style for colors & Motion for Parallax / Scroll FX';
            }
        });

        // Icon / SVG Picker Modal Logic
        const SVG_ICONS = [
            { name: 'Shield', path: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>' },
            { name: 'Lock', path: '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>' },
            { name: 'Key', path: '<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>' },
            { name: 'Star', path: '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>' },
            { name: 'Users', path: '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>' },
            { name: 'Book', path: '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>' },
            { name: 'Layers', path: '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>' },
            { name: 'Globe', path: '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>' },
            { name: 'CPU', path: '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><line x1="9" y1="1" x2="9" y2="4"/><line x1="15" y1="1" x2="15" y2="4"/><line x1="9" y1="20" x2="9" y2="23"/><line x1="15" y1="20" x2="15" y2="23"/><line x1="20" y1="9" x2="23" y2="9"/><line x1="20" y1="14" x2="23" y2="14"/><line x1="1" y1="9" x2="4" y2="9"/><line x1="1" y1="14" x2="4" y2="14"/>' },
            { name: 'Award', path: '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>' },
            { name: 'Code', path: '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>' },
            { name: 'Terminal', path: '<polyline points="4 17 10 11 4 5"/><line x1="12" y1="19" x2="20" y2="19"/>' },
            { name: 'Zap', path: '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>' },
            { name: 'Check', path: '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>' },
            { name: 'Mail', path: '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>' },
            { name: 'Calendar', path: '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>' },
            { name: 'Database', path: '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>' },
            { name: 'Eye', path: '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>' }
        ];

        const svgModalBg = document.getElementById('svgModalBg');
        const svgCodeInput = document.getElementById('pbSvgCodeInput');
        const iconGrid = document.getElementById('pbIconGrid');
        let activeSvgComp = null;

        function replaceSvgComponent(svgHtml) {
            if (!activeSvgComp) return;
            const clean = svgHtml.trim();
            if (!clean.toLowerCase().includes('<svg')) {
                showToast('Please provide valid <svg>...</svg> markup');
                return;
            }
            const replaced = activeSvgComp.replaceWith(clean);
            if (replaced && replaced[0]) editor.select(replaced[0]);
            svgModalBg.classList.remove('open');
            showToast('SVG icon updated!');
        }

        function openSvgModal() {
            const sel = editor.getSelected();
            activeSvgComp = findTargetSvg(sel);
            if (!activeSvgComp) {
                showToast('Click an icon or SVG on the page first!');
                return;
            }
            svgCodeInput.value = activeSvgComp.toHTML();
            svgModalBg.classList.add('open');
        }

        SVG_ICONS.forEach(ic => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pb-icon-btn';
            btn.innerHTML = `<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${ic.path}</svg><span>${ic.name}</span>`;
            btn.addEventListener('click', () => {
                const attrs = activeSvgComp ? activeSvgComp.getAttributes() : {};
                const w = attrs.width || '22';
                const h = attrs.height || '22';
                const svgStr = `<svg width="${w}" height="${h}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${ic.path}</svg>`;
                replaceSvgComponent(svgStr);
            });
            iconGrid.appendChild(btn);
        });

        document.getElementById('btnChangeSvg').addEventListener('click', openSvgModal);
        selBtnSvg.addEventListener('click', openSvgModal);
        document.getElementById('svgModalClose').addEventListener('click', () => svgModalBg.classList.remove('open'));
        svgModalBg.addEventListener('click', (e) => { if (e.target === svgModalBg) svgModalBg.classList.remove('open'); });
        document.getElementById('pbApplySvgBtn').addEventListener('click', () => replaceSvgComponent(svgCodeInput.value));
        document.getElementById('pbSvgFileInput').addEventListener('change', (e) => {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => {
                svgCodeInput.value = String(reader.result || '');
                replaceSvgComponent(svgCodeInput.value);
            };
            reader.readAsText(file);
            e.target.value = '';
        });

        document.getElementById('selBtnBg').addEventListener('click', () => {
            document.getElementById('btnBgImage').click();
        });
        document.getElementById('selBtnDup').addEventListener('click', () => {
            const sel = editor.getSelected();
            if (sel && sel.parent()) {
                const clone = sel.clone();
                const idx = sel.index();
                sel.parent().components().add(clone, { at: idx + 1 });
                editor.select(clone);
                showToast('Duplicated!');
            }
        });
        document.getElementById('selBtnDel').addEventListener('click', () => {
            const sel = editor.getSelected();
            if (sel) {
                sel.remove();
                showToast('Removed element');
            }
        });

        const emptyPicker = document.getElementById('emptyPicker');
        function hideEmptyPicker() {
            emptyPicker.classList.remove('visible');
        }

        function ensureBaseCss() {
            if (!preservedBaseCss && (!editor.getCss() || editor.getCss().trim().length < 20)) {
                preservedBaseCss = BASE_CSS;
                injectPreservedCss(preservedBaseCss);
            }
        }

        // Elementor-Style Widgets (click to insert into/after selected element)
        const WIDGETS = [
            {
                name: 'Full Section',
                icon: '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="6" y1="12" x2="18" y2="12"/>',
                html: '<section data-el="section-full" style="width:100%;padding:64px 32px;background:#f8fafc;"><div data-el="inner-section" style="width:100%;max-width:100%;"><h2 style="margin:0 0 12px;font-size:34px;font-weight:800;color:#0f172a;">Full-Width Section</h2><p style="margin:0;font-size:16px;color:#111111;line-height:1.65;">Edge-to-edge full-width section. Click any widget on the left or "+ Add Inner Section" on the right.</p></div></section>'
            },
            {
                name: 'Inner Section',
                icon: '<rect x="3" y="4" width="18" height="16" rx="2"/><line x1="12" y1="4" x2="12" y2="20"/>',
                html: INNER_SECTION_HTML
            },
            {
                name: 'Title',
                icon: '<path d="M4 6h16"/><path d="M12 6v12"/><path d="M8 18h8"/>',
                html: '<h2 style="margin:12px 0;font-size:32px;font-weight:800;color:#0f172a;line-height:1.2;">Add Your Heading Title</h2>'
            },
            {
                name: 'Paragraph',
                icon: '<line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="14" y2="18"/>',
                html: '<p style="margin:10px 0;font-size:16px;line-height:1.65;color:#111111;">Write your paragraph text here. Click on this block to edit text, size, and color from the right panel.</p>'
            },
            {
                name: 'Image',
                icon: '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
                html: '<img src="https://images.unsplash.com/photo-1550751827-4bd374c3f58b?auto=format&fit=crop&w=1000&q=80" alt="CyStar Photo" style="width:100%;max-width:640px;height:auto;border-radius:12px;display:block;margin:12px 0;object-fit:cover;">'
            },
            {
                name: 'Button',
                icon: '<rect x="3" y="7" width="18" height="10" rx="5"/><line x1="8" y1="12" x2="16" y2="12"/>',
                html: '<a href="#" style="display:inline-block;padding:12px 24px;border-radius:999px;background:#2563eb;color:#ffffff;font-weight:700;font-size:14px;text-decoration:none;margin:10px 0;">Click Here</a>'
            },
            {
                name: 'Icon Box',
                icon: '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
                html: '<div style="padding:22px;border:1px solid #e2e8f0;border-radius:14px;background:#ffffff;margin:12px 0;"><div style="width:42px;height:42px;border-radius:10px;background:#eff6ff;color:#2563eb;display:flex;align-items:center;justify-content:center;margin-bottom:12px;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div><h3 style="margin:0 0 8px;font-size:19px;font-weight:700;color:#0f172a;">Feature Title</h3><p style="margin:0;font-size:14.5px;color:#334155;line-height:1.6;">Short description for this highlight or research item.</p></div>'
            },
            {
                name: 'Divider',
                icon: '<line x1="3" y1="12" x2="21" y2="12"/>',
                html: '<hr style="border:none;border-top:1px solid #cbd5e1;margin:22px 0;width:100%;">'
            },
            {
                name: 'Spacer',
                icon: '<polyline points="8 6 12 2 16 6"/><polyline points="8 18 12 22 16 18"/><line x1="12" y1="2" x2="12" y2="22"/>',
                html: '<div style="height:48px;width:100%;"></div>'
            },
            {
                name: '2 Columns',
                icon: '<rect x="3" y="4" width="7" height="16" rx="1"/><rect x="14" y="4" width="7" height="16" rx="1"/>',
                html: '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:24px;margin:16px 0;"><div style="padding:20px;border:1px dashed #cbd5e1;border-radius:12px;"><h3 style="margin:0 0 8px;font-size:20px;color:#0f172a;">Column 1</h3><p style="margin:0;font-size:15px;color:#334155;">Add text or images here.</p></div><div style="padding:20px;border:1px dashed #cbd5e1;border-radius:12px;"><h3 style="margin:0 0 8px;font-size:20px;color:#0f172a;">Column 2</h3><p style="margin:0;font-size:15px;color:#334155;">Add text or images here.</p></div></div>'
            },
            {
                name: '3 Columns',
                icon: '<rect x="2" y="4" width="5" height="16" rx="1"/><rect x="9.5" y="4" width="5" height="16" rx="1"/><rect x="17" y="4" width="5" height="16" rx="1"/>',
                html: '<div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px;margin:16px 0;"><div style="padding:18px;border:1px dashed #cbd5e1;border-radius:12px;"><h3 style="margin:0 0 6px;font-size:18px;color:#0f172a;">Column 1</h3><p style="margin:0;font-size:14px;color:#334155;">Edit content here.</p></div><div style="padding:18px;border:1px dashed #cbd5e1;border-radius:12px;"><h3 style="margin:0 0 6px;font-size:18px;color:#0f172a;">Column 2</h3><p style="margin:0;font-size:14px;color:#334155;">Edit content here.</p></div><div style="padding:18px;border:1px dashed #cbd5e1;border-radius:12px;"><h3 style="margin:0 0 6px;font-size:18px;color:#0f172a;">Column 3</h3><p style="margin:0;font-size:14px;color:#334155;">Edit content here.</p></div></div>'
            },
            {
                name: 'Section',
                icon: '<rect x="3" y="5" width="18" height="14" rx="2"/><line x1="7" y1="10" x2="17" y2="10"/><line x1="7" y1="14" x2="13" y2="14"/>',
                html: '<section style="padding:64px 24px;background:#ffffff;"><div style="max-width:1140px;margin:0 auto;"><h2 style="margin:0 0 12px;font-size:32px;font-weight:800;color:#0f172a;">New Section</h2><p style="margin:0;font-size:16px;color:#111111;line-height:1.65;">Click inside this section and use Widgets on the left to add Title, Paragraph, Image, or Columns.</p></div></section>'
            }
        ];

        function addWidgetToPage(widget) {
            hideEmptyPicker();
            ensureBaseCss();
            const sel = editor.getSelected();
            let added = null;

            const isTopSection = widget.name === 'Section' || widget.name === 'Full Section';
            if (sel && !isTopSection) {
                const tag = (sel.get('tagName') || '').toLowerCase();
                const containerTags = ['section', 'div', 'article', 'main', 'header', 'footer', 'aside'];
                if (containerTags.includes(tag)) {
                    const res = sel.append(widget.html);
                    added = Array.isArray(res) ? res[0] : res;
                } else if (sel.parent()) {
                    const idx = sel.index();
                    const res = sel.parent().components().add(widget.html, { at: idx + 1 });
                    added = Array.isArray(res) ? res[0] : res;
                }
            }

            if (!added) {
                const wrapped = isTopSection
                    ? widget.html
                    : `<section style="padding:32px 24px;"><div style="max-width:1180px;margin:0 auto;">${widget.html}</div></section>`;
                const res = editor.addComponents(wrapped);
                added = Array.isArray(res) ? res[0] : res;
            }

            if (added) {
                editor.select(added);
                const el = added.getEl && added.getEl();
                if (el && el.scrollIntoView) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            showToast('Added "' + widget.name + '" widget — edit on the right panel');
        }

        const widgetListEl = document.getElementById('widgetList');
        WIDGETS.forEach(w => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pb-widget-tile';
            btn.innerHTML = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${w.icon}</svg><span>${w.name}</span>`;
            btn.addEventListener('click', () => addWidgetToPage(w));
            widgetListEl.appendChild(btn);
        });

        function addSectionToPage(sec) {
            hideEmptyPicker();
            ensureBaseCss();
            const added = editor.addComponents(sec.html);
            if (added && added[0]) {
                editor.select(added[0]);
            }
            showToast('Added "' + sec.title + '" section');
        }

        function applyTemplate(tpl, skipConfirm = false) {
            const hasContent = editor.getHtml().trim().length > 0;
            if (hasContent && !skipConfirm) {
                if (!confirm('Apply the "' + tpl.title + '" template? This will replace the current layout on this page.')) {
                    return;
                }
            }
            hideEmptyPicker();
            preservedBaseCss = BASE_CSS;
            injectPreservedCss(preservedBaseCss);
            editor.setComponents(tpl.html);
            editor.setStyle('');
            showToast('Applied "' + tpl.title + '" template');
        }

        // Populate Left Panel (+ Add Section)
        const sectionListEl = document.getElementById('sectionList');
        SECTIONS.forEach(sec => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pb-item-card';
            btn.innerHTML = `<div class="pb-item-title"><span>+ ${sec.title}</span><span class="pb-item-badge">${sec.badge}</span></div><div class="pb-item-desc">${sec.desc}</div>`;
            btn.addEventListener('click', () => addSectionToPage(sec));
            sectionListEl.appendChild(btn);
        });

        // Populate Left Panel (Templates 2x2 grid — always visible!) + Empty-Page Overlay Picker
        const templateListEl = document.getElementById('templateList');
        const emptyTemplateGrid = document.getElementById('emptyTemplateGrid');
        TEMPLATES.forEach(tpl => {
            const leftBtn = document.createElement('button');
            leftBtn.type = 'button';
            leftBtn.className = 'pb-tpl-mini';
            leftBtn.innerHTML = `<strong>${tpl.title}</strong><span>${tpl.tag}</span>`;
            leftBtn.addEventListener('click', () => applyTemplate(tpl, false));
            templateListEl.appendChild(leftBtn);

            const gridCard = document.createElement('button');
            gridCard.type = 'button';
            gridCard.className = 'pb-tpl-card';
            gridCard.innerHTML = `<div class="pb-tpl-preview">${tpl.tag}</div><h4>${tpl.title}</h4><span>${tpl.desc}</span>`;
            gridCard.addEventListener('click', () => applyTemplate(tpl, true));
            emptyTemplateGrid.appendChild(gridCard);
        });

        document.getElementById('btnStartBlank').addEventListener('click', () => {
            hideEmptyPicker();
            ensureBaseCss();
            showToast('Blank page ready — click "+ Add Section" on the left!');
        });

        const leftPanel = document.getElementById('leftPanel');
        const btnToggleLeft = document.getElementById('btnToggleLeft');
        btnToggleLeft.addEventListener('click', () => {
            leftPanel.classList.toggle('collapsed');
            btnToggleLeft.classList.toggle('is-active', !leftPanel.classList.contains('collapsed'));
        });

        const currentType = <?php echo json_encode($itemType); ?>;
        const currentSlug = <?php echo json_encode($pageSlug); ?>;
        const apiBase = 'api/save-page.php?type=' + encodeURIComponent(currentType) + '&page=' + encodeURIComponent(currentSlug);
        const GJS_MARKER = '/* __PB_GJS_EDITS__ */';
        let preservedBaseCss = '';

        function injectPreservedCss(cssText) {
            const doc = editor.Canvas.getDocument();
            if (!doc || !doc.head) return;
            let styleEl = doc.getElementById('pb-preserved-css');
            if (!styleEl) {
                styleEl = doc.createElement('style');
                styleEl.id = 'pb-preserved-css';
                doc.head.insertBefore(styleEl, doc.head.firstChild);
            }
            // Editor-only helper: pause 3D floating motion on .cy-iso-layer so the top layer & SVG icon are always easy to click & select
            const editorOnlyFix = '\n/* editor-only hit-test helper */\n.cy-iso-layer { animation: none !important; }\n.cy-iso-l3 { z-index: 10 !important; pointer-events: auto !important; }\n.cy-iso-l3 svg { pointer-events: auto !important; cursor: pointer !important; }\n';
            styleEl.textContent = (cssText || '') + editorOnlyFix;
        }

        editor.on('canvas:frame:load', () => {
            if (preservedBaseCss) injectPreservedCss(preservedBaseCss);
        });

        // Load saved JSON from PHP API (always uses latest html + css so custom design is never lost)
        async function loadPage() {
            try {
                const res = await fetch(apiBase + '&action=load');
                const data = await res.json();
                if (data.status === 'ok' && data.page) {
                    document.getElementById('pageTitle').value = data.page.title || currentSlug;

                    const fullCss = String(data.page.css || BASE_CSS);
                    const markerIdx = fullCss.indexOf(GJS_MARKER);
                    if (markerIdx !== -1) {
                        preservedBaseCss = fullCss.slice(0, markerIdx).trim();
                        const gjsEditsCss = fullCss.slice(markerIdx + GJS_MARKER.length).trim();
                        editor.setComponents(data.page.html || '');
                        editor.setStyle(gjsEditsCss);
                    } else {
                        preservedBaseCss = fullCss;
                        editor.setComponents(data.page.html || '');
                        editor.setStyle('');
                    }
                    injectPreservedCss(preservedBaseCss);
                    setTimeout(() => {
                        injectPreservedCss(preservedBaseCss);
                        ensureCanvasEndAddBox();
                    }, 180);

                    populateRevisions(data.revisions || []);

                    // Show inside-page template picker if this is a brand-new empty page
                    if (!data.page.html || data.page.html.trim() === '') {
                        emptyPicker.classList.add('visible');
                    } else {
                        hideEmptyPicker();
                    }
                }
            } catch (err) {
                showToast('Failed to load page data');
            }
        }

        function populateRevisions(revs) {
            const sel = document.getElementById('revSelect');
            sel.innerHTML = `<option value="">Revisions (${revs.length})</option>` +
                revs.map(r => `<option value="${r}">Restore: ${r.replace('.json', '')}</option>`).join('');
        }

        // Save & Publish (preserves 100% of custom page CSS + appends any GrapesJS visual style edits)
        document.getElementById('btnSave').addEventListener('click', async () => {
            const btn = document.getElementById('btnSave');
            btn.textContent = 'Saving...';
            try {
                const gjsEditsCss = (editor.getCss() || '').trim();
                const mergedCss = preservedBaseCss
                    ? (gjsEditsCss ? preservedBaseCss + '\n\n' + GJS_MARKER + '\n' + gjsEditsCss : preservedBaseCss)
                    : gjsEditsCss;

                const payload = {
                    title: document.getElementById('pageTitle').value || currentSlug,
                    html: editor.getHtml(),
                    css: mergedCss,
                    gjs_data: null
                };
                const res = await fetch(apiBase + '&action=save', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.status === 'ok') {
                    showToast('Saved & published to ' + currentSlug + '.json!');
                    const reloadRes = await fetch(apiBase + '&action=load');
                    const reloadData = await reloadRes.json();
                    if (reloadData.revisions) populateRevisions(reloadData.revisions);
                } else {
                    showToast('Error: ' + (data.message || 'Save failed'));
                }
            } catch (err) {
                showToast('Network error while saving');
            } finally {
                btn.textContent = 'Save & Publish';
            }
        });

        // Restore a previous revision
        document.getElementById('revSelect').addEventListener('change', async (e) => {
            const rev = e.target.value;
            if (!rev) return;
            if (!confirm('Restore backup ' + rev + '? Current unsaved edits will be replaced.')) {
                e.target.value = '';
                return;
            }
            const res = await fetch(apiBase + '&action=restore', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ revision: rev })
            });
            const data = await res.json();
            if (data.status === 'ok') {
                showToast('Restored ' + rev);
                loadPage();
            }
            e.target.value = '';
        });

        // Device switcher buttons
        document.querySelectorAll('[data-device]').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-device]').forEach(b => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                editor.setDevice(btn.getAttribute('data-device'));
            });
        });

        // Quick Background Image picker for selected section/element
        document.getElementById('btnBgImage').addEventListener('click', () => {
            const selected = editor.getSelected();
            if (!selected) {
                showToast('Click a section or box on the page first!');
                return;
            }
            const am = editor.AssetManager;
            am.open({
                select(asset, complete) {
                    const src = asset.getSrc();
                    selected.addStyle({
                        'background-image': `url('${src}')`,
                        'background-size': 'cover',
                        'background-position': 'center center',
                        'background-repeat': 'no-repeat'
                    });
                    if (complete) am.close();
                    showToast('Background image updated!');
                }
            });
        });

        // Undo / Redo (Toolbar buttons + Ctrl+Z / Ctrl+Y / Ctrl+Shift+Z keyboard shortcuts)
        function runBuilderUndo() {
            if (editor.UndoManager.hasUndo()) {
                editor.UndoManager.undo();
                const sel = editor.getSelected();
                if (sel) {
                    const tag = (sel.get('tagName') || '').toLowerCase();
                    if (tag === 'img' || sel.get('type') === 'image') setRightImagePanel(sel);
                    else setRightStylePanel(sel);
                }
                showToast('Undone (Ctrl+Z)');
            } else {
                showToast('Nothing to undo');
            }
        }
        function runBuilderRedo() {
            if (editor.UndoManager.hasRedo()) {
                editor.UndoManager.redo();
                const sel = editor.getSelected();
                if (sel) {
                    const tag = (sel.get('tagName') || '').toLowerCase();
                    if (tag === 'img' || sel.get('type') === 'image') setRightImagePanel(sel);
                    else setRightStylePanel(sel);
                }
                showToast('Redone');
            }
        }

        function handleBuilderShortcuts(e) {
            const mod = e.ctrlKey || e.metaKey;
            if (!mod) return;
            const target = e.target;
            const isTyping = target && (
                target.tagName === 'INPUT' ||
                target.tagName === 'TEXTAREA' ||
                target.isContentEditable
            );
            const key = (e.key || '').toLowerCase();
            if (key === 'z' && !e.shiftKey && !isTyping) {
                e.preventDefault();
                runBuilderUndo();
            } else if ((key === 'y' || (key === 'z' && e.shiftKey)) && !isTyping) {
                e.preventDefault();
                runBuilderRedo();
            } else if (key === 's') {
                e.preventDefault();
                document.getElementById('btnSave').click();
            }
        }

        document.getElementById('btnUndo').addEventListener('click', runBuilderUndo);
        document.getElementById('btnRedo').addEventListener('click', runBuilderRedo);
        window.addEventListener('keydown', handleBuilderShortcuts);
        editor.on('canvas:frame:load', () => {
            const win = editor.Canvas.getWindow && editor.Canvas.getWindow();
            if (win) win.addEventListener('keydown', handleBuilderShortcuts);
        });

        loadPage();
    </script>
</body>
</html>
