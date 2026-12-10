# How the New CyStar Website Works (In Simple Language)

## 1. What Are We Building Exactly?
We are building a **modern, fast, and secure website with its own easy-to-use Admin Dashboard** for **CyStar (Centre for Cybersecurity, Trust and Reliability, IIT Madras)**.

- **For Visitors:** A contemporary, fast-loading website with clean links (`/research`, `/events`), modern scroll animations, and a Newsletter Subscribe option.
- **For the CyStar Team (Admin):** A password-protected **Admin Dashboard** where anyone — even without coding knowledge — can create new pages, edit text, swap photos/icons, resize columns, choose animations, and click **Save & Publish** (like Canva or PowerPoint).

> **Simple Everyday Analogy:**  
> A traditional **PHP + MySQL** website is like a *giant warehouse with a separate database manager* — every page visit requires calling the warehouse, searching multiple shelves, and assembling the page.  
> Our **Flat-File PHP + JSON** website is like a *neat, labeled filing cabinet right on the desk* — each page is saved in its own tiny, ready-to-read file, so the server opens it instantly.

---

## 2. Languages & Tools Used (Explained Simply)

| Language / Tool | Simple Role | What It Does on the CyStar Website |
| :--- | :--- | :--- |
| **HTML** | The Structure (Skeleton) | Creates headings, paragraphs, images, buttons, links, and sections. |
| **CSS** | The Interior Design (Look & Feel) | Controls colors, fonts, spacing, mobile responsiveness, hover effects, and 3D animations. |
| **JavaScript (JS)** | Motion & Interactivity | Opens the Light Menu, filters News & Events categories, and powers smooth 3D scroll parallax. |
| **PHP** | Behind-the-Scenes Server Engine | Checks Admin login, loads pages, saves edits, uploads images, creates backups, and sends newsletters. |
| **JSON (Flat Files)** | Lightweight Storage | Saves each page in its own clean text file (`home.json`, `about.json`) instead of a heavy database. |
| **GrapesJS** | Visual Drag-and-Drop Editor | Powers the no-code Visual Builder in the Admin Dashboard so staff never have to write code. |
| **AOS** | Scroll Reveal Library | Smoothly fades, slides, or zooms sections into view as visitors scroll. |
| **Apache `.htaccess`** | Clean URLs & Security Locks | Turns `index.php?page=about` into `/about` and blocks outsiders from opening private data files. |

---

## 3. How Is This Different From Traditional PHP + MySQL (or WordPress)?

| Feature | Our System (Flat-File PHP + JSON) | Traditional PHP + MySQL / WordPress |
| :--- | :--- | :--- |
| **Where Content Lives** | **1 clean file per page** (`home.json`, `events.json`) | Complex MySQL database tables requiring a separate database server |
| **Website Speed** | **Very Fast:** Opens 1 small file directly (zero DB queries) | Slower: Connects to MySQL & runs multiple queries on every visit |
| **Cybersecurity** | **Zero SQL Injection risk** & zero WordPress plugin hacks | SQL Injection & outdated plugins are the #1 & #2 causes of hacks |
| **Maintenance** | **Almost Zero:** No DB crashes or weekly plugin updates | Requires ongoing MySQL management & plugin updates |
| **Backups & Moving** | **Copy one folder** + automatic 5-version undo history | Requires SQL exports/imports and DB reconfiguration |

**When would you need MySQL?**  
MySQL is ideal for massive apps like e-commerce stores or banking portals with 50,000+ user accounts and complex transactions. For an institutional website like **CyStar**, Flat-File PHP + JSON is faster, safer, simpler, and far easier to maintain.

---

## 4. How the CyStar Team Uses It After Handover
1. **Log in** to `/admin/`.
2. **Create or Pick a Page** (`+ New Page` or `Edit Visually`).
3. **Edit Visually (Zero Code):** Edit text, drag to resize columns/rows, swap photos/SVGs, and pick scroll animations in the **Motion** tab.
4. **Publish Safely:** Click **Save & Publish** (automatic backup of the previous version is saved every time).
5. **Send Newsletters:** Send either a **bulk newsletter to all verified subscribers** or an **individual email to one subscriber** via authenticated SMTP.
