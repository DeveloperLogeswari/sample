<?php
require_once __DIR__ . '/admin/auth.php';

// Live Frontend — reads pure Flat-File JSON (zero MySQL!)
$slug     = sanitize_slug((string)($_GET['page'] ?? 'home'));
$pageFile = __DIR__ . '/data/pages/' . $slug . '.json';
$isAdmin  = is_admin_logged_in();
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

$page = [
    'title' => 'Page Not Found',
    'html' => '<div style="padding:80px 24px;text-align:center;font-family:Inter,sans-serif;"><h1>Page Not Found</h1><p style="color:#64748b;">The page "' . htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') . '" does not exist yet.</p><p><a href="index.php" style="color:#4f46e5;font-weight:600;">&larr; Return to Home</a></p></div>',
    'css' => '',
    'updated_at' => ''
];

if (file_exists($pageFile)) {
    $decoded = json_decode(file_get_contents($pageFile), true);
    if (is_array($decoded)) {
        $page = array_merge($page, $decoded);
    }
} else {
    http_response_code(404);
}

// Optional Segregated Header Injection (if page has a specific header_slug assigned in Dashboard)
$headerHtmlToRender = '';
$headerCssToRender  = '';
$assignedHeaderSlug = trim((string)($page['header_slug'] ?? ''));
if ($assignedHeaderSlug !== '') {
    // Strip any embedded header (+ slide-over menu drawer) from page body to avoid duplicate headers
    $page['html'] = preg_replace('/<header\b.*?<\/aside>/is', '', (string)$page['html'], 1);
    $page['html'] = preg_replace('/<header\b.*?<\/header>/is', '', (string)$page['html'], 1);

    if ($assignedHeaderSlug !== 'none') {
        $hFile = __DIR__ . '/data/headers/' . sanitize_slug($assignedHeaderSlug) . '.json';
        if (file_exists($hFile)) {
            $hDec = json_decode(file_get_contents($hFile), true);
            if (is_array($hDec)) {
                $headerHtmlToRender = (string)($hDec['html'] ?? '');
                $headerCssToRender  = (string)($hDec['css'] ?? '');
            }
        }
    }
}

