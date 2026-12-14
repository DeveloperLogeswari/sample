# TECHNICAL AND COMMERCIAL PROPOSAL
## The CyStar Website
### A hardened PHP flat-file platform with an AI-enabled admin panel
*Prepared for CyStar, Centre for Cybersecurity, Trust and Reliability, IIT Madras*

| Field | Details |
| :--- | :--- |
| **Submitted by** | SkillSkapes Private Limited |
| **Submitted to** | CyStar, Centre for Cybersecurity, Trust and Reliability, IIT Madras, Chennai 600036 |
| **Reference** | [Proposal reference] |
| **Date** | 11 December 2026 |
| **Validity** | 30 days from the date of submission |
| **Response to** | CyStar Centre of Excellence website build brief, November 2026 |
| **Proposed option** | Option D, a hardened PHP flat-file platform with an internal-only, AI-enabled admin panel |

> *Confidential. This proposal is submitted to CyStar, IIT Madras, for evaluation only and may not be shared with other vendors.*

---

## Proposal at a glance

| Element | Our proposal |
| :--- | :--- |
| **Maintenance option** | Option D. The finished design and content model carried onto a hardened PHP platform with a content admin panel, in place of a static build generator |
| **Platform** | PHP 8.4 or later, flat-file JSON storage, no database, Apache or Nginx on IIT Madras servers |
| **Editing** | Structured record forms and a design-locked visual page builder, live on save, with one-click undo |
| **AI assistance** | Drafting, accessibility, search text and pre-publication checks inside the admin panel. Suggestions only, never automatic publishing |
| **Security** | No database, internal-only admin panel, no third-party scripts for visitors, institutional WAF compliance and an independent penetration test before launch |
| **Fallback** | A static publishing mode that keeps the public site free of server-side code, if the faculty prefers |
| **Timeline** | Twelve weeks to launch, with launch planned for Tuesday 23 March 2027 |
| **Support** | 30 days of post-launch support included, with optional annual support thereafter |

---

## Contents
1. Summary
2. Our recommendation
3. Why this stack rather than a static build generator
4. Architecture
5. Security by design
6. The AI-enabled admin panel
7. How the team keeps the site up to date
8. Scope of work
9. Timeline
10. How the work will be accepted
11. Assumptions and risks
12. Comparable work

---

## 1. Summary

CyStar has a finished design, a finished information architecture of about 96 pages, and a content model in which every fact is held as structured data. The brief asks a vendor to take this into production on IIT Madras infrastructure and to give the team a way to keep it current that will still be in use years from now.

SkillSkapes proposes Option D from the brief. We will carry the finished design, components and content model unchanged onto a hardened platform built on PHP 8.4 or later, flat-file JSON storage with no database, and a custom admin panel that is reachable only from the IIT Madras internal network. Public pages are rendered on the server from the structured content. The CyStar team updates the site through forms in the admin panel, assisted by AI features that draft, check and improve content but never publish on their own. Changes are live as soon as an editor saves them, with every earlier version kept for instant undo.

> **Addressing the brief's position on a CMS**  
> We recognise that the brief records a settled preference for no content management system, on security grounds. This proposal addresses that concern directly rather than setting it aside. Section 5 sets out the security design in detail, and section 2.3 describes a static publishing mode that keeps the public site free of server-side code if the faculty prefers.

The work takes twelve weeks from kick-off to launch, including an independent security assessment, followed by 30 days of post-launch support. The price is quoted separately.

---

## 2. Our recommendation

### 2.1 Why Option D
The brief identifies the real risk precisely. If updating the site is hard, it stops being updated, as happened to the current site. A static build generator (Options A and B) solves the consistency problem, but it leaves the team dependent on data files, a version-control system, a command-line build and a deployment step. Each of these is a point at which a non-technical editor can become stuck, and each needs someone with technical skills when it fails. In practice, that person becomes a bottleneck, and updates slow down again.

Our approach keeps everything that makes the existing build sound, namely the structured content model, the finished design and the absence of a database and third-party scripts. It removes the toolchain between the editor and the published page. An editor signs in on the campus network, fills in a form, previews the change, and saves it. There is no build to run and no build to fail.

### 2.2 How it respects the brief's security position
The faculty's concern about a CMS is well founded. Conventional CMS platforms are attacked through public login pages, databases open to SQL injection, large plugin ecosystems and unpatched third-party code. Our design removes each of these exposures.

