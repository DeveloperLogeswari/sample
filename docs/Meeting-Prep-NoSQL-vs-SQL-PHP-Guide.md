# CyStar Website — Complete Meeting Preparation Guide
## PHP Without SQL (Flat-File JSON) vs. PHP With SQL (MySQL)

> **Purpose:** A complete, layman-friendly guide to read before your meeting. It explains why **PHP without SQL (Flat-File JSON)** is the best choice for CyStar, every technical language we use, how PHP powers the frontend, how JSON works, what happens after 300+ pages, advantages & disadvantages of both approaches, all ways to create pages & templates, and the complete timeline for both approaches.

---

## 1. Your 30-Second Opening Pitch (What to Say First)

> *"For an institutional website like CyStar—which is primarily informational pages, research highlights, people profiles, news, and events—building with **PHP without SQL (Flat-File JSON)** is **faster, safer, simpler, and quicker to deliver** than a traditional PHP + MySQL setup. Because there is no SQL database, **SQL Injection attacks are 100% impossible**—a huge advantage for a cybersecurity centre. Paired with our **GrapesJS Visual Builder** and reusable page templates, the CyStar team can create and update pages visually with zero coding."*

---

## 2. Everyday Analogy: Without SQL vs. With SQL

- **PHP Without SQL (Flat-File JSON) — *Our Approach*:**  
  Like a **neat, labeled filing cabinet right next to your desk**. Every page is one clean file (`home.json`, `about.json`, `events.json`). When someone visits a page, PHP grabs that single file and hands it to them instantly.
- **PHP With SQL (MySQL) — *Traditional Approach*:**  
  Like a **giant warehouse across the street with a warehouse manager**. Every page visit requires calling the warehouse, logging in, searching multiple shelves (tables) for text, layout, and metadata, assembling them, and sending them back. Great for Amazon (1 million products), but overkill for a 20–100 page institutional website.

---

## 3. Technical Languages & Tools We Are Using (In Layman Terms)

| Technology / Language | Layman Role | What It Does on the CyStar Website |
| :--- | :--- | :--- |
| **HTML5** | The Skeleton | Creates headings, paragraphs, images, buttons, links, and sections. |
| **CSS3** | The Interior Design | Controls colors, fonts, spacing, mobile responsiveness, hover effects, and layout grids. |
| **JavaScript (Vanilla JS)** | Motion & Interactivity | Powers the slide-over navigation menu, News & Events category filter pills, keyboard shortcuts, and smooth 3D scroll parallax. |
| **PHP (7.4 / 8.x)** | Behind-the-Scenes Server Engine | Runs on the server to render live pages (`index.php`), handle admin login (`auth.php`), save edits, create automatic backups, and upload images. |
| **JSON (Flat Files)** | Lightweight Page Storage | Saves each webpage in its own structured text file (`data/pages/home.json`) instead of a heavy SQL database. |
| **GrapesJS** | Visual Drag-and-Drop Builder | Powers the no-code editor in `/admin/` so staff can edit pages like Canva or PowerPoint. |
| **AOS (Animate On Scroll)** | Scroll Animation Library | Smoothly fades, slides, and reveals sections as visitors scroll down. |
| **Google Fonts** | Typography | Loads crisp modern fonts (`Inter`, `Space Grotesk`, `JetBrains Mono`). |
| **Apache `.htaccess`** | Clean URLs & Security Lock | Converts ugly URLs (`index.php?page=about`) into clean URLs (`/about`) and blocks direct web access to `data/`. |

---

## 4. What Is GrapesJS? (Explained Simply)

> **In one sentence:** **GrapesJS** is a free, open-source **drag-and-drop visual website editor**—think of it like **Canva or PowerPoint built directly inside our Admin Dashboard** so anyone on the CyStar team can design and edit webpages without writing code.

### What Staff Can Do With GrapesJS
- **Double-click any text** on the page to edit headings or paragraphs immediately.
- **Drag & drop blocks** (banners, research cards, images, columns) to rearrange layouts.
- **Swap photos & backgrounds** using the built-in image uploader.
- **Preview Desktop, Tablet & Mobile** views with one click before publishing.
- **Undo / Redo** mistakes live while editing.

