# CyStar IIT Madras — Website Architecture, Handover Workflow, Newsletter & Security Blueprint

This document outlines how we will build the remaining pages of the **CyStar (`cystar.iitm.ac.in`)** website, ensure non-technical staff can effortlessly design future pages with custom animations after handover, integrate a **Newsletter System (Bulk + Individual emails)**, and **harden the system against real-world cyberattacks** before going live.

---

## 1. Workflow for Building the Rest of the Pages

Instead of duplicating the header and footer across every page, we follow a **modular flat-file architecture** so updates stay fast and consistent:

```mermaid
flowchart LR
    A["Global Layout (Shared Header, Menu Drawer & Footer)"] --> B["Page Engine (index.php)"]
    C["Page Content JSON (data/pages/{slug}.json)"] --> B
    D["Motion & Parallax Engine (AOS + 3D Parallax)"] --> B
    B --> E["Live Clean URL (/research, /events, /people)"]
```

### Recommended Page Rollout Plan
| Phase | Pages to Build | Key Components & Features |
| :--- | :--- | :--- |
| **Phase 1 — Global Shell** | Shared Header, Light Bento Menu & Footer (`data/partials/layout.json`) | Edit menu links, logo, or footer contact info **once** and every page updates automatically. |
| **Phase 2 — Core Pages** | `home`, `about`, `research`, `education`, `partnerships` | Custom hero variants, research pillar grids, downloadable brochures, smooth scroll reveals. |
| **Phase 3 — Dynamic Listings** | `news`, `events`, `people`, `visiting`, `announcements` | Filterable News & Events cards, Faculty/Researcher profile cards, and category tags. |
| **Phase 4 — Engagement** | `subscribe` (modal/page), `contact`, `giving` | Newsletter opt-in with double verification, inquiry links, and spam protection. |

### Clean URL Routing
- Every page created in the Admin Dashboard automatically gets a clean URL via `.htaccess` (e.g., `/research`, `/events`, `/people`, `/fpl-winterschool-2026`).
- Because each page reads **1 single JSON file** (~15–50 KB) with zero database queries, pages load in milliseconds even as the site grows.

---

## 2. Different Animations Per Page & Easy Post-Handover Editing

Once we submit the project, CyStar staff will **not** need a developer to build new pages, change layouts, or add animations:

### How Non-Technical Staff Design Future Pages
1. **Create a Page in 1 Click:** Log into `/admin/`, click **+ New Page**, enter a title (e.g., *"Winter School 2027"*), and the Visual Builder opens automatically.
2. **Pick a Template or Stack Sections:** Choose a ready-made CyStar template from the **Left Sidebar** or click **+ Add Section** to append Hero Banners, Parallax Banners, 2/3-Column Grids, Split Media, Stats, CTAs, or Contact blocks.
3. **Customize Everything Visually:**
   - **Columns & Rows:** Drag resize handles directly on the canvas or pick presets under **Style → Columns & Rows Size** (`50/50`, `62/38`, `33/33/33`, gap, height).
   - **Images & Background Photos:** Double-click any photo to upload from PC, or click **BG Image** in the top bar to change any section's background.
   - **SVG Icons:** Click any icon → click **`SVG`** → pick from 18 built-in icons, upload an `.svg` file, or paste custom SVG code.
4. **Per-Page & Per-Section Animations (`Motion` Tab):**
   - Every section, card, heading, or button can have its own independent **Scroll Entrance** (`Fade Up`, `Slide Left/Right`, `Zoom In`, `3D Flip`), **Start Delay**, **Speed**, **Hover Effect** (`Lift`, `Zoom`, `Glow`), and **Parallax Mode** (`Fixed BG Parallax`, `Inner-Image Pan`, `3D Fan-Out`, `Slow/Medium/Fast Float`).
   - This lets an **Events** page use dramatic `Zoom In` + `Fixed BG Parallax`, while a **Research** page uses clean, subtle `Fade Up` reveals — without writing a single line of CSS or JavaScript.