| Typical CMS exposure | Position in this proposal |
| :--- | :--- |
| **Login page reachable from the internet** | The admin panel is reachable only from the IIT Madras internal network and is blocked at the server and the institutional WAF for all other addresses |
| **Database open to SQL injection** | No database of any kind. Content is held in JSON files, so SQL injection is impossible by construction |
| **Plugins and themes from many authors** | No plugin ecosystem. Every line of server code is written for CyStar, reviewed, and small enough for the IIT Madras IT team to audit |
| **Third-party scripts in the visitor's browser** | None. The visual builder and all admin code load only for signed-in administrators. Visitors receive the same self-hosted HTML, CSS and JavaScript as the existing build |
| **Large dependency tree** | No package manager on the server. The only external library in the admin panel, GrapesJS, is pinned to a reviewed version and self-hosted |

### 2.3 Static publishing mode, if preferred
> **Static publishing mode**  
> If the faculty wishes the public website itself to contain no server-side code at all, the same platform can run in a static publishing mode. The admin panel and PHP renderer then run only on an internal server. Each save regenerates the affected pages as static HTML and copies them to the public static host. Editors work in exactly the same way, and the public site meets the brief's original posture. We recommend server rendering for its simplicity, but either mode can be confirmed in week one at no change to the timeline.

---

## 3. Why this stack rather than a static build generator

| Consideration | Static build generator | Proposed PHP flat-file platform |
| :--- | :--- | :--- |
| **How an editor updates the site** | Edits a data file or template, then a build must run and the output must be deployed | Fills in a form in the admin panel and saves. The change is live immediately |
| **Skills needed by the team** | Familiarity with data file formats and a version-control workflow, plus someone able to run and repair the build | A web browser on the campus network |
| **What happens when something fails** | A failed build blocks every update until someone diagnoses it | Each save is validated before it is written. A rejected save explains the problem in plain language, and nothing else is affected |
| **Undo** | Requires reverting a commit and rebuilding | One click restores any of the previous saved versions of a page or record |
| **Preview** | Requires a separate preview build | Editors see the real page in the live design before and after saving, through a floating edit bar shown only to signed-in admins |
| **Forms and analytics** | Need a separate server-side handler added beside the static site, since a static host cannot process a form | Handled by the same small, audited PHP application, under one security configuration |
| **Sitemap, robots.txt and llms.txt** | Generated at build time | Generated from the live content on every request, so they are never out of date |
| **Hosting on IIT Madras servers** | Static host plus a separate build environment and pipeline runner | Standard Apache or Nginx with PHP, which IIT Madras servers already run. No Node.js, containers or build pipeline |
| **Long-term maintenance** | Depends on staff who understand the generator scripts | PHP is the most widely known server language in institutional IT teams, and the codebase is deliberately small |
| **AI assistance for editors** | Not practical within a file-and-build workflow | Built into the admin panel, as described in section 6 |

A static site has a smaller public attack surface, and we do not dispute that. Our judgement is that a hardened, database-free PHP application with an internal-only admin panel brings that risk down to a level the institutional WAF and our controls can manage. It also removes the far more likely failure, that the site stops being updated.

---

## 4. Architecture

### 4.1 How the platform is built

| Layer | Technology | Role |
| :--- | :--- | :--- |
| **Server engine** | PHP 8.4 or later, on a release within its official security support | A single front controller receives every public request, validates the page address against a strict pattern, reads the content, and renders the page |
| **Public interface** | HTML5, CSS3, vanilla JavaScript and a self-hosted animation library | The finished CyStar design and component library, carried over unchanged. Fonts self-hosted, so pages make no external requests |
| **Structured content** | JSON collections | People, papers, projects, partners, programmes, events and research areas held as records, exactly as in the existing content model |
| **Free-form pages** | JSON page files edited in GrapesJS | Pages such as About and Giving, edited visually using blocks locked to the CyStar design system |
| **Admin panel** | PHP with session authentication and the browser Fetch API | Record forms, page builder, media library, revision history, audit log and AI assistant, all on the internal network only |
| **Routing and protection** | Apache or Nginx rules | Clean addresses routed to the front controller, permanent redirects for old addresses, and direct access to the data and code folders denied |

### 4.2 One fact, many pages
The brief's acceptance test turns on a simple case. Adding a person must update the person's page, three index pages and a research area page at once. We will keep the existing content model as structured collections, and the page templates will draw on them. When an editor adds a person, the profile page, the people index, the relevant group and coordinator listings, and every research area page that names that person all update together. The visual builder is used only for free-form pages, so structured facts cannot drift out of step.