### How GrapesJS Works Behind the Scenes
- As you drag and edit visually, GrapesJS automatically writes clean **HTML + CSS** for you in the background.
- When you click **Save & Publish**, GrapesJS sends that clean HTML, CSS, and its block layout to our PHP backend to save into the page's `.json` file.
- **Speed Bonus:** GrapesJS loads **only for Admins** inside `/admin/builder.php`. Public website visitors never download GrapesJS, keeping the live site ultra-fast.

---

## 5. Clear Picture: PHP as Frontend vs. PHP as Backend

**First, one golden rule to remember:** PHP *always* runs silently on the web server—visitors never see raw PHP code in their browser. We divide our PHP files into **Frontend PHP** (what serves pages to public visitors) and **Backend PHP** (what powers the private Admin Dashboard and saves data).

### Simple Restaurant Analogy
- **Frontend PHP (`index.php`) = The Waiter Serving the Dish:**  
  When a guest (visitor) walks in and asks for `/about`, the waiter (`index.php`) grabs the already-prepared page from `data/pages/about.json`, places it on a clean plate (adds Google Fonts, scroll animations, and menu scripts), and serves a finished webpage to the browser.
- **Backend PHP (`admin/` & `admin/api/`) = The Kitchen & Manager's Office:**  
  Only authorized staff with a key (`admin/login.php`) can enter the back kitchen (`admin/`). Inside, Backend PHP checks who is logged in, lets staff edit pages with GrapesJS, saves updated JSON files safely, keeps 5 backup copies, and stores uploaded photos.

### Side-by-Side Breakdown of Every PHP File

| Side | Exact PHP Files | Who Uses It? | What It Actually Does |
| :--- | :--- | :--- | :--- |
| **Frontend PHP** *(Public Delivery)* | `index.php` | Everyone (Public Visitors + Admins) | Reads `data/pages/<slug>.json`, combines it with fonts, AOS scroll animations & parallax JS, and outputs the live HTML webpage to the browser. If an Admin is logged in, also shows the floating **Edit Page** button. |
| **Backend PHP** *(Login & Security)* | `admin/login.php`, `admin/auth.php`, `admin/logout.php` | CyStar Admins Only | Verifies username & password, creates a secure PHP login session, and blocks unauthorized users from accessing admin pages or APIs. |
| **Backend PHP** *(Dashboard)* | `admin/index.php` | CyStar Admins Only | Displays the Admin Dashboard: lists all pages, revision counts, uploaded media files, and handles creating or deleting pages. |
| **Backend PHP** *(Visual Editor)* | `admin/builder.php` | CyStar Admins Only | Loads the **GrapesJS** visual editor workspace for the selected page so staff can edit visually. |
| **Backend PHP** *(Save & Upload APIs)* | `admin/api/save-page.php`, `admin/api/upload-image.php` | Called automatically by GrapesJS | **Save API:** Backs up the old page (keeps latest 5 revisions) and writes the new `.json` safely with file locking (`LOCK_EX`). **Upload API:** Validates file extensions and saves images to `uploads/`. |

---

## 6. How the JSON Format Works (Explained Simply)

Every page is saved as a single `.json` file inside `data/pages/` (for example, `data/pages/home.json`). Think of it like a neat label card with 6 boxes:

```json
{
  "slug": "about",
  "title": "About CyStar — IIT Madras",
  "updated_at": "2026-12-11 10:00:00",
  "html": "<section class='hero'><h1>About CyStar</h1>...</section>",
  "css": ".hero { background: #1e3a8a; color: #ffffff; }",
  "gjs_data": { "...visual editor drag-and-drop state..." }
}
```

- **`slug`**: The web address name (`about` → `/about`).
- **`title`**: The browser tab title and SEO page title.
- **`updated_at`**: Date and time of the last publish.
- **`html`**: The actual visible webpage content rendered to visitors.
- **`css`**: The exact styling for that page.
- **`gjs_data`**: The editable building-block structure so GrapesJS can reopen the page smoothly next time you edit it.

> **Security Note:** The `data/` folder is protected by `data/.htaccess`, which returns **403 Forbidden** if anyone tries to open `/data/pages/home.json` directly in a browser.

---

## 7. How Many Pages Can We Store? What Happens After 300 Pages?