// Optional Segregated Footer Injection (if page has a specific footer_slug assigned in Dashboard)
$footerHtmlToRender = '';
$footerCssToRender  = '';
$assignedFooterSlug = trim((string)($page['footer_slug'] ?? ''));
if ($assignedFooterSlug !== '') {
    $page['html'] = preg_replace('/<footer\b.*?<\/footer>/is', '', (string)$page['html'], 1);

    if ($assignedFooterSlug !== 'none') {
        $fFile = __DIR__ . '/data/footers/' . sanitize_slug($assignedFooterSlug) . '.json';
        if (file_exists($fFile)) {
            $fDec = json_decode(file_get_contents($fFile), true);
            if (is_array($fDec)) {
                $footerHtmlToRender = (string)($fDec['html'] ?? '');
                $footerCssToRender  = (string)($fDec['css'] ?? '');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page['title'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css">
    <style>
        <?php echo $page['css']; ?>
        <?php echo $headerCssToRender; ?>
        <?php echo $footerCssToRender; ?>
        .pb-floating-edit {
            position: fixed;
            right: 20px;
            bottom: 20px;
            z-index: 9999;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            border-radius: 999px;
            background: #111827;
            color: #fbbf24;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
            transition: transform 0.15s ease;
        }
        .pb-floating-edit:hover {
            transform: translateY(-2px);
            background: #1f2937;
        }
        /* Built-in Cystar Parallax & Feel-Good Motion */
        [data-parallax="bg-fixed"] {
            background-attachment: fixed !important;
            background-position: center center;
            background-size: cover;
        }
        @media (max-width: 768px) {
            [data-parallax="bg-fixed"] {
                background-attachment: scroll !important;
            }
        }
        [data-hover] {
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.25s ease, box-shadow 0.35s ease !important;
        }
        [data-hover="lift"]:hover {
            transform: translateY(-4px) !important;
            border-color: #6366f1 !important;
            box-shadow: 0 10px 24px rgba(30, 27, 75, 0.08) !important;
        }
        [data-hover="zoom"] img {
            transition: transform 0.65s cubic-bezier(0.22, 1, 0.36, 1) !important;
        }
        [data-hover="zoom"]:hover img {
            transform: scale(1.05) !important;
        }
        [data-hover="glow"]:hover {
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18) !important;
        }
    </style>
</head>
<body>
    <?php echo $headerHtmlToRender; ?>
    <?php echo $page['html']; ?>
    <?php echo $footerHtmlToRender; ?>

    <?php if ($isAdmin): ?>
    <!-- Shown only when logged in as Admin -->
    <div style="position:fixed;right:20px;bottom:20px;z-index:9999;display:flex;gap:8px;">
        <a class="pb-floating-edit" style="position:static;background:#1e293b;color:#f8fafc;" href="<?php echo htmlspecialchars($basePath . '/admin/', ENT_QUOTES, 'UTF-8'); ?>">
            &#9881; Dashboard
        </a>
        <a class="pb-floating-edit" style="position:static;" href="<?php echo htmlspecialchars($basePath . '/admin/builder.php?page=' . urlencode($slug), ENT_QUOTES, 'UTF-8'); ?>">
            &#9998; Edit Page
        </a>
    </div>
    <?php endif; ?>

    <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 850,
            easing: 'ease-out-quart',
            once: true,
            offset: 60
        });

        // Unique 3D Cinema Scroll Parallax Engine (Fan-Out Perspective + Inner-Image + Opposing Depth)
        (function () {
            const speedMap = { slow: 0.20, medium: 0.34, fast: 0.45, reverse: -0.22, 'float-card': -0.24 };
            const selector = '[data-parallax="fan-left"], [data-parallax="fan-center"], [data-parallax="fan-right"], [data-parallax="img-pan"], [data-parallax="img-pan-rev"], [data-parallax="reveal-scale"], [data-parallax="float-card"], [data-parallax="slow"], [data-parallax="medium"], [data-parallax="fast"], [data-parallax="reverse"]';
            const items = Array.from(document.querySelectorAll(selector)).map(el => ({
                el,
                img: el.querySelector('img'),
                mode: el.getAttribute('data-parallax'),
                cy: 0,
                cx: 0,
                cr: 0,
                cs: 1
            }));

            function animate() {
                const vh = window.innerHeight;
                const isDesktop = window.innerWidth > 900;

                items.forEach(item => {
                    if (!isDesktop) {
                        item.el.style.transform = '';
                        if (item.img) item.img.style.transform = '';
                        return;
                    }
                    // Measure untransformed parent/origin to prevent transform feedback cancellation
                    const rect = item.el.getBoundingClientRect();
                    const rawTop = rect.top - item.cy;
                    const progress = ((rawTop + rect.height / 2) - vh / 2) / (vh / 2);
                    const c = Math.max(-1.25, Math.min(1.25, progress));

                    if (item.mode === 'fan-left' || item.mode === 'fan-center' || item.mode === 'fan-right') {
                        let tx = 0, ty = 0, tr = 0, ts = 1;
                        if (item.mode === 'fan-left') {
                            tx = c * -48;
                            ty = c * 64;
                            tr = c * 14;
                            ts = 1 - Math.abs(c) * 0.05;
                        } else if (item.mode === 'fan-center') {
                            ty = c * -70;
                            ts = 1.07 - Math.abs(c) * 0.10;
                        } else {
                            tx = c * 48;
                            ty = c * 84;
                            tr = c * -14;
                            ts = 1 - Math.abs(c) * 0.05;
                        }
                        item.cx += (tx - item.cx) * 0.12;
                        item.cy += (ty - item.cy) * 0.12;
                        item.cr += (tr - item.cr) * 0.12;
                        item.cs += (ts - item.cs) * 0.12;
                        item.el.style.transform = `perspective(1000px) translate3d(${item.cx.toFixed(1)}px, ${item.cy.toFixed(1)}px, 0) rotateY(${item.cr.toFixed(2)}deg) scale(${item.cs.toFixed(3)})`;
                        if (item.img) {
                            item.img.style.transform = `scale(1.28) translate3d(0, ${(c * -58).toFixed(1)}px, 0)`;
                        }
                    } else if ((item.mode === 'img-pan' || item.mode === 'img-pan-rev') && item.img) {
                        const dir = item.mode === 'img-pan' ? -1 : 1;
                        const targetY = c * 78 * dir;
                        const targetS = 1.28 + Math.max(0, c) * 0.08;
                        item.cy += (targetY - item.cy) * 0.12;
                        item.cs += (targetS - item.cs) * 0.12;
                        item.img.style.transform = `scale(${item.cs.toFixed(3)}) translate3d(0, ${item.cy.toFixed(2)}px, 0)`;
                    } else if (item.mode === 'reveal-scale') {
                        const dist = Math.min(1, Math.abs(c));
                        const targetS = 1 - dist * 0.06;
                        const targetY = c * 40;
                        item.cy += (targetY - item.cy) * 0.12;
                        item.cs += (targetS - item.cs) * 0.12;
                        item.el.style.transform = `translate3d(0, ${item.cy.toFixed(2)}px, 0) scale(${item.cs.toFixed(3)})`;
                    } else {
                        const speed = speedMap[item.mode] || 0.24;
                        const targetY = Math.max(-90, Math.min(90, c * 180 * speed));
                        item.cy += (targetY - item.cy) * 0.12;
                        item.el.style.transform = `translate3d(0, ${item.cy.toFixed(2)}px, 0)`;
                    }
                });

                window.requestAnimationFrame(animate);
            }
            window.requestAnimationFrame(animate);

            // Interactive News & Events category filter pills (when present on page)
            const filterWrap = document.getElementById('crCatFilters');
            if (filterWrap) {
                const btns = filterWrap.querySelectorAll('button[data-cat]');
                const cards = document.querySelectorAll('[data-cats]');
                btns.forEach(btn => {
                    btn.addEventListener('click', () => {
                        btns.forEach(b => b.classList.remove('is-active'));
                        btn.classList.add('is-active');
                        const cat = btn.getAttribute('data-cat');
                        cards.forEach(card => {
                            const cats = (card.getAttribute('data-cats') || '').split(' ');
                            card.classList.toggle('cr-dimmed', cat !== 'all' && !cats.includes(cat));
                        });
                    });
                });
            }

            // Click-to-open Slide-Over Navigation Drawer
            const drawer = document.getElementById('cyDrawer');
            const backdrop = document.getElementById('cyDrawerBackdrop');
            const openBtn = document.getElementById('cyMenuOpen');
            const closeBtn = document.getElementById('cyMenuClose');
            function toggleDrawer(show) {
                if (!drawer || !backdrop) return;
                drawer.classList.toggle('open', show);
                backdrop.classList.toggle('open', show);
                drawer.setAttribute('aria-hidden', show ? 'false' : 'true');
            }
            if (openBtn) openBtn.addEventListener('click', () => toggleDrawer(true));
            if (closeBtn) closeBtn.addEventListener('click', () => toggleDrawer(false));
            if (backdrop) backdrop.addEventListener('click', () => toggleDrawer(false));
            if (drawer) {
                drawer.querySelectorAll('a').forEach(a => a.addEventListener('click', () => toggleDrawer(false)));
            }
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') toggleDrawer(false);
                if (e.key === '/' && document.activeElement.tagName !== 'INPUT') {
                    const s = document.querySelector('.cy-search input');
                    if (s) { e.preventDefault(); s.focus(); }
                }
            });

            // Scroll-activated white card highlight + reading progress + interactive timeline fill & live search
            const newsCards = Array.from(document.querySelectorAll('.cn-lead-feature, .cn-tl-item'));
            const researchChapters = Array.from(document.querySelectorAll('.cr-chapter-open'));
            const tocLinks = Array.from(document.querySelectorAll('.cr-toc-link'));
            const progressBar = document.getElementById('cnProgressBar');
            const tlFill = document.getElementById('cnTlFill');
            const tlWrap = document.querySelector('.cn-tl-wrap');

            function updateProgressBar() {
                if (!progressBar) return;
                const docH = document.documentElement.scrollHeight - window.innerHeight;
                const pct = docH > 0 ? Math.min(100, Math.max(0, (window.scrollY / docH) * 100)) : 0;
                progressBar.style.width = pct.toFixed(1) + '%';
            }

            if (researchChapters.length) {
                function updateActiveResearchChapter() {
                    updateProgressBar();
                    const midY = window.innerHeight * 0.35;
                    let active = researchChapters[0];
                    let bestDist = Infinity;
                    researchChapters.forEach((ch) => {
                        if (ch.style.display === 'none') return;
                        const rect = ch.getBoundingClientRect();
                        const dist = Math.abs(rect.top - midY);
                        if (rect.bottom > 100 && dist < bestDist) {
                            bestDist = dist;
                            active = ch;
                        }
                    });
                    researchChapters.forEach((ch) => ch.classList.toggle('is-reading', ch === active));
                    if (active && tocLinks.length) {
                        const targetHref = '#' + active.id;
                        tocLinks.forEach((a) => a.classList.toggle('is-active', a.getAttribute('href') === targetHref));
                    }
                }
                window.addEventListener('scroll', updateActiveResearchChapter, { passive: true });
                updateActiveResearchChapter();
            }

            if (newsCards.length) {
                let hasScrolled = false;
                function updateActiveNewsCard() {
                    updateProgressBar();
                    if (!hasScrolled) return;
                    const midY = window.innerHeight * 0.45;
                    let closest = null;
                    let closestDist = Infinity;
                    newsCards.forEach((card) => {
                        if (card.style.display === 'none') return;
                        const rect = card.getBoundingClientRect();
                        const center = rect.top + rect.height / 2;
                        const dist = Math.abs(center - midY);
                        if (rect.bottom > 80 && rect.top < window.innerHeight - 80 && dist < closestDist) {
                            closestDist = dist;
                            closest = card;
                        }
                    });
                    newsCards.forEach((c) => c.classList.toggle('is-active-card', c === closest));
                    // Progressive timeline spine fill up to active card
                    if (tlFill && tlWrap && closest && closest.classList.contains('cn-tl-item')) {
                        const wrapRect = tlWrap.getBoundingClientRect();
                        const cardRect = closest.getBoundingClientRect();
                        const fillH = Math.max(0, Math.min(wrapRect.height, (cardRect.top - wrapRect.top) + 52));
                        tlFill.style.height = fillH + 'px';
                    } else if (tlFill && (!closest || closest.classList.contains('cn-lead-feature'))) {
                        tlFill.style.height = '0px';
                    }
                }
                window.addEventListener('scroll', () => {
                    if (window.scrollY > 10) {
                        hasScrolled = true;
                        updateActiveNewsCard();
                    } else {
                        hasScrolled = false;
                        if (progressBar) progressBar.style.width = '0%';
                        if (tlFill) tlFill.style.height = '0px';
                        newsCards.forEach((c) => c.classList.remove('is-active-card'));
                    }
                }, { passive: true });
            }

            // Instant live search on News or Research page (#cnSearchInput)
            const cnSearch = document.getElementById('cnSearchInput');
            const cnCountEl = document.getElementById('cnSearchCount');
            const searchableItems = newsCards.length ? newsCards : researchChapters;
            if (cnSearch && searchableItems.length) {
                cnSearch.addEventListener('input', () => {
                    const q = cnSearch.value.trim().toLowerCase();
                    let shown = 0;
                    searchableItems.forEach((item) => {
                        const hay = ((item.getAttribute('data-search') || '') + ' ' + item.textContent).toLowerCase();
                        const match = !q || hay.includes(q);
                        item.style.display = match ? '' : 'none';
                        if (match) shown++;
                    });
                    if (cnCountEl) {
                        cnCountEl.textContent = q ? (shown + ' found') : '';
                    }
                });
            }
        })();
    </script>
</body>
</html>