### 4.3 A visitor's request and an editor's save
When a visitor opens a page such as the Research page, the web server passes the request to the front controller. The controller accepts only addresses made of lower-case letters, digits and hyphens, reads the matching content, renders the HTML in a few milliseconds with no database query, and returns it with strict security headers. The visual builder and admin code never load for visitors.

When an editor saves a change, the admin panel checks the session, the anti-forgery token and the content against the content model. It then copies the current version to the revision store, writes the new version in a single atomic operation with an exclusive file lock, records the action in the audit log, and clears the cache of every affected page.

---

## 5. Security by design

> **Defence in depth**  
> Security is the centre of this proposal, not an addition to it. The measures below are built into the platform and verified before launch. They are grouped by layer, so that a failure in one layer is contained by the next.

### 5.1 The public website

| Measure | What it prevents |
| :--- | :--- |
| No database, content held in JSON files | SQL injection, and database credential theft |
| Strict whitelist validation of every page address | Path traversal and requests for files outside the content store |
| All output escaped in templates, and HTML from the visual builder sanitised on save, removing scripts, event handlers and unsafe attributes | Stored and reflected cross-site scripting |
| Content security policy that permits scripts only from the site itself, with no inline scripts | Script injection, and any third-party JavaScript running in a visitor's browser |
| HTTPS only, with HSTS and automatic redirection from HTTP | Interception, downgrade attacks and mixed content |
| Security headers covering content-type sniffing, framing, referrer and browser permissions | Clickjacking, MIME confusion and information leakage |
| No cookies set for visitors | Tracking, and session attacks against the public site |
| Data, revision and code folders denied to direct web access | Exposure of raw JSON, backups or source code |
| A build-time and save-time check for internal addresses in published content | Repetition of the current defect in which internal IP addresses appear in the Research page footer |

### 5.2 The admin panel

| Measure | What it prevents |
| :--- | :--- |
| Reachable only from the IIT Madras internal network, enforced by the server and the institutional WAF | Any attack on the admin panel from the internet |
| Individual accounts for each editor, with strong passwords, a second factor by authenticator app, and IIT Madras single sign-on if the Computer Centre permits | Shared credentials and password-only compromise |
| Session cookies marked secure, HTTP-only and same-site strict, with the session identifier renewed at sign-in and an idle timeout | Session hijacking and fixation |
| Anti-forgery tokens on every action that changes content | Cross-site request forgery |
| Sign-in rate limits and temporary lockout after repeated failures | Password guessing |
| Roles that separate editors who draft from administrators who manage accounts | Excessive privilege |
| An audit log of every sign-in, save, upload, restore and account change, kept outside the web root | Unattributable changes, and gaps in incident investigation |

### 5.3 Content and uploads

| Measure | What it prevents |
| :--- | :--- |
| File type checked from the file's actual content, not its name, against the institutional list of permitted types | Disguised executable or script uploads |
| Images re-encoded on upload, which strips embedded metadata and hidden payloads | Malicious content hidden inside image files |
| Uploaded files stored under random names in a folder where script execution is disabled | Execution of an uploaded file as code |
| Atomic writes with exclusive file locks | Corrupted or half-written content when two editors save together |
| Automatic revision history for every page and record, plus nightly off-server backups | Loss of content through error or attack |

### 5.4 Server and institutional policy
The production configuration will comply with the IIT Madras WAF policy, including the limits on request size, URL length, headers, cookies and parameters, the upload limit of five files of up to 1 MB each, and the permitted file types. The admin panel's save and upload interfaces will be engineered within these limits. Where a large page exceeds the 32 KB request limit, its save will be split into smaller requests, unless the Computer Centre prefers a documented exception for the internal admin address. PHP will run with error display off, version disclosure off, dangerous functions disabled and file access restricted to the application folder. The web server account will be able to write only to the content and upload folders, never to code.

| WAF control | Limit enforced in production |
| :--- | :--- |
| Request or content length | 32,768 bytes (32 KB) |
| Request line, URL or query length | 4,096 bytes |
| Headers | 50 at most, name up to 80 and value up to 3,059 characters |
| Cookies | 100 at most, name up to 64 and value up to 4,096 characters |
| Parameters | 100 at most, name up to 64 and value up to 1,000 characters |
| File uploads | 5 files at most, 1 MB each, PDF, GIF and JPEG only |
| Admin access | Internal IP addresses only. No database administration tool in use |