### Storage Capacity
- A typical webpage `.json` file is tiny: **20 KB to 150 KB** (images live separately in `uploads/`).
- **100 pages** ≈ 5–15 MB of disk space.
- **1,000 pages** ≈ 50–150 MB of disk space (smaller than a single short video).
- From a pure storage point of view, a standard server can easily store **thousands of pages**.

### What Happens After 300+ Pages? (Honest Performance Breakdown)

| Area | 1 – 300 Pages | 300 – 1,000+ Pages |
| :--- | :--- | :--- |
| **Live Public Website (`index.php`)** | **Instant (< 50 ms)** — opens 1 exact file directly. | **Still Instant (< 50 ms)** — visitors still open only 1 file (`data/pages/<slug>.json`), so public speed does **not** slow down! |
| **Admin Dashboard Page List (`admin/index.php`)** | **Very Fast (< 100 ms)** — scans and reads all `.json` files quickly. | **Gradually Slower (0.3s – 1.5s+)** — because the dashboard currently opens every `.json` file one by one to read titles and sizes. |
| **Searching Across All Pages** | Easy to filter in the dashboard. | Full-text search across 300+ separate files becomes slower without an index. |
| **Folder Organization** | Clean and easy to browse. | Managing 500+ individual files in one flat folder gets harder without categories/pagination. |

### How We Easily Solve the 300+ Page Limit (If CyStar Ever Reaches It)
1. **Quick Upgrade (Stays Flat-File, handles 5,000+ pages):** Maintain one lightweight `data/pages-index.json` summary file storing just `slug`, `title`, and `updated_at` so the Admin Dashboard reads **1 file instead of 500**, plus add pagination.
2. **Database Upgrade (SQLite or MySQL):** Because every page is already structured JSON, a simple 20-line migration script can import all pages into SQLite or MySQL anytime—zero lock-in.

---

## 8. Advantages & Disadvantages of Both Approaches

### Approach A: PHP Without SQL (Flat-File JSON)
**Advantages:**
- **Zero SQL Injection risk** — impossible to hack a database that does not exist.
- **Blazing fast public page loads** — direct file read with zero database queries.
- **Fewer failure points** — no MySQL server to crash, lock up, or run out of connections.
- **1-folder backup & migration** — copy the folder and you have a complete backup.
- **Built-in 5-version undo history** per page with one-click restore.
- **Faster & cheaper to develop and host** — works on any basic PHP server.

**Disadvantages:**
- Not designed for **complex relational queries** (e.g., filtering 50,000 records by multiple tags/dates simultaneously).
- Not ideal if **dozens of editors edit the exact same page at the exact same second**.
- Admin dashboard listing needs a lightweight index file or pagination once the site passes **~300–500 pages**.
- Not meant for heavy transactional systems (e.g., e-commerce checkouts or 10,000+ student accounts).

---

### Approach B: PHP With SQL (MySQL)
**Advantages:**
- **Handles massive scale easily** (10,000+ pages, articles, or user accounts).
- **Powerful searching, sorting & filtering** (e.g., *"Show all 2026 Cryptography papers by Faculty X"*).
- **Built for multi-user concurrency** (hundreds of users writing data simultaneously).
- **Ideal for transactional features** (registrations, portals, payments, role-based workflows).

**Disadvantages:**
- **Higher cybersecurity surface** — vulnerable to SQL Injection if any query is poorly coded; requires strict prepared statements and ongoing security patching.
- **More complex setup & hosting** — requires provisioning, securing, and maintaining a MySQL server.
- **Slower page assembly** — requires DB connection + queries on every page load (unless extra caching is built).
- **Harder backups & migrations** — requires automated SQL dumps, DB credentials, and schema sync.
- **Longer development timeline & higher maintenance cost** for an institutional showcase site.

---

## 9. Templates & All Possible Ways to Create a Page

To keep CyStar's branding consistent while giving the team flexibility, we can support **5 ways to create pages**:

1. **Pre-Built Reusable Page Templates (Recommended Primary Way)**
   - We create a library of locked-brand CyStar templates (stored in `data/templates/`), such as:
     - *Home / Landing Page Template*
     - *Research Area / Lab Page Template*
     - *Events & Workshops Template*
     - *People / Faculty & Researchers Template*
     - *News / Announcement Article Template*
     - *Contact / Standard Information Page Template*
   - When an admin clicks **+ New Page**, they choose a template from a dropdown—Header, Footer, CyStar colors, and typography are automatically loaded, and they only replace text and photos.
