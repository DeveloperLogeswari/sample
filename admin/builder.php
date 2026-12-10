<?php
require_once __DIR__ . '/auth.php';
require_admin_login();

$pageSlug = sanitize_slug((string)($_GET['page'] ?? 'home'));
$liveUrl  = $pageSlug === 'home' ? '../index.php' : '../index.php?page=' . urlencode($pageSlug);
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
            <span class="pb-logo">&#9733; CYSTAR &middot; <?php echo htmlspecialchars($pageSlug, ENT_QUOTES, 'UTF-8'); ?></span>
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
        <!-- Left Sidebar: Templates + Add Section (all visible together) -->
        <aside class="pb-left-panel" id="leftPanel">
            <div class="pb-left-body">
                <div class="pb-left-group-title">
                    <span>Page Templates</span>
                    <span style="font-size:10px;color:#64748b;font-weight:600;">Click to apply</span>
                </div>
                <div class="pb-tpl-mini-grid" id="templateList"></div>

                <div class="pb-left-group-title">
                    <span>+ Add Section</span>
                    <span style="font-size:10px;color:#64748b;font-weight:600;">Click to append</span>
                </div>
                <div id="sectionList"></div>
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
                autoAdd: true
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
                            { property: 'background-color', name: 'Background Color' },
                            { property: 'background-image', name: 'Background Photo' },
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
                            { property: 'color', name: 'Text Color' },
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

        const selBtnSvg = document.getElementById('selBtnSvg');

        editor.on('component:selected', (comp) => {
            const tag = (comp.get('tagName') || 'element').toLowerCase();
            const svgTarget = findTargetSvg(comp);
            const niceName = FRIENDLY_NAMES[tag] || (comp.getName ? comp.getName() : tag.toUpperCase());
            selNameEl.textContent = 'Editing: ' + (svgTarget && (tag === 'svg' || tag === 'path' || tag === 'polygon' || tag === 'circle' || tag === 'rect' || tag === 'polyline') ? 'SVG Icon' : niceName);
            selActionsEl.style.display = 'flex';
            selBtnSvg.style.display = svgTarget ? 'inline-flex' : 'none';
            if (svgTarget) {
                selHintEl.textContent = 'Click "SVG" above or "Icon / SVG" in top bar to swap icon';
            } else if (tag === 'a') {
                selHintEl.textContent = 'Open "Motion" tab to set Link URL, Hover & Scroll FX';
            } else if (tag === 'section' || tag === 'div') {
                selHintEl.textContent = 'Click "BG" for photo, or "Motion" for Parallax Scroll';
            } else {
                selHintEl.textContent = 'Double-click text to type, or use Style & Motion tabs';
            }
        });

        editor.on('component:deselected', () => {
            if (!editor.getSelected()) {
                selNameEl.textContent = 'Click any item on the page';
                selActionsEl.style.display = 'none';
                selBtnSvg.style.display = 'none';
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
            if (!editor.getCss() || editor.getCss().trim().length < 20) {
                editor.setStyle(BASE_CSS);
            }
        }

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
            editor.setComponents(tpl.html);
            editor.setStyle(BASE_CSS);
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

        const currentSlug = <?php echo json_encode($pageSlug); ?>;
        const apiBase = 'api/save-page.php?page=' + encodeURIComponent(currentSlug);

        // Load saved JSON from PHP API
        async function loadPage() {
            try {
                const res = await fetch(apiBase + '&action=load');
                const data = await res.json();
                if (data.status === 'ok' && data.page) {
                    document.getElementById('pageTitle').value = data.page.title || currentSlug;
                    if (data.page.gjs_data) {
                        editor.loadProjectData(data.page.gjs_data);
                    } else {
                        editor.setComponents(data.page.html || '');
                        editor.setStyle(data.page.css || BASE_CSS);
                    }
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

        // Save & Publish
        document.getElementById('btnSave').addEventListener('click', async () => {
            const btn = document.getElementById('btnSave');
            btn.textContent = 'Saving...';
            try {
                const payload = {
                    title: document.getElementById('pageTitle').value || currentSlug,
                    html: editor.getHtml(),
                    css: editor.getCss(),
                    gjs_data: editor.getProjectData()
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

        // Undo / Redo
        document.getElementById('btnUndo').addEventListener('click', () => editor.UndoManager.undo());
        document.getElementById('btnRedo').addEventListener('click', () => editor.UndoManager.redo());

        loadPage();
    </script>
</body>
</html>