### 5.5 Assurance
Before launch, the platform will undergo a code review against the OWASP Top 10, automated scanning, and an independent vulnerability assessment and penetration test, by the IIT Madras security team or a CERT-In empanelled auditor as CyStar prefers. All high and medium findings will be fixed and retested before launch. After launch, PHP and the server will be kept on supported, patched releases, and we will publish a `security.txt` file so that researchers know how to report a vulnerability.

---

## 6. The AI-enabled admin panel

The admin panel includes an AI assistant that helps editors produce accurate, consistent and accessible content with less effort. It works only inside the admin panel, only for signed-in editors, and only on content that is intended for publication. It never publishes anything. Every suggestion is shown to the editor, who accepts, edits or rejects it.

| Feature | What it does for the editor |
| :--- | :--- |
| **Record drafting** | Turns a pasted abstract, citation or set of notes into a draft paper, event or news record in the content model's fields |
| **House-style writing** | Drafts or tightens news items, event descriptions and summaries in CyStar's agreed tone and length |
| **Accessibility support** | Suggests alternative text for images and flags headings or link text that would fail accessibility checks |
| **Search and discovery text** | Suggests page titles, meta descriptions and the structured descriptions used in `llms.txt` |
| **Pre-publication checks** | Flags placeholder text, broken links, internal addresses, missing fields, and people whose recorded role or end date suggests they are listed incorrectly, which would have caught three of the five defects in the brief |
| **Content search** | Lets editors find content across the site by asking in plain language, for example which pages mention a given project |

> **Safeguards on the AI assistant**  
> The assistant is governed by the following safeguards. AI output is treated as untrusted input and passes through the same validation and sanitisation as anything an editor types. No visitor data and no form submissions are ever sent to the AI service. The service will be either an open-weights model hosted on IIT Madras infrastructure, so that no content leaves the campus, or an approved commercial service reached through a single allow-listed outbound connection, with its key held only on the server. Every AI request is logged, and the whole feature can be switched off by an administrator without affecting the rest of the panel.

---

## 7. How the team keeps the site up to date

### 7.1 Adding a person and publishing
The acceptance test in the brief will be performed as follows, with no involvement from SkillSkapes. A CyStar team member opens the admin panel on the campus network and signs in. They choose People, then Add, and complete the form with name, role, group, research areas, biography and photograph. The assistant may suggest alternative text for the photograph and tighten the biography. The editor previews the profile in the live design and saves. The profile page, the people index, the relevant listings and the research area pages are updated at once, and the change is recorded in the audit log. The whole task takes a few minutes.

### 7.2 When something goes wrong
A save that does not meet the content model is rejected before anything is written, with a message that names the field and the problem, for example that a research area does not exist. Any saved change can be undone by restoring an earlier version from the revision history. Problems the team cannot resolve fall under the post-launch support in section 11.

### 7.3 The written procedure
We will deliver a maintenance handbook for the CyStar team covering each content type, the visual page builder, media, the AI assistant, revisions, accounts and roles, and what to do if the site misbehaves. A separate technical guide for the IIT Madras IT team will cover the server configuration, backups, patching and recovery. A CyStar team member will test the handbook before launch.

---

## 8. Scope of work

| No. | Scope item from the brief | How it is delivered |
| :--- | :--- | :--- |
| 1 | Take the build into production | Existing design and components carried into PHP templates, deployed on IIT Madras servers with TLS, caching of static assets, Brotli or gzip compression and security headers |
| 2 | Answer the maintenance question | Option D, the internal-only admin panel with structured record forms, design-locked page builder, revisions, audit log and AI assistant, plus the handbook and training |
| 3 | Redirect every existing URL | Full inventory of current addresses from a crawl, server logs and search console data, a mapping approved by CyStar, and permanent redirects tested before and after launch |
| 4 | `robots.txt`, `sitemap.xml` and `llms.txt` | All three generated from the live content, using the crawler preferences and descriptions CyStar supplies |
| 5 | Working Subscribe and Book a lab visit forms | Server-side handlers in the same application, with validation, spam protection without third-party challenges, delivery to CyStar's chosen destination, a confirmation page and an acknowledgement email |
| 6 | Analytics | Self-hosted, cookie-free analytics served from CyStar's own address, with three tracked events, namely subscribe completed, partner enquiry and visit requested |
| 7 | Fix the current site's defects | The five defects corrected and verified on staging, with automatic checks that prevent placeholder text and internal addresses from reappearing |