2. **Drag-and-Drop Section Blocks (Inside GrapesJS)**
   - Inside the Visual Builder, admins drag pre-styled CyStar building blocks (*Hero Banner*, *3-Column Research Cards*, *Event Timeline*, *Faculty Grid*, *Stats Counter*, *CTA Strip*, *Image Gallery*, *Footer*) onto any page in any order.
3. **Clone / Duplicate an Existing Page**
   - Click **"Duplicate"** on any existing live page (e.g., a previous workshop page) to create a copy with a new slug, then swap only the date, speaker, and banner image.
4. **Blank Canvas (Freeform Visual Design)**
   - Start with an empty page in GrapesJS for special one-off campaigns or custom layouts.
5. **Developer Custom HTML / CSS / JSON Import**
   - For highly specialized interactive pages (e.g., custom charts or embedded widgets), a developer can write clean HTML/CSS/JS or drop a `.json` file directly into `data/pages/` and it goes live immediately.

---

## 10. Project Timeline Comparison (Both Approaches)

### Option 1: PHP Without SQL (Flat-File JSON + GrapesJS) — **~3 to 4 Weeks**
| Phase | Duration | Key Deliverables |
| :--- | :--- | :--- |
| **Phase 1: Core Architecture & Demo** | **Completed** | Flat-file PHP + JSON engine, Admin Dashboard, GrapesJS Visual Builder, Media Uploads, 5-version backups, Contemporary Home page demo. |
| **Phase 2: Brand Templates & Reusable Blocks** | **Week 1** | Build 5–6 CyStar page templates (Research, People, Events, News, About, Contact) + custom CyStar drag-and-drop blocks + global Header/Footer sync + Duplicate Page button. |
| **Phase 3: Content Population & Forms** | **Week 2** | Populate all CyStar pages, connect Contact / Newsletter SMTP forms, optimize images (WebP), mobile & cross-browser responsiveness check. |
| **Phase 4: Security Hardening, Training & Launch** | **Week 3** | Strong password hashing (`password_hash`), CSRF protection, HTTPS setup, `data/.htaccess` verification, team training walkthrough, and production deployment. |

---

### Option 2: PHP With SQL (MySQL + GrapesJS) — **~6 to 8 Weeks**
| Phase | Duration | Key Deliverables |
| :--- | :--- | :--- |
| **Phase 1: Database Design & Server Setup** | **Week 1–2** | Design MySQL schema (`pages`, `revisions`, `templates`, `media`, `users`, `roles`), configure MySQL server, credentials, and migration scripts. |
| **Phase 2: Backend CRUD APIs & Auth** | **Week 2–3** | Write PDO prepared-statement queries, role-based login, revision storage in SQL, media table syncing, and GrapesJS database save/load integration. |
| **Phase 3: Templates, Blocks & Admin UI** | **Week 4–5** | Build template system in SQL, GrapesJS custom blocks, page duplication, search/pagination, and global Header/Footer management. |
| **Phase 4: Content Population & Forms** | **Week 5–6** | Populate all CyStar pages, wire forms/subscribers to SQL tables, responsive & performance testing (plus caching layer so DB queries stay fast). |
| **Phase 5: Security Audit, Backups & Launch** | **Week 7–8** | SQL Injection & penetration testing, automated daily MySQL dump backups, staging-to-production DB deployment, team training, and launch. |

---

## 11. Quick Meeting Summary (4 Points to Remember)

1. **Best Fit Today:** CyStar is an institutional website (not an e-commerce store)—**PHP without SQL** delivers faster speed, **zero SQL Injection risk**, and **half the delivery time (3–4 weeks vs. 6–8 weeks)**.
2. **Easy for Non-Technical Staff:** Reusable **Templates + GrapesJS drag-and-drop blocks + 1-click 5-version undo** let the team manage the site effortlessly.
3. **Honest About Scale:** Public pages stay instant even past **1,000+ pages**; if the admin panel ever passes **300+ pages**, adding a 1-file index (or migrating our clean JSON to SQL) is quick and painless.
4. **Future-Proof:** Starting with Flat-File PHP + JSON gets CyStar live faster and safer today, while keeping the door 100% open to SQL if a large database-driven portal is ever needed later.
