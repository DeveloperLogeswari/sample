<?php
require_once __DIR__ . '/auth.php';
require_admin_login();

$rootDir    = dirname(__DIR__);
$pagesDir   = $rootDir . '/data/pages';
$headersDir = $rootDir . '/data/headers';
$footersDir = $rootDir . '/data/footers';
$revBaseDir = $rootDir . '/data/revisions';
$uploadsDir = $rootDir . '/uploads';

if (!is_dir($pagesDir))   mkdir($pagesDir, 0755, true);
if (!is_dir($headersDir)) mkdir($headersDir, 0755, true);
if (!is_dir($footersDir)) mkdir($footersDir, 0755, true);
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

            $headerSlug = sanitize_slug((string)($_POST['header_slug'] ?? 'default'));
            if (($_POST['header_slug'] ?? '') === 'none') $headerSlug = 'none';
            if (($_POST['header_slug'] ?? '') === '') $headerSlug = '';

            $footerSlug = sanitize_slug((string)($_POST['footer_slug'] ?? 'default'));
            if (($_POST['footer_slug'] ?? '') === 'none') $footerSlug = 'none';
            if (($_POST['footer_slug'] ?? '') === '') $footerSlug = '';

            $starterPayload = [
                'slug'        => $slug,
                'title'       => $title . ' — Cystar',
                'header_slug' => $headerSlug,
                'footer_slug' => $footerSlug,
                'updated_at'  => date('Y-m-d H:i:s'),
                'html'        => '',
                'css'         => $baseCss,
                'gjs_data'    => null
            ];
            file_put_contents(
                $pagesDir . '/' . $slug . '.json',
                json_encode($starterPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                LOCK_EX
            );

            header('Location: builder.php?page=' . urlencode($slug));
            exit;
        }
    } elseif ($postAction === 'duplicate_page') {
        $srcSlug = sanitize_slug((string)($_POST['slug'] ?? ''));
        $srcFile = $pagesDir . '/' . $srcSlug . '.json';
        if (!file_exists($srcFile)) {
            $flashMsg  = 'Source page "' . $srcSlug . '" was not found.';
            $flashType = 'error';
        } else {
            $newSlug = $srcSlug . '-copy';
            $counter = 2;
            while (file_exists($pagesDir . '/' . $newSlug . '.json')) {
                $newSlug = $srcSlug . '-copy-' . $counter;
                $counter++;
            }
            $decoded = json_decode(file_get_contents($srcFile), true);
            if (!is_array($decoded)) {
                $decoded = [];
            }
            $decoded['slug']       = $newSlug;
            $decoded['title']      = trim((string)($decoded['title'] ?? ucfirst($srcSlug))) . ' (Copy)';
            $decoded['updated_at'] = date('Y-m-d H:i:s');
            file_put_contents(
                $pagesDir . '/' . $newSlug . '.json',
                json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                LOCK_EX
            );
            $flashMsg  = 'Duplicated "' . $srcSlug . '" to "' . $newSlug . '".';
            $flashType = 'success';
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
    } elseif ($postAction === 'save_page_layout') {
        $pSlug = sanitize_slug((string)($_POST['slug'] ?? ''));
        $rawH  = trim((string)($_POST['header_slug'] ?? ''));
        $rawF  = trim((string)($_POST['footer_slug'] ?? ''));
        $hSlug = ($rawH === '' || $rawH === 'none') ? $rawH : sanitize_slug($rawH);
        $fSlug = ($rawF === '' || $rawF === 'none') ? $rawF : sanitize_slug($rawF);
        $pFile = $pagesDir . '/' . $pSlug . '.json';
        if (file_exists($pFile)) {
            $decoded = json_decode(file_get_contents($pFile), true);
            if (is_array($decoded)) {
                $decoded['header_slug'] = $hSlug;
                $decoded['footer_slug'] = $fSlug;
                $decoded['updated_at']  = date('Y-m-d H:i:s');
                file_put_contents(
                    $pFile,
                    json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    LOCK_EX
                );
                $flashMsg  = 'Header & Footer updated for "' . $pSlug . '".';
                $flashType = 'success';
            }
        }
    } elseif ($postAction === 'assign_page_header') {
        $pSlug = sanitize_slug((string)($_POST['slug'] ?? ''));
        $rawH  = trim((string)($_POST['header_slug'] ?? ''));
        $hSlug = ($rawH === '' || $rawH === 'none') ? $rawH : sanitize_slug($rawH);
        $pFile = $pagesDir . '/' . $pSlug . '.json';
        if (file_exists($pFile)) {
            $decoded = json_decode(file_get_contents($pFile), true);
            if (is_array($decoded)) {
                $decoded['header_slug'] = $hSlug;
                $decoded['updated_at']  = date('Y-m-d H:i:s');
                file_put_contents(
                    $pFile,
                    json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    LOCK_EX
                );
                $label = $hSlug === '' ? 'Page Default' : ($hSlug === 'none' ? 'No Header' : $hSlug);
                $flashMsg  = 'Header for "' . $pSlug . '" updated to "' . $label . '".';
                $flashType = 'success';
            }
        }
    } elseif ($postAction === 'create_header') {
        $hTitle  = trim((string)($_POST['header_title'] ?? ''));
        $rawSlug = trim((string)($_POST['header_slug'] ?? ''));
        $hPreset = trim((string)($_POST['header_preset'] ?? 'minimal'));
        $hSlug   = sanitize_slug($rawSlug !== '' ? $rawSlug : $hTitle);

        if ($hTitle === '') {
            $flashMsg  = 'Please enter a header name.';
            $flashType = 'error';
        } elseif (file_exists($headersDir . '/' . $hSlug . '.json')) {
            $flashMsg  = 'A header with slug "' . $hSlug . '" already exists.';
            $flashType = 'error';
        } else {
            $hHtml = '';
            $hCss  = '';
            if ($hPreset === 'cystar' && file_exists($headersDir . '/default.json')) {
                $def = json_decode(file_get_contents($headersDir . '/default.json'), true);
                $hHtml = (string)($def['html'] ?? '');
                $hCss  = (string)($def['css'] ?? '');
            } elseif ($hPreset === 'dark') {
                $hHtml = '<header style="width:100%;background:#0b1134;color:#ffffff;border-bottom:1px solid rgba(255,255,255,0.12);position:sticky;top:0;z-index:100;"><div style="max-width:1180px;margin:0 auto;padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;"><a href="index.php" style="font-size:20px;font-weight:800;color:#ffffff;text-decoration:none;letter-spacing:-0.3px;">CyStar · IIT Madras</a><nav style="display:flex;align-items:center;gap:22px;flex-wrap:wrap;"><a href="index.php" style="color:#e2e8f0;font-size:14px;font-weight:600;text-decoration:none;">Home</a><a href="index.php?page=research" style="color:#e2e8f0;font-size:14px;font-weight:600;text-decoration:none;">Research</a><a href="index.php?page=news" style="color:#e2e8f0;font-size:14px;font-weight:600;text-decoration:none;">News</a><a href="index.php?page=research" style="padding:9px 18px;border-radius:999px;background:#2563eb;color:#ffffff;font-size:13.5px;font-weight:700;text-decoration:none;">Explore Research</a></nav></div></header>';
                $hCss  = 'header a:hover { opacity: 0.85; }';
            } else {
                $hHtml = '<header style="width:100%;background:#ffffff;color:#0f172a;border-bottom:1px solid #e2e8f0;position:sticky;top:0;z-index:100;"><div style="max-width:1180px;margin:0 auto;padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;"><a href="index.php" style="font-size:20px;font-weight:800;color:#1e1b4b;text-decoration:none;letter-spacing:-0.3px;">CyStar · IIT Madras</a><nav style="display:flex;align-items:center;gap:22px;flex-wrap:wrap;"><a href="index.php" style="color:#0f172a;font-size:14px;font-weight:600;text-decoration:none;">Home</a><a href="index.php?page=research" style="color:#0f172a;font-size:14px;font-weight:600;text-decoration:none;">Research</a><a href="index.php?page=news" style="color:#0f172a;font-size:14px;font-weight:600;text-decoration:none;">News</a><a href="index.php?page=news" style="padding:9px 18px;border-radius:999px;background:#1e1b4b;color:#ffffff;font-size:13.5px;font-weight:700;text-decoration:none;">Latest News</a></nav></div></header>';
                $hCss  = 'header a:hover { color: #2563eb; }';
            }
            $hPayload = [
                'slug'       => $hSlug,
                'title'      => $hTitle,
                'updated_at' => date('Y-m-d H:i:s'),
                'html'       => $hHtml,
                'css'        => $hCss,
                'gjs_data'   => null
            ];
            file_put_contents(
                $headersDir . '/' . $hSlug . '.json',
                json_encode($hPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                LOCK_EX
            );
            header('Location: builder.php?type=header&page=' . urlencode($hSlug));
            exit;
        }
    } elseif ($postAction === 'delete_header') {
        $hSlug = sanitize_slug((string)($_POST['slug'] ?? ''));
        if ($hSlug === 'default') {
            $flashMsg  = 'The CyStar Default Header cannot be deleted.';
            $flashType = 'error';
        } else {
            $target = $headersDir . '/' . $hSlug . '.json';
            if (file_exists($target)) {
                @unlink($target);
                $flashMsg  = 'Header "' . $hSlug . '" was deleted.';
                $flashType = 'success';
            }
        }
    } elseif ($postAction === 'assign_page_footer') {
        $pSlug = sanitize_slug((string)($_POST['slug'] ?? ''));
        $rawF  = trim((string)($_POST['footer_slug'] ?? ''));
        $fSlug = ($rawF === '' || $rawF === 'none') ? $rawF : sanitize_slug($rawF);
        $pFile = $pagesDir . '/' . $pSlug . '.json';
        if (file_exists($pFile)) {
            $decoded = json_decode(file_get_contents($pFile), true);
            if (is_array($decoded)) {
                $decoded['footer_slug'] = $fSlug;
                $decoded['updated_at']  = date('Y-m-d H:i:s');
                file_put_contents(
                    $pFile,
                    json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    LOCK_EX
                );
                $label = $fSlug === '' ? 'Page Default' : ($fSlug === 'none' ? 'No Footer' : $fSlug);
                $flashMsg  = 'Footer for "' . $pSlug . '" updated to "' . $label . '".';
                $flashType = 'success';
            }
        }
    } elseif ($postAction === 'create_footer') {
        $fTitle  = trim((string)($_POST['footer_title'] ?? ''));
        $rawSlug = trim((string)($_POST['footer_slug'] ?? ''));
        $fPreset = trim((string)($_POST['footer_preset'] ?? 'minimal'));
        $fSlug   = sanitize_slug($rawSlug !== '' ? $rawSlug : $fTitle);

        if ($fTitle === '') {
            $flashMsg  = 'Please enter a footer name.';
            $flashType = 'error';
        } elseif (file_exists($footersDir . '/' . $fSlug . '.json')) {
            $flashMsg  = 'A footer with slug "' . $fSlug . '" already exists.';
            $flashType = 'error';
        } else {
            $fHtml = '';
            $fCss  = '';
            if ($fPreset === 'cystar' && file_exists($footersDir . '/default.json')) {
                $def = json_decode(file_get_contents($footersDir . '/default.json'), true);
                $fHtml = (string)($def['html'] ?? '');
                $fCss  = (string)($def['css'] ?? '');
            } elseif ($fPreset === 'dark') {
                $fHtml = '<footer style="width:100%;background:#0b1134;color:#e2e8f0;padding:48px 24px;border-top:1px solid rgba(255,255,255,0.1);"><div style="max-width:1180px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;"><div><strong style="font-size:18px;color:#ffffff;display:block;margin-bottom:4px;">CyStar · IIT Madras</strong><span style="font-size:13px;color:#94a3b8;">Centre for Cybersecurity, Trust and Reliability, Chennai 600036</span></div><div style="display:flex;gap:18px;flex-wrap:wrap;"><a href="index.php" style="color:#e2e8f0;font-size:13.5px;font-weight:600;text-decoration:none;">Home</a><a href="index.php?page=research" style="color:#e2e8f0;font-size:13.5px;font-weight:600;text-decoration:none;">Research</a><a href="index.php?page=news" style="color:#e2e8f0;font-size:13.5px;font-weight:600;text-decoration:none;">News</a></div></div></footer>';
                $fCss  = 'footer a:hover { color: #38bdf8; }';
            } else {
                $fHtml = '<footer style="width:100%;background:#ffffff;color:#0f172a;padding:40px 24px;border-top:1px solid #e2e8f0;"><div style="max-width:1180px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;"><div><strong style="font-size:17px;color:#1e1b4b;display:block;margin-bottom:4px;">CyStar · IIT Madras</strong><span style="font-size:13px;color:#475569;">Centre for Cybersecurity, Trust and Reliability</span></div><div style="display:flex;gap:18px;flex-wrap:wrap;"><a href="index.php" style="color:#0f172a;font-size:13.5px;font-weight:600;text-decoration:none;">Home</a><a href="index.php?page=research" style="color:#0f172a;font-size:13.5px;font-weight:600;text-decoration:none;">Research</a><a href="index.php?page=news" style="color:#0f172a;font-size:13.5px;font-weight:600;text-decoration:none;">News</a></div></div></footer>';
                $fCss  = 'footer a:hover { color: #2563eb; }';
            }
            $fPayload = [
                'slug'       => $fSlug,
                'title'      => $fTitle,
                'updated_at' => date('Y-m-d H:i:s'),
                'html'       => $fHtml,
                'css'        => $fCss,
                'gjs_data'   => null
            ];
            file_put_contents(
                $footersDir . '/' . $fSlug . '.json',
                json_encode($fPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                LOCK_EX
            );
            header('Location: builder.php?type=footer&page=' . urlencode($fSlug));
            exit;
        }
    } elseif ($postAction === 'delete_footer') {
        $fSlug = sanitize_slug((string)($_POST['slug'] ?? ''));
        if ($fSlug === 'default') {
            $flashMsg  = 'The CyStar Default Footer cannot be deleted.';
            $flashType = 'error';
        } else {
            $target = $footersDir . '/' . $fSlug . '.json';
            if (file_exists($target)) {
                @unlink($target);
                $flashMsg  = 'Footer "' . $fSlug . '" was deleted.';
                $flashType = 'success';
            }
        }
    } elseif ($postAction === 'apply_layout_all') {
        $lType = ($_POST['layout_type'] ?? 'header') === 'footer' ? 'footer' : 'header';
        $lSlug = sanitize_slug((string)($_POST['layout_slug'] ?? 'default'));
        $fieldKey = $lType === 'footer' ? 'footer_slug' : 'header_slug';
        $count = 0;
        foreach (glob($pagesDir . '/*.json') ?: [] as $pf) {
            $dec = json_decode(file_get_contents($pf), true);
            if (!is_array($dec)) continue;
            $dec[$fieldKey] = $lSlug;
            $dec['updated_at'] = date('Y-m-d H:i:s');
            file_put_contents(
                $pf,
                json_encode($dec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                LOCK_EX
            );
            $count++;
        }
        $flashMsg  = 'Applied ' . $lType . ' "' . $lSlug . '" to all ' . $count . ' page(s).';
        $flashType = 'success';
    } elseif ($postAction === 'bulk_assign_layout') {
        $lType = ($_POST['layout_type'] ?? 'header') === 'footer' ? 'footer' : 'header';
        $lSlug = sanitize_slug((string)($_POST['layout_slug'] ?? 'default'));
        $selectedSlugs = is_array($_POST['page_slugs'] ?? null) ? array_map('sanitize_slug', $_POST['page_slugs']) : [];
        $fieldKey = $lType === 'footer' ? 'footer_slug' : 'header_slug';
        $updatedCount = 0;

        foreach (glob($pagesDir . '/*.json') ?: [] as $pf) {
            $ps  = basename($pf, '.json');
            $dec = json_decode(file_get_contents($pf), true);
            if (!is_array($dec)) continue;

            $curVal = (string)($dec[$fieldKey] ?? '');
            $shouldUse = in_array($ps, $selectedSlugs, true);
            $changed = false;

            if ($shouldUse && $curVal !== $lSlug) {
                $dec[$fieldKey] = $lSlug;
                $changed = true;
            } elseif (!$shouldUse && $curVal === $lSlug) {
                $dec[$fieldKey] = '';
                $changed = true;
            }

            if ($changed) {
                $dec['updated_at'] = date('Y-m-d H:i:s');
                file_put_contents(
                    $pf,
                    json_encode($dec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    LOCK_EX
                );
                $updatedCount++;
            }
        }
        $flashMsg  = 'Updated ' . $lType . ' "' . $lSlug . '" assignment across ' . $updatedCount . ' page(s).';
        $flashType = 'success';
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
        'slug'        => $slug,
        'title'       => $decoded['title'] ?? ucfirst($slug),
        'header_slug' => $decoded['header_slug'] ?? '',
        'footer_slug' => $decoded['footer_slug'] ?? '',
        'updated_at'  => $decoded['updated_at'] ?? date('Y-m-d H:i:s', filemtime($filePath)),
        'revisions'   => $revCount,
        'size_kb'     => round(filesize($filePath) / 1024, 1)
    ];
}

usort($pages, function ($a, $b) {
    if ($a['slug'] === 'home') return -1;
    if ($b['slug'] === 'home') return 1;
    return strcmp($a['slug'], $b['slug']);
});

// Collect all Site Headers
$headers = [];
foreach (glob($headersDir . '/*.json') ?: [] as $hPath) {
    $hSlug = basename($hPath, '.json');
    $hDec  = json_decode(file_get_contents($hPath), true);
    $headers[] = [
        'slug'       => $hSlug,
        'title'      => $hDec['title'] ?? ucwords(str_replace('-', ' ', $hSlug)),
        'updated_at' => $hDec['updated_at'] ?? date('Y-m-d H:i:s', filemtime($hPath)),
        'size_kb'    => round(filesize($hPath) / 1024, 1)
    ];
}
usort($headers, function ($a, $b) {
    if ($a['slug'] === 'default') return -1;
    if ($b['slug'] === 'default') return 1;
    return strcmp($a['slug'], $b['slug']);
});

// Collect all Site Footers
$footers = [];
foreach (glob($footersDir . '/*.json') ?: [] as $fPath) {
    $fSlug = basename($fPath, '.json');
    $fDec  = json_decode(file_get_contents($fPath), true);
    $footers[] = [
        'slug'       => $fSlug,
        'title'      => $fDec['title'] ?? ucwords(str_replace('-', ' ', $fSlug)),
        'updated_at' => $fDec['updated_at'] ?? date('Y-m-d H:i:s', filemtime($fPath)),
        'size_kb'    => round(filesize($fPath) / 1024, 1)
    ];
}
usort($footers, function ($a, $b) {
    if ($a['slug'] === 'default') return -1;
    if ($b['slug'] === 'default') return 1;
    return strcmp($a['slug'], $b['slug']);
});

// Collect uploaded media with dynamic base URL (works on /page-builder-demo/ and root /)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath  = preg_replace('#/admin$#', '', $scriptDir);
$uploadsUrlBase = rtrim($basePath, '/') . '/uploads/';

$mediaFiles = [];
foreach (glob($uploadsDir . '/*.{jpg,jpeg,png,webp,gif,svg}', GLOB_BRACE) ?: [] as $imgPath) {
    $mediaFiles[] = [
        'name'       => basename($imgPath),
        'url'        => '../uploads/' . basename($imgPath),
        'public_url' => $uploadsUrlBase . basename($imgPath),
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

        /* Upload Dropzone & Page Image Manager */
        @keyframes pbSpin {
            to { transform: rotate(360deg); }
        }
        @keyframes pbShimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        .pb-spinner {
            width: 28px;
            height: 28px;
            border: 3px solid rgba(255, 255, 255, 0.28);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: pbSpin 0.75s linear infinite;
            flex-shrink: 0;
        }
        .pb-spinner-blue {
            width: 32px;
            height: 32px;
            border: 3px solid #dbeafe;
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: pbSpin 0.75s linear infinite;
        }
        .upload-zone {
            position: relative;
            border: 2px dashed #cbd5e1;
            border-radius: 16px;
            padding: 30px 24px;
            text-align: center;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            margin-bottom: 22px;
            transition: all 0.2s ease;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            overflow: hidden;
        }
        .upload-zone:hover, .upload-zone.drag-over {
            border-color: var(--primary);
            background: linear-gradient(180deg, #f8fbff 0%, #eff6ff 100%);
            box-shadow: 0 8px 24px rgba(37, 99, 235, 0.08);
        }
        .upload-zone.drag-over {
            transform: scale(1.005);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.14);
        }
        .upload-plus-circle {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.28);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .upload-zone:hover .upload-plus-circle,
        .upload-zone.drag-over .upload-plus-circle {
            transform: translateY(-2px) scale(1.06);
            box-shadow: 0 12px 24px rgba(37, 99, 235, 0.36);
        }
        .upload-zone-title {
            font-size: 15px;
            font-weight: 700;
            color: var(--text);
            margin: 0;
        }
        .upload-zone-sub {
            font-size: 12.5px;
            color: var(--text-muted);
            margin: 0;
        }
        .upload-format-pills {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 2px;
        }
        .upload-format-pill {
            padding: 3px 8px;
            border-radius: 999px;
            background: #eef2ff;
            color: #3730a3;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }
        .upload-progress-wrap {
            display: none;
            width: 100%;
            max-width: 340px;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }
        .upload-zone.is-uploading .upload-idle-wrap { display: none; }
        .upload-zone.is-uploading .upload-progress-wrap { display: flex; }
        .upload-zone.is-uploading {
            border-style: solid;
            border-color: var(--primary);
            background: #f8fbff;
            cursor: wait;
        }
        .upload-zone.is-done {
            border-style: solid;
            border-color: #10b981;
            background: #ecfdf5;
        }
        .upload-bar-track {
            width: 100%;
            height: 7px;
            border-radius: 999px;
            background: #dbeafe;
            overflow: hidden;
        }
        .upload-bar-fill {
            height: 100%;
            width: 0%;
            border-radius: 999px;
            background: linear-gradient(90deg, #2563eb, #4f46e5);
            transition: width 0.18s ease;
        }
        .media-add-tile {
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 196px;
            cursor: pointer;
            color: var(--text-secondary);
            font-size: 13px;
            font-weight: 700;
            transition: all 0.18s ease;
        }
        .media-add-tile:hover {
            border-color: var(--primary);
            background: #eff6ff;
            color: var(--primary);
        }
        .media-add-plus {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #e0e7ff;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.18s ease, background 0.18s ease, color 0.18s ease;
        }
        .media-add-tile:hover .media-add-plus {
            background: var(--primary);
            color: #ffffff;
            transform: scale(1.08);
        }
        .modal-wide { max-width: 780px; }
        .page-img-list {
            max-height: 62vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .page-img-row {
            display: grid;
            grid-template-columns: 112px 1fr auto;
            gap: 14px;
            align-items: center;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: #f8fafc;
        }
        .page-img-thumb {
            width: 112px;
            height: 70px;
            border-radius: 8px;
            overflow: hidden;
            background: #e2e8f0;
            border: 1px solid var(--border);
        }
        .page-img-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .page-img-meta { min-width: 0; }
        .page-img-alt { font-size: 13.5px; font-weight: 700; color: var(--text); margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .page-img-src { font-size: 11.5px; color: var(--text-muted); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .page-img-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .lib-select {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 12px;
            max-width: 165px;
            background: #ffffff;
            color: var(--text);
        }
        @media (max-width: 680px) {
            .page-img-row { grid-template-columns: 1fr; }
        }

        /* Quick Photo Replacement Manager */
        .photo-tabs {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            padding: 14px 22px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
        }
        .photo-tab {
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: #ffffff;
            color: var(--text-secondary);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .photo-tab:hover { border-color: #93c5fd; color: var(--primary); }
        .photo-tab.active {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.22);
        }
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(245px, 1fr));
            gap: 16px;
        }
        .photo-card {
            border: 1.5px solid var(--border);
            border-radius: 12px;
            background: #ffffff;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }
        .photo-card:hover {
            border-color: #93c5fd;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
        }
        .photo-card.drag-over {
            border-color: var(--primary);
            background: #eff6ff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18);
            transform: scale(1.01);
        }
        .photo-preview {
            position: relative;
            aspect-ratio: 16 / 10;
            background: #f1f5f9;
            overflow: hidden;
            cursor: pointer;
        }
        .photo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.25s ease;
        }
        .photo-card:hover .photo-preview img { transform: scale(1.03); }
        .photo-overlay {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.58);
            backdrop-filter: blur(2px);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            opacity: 0;
            transition: opacity 0.18s ease;
            text-align: center;
            padding: 12px;
            font-size: 12.5px;
            font-weight: 700;
        }
        .photo-overlay-plus {
            width: 40px;
            height: 40px;
            border-radius: 999px;
            background: rgba(37, 99, 235, 0.95);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.28);
            transition: transform 0.18s ease;
        }
        .photo-preview:hover .photo-overlay-plus { transform: scale(1.08); }
        .photo-preview:hover .photo-overlay,
        .photo-card.drag-over .photo-overlay { opacity: 1; }
        .photo-loading {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.78);
            backdrop-filter: blur(3px);
            color: #ffffff;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px;
            z-index: 4;
            font-size: 12px;
            font-weight: 700;
        }
        .photo-card.is-loading .photo-loading { display: flex; }
        .photo-card.is-loading .photo-overlay { opacity: 0 !important; }
        .photo-loading-bar {
            width: 78%;
            height: 5px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.22);
            overflow: hidden;
        }
        .photo-loading-fill {
            height: 100%;
            width: 0%;
            background: #38bdf8;
            border-radius: 999px;
            transition: width 0.15s ease;
        }
        .photo-success-badge {
            position: absolute;
            inset: 0;
            background: rgba(6, 95, 70, 0.82);
            backdrop-filter: blur(2px);
            color: #ffffff;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            z-index: 5;
            font-size: 13px;
            font-weight: 700;
        }
        .photo-card.is-success .photo-success-badge { display: flex; }
        .photo-skeleton {
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            background: #ffffff;
        }
        .photo-skeleton-img {
            aspect-ratio: 16 / 10;
            background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
            background-size: 200% 100%;
            animation: pbShimmer 1.3s infinite linear;
        }
        .photo-skeleton-body {
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .photo-skeleton-line {
            height: 12px;
            border-radius: 6px;
            background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
            background-size: 200% 100%;
            animation: pbShimmer 1.3s infinite linear;
        }
        .photo-kind-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            padding: 3px 8px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.72);
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }
        .photo-body {
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1;
        }
        .photo-caption {
            font-size: 13px;
            font-weight: 700;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .photo-actions {
            display: flex;
            gap: 6px;
            margin-top: auto;
        }
        .photo-actions .btn { flex: 1; justify-content: center; }
        .photo-undo-btn {
            display: none;
            width: 100%;
            justify-content: center;
            background: #fef3c7;
            border-color: #f59e0b;
            color: #92400e;
        }
        .photo-undo-btn.visible { display: inline-flex; }
        .photo-undo-btn:hover { background: #fde68a; }
        .lib-picker-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(135px, 1fr));
            gap: 12px;
            max-height: 58vh;
            overflow-y: auto;
        }
        .lib-picker-item {
            border: 1.5px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.15s ease;
            text-align: left;
            padding: 0;
        }
        .lib-picker-item:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(37, 99, 235, 0.14);
        }
        .lib-picker-item img {
            width: 100%;
            height: 92px;
            object-fit: cover;
            display: block;
            background: #f1f5f9;
        }
        .lib-picker-name {
            padding: 6px 8px;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Clean Tabbed Workspace Views & Quick Action Cards */
        .dash-view-hidden { display: none !important; }
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 24px;
        }
        .qa-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 13px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            text-decoration: none;
            cursor: pointer;
            text-align: left;
            font-family: inherit;
            transition: all 0.16s ease;
        }
        .qa-card:hover {
            border-color: #93c5fd;
            background: #f8fbff;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.08);
        }
        .qa-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .qa-icon.blue { background: #eff6ff; color: #2563eb; }
        .qa-icon.violet { background: #f5f3ff; color: #7c3aed; }
        .qa-icon.emerald { background: #ecfdf5; color: #059669; }
        .qa-icon.amber { background: #fffbeb; color: #d97706; }
        .qa-text strong { display: block; font-size: 13.5px; font-weight: 700; color: var(--text); }
        .qa-text span { display: block; font-size: 11.5px; color: var(--text-muted); margin-top: 2px; }
        .page-cell-stack {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .page-cell-sub {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .meta-stack {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .meta-sub {
            font-size: 11.5px;
            color: var(--text-muted);
            white-space: nowrap;
        }
        .actions-nowrap {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            flex-wrap: nowrap;
        }
        .more-menu {
            position: relative;
            display: inline-block;
        }
        .more-menu summary {
            list-style: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 7px;
            border: 1px solid var(--border);
            background: #ffffff;
            color: var(--text-secondary);
            cursor: pointer;
            font-weight: 800;
            font-size: 15px;
            line-height: 1;
        }
        .more-menu summary::-webkit-details-marker { display: none; }
        .more-menu summary:hover { background: #f1f5f9; color: var(--text); }
        .more-menu-pop {
            position: absolute;
            right: 0;
            top: calc(100% + 5px);
            min-width: 155px;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 10px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
            padding: 5px;
            z-index: 60;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        #pagesTableBody tr:nth-last-child(-n+2) .more-menu-pop {
            top: auto;
            bottom: calc(100% + 5px);
        }
        #pages.panel { overflow: visible; }
        #pages .panel-header { border-radius: var(--radius) var(--radius) 0 0; }
        #pages .table-wrap { overflow: visible; }
        .more-menu-item {
            width: 100%;
            text-align: left;
            padding: 7px 10px;
            border: none;
            background: transparent;
            border-radius: 6px;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text);
            cursor: pointer;
        }
        .more-menu-item:hover { background: #f1f5f9; }
        .more-menu-item.danger { color: #dc2626; }
        .more-menu-item.danger:hover { background: #fef2f2; }
        /* Sidebar Collapsible Accordion for Edit Pages */
        .nav-accordion {
            margin-top: 12px;
        }
        .nav-accordion-head {
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 9px 12px;
            border-radius: 9px;
            color: var(--text-secondary);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            user-select: none;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .nav-accordion-head::-webkit-details-marker { display: none; }
        .nav-accordion-head:hover {
            background: #f1f5f9;
            color: var(--text);
        }
        .nav-accordion[open] .nav-accordion-head {
            background: #f8fafc;
            color: var(--primary);
        }
        .nav-accordion-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .nav-accordion-left svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }
        .nav-accordion-right {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .nav-accordion-chev {
            width: 14px;
            height: 14px;
            color: var(--text-muted);
            transition: transform 0.18s ease;
        }
        .nav-accordion[open] .nav-accordion-chev {
            transform: rotate(180deg);
            color: var(--primary);
        }
        .nav-accordion-body {
            padding: 4px 0 4px 12px;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        /* Visual Header & Footer Theme Builder Cards */
        .layout-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 18px;
        }
        .layout-card {
            border: 1.5px solid var(--border);
            border-radius: 14px;
            background: #ffffff;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: border-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
        }
        .layout-card:hover {
            border-color: #93c5fd;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.07);
            transform: translateY(-2px);
        }
        .layout-preview-stage {
            position: relative;
            height: 112px;
            background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
            border-bottom: 1px solid var(--border);
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }
        .layout-preview-stage.is-footer {
            justify-content: flex-end;
            gap: 10px;
        }
        .layout-mock-bar {
            width: 100%;
            border-radius: 9px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        }
        .layout-mock-bar.is-dark {
            background: #0b1134;
            border-color: #1e293b;
            color: #ffffff;
        }
        .layout-mock-brand {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 12px;
            font-weight: 800;
            color: #1e1b4b;
        }
        .layout-mock-bar.is-dark .layout-mock-brand { color: #ffffff; }
        .layout-mock-dot {
            width: 18px;
            height: 18px;
            border-radius: 5px;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            flex-shrink: 0;
        }
        .layout-mock-links {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .layout-mock-pill {
            width: 26px;
            height: 6px;
            border-radius: 999px;
            background: #cbd5e1;
        }
        .layout-mock-bar.is-dark .layout-mock-pill { background: rgba(255, 255, 255, 0.3); }
        .layout-mock-cta {
            padding: 4px 9px;
            border-radius: 999px;
            background: #1e1b4b;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: 700;
        }
        .layout-mock-bar.is-dark .layout-mock-cta { background: #2563eb; }
        .layout-mock-body-lines {
            display: flex;
            flex-direction: column;
            gap: 6px;
            opacity: 0.45;
        }
        .layout-mock-body-lines span {
            height: 6px;
            border-radius: 999px;
            background: #94a3b8;
            display: block;
        }
        .layout-stage-badge {
            position: absolute;
            top: 10px;
            right: 12px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .layout-stage-badge.partial {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #bfdbfe;
        }
        .layout-stage-badge.none {
            background: #f1f5f9;
            color: #64748b;
            border-color: #e2e8f0;
        }
        .layout-card-body {
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            flex: 1;
        }
        .layout-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }
        .layout-card-title {
            font-size: 15px;
            font-weight: 800;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
        }
        .layout-card-meta {
            font-size: 11.5px;
            color: var(--text-muted);
            margin-top: 3px;
        }
        .layout-pages-strip {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            padding: 10px 12px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .layout-pages-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-muted);
            margin-right: 4px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .layout-page-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            background: #eef2ff;
            color: #3730a3;
            border: 1px solid #c7d2fe;
        }
        .layout-page-chip .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #10b981;
        }
        .layout-card-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: auto;
            padding-top: 4px;
        }
        /* Visual Toggle Rows inside Assign Pages Modal */
        .assign-card-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border: 1.5px solid var(--border);
            border-radius: 11px;
            cursor: pointer;
            background: #ffffff;
            transition: all 0.15s ease;
        }
        .assign-card-row:hover {
            border-color: #93c5fd;
            background: #f8fbff;
        }
        .assign-card-row.is-checked {
            border-color: #2563eb;
            background: #eff6ff;
        }
        .assign-status-pill {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #64748b;
            flex-shrink: 0;
        }
        .assign-card-row.is-checked .assign-status-pill {
            background: #dcfce7;
            color: #15803d;
        }
        /* Smart Compact Layout Pill in Website Pages Table */
        .layout-pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 11px;
            border-radius: 9px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: var(--text);
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .layout-pill-btn:hover {
            border-color: #93c5fd;
            background: #eff6ff;
            color: #1d4ed8;
        }
        .lp-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11.5px;
        }
        .lp-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #10b981;
        }
        .lp-dot.off { background: #cbd5e1; }
        .lp-sep { color: #cbd5e1; }
        @media (max-width: 1120px) {
            .quick-actions-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 640px) {
            .quick-actions-grid { grid-template-columns: 1fr; }
        }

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
            <a class="nav-link active" href="#overview" data-dash-tab="overview">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                Dashboard
            </a>
            <a class="nav-link" href="#pages" data-dash-tab="pages">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                Pages
                <span class="nav-count"><?php echo count($pages); ?></span>
            </a>
            <a class="nav-link" href="#headers" data-dash-tab="headers">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                Headers
                <span class="nav-count"><?php echo count($headers); ?></span>
            </a>
            <a class="nav-link" href="#footers" data-dash-tab="footers">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="15" x2="21" y2="15"/></svg>
                Footers
                <span class="nav-count"><?php echo count($footers); ?></span>
            </a>
            <a class="nav-link" href="#photos" data-dash-tab="photos">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                Replace Photos
            </a>
            <a class="nav-link" href="#media" data-dash-tab="media">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                Media Library
                <span class="nav-count"><?php echo count($mediaFiles); ?></span>
            </a>

            <details class="nav-accordion">
                <summary class="nav-accordion-head">
                    <span class="nav-accordion-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        Edit Pages
                    </span>
                    <span class="nav-accordion-right">
                        <span class="nav-count"><?php echo count($pages); ?></span>
                        <svg class="nav-accordion-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                    </span>
                </summary>
                <div class="nav-accordion-body">
                    <?php foreach ($pages as $sp): ?>
                    <a class="nav-link" href="builder.php?page=<?php echo urlencode($sp['slug']); ?>" title="Open <?php echo htmlspecialchars($sp['title'], ENT_QUOTES, 'UTF-8'); ?> in Visual Builder">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars(ucwords(str_replace('-', ' ', $sp['slug'])), ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php if ($sp['slug'] === 'home'): ?><span class="nav-count">Home</span><?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </details>

            <div class="nav-section-label">Quick Links</div>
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
                <strong id="dashBreadcrumb">Dashboard</strong>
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
            <div class="page-intro" data-view-group="overview">
                <div>
                    <h1>Welcome back, <?php echo htmlspecialchars(ucfirst($adminUser), ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p>Manage CyStar pages, headers, photos, and media from one clean workspace.</p>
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

            <!-- Quick Actions Bar (Overview) -->
            <section class="quick-actions-grid" data-view-group="overview">
                <a class="qa-card" href="builder.php?page=home">
                    <div class="qa-icon blue">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    </div>
                    <div class="qa-text">
                        <strong>Edit Home Page</strong>
                        <span>Open Visual Builder</span>
                    </div>
                </a>
                <button type="button" class="qa-card" onclick="switchDashView('photos')">
                    <div class="qa-icon emerald">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    </div>
                    <div class="qa-text">
                        <strong>Replace Photos</strong>
                        <span>1-click visual swap</span>
                    </div>
                </button>
                <button type="button" class="qa-card" onclick="switchDashView('headers')">
                    <div class="qa-icon violet">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </div>
                    <div class="qa-text">
                        <strong>Manage Headers</strong>
                        <span><?php echo count($headers); ?> header<?php echo count($headers) === 1 ? '' : 's'; ?> ready</span>
                    </div>
                </button>
                <button type="button" class="qa-card" onclick="switchDashView('media')">
                    <div class="qa-icon amber">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </div>
                    <div class="qa-text">
                        <strong>Upload Media</strong>
                        <span><?php echo count($mediaFiles); ?> asset<?php echo count($mediaFiles) === 1 ? '' : 's'; ?> in library</span>
                    </div>
                </button>
            </section>

            <!-- KPI Overview -->
            <section class="kpi-grid" data-view-group="overview">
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
            <section class="panel" id="pages" data-view-group="overview pages">
                <div class="panel-header">
                    <div class="panel-title-group">
                        <h2>Website Pages</h2>
                        <p>Edit any page visually, swap its photos, or assign a custom header.</p>
                    </div>
                    <div class="search-box">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" id="pageSearch" placeholder="Search pages by title or slug...">
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Page</th>
                                <th>Status &amp; Activity</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="pagesTableBody">
                            <?php foreach ($pages as $p): ?>
                                <?php
                                    $liveHref = $p['slug'] === 'home'
                                        ? '../index.php'
                                        : '../index.php?page=' . urlencode($p['slug']);
                                    $shortDate = substr((string)$p['updated_at'], 0, 16);
                                ?>
                                <tr data-search="<?php echo htmlspecialchars(strtolower($p['title'] . ' ' . $p['slug']), ENT_QUOTES, 'UTF-8'); ?>">
                                    <td>
                                        <div class="page-cell-stack">
                                            <div class="page-title-cell">
                                                <span><?php echo htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php if ($p['slug'] === 'home'): ?>
                                                    <span class="home-tag">Primary</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="page-cell-sub">
                                                <span class="slug-pill">/<?php echo htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="meta-stack">
                                            <span class="status-pill" style="width:fit-content;"><span class="status-dot"></span>Published</span>
                                            <span class="meta-sub"><?php echo htmlspecialchars($shortDate, ENT_QUOTES, 'UTF-8'); ?> &middot; <?php echo (int)$p['revisions']; ?> backup<?php echo (int)$p['revisions'] === 1 ? '' : 's'; ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="actions-nowrap">
                                            <a class="btn btn-primary btn-sm" href="builder.php?page=<?php echo urlencode($p['slug']); ?>">
                                                Edit
                                            </a>
                                            <button type="button" class="btn btn-sm" onclick="jumpToPhotoManager('<?php echo htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8'); ?>')">
                                                Photos
                                            </button>
                                            <a class="btn btn-sm" href="<?php echo $liveHref; ?>" target="_blank" title="Preview live page">
                                                Preview &#8599;
                                            </a>
                                            <details class="more-menu">
                                                <summary title="More actions">&hellip;</summary>
                                                <div class="more-menu-pop">
                                                    <button type="button" class="more-menu-item" onclick='this.closest("details").removeAttribute("open"); openPageLayoutModal(<?php echo json_encode($p["slug"]); ?>, <?php echo json_encode($p["title"]); ?>, <?php echo json_encode((string)($p["header_slug"] ?? "")); ?>, <?php echo json_encode((string)($p["footer_slug"] ?? "")); ?>)'>
                                                        Header &amp; Footer
                                                    </button>
                                                    <form method="POST" action="index.php" style="margin:0;">
                                                        <input type="hidden" name="action" value="duplicate_page">
                                                        <input type="hidden" name="slug" value="<?php echo htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8'); ?>">
                                                        <button type="submit" class="more-menu-item">Duplicate Page</button>
                                                    </form>
                                                    <?php if ($p['slug'] !== 'home'): ?>
                                                        <form method="POST" action="index.php" style="margin:0;" onsubmit="return confirm('Delete page &quot;<?php echo htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8'); ?>&quot;?');">
                                                            <input type="hidden" name="action" value="delete_page">
                                                            <input type="hidden" name="slug" value="<?php echo htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8'); ?>">
                                                            <button type="submit" class="more-menu-item danger">Delete Page</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </details>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Site Headers Panel (Visual Theme Builder Cards) -->
            <section class="panel" id="headers" data-view-group="headers">
                <div class="panel-header">
                    <div class="panel-title-group">
                        <h2>Site Headers</h2>
                        <p>Visual header templates. Assign any header to all pages or pick specific pages in 1 click.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btnOpenHeaderModal">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        New Header
                    </button>
                </div>
                <div class="panel-body">
                    <div class="layout-cards-grid">
                        <?php foreach ($headers as $h): ?>
                            <?php
                                $assignedToThis = [];
                                foreach ($pages as $pg) {
                                    if (($pg['header_slug'] ?? '') === $h['slug']) {
                                        $assignedToThis[] = $pg['slug'];
                                    }
                                }
                                $allAssigned = count($pages) > 0 && count($assignedToThis) === count($pages);
                                $isDarkPreview = stripos($h['title'] . ' ' . $h['slug'], 'dark') !== false;
                            ?>
                            <div class="layout-card">
                                <div class="layout-preview-stage">
                                    <span class="layout-stage-badge <?php echo $allAssigned ? '' : (count($assignedToThis) ? 'partial' : 'none'); ?>">
                                        <?php echo $allAssigned ? '&#10003; All ' . count($pages) . ' Pages' : (count($assignedToThis) ? count($assignedToThis) . ' of ' . count($pages) . ' Pages' : 'Not Assigned'); ?>
                                    </span>
                                    <div class="layout-mock-bar <?php echo $isDarkPreview ? 'is-dark' : ''; ?>">
                                        <div class="layout-mock-brand">
                                            <span class="layout-mock-dot"></span>
                                            <span>CyStar</span>
                                        </div>
                                        <div class="layout-mock-links">
                                            <span class="layout-mock-pill"></span>
                                            <span class="layout-mock-pill"></span>
                                            <span class="layout-mock-cta">MENU</span>
                                        </div>
                                    </div>
                                    <div class="layout-mock-body-lines">
                                        <span style="width:55%;"></span>
                                        <span style="width:35%;"></span>
                                    </div>
                                </div>
                                <div class="layout-card-body">
                                    <div class="layout-card-head">
                                        <div>
                                            <div class="layout-card-title">
                                                <span><?php echo htmlspecialchars($h['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php if ($h['slug'] === 'default'): ?><span class="home-tag">Default</span><?php endif; ?>
                                            </div>
                                            <div class="layout-card-meta">header/<?php echo htmlspecialchars($h['slug'], ENT_QUOTES, 'UTF-8'); ?> &middot; Updated <?php echo htmlspecialchars(substr($h['updated_at'], 0, 16), ENT_QUOTES, 'UTF-8'); ?></div>
                                        </div>
                                    </div>
                                    <div class="layout-pages-strip">
                                        <span class="layout-pages-label">Active On:</span>
                                        <?php if (empty($assignedToThis)): ?>
                                            <span style="font-size:12px;color:var(--text-muted);">No pages selected yet</span>
                                        <?php else: ?>
                                            <?php foreach ($assignedToThis as $as): ?>
                                                <span class="layout-page-chip"><span class="dot"></span>/<?php echo htmlspecialchars($as, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="layout-card-actions">
                                        <a class="btn btn-primary btn-sm" href="builder.php?type=header&amp;page=<?php echo urlencode($h['slug']); ?>">
                                            Edit
                                        </a>
                                        <button type="button" class="btn btn-sm" onclick='openAssignModal("header", <?php echo json_encode($h["slug"]); ?>, <?php echo json_encode($h["title"]); ?>, <?php echo json_encode($assignedToThis); ?>)'>
                                            Assign Pages
                                        </button>
                                        <?php if (!$allAssigned): ?>
                                            <form method="POST" action="index.php" style="margin:0;">
                                                <input type="hidden" name="action" value="apply_layout_all">
                                                <input type="hidden" name="layout_type" value="header">
                                                <input type="hidden" name="layout_slug" value="<?php echo htmlspecialchars($h['slug'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <button type="submit" class="btn btn-sm">Apply to All</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($h['slug'] !== 'default'): ?>
                                            <form method="POST" action="index.php" style="margin:0;margin-left:auto;" onsubmit="return confirm('Delete header &quot;<?php echo htmlspecialchars($h['slug'], ENT_QUOTES, 'UTF-8'); ?>&quot;?');">
                                                <input type="hidden" name="action" value="delete_header">
                                                <input type="hidden" name="slug" value="<?php echo htmlspecialchars($h['slug'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <button type="submit" class="btn btn-ghost-danger btn-sm">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- Site Footers Panel (Visual Theme Builder Cards) -->
            <section class="panel" id="footers" data-view-group="footers">
                <div class="panel-header">
                    <div class="panel-title-group">
                        <h2>Site Footers</h2>
                        <p>Visual footer templates. Assign any footer to all pages or choose specific pages in 1 click.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btnOpenFooterModal">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        New Footer
                    </button>
                </div>
                <div class="panel-body">
                    <div class="layout-cards-grid">
                        <?php foreach ($footers as $f): ?>
                            <?php
                                $assignedFoot = [];
                                foreach ($pages as $pg) {
                                    if (($pg['footer_slug'] ?? '') === $f['slug']) {
                                        $assignedFoot[] = $pg['slug'];
                                    }
                                }
                                $allFootAssigned = count($pages) > 0 && count($assignedFoot) === count($pages);
                                $isDarkFoot = stripos($f['title'] . ' ' . $f['slug'], 'dark') !== false;
                            ?>
                            <div class="layout-card">
                                <div class="layout-preview-stage is-footer">
                                    <span class="layout-stage-badge <?php echo $allFootAssigned ? '' : (count($assignedFoot) ? 'partial' : 'none'); ?>">
                                        <?php echo $allFootAssigned ? '&#10003; All ' . count($pages) . ' Pages' : (count($assignedFoot) ? count($assignedFoot) . ' of ' . count($pages) . ' Pages' : 'Not Assigned'); ?>
                                    </span>
                                    <div class="layout-mock-body-lines">
                                        <span style="width:45%;"></span>
                                        <span style="width:65%;"></span>
                                    </div>
                                    <div class="layout-mock-bar <?php echo $isDarkFoot ? 'is-dark' : ''; ?>">
                                        <div class="layout-mock-brand">
                                            <span class="layout-mock-dot"></span>
                                            <span>CyStar Footer</span>
                                        </div>
                                        <div class="layout-mock-links">
                                            <span class="layout-mock-pill"></span>
                                            <span class="layout-mock-pill"></span>
                                            <span class="layout-mock-pill"></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="layout-card-body">
                                    <div class="layout-card-head">
                                        <div>
                                            <div class="layout-card-title">
                                                <span><?php echo htmlspecialchars($f['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php if ($f['slug'] === 'default'): ?><span class="home-tag">Default</span><?php endif; ?>
                                            </div>
                                            <div class="layout-card-meta">footer/<?php echo htmlspecialchars($f['slug'], ENT_QUOTES, 'UTF-8'); ?> &middot; Updated <?php echo htmlspecialchars(substr($f['updated_at'], 0, 16), ENT_QUOTES, 'UTF-8'); ?></div>
                                        </div>
                                    </div>
                                    <div class="layout-pages-strip">
                                        <span class="layout-pages-label">Active On:</span>
                                        <?php if (empty($assignedFoot)): ?>
                                            <span style="font-size:12px;color:var(--text-muted);">No pages selected yet</span>
                                        <?php else: ?>
                                            <?php foreach ($assignedFoot as $as): ?>
                                                <span class="layout-page-chip"><span class="dot"></span>/<?php echo htmlspecialchars($as, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="layout-card-actions">
                                        <a class="btn btn-primary btn-sm" href="builder.php?type=footer&amp;page=<?php echo urlencode($f['slug']); ?>">
                                            Edit
                                        </a>
                                        <button type="button" class="btn btn-sm" onclick='openAssignModal("footer", <?php echo json_encode($f["slug"]); ?>, <?php echo json_encode($f["title"]); ?>, <?php echo json_encode($assignedFoot); ?>)'>
                                            Assign Pages
                                        </button>
                                        <?php if (!$allFootAssigned): ?>
                                            <form method="POST" action="index.php" style="margin:0;">
                                                <input type="hidden" name="action" value="apply_layout_all">
                                                <input type="hidden" name="layout_type" value="footer">
                                                <input type="hidden" name="layout_slug" value="<?php echo htmlspecialchars($f['slug'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <button type="submit" class="btn btn-sm">Apply to All</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($f['slug'] !== 'default'): ?>
                                            <form method="POST" action="index.php" style="margin:0;margin-left:auto;" onsubmit="return confirm('Delete footer &quot;<?php echo htmlspecialchars($f['slug'], ENT_QUOTES, 'UTF-8'); ?>&quot;?');">
                                                <input type="hidden" name="action" value="delete_footer">
                                                <input type="hidden" name="slug" value="<?php echo htmlspecialchars($f['slug'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <button type="submit" class="btn btn-ghost-danger btn-sm">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- Quick Photo Replacement Panel -->
            <section class="panel" id="photos" data-view-group="photos">
                <div class="panel-header">
                    <div class="panel-title-group">
                        <h2>Quick Photo Replacement</h2>
                        <p>Click any photo (or drag &amp; drop a new image directly onto it) to replace it live in 1 click.</p>
                    </div>
                    <div class="search-box">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" id="photoSearch" placeholder="Filter photos by caption...">
                    </div>
                </div>
                <div class="photo-tabs" id="photoPageTabs">
                    <?php foreach ($pages as $idx => $p): ?>
                        <button type="button" class="photo-tab <?php echo $idx === 0 ? 'active' : ''; ?>" data-slug="<?php echo htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars(ucwords(str_replace('-', ' ', $p['slug'])), ENT_QUOTES, 'UTF-8'); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="panel-body">
                    <div class="photo-grid" id="quickPhotoGrid">
                        <div class="empty-state" style="grid-column:1/-1;">Loading page photos...</div>
                    </div>
                </div>
            </section>

            <!-- Media Library Panel -->
            <section class="panel" id="media" data-view-group="media">
                <div class="panel-header">
                    <div class="panel-title-group">
                        <h2>Media Library</h2>
                        <p>Upload images once and reuse them across Home, Research, News, and any page.</p>
                    </div>
                    <div>
                        <input type="file" id="dashUploadInput" accept=".jpg,.jpeg,.png,.webp,.gif,.svg,image/*" multiple style="display:none;">
                        <button type="button" class="btn btn-primary btn-sm" id="btnDashUpload">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Upload Images
                        </button>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="upload-zone" id="dashDropZone" role="button" tabindex="0" aria-label="Upload images">
                        <div class="upload-idle-wrap" style="display:flex;flex-direction:column;align-items:center;gap:10px;">
                            <div class="upload-plus-circle" aria-hidden="true">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </div>
                            <p class="upload-zone-title">Drop photos here or click <strong>+</strong> to upload</p>
                            <p class="upload-zone-sub">Instantly available across Home, Research, News &amp; Visual Builder</p>
                            <div class="upload-format-pills">
                                <span class="upload-format-pill">JPG</span>
                                <span class="upload-format-pill">PNG</span>
                                <span class="upload-format-pill">WEBP</span>
                                <span class="upload-format-pill">GIF</span>
                                <span class="upload-format-pill">SVG</span>
                                <span class="upload-format-pill" style="background:#f1f5f9;color:#475569;">Up to 5 files</span>
                            </div>
                        </div>
                        <div class="upload-progress-wrap" id="dashUploadProgressWrap">
                            <div class="pb-spinner-blue"></div>
                            <p class="upload-zone-title" id="dashUploadStatus">Uploading photos...</p>
                            <div class="upload-bar-track">
                                <div class="upload-bar-fill" id="dashUploadBar"></div>
                            </div>
                        </div>
                    </div>
                    <div class="media-grid" id="mediaGrid">
                        <button type="button" class="media-add-tile" id="btnMediaAddTile" onclick="document.getElementById('dashUploadInput').click()">
                            <div class="media-add-plus">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </div>
                            <span>Upload Photo</span>
                        </button>
                        <?php if (empty($mediaFiles)): ?>
                            <div class="empty-state" id="mediaEmptyState" style="grid-column:2/-1;display:flex;align-items:center;justify-content:center;">
                                No media assets uploaded yet. Click + Upload Photo or drag &amp; drop files above.
                            </div>
                        <?php else: ?>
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
                        <?php endif; ?>
                    </div>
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
                    <div class="form-field">
                        <label for="newSlug">URL Slug</label>
                        <input type="text" id="newSlug" name="slug" placeholder="e.g. about-cystar">
                        <div class="form-help">Creates the page and opens the Visual Builder where you can pick a template or add sections.</div>
                    </div>
                    <div class="form-field">
                        <label for="newPageHeader">Page Header</label>
                        <select id="newPageHeader" name="header_slug" style="width:100%;padding:10px 13px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;font-family:inherit;color:var(--text);background:#ffffff;">
                            <?php foreach ($headers as $h): ?>
                                <option value="<?php echo htmlspecialchars($h['slug'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($h['title'], ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                            <option value="none">No Header (Hidden)</option>
                        </select>
                    </div>
                    <div class="form-field" style="margin-bottom:0;">
                        <label for="newPageFooter">Page Footer</label>
                        <select id="newPageFooter" name="footer_slug" style="width:100%;padding:10px 13px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;font-family:inherit;color:var(--text);background:#ffffff;">
                            <?php foreach ($footers as $f): ?>
                                <option value="<?php echo htmlspecialchars($f['slug'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($f['title'], ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                            <option value="none">No Footer (Hidden)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" id="btnCancelModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Page</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create New Header Modal -->
    <div class="modal-backdrop" id="createHeaderModal" role="dialog" aria-modal="true" aria-labelledby="headerModalTitle">
        <div class="modal">
            <div class="modal-header">
                <h3 id="headerModalTitle">Create New Site Header</h3>
                <button type="button" class="modal-close" id="btnCloseHeaderModal" aria-label="Close">&times;</button>
            </div>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="create_header">
                <div class="modal-body">
                    <div class="form-field">
                        <label for="newHeaderTitle">Header Name</label>
                        <input type="text" id="newHeaderTitle" name="header_title" placeholder="e.g. Event Header or Dark Header" required>
                    </div>
                    <div class="form-field">
                        <label for="newHeaderSlug">Header Slug</label>
                        <input type="text" id="newHeaderSlug" name="header_slug" placeholder="e.g. event-header">
                    </div>
                    <div class="form-field" style="margin-bottom:0;">
                        <label for="newHeaderPreset">Starter Layout</label>
                        <select id="newHeaderPreset" name="header_preset" style="width:100%;padding:10px 13px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;font-family:inherit;color:var(--text);background:#ffffff;">
                            <option value="cystar">CyStar Standard Header (Logo + IITM + Menu Drawer)</option>
                            <option value="minimal">Minimal Clean Light Header (Logo + Links + Button)</option>
                            <option value="dark">Dark Navy Topbar Header (Logo + Links + CTA)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" id="btnCancelHeaderModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create &amp; Edit Header</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create New Footer Modal -->
    <div class="modal-backdrop" id="createFooterModal" role="dialog" aria-modal="true" aria-labelledby="footerModalTitle">
        <div class="modal">
            <div class="modal-header">
                <h3 id="footerModalTitle">Create New Site Footer</h3>
                <button type="button" class="modal-close" id="btnCloseFooterModal" aria-label="Close">&times;</button>
            </div>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="create_footer">
                <div class="modal-body">
                    <div class="form-field">
                        <label for="newFooterTitle">Footer Name</label>
                        <input type="text" id="newFooterTitle" name="footer_title" placeholder="e.g. Dark Event Footer" required>
                    </div>
                    <div class="form-field">
                        <label for="newFooterSlug">Footer Slug</label>
                        <input type="text" id="newFooterSlug" name="footer_slug" placeholder="e.g. dark-event-footer">
                    </div>
                    <div class="form-field" style="margin-bottom:0;">
                        <label for="newFooterPreset">Starter Layout</label>
                        <select id="newFooterPreset" name="footer_preset" style="width:100%;padding:10px 13px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;font-family:inherit;color:var(--text);background:#ffffff;">
                            <option value="cystar">CyStar Standard White Footer</option>
                            <option value="minimal">Minimal Clean Light Footer</option>
                            <option value="dark">Dark Navy Footer</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" id="btnCancelFooterModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create &amp; Edit Footer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Per-Page Header & Footer Layout Modal -->
    <div class="modal-backdrop" id="pageLayoutModal" role="dialog" aria-modal="true" aria-labelledby="pageLayoutModalTitle">
        <div class="modal">
            <div class="modal-header">
                <h3 id="pageLayoutModalTitle">Page Header &amp; Footer</h3>
                <button type="button" class="modal-close" id="btnClosePageLayout" aria-label="Close">&times;</button>
            </div>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="save_page_layout">
                <input type="hidden" name="slug" id="pageLayoutSlug" value="">
                <div class="modal-body">
                    <div class="form-field">
                        <label for="pageLayoutHeaderSel">Header</label>
                        <select id="pageLayoutHeaderSel" name="header_slug" style="width:100%;padding:10px 13px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;font-family:inherit;color:var(--text);background:#ffffff;">
                            <option value="">Page Default</option>
                            <?php foreach ($headers as $h): ?>
                                <option value="<?php echo htmlspecialchars($h['slug'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($h['title'], ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                            <option value="none">No Header (Hidden)</option>
                        </select>
                    </div>
                    <div class="form-field" style="margin-bottom:0;">
                        <label for="pageLayoutFooterSel">Footer</label>
                        <select id="pageLayoutFooterSel" name="footer_slug" style="width:100%;padding:10px 13px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;font-family:inherit;color:var(--text);background:#ffffff;">
                            <option value="">Page Default</option>
                            <?php foreach ($footers as $f): ?>
                                <option value="<?php echo htmlspecialchars($f['slug'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($f['title'], ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                            <option value="none">No Footer (Hidden)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" id="btnCancelPageLayout">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Layout</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Assign Header/Footer to Selected Pages Modal -->
    <div class="modal-backdrop" id="assignLayoutModal" role="dialog" aria-modal="true" aria-labelledby="assignLayoutTitle">
        <div class="modal">
            <div class="modal-header">
                <h3 id="assignLayoutTitle">Assign to Pages</h3>
                <button type="button" class="modal-close" id="btnCloseAssignModal" aria-label="Close">&times;</button>
            </div>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="bulk_assign_layout">
                <input type="hidden" name="layout_type" id="assignLayoutType" value="header">
                <input type="hidden" name="layout_slug" id="assignLayoutSlug" value="default">
                <div class="modal-body">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px;flex-wrap:wrap;">
                        <p style="margin:0;font-size:13px;color:var(--text-secondary);">Select pages for this <span id="assignLayoutKind">header</span> (<strong id="assignSelectedCount">0</strong> selected):</p>
                        <div style="display:flex;gap:6px;">
                            <button type="button" class="btn btn-sm" onclick="toggleAllAssignPages(true)">Select All</button>
                            <button type="button" class="btn btn-sm" onclick="toggleAllAssignPages(false)">Clear All</button>
                        </div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:8px;max-height:50vh;overflow-y:auto;">
                        <?php foreach ($pages as $pg): ?>
                            <label class="assign-card-row">
                                <span style="display:flex;align-items:center;gap:10px;min-width:0;">
                                    <input type="checkbox" name="page_slugs[]" value="<?php echo htmlspecialchars($pg['slug'], ENT_QUOTES, 'UTF-8'); ?>" class="assign-page-cb" onchange="syncAssignVisuals()" style="width:17px;height:17px;accent-color:#2563eb;flex-shrink:0;">
                                    <span style="min-width:0;">
                                        <strong style="display:block;font-size:13.5px;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo htmlspecialchars($pg['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <span style="font-size:11.5px;color:var(--text-muted);">/<?php echo htmlspecialchars($pg['slug'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </span>
                                </span>
                                <span class="assign-status-pill">Off</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" id="btnCancelAssignModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Assignment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Visual Media Library Picker Modal (Pick a previously uploaded photo by thumbnail) -->
    <div class="modal-backdrop" id="libPickerModal" role="dialog" aria-modal="true" aria-labelledby="libPickerTitle">
        <div class="modal modal-wide">
            <div class="modal-header">
                <h3 id="libPickerTitle">Choose Photo from Media Library</h3>
                <button type="button" class="modal-close" id="btnCloseLibPicker" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="lib-picker-grid" id="libPickerGrid"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" id="btnCancelLibPicker">Cancel</button>
            </div>
        </div>
    </div>

    <div class="toast" id="toast">Copied to clipboard</div>

    <script>
        const MEDIA_LIBRARY = <?php echo json_encode(array_map(fn($m) => ['name' => $m['name'], 'public_url' => $m['public_url']], $mediaFiles), JSON_UNESCAPED_SLASHES); ?>;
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

        // Create New Header modal controls
        const headerModal = document.getElementById('createHeaderModal');
        const headerTitleInput = document.getElementById('newHeaderTitle');
        const headerSlugInput  = document.getElementById('newHeaderSlug');
        function openHeaderModal() {
            headerModal.classList.add('open');
            setTimeout(() => headerTitleInput.focus(), 50);
        }
        function closeHeaderModal() { headerModal.classList.remove('open'); }
        document.getElementById('btnOpenHeaderModal').addEventListener('click', openHeaderModal);
        document.getElementById('btnCloseHeaderModal').addEventListener('click', closeHeaderModal);
        document.getElementById('btnCancelHeaderModal').addEventListener('click', closeHeaderModal);
        headerModal.addEventListener('click', (e) => { if (e.target === headerModal) closeHeaderModal(); });
        let hSlugEdited = false;
        headerSlugInput.addEventListener('input', () => { hSlugEdited = headerSlugInput.value.trim() !== ''; });
        headerTitleInput.addEventListener('input', () => {
            if (!hSlugEdited) {
                headerSlugInput.value = headerTitleInput.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
            }
        });

        // Create New Footer modal controls
        const footerModal = document.getElementById('createFooterModal');
        const footerTitleInput = document.getElementById('newFooterTitle');
        const footerSlugInput  = document.getElementById('newFooterSlug');
        function openFooterModal() {
            footerModal.classList.add('open');
            setTimeout(() => footerTitleInput.focus(), 50);
        }
        function closeFooterModal() { footerModal.classList.remove('open'); }
        document.getElementById('btnOpenFooterModal').addEventListener('click', openFooterModal);
        document.getElementById('btnCloseFooterModal').addEventListener('click', closeFooterModal);
        document.getElementById('btnCancelFooterModal').addEventListener('click', closeFooterModal);
        footerModal.addEventListener('click', (e) => { if (e.target === footerModal) closeFooterModal(); });
        let fSlugEdited = false;
        footerSlugInput.addEventListener('input', () => { fSlugEdited = footerSlugInput.value.trim() !== ''; });
        footerTitleInput.addEventListener('input', () => {
            if (!fSlugEdited) {
                footerSlugInput.value = footerTitleInput.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
            }
        });

        // Assign Header / Footer to Selected Pages Modal
        const assignModal = document.getElementById('assignLayoutModal');
        function syncAssignVisuals() {
            let count = 0;
            document.querySelectorAll('.assign-page-cb').forEach(cb => {
                const row = cb.closest('.assign-card-row');
                const pill = row ? row.querySelector('.assign-status-pill') : null;
                if (cb.checked) {
                    count++;
                    if (row) row.classList.add('is-checked');
                    if (pill) pill.textContent = 'Active';
                } else {
                    if (row) row.classList.remove('is-checked');
                    if (pill) pill.textContent = 'Off';
                }
            });
            const cntEl = document.getElementById('assignSelectedCount');
            if (cntEl) cntEl.textContent = String(count);
        }
        function toggleAllAssignPages(checked) {
            document.querySelectorAll('.assign-page-cb').forEach(c => { c.checked = checked; });
            syncAssignVisuals();
        }
        function openAssignModal(type, slug, title, assignedSlugs) {
            document.getElementById('assignLayoutType').value = type;
            document.getElementById('assignLayoutSlug').value = slug;
            document.getElementById('assignLayoutKind').textContent = type;
            document.getElementById('assignLayoutTitle').textContent = 'Assign "' + title + '" to Pages';
            const assignedSet = new Set(assignedSlugs || []);
            document.querySelectorAll('.assign-page-cb').forEach(cb => {
                cb.checked = assignedSet.has(cb.value);
            });
            syncAssignVisuals();
            assignModal.classList.add('open');
        }
        function closeAssignModal() { assignModal.classList.remove('open'); }
        document.getElementById('btnCloseAssignModal').addEventListener('click', closeAssignModal);
        document.getElementById('btnCancelAssignModal').addEventListener('click', closeAssignModal);
        assignModal.addEventListener('click', (e) => { if (e.target === assignModal) closeAssignModal(); });

        // Per-Page Header & Footer Layout Modal
        const pageLayoutModal = document.getElementById('pageLayoutModal');
        function openPageLayoutModal(slug, title, curHeader, curFooter) {
            document.getElementById('pageLayoutSlug').value = slug;
            document.getElementById('pageLayoutModalTitle').textContent = 'Layout — ' + title;
            document.getElementById('pageLayoutHeaderSel').value = curHeader || '';
            document.getElementById('pageLayoutFooterSel').value = curFooter || '';
            pageLayoutModal.classList.add('open');
        }
        function closePageLayoutModal() { pageLayoutModal.classList.remove('open'); }
        document.getElementById('btnClosePageLayout').addEventListener('click', closePageLayoutModal);
        document.getElementById('btnCancelPageLayout').addEventListener('click', closePageLayoutModal);
        pageLayoutModal.addEventListener('click', (e) => { if (e.target === pageLayoutModal) closePageLayoutModal(); });

        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { closeModal(); closeHeaderModal(); closeFooterModal(); closeAssignModal(); closePageLayoutModal(); } });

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

        // Copy media URL & Toast helper
        const toast = document.getElementById('toast');
        function showToast(msg) {
            toast.textContent = msg;
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 2600);
        }
        function copyUrl(url) {
            navigator.clipboard.writeText(url).then(() => showToast('Copied: ' + url));
        }

        // Dashboard Direct Image Uploader (Click + Drag & Drop)
        const dashUploadInput = document.getElementById('dashUploadInput');
        const btnDashUpload   = document.getElementById('btnDashUpload');
        const dashDropZone    = document.getElementById('dashDropZone');
        const mediaGrid       = document.getElementById('mediaGrid');

        btnDashUpload.addEventListener('click', () => dashUploadInput.click());
        dashDropZone.addEventListener('click', () => dashUploadInput.click());
        dashDropZone.addEventListener('dragover', (e) => { e.preventDefault(); dashDropZone.classList.add('drag-over'); });
        dashDropZone.addEventListener('dragleave', () => dashDropZone.classList.remove('drag-over'));
        dashDropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dashDropZone.classList.remove('drag-over');
            if (e.dataTransfer.files && e.dataTransfer.files.length) uploadDashboardFiles(e.dataTransfer.files);
        });
        dashUploadInput.addEventListener('change', () => {
            if (dashUploadInput.files && dashUploadInput.files.length) uploadDashboardFiles(dashUploadInput.files);
            dashUploadInput.value = '';
        });

        function uploadDashboardFiles(fileList) {
            const files = Array.from(fileList).slice(0, 5);
            if (!files.length) return;
            const fd = new FormData();
            files.forEach(f => fd.append('files[]', f));

            const statusEl = document.getElementById('dashUploadStatus');
            const barEl    = document.getElementById('dashUploadBar');
            dashDropZone.classList.remove('is-done');
            dashDropZone.classList.add('is-uploading');
            statusEl.textContent = 'Uploading ' + files.length + ' photo' + (files.length > 1 ? 's' : '') + '... 0%';
            barEl.style.width = '8%';

            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'api/upload-image.php', true);

            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable) {
                    const pct = Math.min(95, Math.round((e.loaded / e.total) * 100));
                    barEl.style.width = pct + '%';
                    statusEl.textContent = 'Uploading ' + files.length + ' photo' + (files.length > 1 ? 's' : '') + '... ' + pct + '%';
                }
            };

            xhr.onload = () => {
                let data = {};
                try { data = JSON.parse(xhr.responseText || '{}'); } catch (e) {}
                if (xhr.status >= 200 && xhr.status < 300 && data.data && data.data.length) {
                    barEl.style.width = '100%';
                    statusEl.textContent = 'Uploaded ' + data.data.length + ' photo(s)!';
                    const emptyEl = document.getElementById('mediaEmptyState');
                    if (emptyEl) emptyEl.remove();
                    const addTile = document.getElementById('btnMediaAddTile');
                    data.data.forEach(item => {
                        MEDIA_LIBRARY.unshift({ name: item.file, public_url: item.src });
                        const card = document.createElement('div');
                        card.className = 'media-card';
                        card.innerHTML = `
                            <div class="media-thumb"><img src="${item.rel_url}" alt=""></div>
                            <div class="media-info">
                                <div class="media-name" title="${item.file}">${item.file}</div>
                                <div class="media-meta">${item.size_kb} KB</div>
                                <div class="media-actions">
                                    <button type="button" class="btn btn-sm" style="flex:1;" onclick="copyUrl('${item.src}')">Copy URL</button>
                                    <form method="POST" action="index.php" style="margin:0;" onsubmit="return confirm('Delete this image?');">
                                        <input type="hidden" name="action" value="delete_media">
                                        <input type="hidden" name="file" value="${item.file}">
                                        <button type="submit" class="btn btn-ghost-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </div>`;
                        if (addTile && addTile.nextSibling) {
                            mediaGrid.insertBefore(card, addTile.nextSibling);
                        } else {
                            mediaGrid.appendChild(card);
                        }
                    });
                    dashDropZone.classList.remove('is-uploading');
                    dashDropZone.classList.add('is-done');
                    showToast('Uploaded ' + data.data.length + ' photo(s) successfully!');
                    setTimeout(() => dashDropZone.classList.remove('is-done'), 1600);
                } else {
                    dashDropZone.classList.remove('is-uploading');
                    showToast('Upload failed: ' + (data.errors ? data.errors.join(', ') : (data.error || 'Unknown error')));
                }
            };

            xhr.onerror = () => {
                dashDropZone.classList.remove('is-uploading');
                showToast('Network error while uploading photo');
            };

            xhr.send(fd);
        }

        // Quick Photo Replacement Manager (1-Click Visual Photo Swapper for all pages)
        const quickPhotoGrid  = document.getElementById('quickPhotoGrid');
        const photoTabs       = document.querySelectorAll('#photoPageTabs .photo-tab');
        const photoSearch     = document.getElementById('photoSearch');
        const libPickerModal  = document.getElementById('libPickerModal');
        const libPickerGrid   = document.getElementById('libPickerGrid');
        let activePhotoSlug   = photoTabs.length ? photoTabs[0].getAttribute('data-slug') : 'home';
        let activeLibCallback = null;

        function closeLibPicker() {
            libPickerModal.classList.remove('open');
            activeLibCallback = null;
        }
        document.getElementById('btnCloseLibPicker').addEventListener('click', closeLibPicker);
        document.getElementById('btnCancelLibPicker').addEventListener('click', closeLibPicker);
        libPickerModal.addEventListener('click', (e) => { if (e.target === libPickerModal) closeLibPicker(); });

        function openVisualLibPicker(onSelect) {
            activeLibCallback = onSelect;
            libPickerGrid.innerHTML = '';
            if (!MEDIA_LIBRARY.length) {
                libPickerGrid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;">No uploaded photos in Media Library yet. Use "Replace" or drag &amp; drop a file onto any photo card!</div>';
            } else {
                MEDIA_LIBRARY.forEach(item => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'lib-picker-item';
                    btn.innerHTML = `<img src="${item.public_url}" alt=""><div class="lib-picker-name" title="${item.name}">${item.name}</div>`;
                    btn.addEventListener('click', () => {
                        const cb = activeLibCallback;
                        closeLibPicker();
                        if (cb) cb(item.public_url);
                    });
                    libPickerGrid.appendChild(btn);
                });
            }
            libPickerModal.classList.add('open');
        }

        function jumpToPhotoManager(slug) {
            switchDashView('photos');
            loadQuickPhotos(slug);
        }

        // Focused Workspace Tab Switcher (Overview, Pages, Headers, Replace Photos, Media Library)
        const dashBreadcrumb = document.getElementById('dashBreadcrumb');
        const dashTabs       = document.querySelectorAll('[data-dash-tab]');
        const dashViewBlocks = document.querySelectorAll('[data-view-group]');
        const VIEW_LABELS    = {
            overview: 'Dashboard',
            pages: 'Website Pages',
            headers: 'Site Headers',
            footers: 'Site Footers',
            photos: 'Replace Photos',
            media: 'Media Library'
        };

        function switchDashView(viewName) {
            const view = VIEW_LABELS[viewName] ? viewName : 'overview';
            dashTabs.forEach(t => t.classList.toggle('active', t.getAttribute('data-dash-tab') === view));
            dashViewBlocks.forEach(el => {
                const groups = (el.getAttribute('data-view-group') || '').split(/\s+/);
                el.classList.toggle('dash-view-hidden', !groups.includes(view));
            });
            if (dashBreadcrumb) dashBreadcrumb.textContent = VIEW_LABELS[view];
            if (history.replaceState) history.replaceState(null, '', '#' + view);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        dashTabs.forEach(tab => {
            tab.addEventListener('click', (e) => {
                e.preventDefault();
                switchDashView(tab.getAttribute('data-dash-tab'));
            });
        });

        // Close any open "..." row menus when clicking outside
        document.addEventListener('click', (e) => {
            document.querySelectorAll('.more-menu[open]').forEach(m => {
                if (!m.contains(e.target)) m.removeAttribute('open');
            });
        });

        // Activate view from URL hash on page load (defaults to Dashboard Overview)
        const initialHash = (window.location.hash || '#overview').replace('#', '');
        switchDashView(VIEW_LABELS[initialHash] ? initialHash : 'overview');

        photoTabs.forEach(tab => {
            tab.addEventListener('click', () => loadQuickPhotos(tab.getAttribute('data-slug')));
        });

        photoSearch.addEventListener('input', () => {
            const q = photoSearch.value.trim().toLowerCase();
            quickPhotoGrid.querySelectorAll('.photo-card').forEach(card => {
                const hay = card.getAttribute('data-photo-search') || '';
                card.style.display = hay.includes(q) ? '' : 'none';
            });
        });

        async function loadQuickPhotos(slug) {
            activePhotoSlug = slug;
            photoTabs.forEach(t => t.classList.toggle('active', t.getAttribute('data-slug') === slug));
            photoSearch.value = '';
            quickPhotoGrid.innerHTML = Array.from({ length: 4 }).map(() => `
                <div class="photo-skeleton">
                    <div class="photo-skeleton-img"></div>
                    <div class="photo-skeleton-body">
                        <div class="photo-skeleton-line" style="width:72%;"></div>
                        <div class="photo-skeleton-line" style="width:100%;height:30px;"></div>
                    </div>
                </div>`).join('');

            try {
                const res = await fetch('api/page-images.php?page=' + encodeURIComponent(slug));
                const data = await res.json();
                if (data.status !== 'ok' || !data.images || !data.images.length) {
                    quickPhotoGrid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;">No photos found on "' + slug + '" yet. Open Visual Builder to add image blocks.</div>';
                    return;
                }
                renderQuickPhotoCards(data.images);
            } catch (err) {
                quickPhotoGrid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;">Could not load photos for this page.</div>';
            }
        }

        function renderQuickPhotoCards(images) {
            quickPhotoGrid.innerHTML = '';
            images.forEach((img, idx) => {
                const card = document.createElement('div');
                card.className = 'photo-card';
                card.setAttribute('data-photo-search', (img.alt + ' ' + img.src).toLowerCase());
                const previewSrc = img.src.startsWith('http') || img.src.startsWith('/') ? img.src : '../' + img.src;
                const safeAlt = img.alt.replace(/"/g, '&quot;');

                card.innerHTML = `
                    <div class="photo-preview" title="Click or drag &amp; drop a new photo to replace">
                        <img src="${previewSrc}" alt="${safeAlt}">
                        <span class="photo-kind-badge">${img.kind || 'Photo'}</span>
                        <div class="photo-overlay">
                            <div class="photo-overlay-plus">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </div>
                            <span>Upload or Drop Photo</span>
                        </div>
                        <div class="photo-loading">
                            <div class="pb-spinner"></div>
                            <span class="photo-loading-text">Uploading...</span>
                            <div class="photo-loading-bar"><div class="photo-loading-fill"></div></div>
                        </div>
                        <div class="photo-success-badge">
                            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Photo Updated!</span>
                        </div>
                    </div>
                    <div class="photo-body">
                        <div class="photo-caption" title="${safeAlt}">${img.alt}</div>
                        <input type="file" accept=".jpg,.jpeg,.png,.webp,.gif,.svg,image/*" style="display:none;">
                        <div class="photo-actions">
                            <button type="button" class="btn btn-primary btn-sm btn-replace-file">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                Upload
                            </button>
                            <button type="button" class="btn btn-sm btn-pick-lib">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                                Library
                            </button>
                        </div>
                        <button type="button" class="btn btn-sm photo-undo-btn">&#8630; Undo to Previous Photo</button>
                    </div>`;
                quickPhotoGrid.appendChild(card);

                let currentSrc  = img.src;
                let previousSrc = null;
                const previewBox  = card.querySelector('.photo-preview');
                const thumbImg    = card.querySelector('.photo-preview img');
                const fileInput   = card.querySelector('input[type="file"]');
                const replaceBtn  = card.querySelector('.btn-replace-file');
                const libBtn      = card.querySelector('.btn-pick-lib');
                const undoBtn     = card.querySelector('.photo-undo-btn');
                const loadingText = card.querySelector('.photo-loading-text');
                const loadingFill = card.querySelector('.photo-loading-fill');

                function flashSuccess() {
                    card.classList.add('is-success');
                    setTimeout(() => card.classList.remove('is-success'), 1500);
                }

                async function swapWithFile(file) {
                    if (!file) return;
                    card.classList.add('is-loading');
                    replaceBtn.disabled = true;
                    libBtn.disabled = true;
                    loadingText.textContent = 'Uploading... 0%';
                    loadingFill.style.width = '10%';

                    const fd = new FormData();
                    fd.append('old_src', currentSrc);
                    fd.append('file', file);
                    const result = await applyQuickPhotoSwap(fd, (pct) => {
                        loadingFill.style.width = pct + '%';
                        loadingText.textContent = pct < 95 ? ('Uploading... ' + pct + '%') : 'Saving page...';
                    });
                    card.classList.remove('is-loading');
                    replaceBtn.disabled = false;
                    libBtn.disabled = false;

                    if (result && result.new_src) {
                        previousSrc = currentSrc;
                        currentSrc  = result.new_src;
                        thumbImg.src = result.new_src;
                        undoBtn.classList.add('visible');
                        flashSuccess();
                        if (result.uploaded) {
                            MEDIA_LIBRARY.unshift({ name: result.uploaded.name, public_url: result.uploaded.public_url });
                        }
                    }
                }

                async function swapWithUrl(newUrl, isUndo = false) {
                    card.classList.add('is-loading');
                    replaceBtn.disabled = true;
                    libBtn.disabled = true;
                    loadingText.textContent = isUndo ? 'Restoring photo...' : 'Updating photo...';
                    loadingFill.style.width = '65%';

                    const fd = new FormData();
                    fd.append('old_src', currentSrc);
                    fd.append('new_src', newUrl);
                    const result = await applyQuickPhotoSwap(fd);
                    card.classList.remove('is-loading');
                    replaceBtn.disabled = false;
                    libBtn.disabled = false;

                    if (result && result.new_src) {
                        if (isUndo) {
                            previousSrc = null;
                            undoBtn.classList.remove('visible');
                        } else {
                            previousSrc = currentSrc;
                            undoBtn.classList.add('visible');
                        }
                        currentSrc   = result.new_src;
                        thumbImg.src = result.new_src.startsWith('http') || result.new_src.startsWith('/') ? result.new_src : '../' + result.new_src;
                        flashSuccess();
                    }
                }

                previewBox.addEventListener('click', () => { if (!card.classList.contains('is-loading')) fileInput.click(); });
                replaceBtn.addEventListener('click', () => fileInput.click());
                fileInput.addEventListener('change', () => {
                    const f = fileInput.files && fileInput.files[0];
                    fileInput.value = '';
                    swapWithFile(f);
                });

                // Direct Drag & Drop onto any photo card
                card.addEventListener('dragover', (e) => { e.preventDefault(); card.classList.add('drag-over'); });
                card.addEventListener('dragleave', () => card.classList.remove('drag-over'));
                card.addEventListener('drop', (e) => {
                    e.preventDefault();
                    card.classList.remove('drag-over');
                    const f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
                    if (f) swapWithFile(f);
                });

                libBtn.addEventListener('click', () => openVisualLibPicker(url => swapWithUrl(url, false)));
                undoBtn.addEventListener('click', () => {
                    if (previousSrc) swapWithUrl(previousSrc, true);
                });
            });
        }

        function applyQuickPhotoSwap(fd, onProgress) {
            return new Promise((resolve) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'api/page-images.php?page=' + encodeURIComponent(activePhotoSlug), true);
                xhr.upload.onprogress = (e) => {
                    if (onProgress && e.lengthComputable) {
                        onProgress(Math.min(95, Math.round((e.loaded / e.total) * 100)));
                    }
                };
                xhr.onload = () => {
                    let data = {};
                    try { data = JSON.parse(xhr.responseText || '{}'); } catch (e) {}
                    if (xhr.status >= 200 && xhr.status < 300 && data.status === 'ok' && data.new_src) {
                        showToast('Photo replaced live on "' + activePhotoSlug + '" (backup saved)!');
                        resolve(data);
                    } else {
                        showToast('Error: ' + (data.message || 'Could not replace photo'));
                        resolve(null);
                    }
                };
                xhr.onerror = () => {
                    showToast('Network error while replacing photo');
                    resolve(null);
                };
                xhr.send(fd);
            });
        }

        // Auto-load photos for the first tab (Home) as soon as Dashboard opens
        if (activePhotoSlug) loadQuickPhotos(activePhotoSlug);
    </script>
</body>
</html>