5. **Safe Undo & Backups:** Every **Save & Publish** automatically saves a timestamped backup in `data/revisions/<slug>/` (latest 5 versions) so mistakes can be undone in one click from the Revisions dropdown.

---

## 3. Newsletter Subscription System (Bulk + Individual Sending)

### Architecture Overview
```mermaid
flowchart TD
    V["Website Visitor clicks Subscribe"] --> API["POST /api/subscribe.php (Validate + Rate Limit + Honeypot)"]
    API --> OPT["Double Opt-In Confirmation Email"]
    OPT --> DB["Verified Subscribers Store (data/subscribers.json or SQLite)"]
    ADMIN["Admin Dashboard -> Newsletter Tab"] --> COMP["Compose Email (Bulk to All / Filtered Group OR Single Subscriber)"]
    COMP --> SMTP["Authenticated SMTP / Email API (IITM SMTP / Brevo / Amazon SES)"]
    SMTP --> INBOX["Subscriber Inbox (with 1-Click Unsubscribe Link)"]
```

### How Both Sending Modes Work
1. **Website Subscription Flow:**
   - Clicking **Subscribe** opens a clean modal asking for **Name**, **Email**, and optional **Topic Interest** (`News`, `Events`, `Workshops / Schools`).
   - The system sends a **Double Opt-In confirmation link** before marking the subscriber as `verified` (prevents fake signups and spam complaints).
   - Every subscriber gets a unique random `unsubscribe_token` so they can opt out in 1 click at any time.
2. **Bulk Newsletter Sending (All or Segmented Subscribers):**
   - In the Admin Dashboard (**Newsletter** tab), the admin writes a Subject + HTML newsletter (or picks a ready-made CyStar newsletter template), selects **All Verified Subscribers** (or a specific topic like *Events*), and clicks **Send Campaign**.
   - **Important:** Never use raw PHP `mail()` for bulk emails — it lands in Spam and can get the server IP blacklisted. Instead, connect via **PHPMailer + Authenticated SMTP** (IIT Madras official SMTP relay, or a transactional provider like **Brevo**, **Amazon SES**, or **Mailgun**) and send in **throttled batches** (e.g., 25–50 emails per batch with a progress log) so PHP never times out.
3. **Individual Subscriber Emailing:**
   - From the **Subscribers Table** in the Admin Dashboard, the admin can search for any individual subscriber, click **Send Email**, and send a personalized 1-to-1 message (e.g., event invitation, workshop confirmation, or follow-up) logged in `data/email-logs.json`.
   - Also supports **Export to CSV** so the CyStar team can import subscribers into external institutional mailing tools anytime.

---

## 4. Security Assessment — How Secure Is This System & How to Harden It