The homepage film, photography, copywriting and design remain out of scope, as the brief states. The film will be placed on the server directly rather than through the admin upload, because it exceeds the institutional upload limit.

---

## 9. Timeline

The plan runs twelve weeks from kick-off to launch, followed by 30 days of post-launch support. The indicative dates assume an award by 24 December 2026 and a kick-off on Monday 4 January 2027. They will move with the actual award date.

| Week | Dates (indicative) | Work | Milestone |
| :--- | :--- | :--- | :--- |
| 1 | 4 to 8 January | Kick-off. Review of the existing build. Confirmation of hosting, WAF policy, internal network access and the choice of publishing mode with the IIT Madras Computer Centre. Current site crawled | Assumptions confirmed |
| 2 | 11 to 15 January | Architecture and security design document, including a threat model. Staging server prepared | Security design approved by CyStar |
| 3 to 4 | 18 to 29 January | Existing design and components carried into PHP templates. Content model migrated into JSON collections. Defect fixes. Draft redirect map | Public site running on staging |
| 5 to 6 | 1 to 12 February | Admin panel with authentication, second factor, roles, record forms, design-locked page builder, media library, revisions and audit log | Admin panel working on staging |
| 7 | 15 to 19 February | AI assistant integrated with its safeguards. Forms handlers. Analytics. `robots.txt`, `sitemap.xml` and `llms.txt` | Redirect map approved by CyStar |
| 8 | 22 to 26 February | Security hardening, code review against the OWASP Top 10, automated scanning and WAF compliance testing | Internal security report |
| 9 | 1 to 5 March | Independent vulnerability assessment and penetration test | Assessment report received |
| 10 | 8 to 12 March | Fixes and retesting of assessment findings. Full acceptance testing against the brief's nine checks | Test report issued |
| 11 | 15 to 19 March | Training for editors and the IT team. Handbook tested by a CyStar team member. Rehearsal of the add-a-person demonstration. Final copy and images loaded | CyStar sign-off for launch |
| 12 | 22 to 26 March | Launch on Tuesday 23 March. Redirects live. Checks repeated on the live site. Live maintenance demonstration | Site live. Acceptance |
| 13 to 16 | to 23 April | Post-launch support, weekly checks of redirects, links, analytics and security logs | Close-out report |

---

## 10. How the work will be accepted

| Check from the brief | How it will be demonstrated |
| :--- | :--- |
| **Pages** | Automated list of every page, each returning a successful response |
| **Links** | Full crawl showing zero broken internal links |
| **Images** | Full crawl showing zero missing images |
| **Redirects** | Every address in the approved map returning a permanent redirect to a live page |
| **Responsive** | Automated check of every page at 390, 768, 1024 and 1440 pixels for horizontal scrolling |
| **Accessibility** | Automated WCAG 2.2 AA checks on every page, with manual checks of the skip link, the pause control and contrast at reading size |
| **Performance** | Lighthouse tests of the homepage under a mid-range mobile and 4G profile, showing interactivity in under three seconds |
| **Security** | Content security policy and header scan, mixed content scan, search for internal addresses, confirmation that no third-party script runs, and the independent assessment report |
| **Maintenance** | The handbook, and a live session in which a CyStar team member adds a person and publishes through the admin panel with no help from us |

---

## 11. Assumptions and risks

> **Principal risk and how we manage it**  
> The principal risk is that the faculty may wish to keep the settled requirement for no CMS and no server-side code. We ask CyStar to consider the security design in section 5 on its merits, and we offer the static publishing mode in section 2.3 as a fallback that keeps the public site entirely static. The proposal also assumes that IIT Madras servers can run a supported PHP release, that the admin panel can be restricted to the internal network, and that an AI service, either hosted on campus or approved for outbound use, can be agreed. The WAF's list of permitted upload types currently covers PDF, GIF and JPEG only. If PNG, WebP or SVG images are needed, the Computer Centre will need to extend the list, or the admin panel will convert them to JPEG on upload. Each of these points will be confirmed in week one.

---

## 12. Comparable work

- [Project 1. Name, client, a two-line description, and who maintains it now.]
- [Project 2. Name, client, a two-line description, and who maintains it now.]

---

**For SkillSkapes Private Limited**

- [Signature]
- [Name and designation]
- [Email and phone]