### What Is Already Strong in This Architecture
- **Zero SQL Injection Risk:** Because there is no MySQL database for pages, classic SQL injection attacks (the #1 attack on PHP/WordPress sites) are completely eliminated.
- **No Vulnerable Third-Party WordPress Plugins:** WordPress sites are most commonly hacked through outdated plugins/themes. This custom flat-file PHP engine has a tiny, auditable attack surface.
- **Protected Data Folder:** `data/.htaccess` blocks direct public HTTP access to raw JSON files.
- **Session-Protected Admin & APIs:** `admin/index.php`, `admin/builder.php`, `save-page.php`, and `upload-image.php` all enforce `require_admin_login()`.

> [!WARNING]
> **Current Demo Status:** The project is currently configured for **local XAMPP development**. Before deploying to a live public server (especially under `iitm.ac.in`), the hardening checklist below **must** be implemented.

---

### How Attackers Try to Hack a Site Like This — And How We Block Every Vector

| # | Attack Vector (How Hackers Try) | Current Risk | Mandatory Hardening Measure Before Launch |
| :--- | :--- | :--- | :--- |
| **1** | **Brute-Force / Credential Guessing** on `admin/login.php` | **High** (plain-text `admin / admin123`, no rate limit) | Replace plain-text credentials with `password_hash()` (Argon2id/Bcrypt) + `password_verify()`, enforce strong passwords, add **IP rate-limiting / 15-min lockout after 5 failed attempts**, and enable **HTTPS-only** cookies (`HttpOnly`, `Secure`, `SameSite=Strict`). |
| **2** | **Malicious File Upload / Web Shell** via `upload-image.php` (e.g., uploading `shell.php` or `<script>` inside an `.svg`) | **High** (SVG allowed without sanitization; `/uploads` lacks `.htaccess`) | 1) Add `uploads/.htaccess` with `php_flag engine off` & `Options -ExecCGI` so no script can ever execute in `/uploads/`.<br>2) Validate real file MIME type with `finfo_file()` + `getimagesize()`, enforce max file size (e.g., 5 MB).<br>3) **Sanitize `.svg` uploads** (strip `<script>`, `onload=`, `onerror=`, `<foreignObject>`) before saving. |
| **3** | **Cross-Site Request Forgery (CSRF)** (tricking a logged-in admin into clicking a malicious link that deletes/overwrites a page or sends a newsletter) | **Medium** (no CSRF token yet) | Generate a cryptographically random `$_SESSION['csrf_token']` (`random_bytes(32)`) and require `hash_equals()` verification on **every** POST form and JSON API call (`save-page.php`, `upload-image.php`, delete page, send newsletter). |
| **4** | **Stored XSS / Account Takeover** (injecting malicious JS into page HTML or newsletter inputs) | **Medium** (admin can save raw HTML; public forms need strict validation) | Strictly protect admin login (2FA or IITM VPN/IP allowlist for `/admin/`), validate & escape all public inputs (`filter_var($email, FILTER_VALIDATE_EMAIL)`, `htmlspecialchars()`), and add HTTP security headers (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Content-Security-Policy`). |
| **5** | **Direct Access to Subscriber Emails or Backups** (`data/subscribers.json`, `data/revisions/`) | **Low–Medium** (relies on Apache `.htaccess` AllowOverride) | Verify Apache has `AllowOverride All` enabled (test that `/data/pages/home.json` returns **403 Forbidden**), or move `/data/` **one directory above `public_html`** so it is physically unreachable from the web. |
| **6** | **Newsletter Bot Flooding & Email Spoofing** (bots submitting 10,000 fake emails or spammers spoofing `cystar.iitm.ac.in`) | **High** (once Subscribe is live) | Add hidden honeypot field + IP rate limit (max 5 subscribes/hour/IP) + **Double Opt-In** email confirmation. Configure **SPF, DKIM, and DMARC** DNS records on `cystar.iitm.ac.in` so newsletters pass Gmail/Outlook authentication. |
| **7** | **Accidental Data Loss / Ransomware / Server Crash** | **Medium** | Set up an automated daily cron backup of `/data/` and `/uploads/` to off-server storage (e.g., encrypted archive or IITM backup server), plus keep the built-in 5-version revision history per page. |

---

## 5. Recommended Next Implementation Steps

1. **Harden Security First:** Upgrade `admin/auth.php` (`password_hash` + login lockout + secure cookies), add CSRF tokens to all admin forms/APIs, add `uploads/.htaccess` + SVG/MIME validation, and add HTTP security headers.
2. **Extract Shared Header & Footer:** Move the CyStar navbar, Light Bento Menu, and footer into a shared partial so every new page inherits them automatically.
3. **Build Newsletter Module:** Add the public **Subscribe** modal + `api/subscribe.php` (double opt-in) + Admin Dashboard **Newsletter** tab (subscriber list, bulk campaign sender via PHPMailer/SMTP, and 1-to-1 individual email sender).
4. **Build Remaining CyStar Pages:** Create `research`, `education`, `partnerships`, `news`, `events`, `about`, and `people` using the Visual Builder.
