# Security Summary

This security audit covers the SIBACA web application prepared for deployment on Windows XAMPP (`C:\xampp\htdocs\SIBACA`, `http://localhost/SIBACA/`). The audit reviewed all PHP backend entry points, middleware, database queries, Apache configuration, and client-side HTML/JavaScript modules.

## Reviewed Files

- **Apache & Configuration**: `.htaccess`, `config/app.php`, `config/database.php`, `config/config.local.example.php`
- **PHP Core & Auth Middleware**: `includes/bootstrap.php`, `includes/helpers.php`, `includes/session.php`, `includes/auth.php`, `includes/csrf.php`, `includes/middleware.php`, `includes/student_dashboard_service.php`
- **PHP Pages, Actions & APIs**: `login.php`, `logout.php`, `dashboard.php`, `guru/index.php`, `guru/siswa_detail.php`, `admin/index.php`, `actions/auth_login.php`, `actions/auth_logout.php`, `api/auth_status.php`, `api/student_dashboard.php`
- **Database Schema & Seed**: `database/db_sibaca.sql`
- **Frontend Pages & Scripts**: `index.html`, `login.html`, `dashboard.html`, `materi.html`, `detail-materi.html`, `sq3r.html`, `aktivitas-sq3r.html`, `e-lkpd.html`, `detail-lkpd.html`, `latihan.html`, `evaluasi.html`, `hasil-evaluasi.html`, `refleksi.html`, `game.html`, `assets/js/main.js`, `assets/js/dashboard.js`, `assets/js/sq3r-activity.js`, `assets/js/quest-data.js`, `assets/js/game.js`

## Issues Resolved

| Severity | Area | Summary | Fix Applied |
| :--- | :--- | :--- | :--- |
| Medium | `hasil-evaluasi.html` | `data.score` and `data.predikat` read from `localStorage` (`sibaca_last_eval`) were interpolated directly into `innerHTML`. | Replaced raw `innerHTML` with `document.createTextNode` / `document.createElement` DOM construction and numeric score clamping (`0–100`). |
| Medium | `assets/js/game.js` | Quest badge colors (`level.badge.color`), Bootstrap icon class names (`level.badge.icon`), XP, and level IDs—modifiable via `localStorage` teacher overrides—were interpolated into `style="..."` and HTML templates without strict format allowlisting. | Added `safeHexColor` and `safeBiIcon` validators plus `parseInt` numeric clamping before rendering badge cards and reward banners. |
| Medium | `.htaccess` | Apache rules blocked `config/`, `includes/`, `database/`, and `.(sql\|log\|env\|ini\|md)`, leaving workspace development artifacts (`src/`, `package.json`, `bun.lock`, `vite.config.ts`, `tsconfig.json`, `metadata.json`, `.env.example`, hidden dotfiles) accessible over HTTP if copied directly into `htdocs\SIBACA`. | Extended `RewriteRule` to block `src/` and dot-prefixed paths, and updated `FilesMatch` to deny `.json`, `.lock`, `.ts`, `.tsx`, `.yml`, `.yaml`, `.sh`, `.example`, and dot-prefixed files. |

## Needs Follow-Up (Blocking Production Deployment)

| Severity | Area | Summary |
| :--- | :--- | :--- |
| Critical | Modules 2–10 Backend Integration | Only Student Dashboard Overview (Module 1) uses PHP + MySQL (`dashboard.php`, `api/student_dashboard.php`). Materi, SQ3R, E-LKPD, Latihan, Evaluasi, Hasil Evaluasi, Refleksi, Game (10 levels), Teacher CRUD, and Admin CRUD still operate in `.html` + `localStorage` without server-side persistence. |
| Critical | Unauthenticated Static Pages | Static `.html` pages (`evaluasi.html`, `game.html`, `latihan.html`, `dashboard.html`, etc.) do not enforce PHP `require_login()`, and navigation links across `.html` pages still point to `login.html` / `dashboard.html` instead of `login.php` / `dashboard.php`. |
| Critical | Client-Side Answer Keys & Timer | Correct answers (`quest-data.js` `correctOption`, `latihan.html` `data-correct`, `evaluasi.html` `q1`–`q4` checks, `detail-materi.html` mini-quiz check, `dashboard.js` initial practice items) and the evaluation timer (`sessionStorage` in `evaluasi.html`) are enforced on the client and can be inspected or reset in DevTools. |
| High | Teacher/Admin Panels Read-Only & Demo Mode Exposed | `guru/index.php` and `admin/index.php` only display read-only tables; meanwhile `game.html` renders a "Kelola Misi (Guru Demo)" tab directly to students. |
| Medium | Session-Based Login Rate Limiting | `check_login_rate_limit()` in `includes/auth.php` stores failed attempts in `$_SESSION`, allowing brute-force counters to be cleared by discarding session cookies. |

## Safeguards Verified

- **Authentication & Passwords**: `includes/auth.php` uses `password_verify()` against BCrypt hashes stored in `users.password_hash`, `password_needs_rehash()`, dummy hash timing balance, and `session_regenerate_id(true)` after login.
- **Database Queries**: `config/database.php` enables `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` and disables emulated prepares (`PDO::ATTR_EMULATE_PREPARES => false`); all SQL queries in `includes/auth.php`, `includes/middleware.php`, `includes/student_dashboard_service.php`, `guru/*.php`, and `admin/index.php` use parameterized prepared statements or static counts.
- **Role & Data-Scope Authorization**: `guru/index.php`, `guru/siswa_detail.php`, and `admin/index.php` enforce `require_role()`, and `require_student_scope()` verifies class ownership via `classes.wali_guru_id` and `class_enrollments`.
- **CSRF & Session Cookies**: `includes/csrf.php` uses `bin2hex(random_bytes(32))` and `hash_equals()`; `includes/session.php` sets `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, and enforces idle timeouts.
- **Output Escaping & Dependencies**: PHP templates escape output with `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` (`e()`); `dashboard.js` escapes API fields and validates colors/icons/relative URLs; `bun audit` checked 260 packages with zero known vulnerabilities.

## PoC Verification

### 1. Stored/Local DOM Injection in `hasil-evaluasi.html`
- **Prior Behavior**: If `localStorage.getItem('sibaca_last_eval')` contained `{"score": 90, "predikat": "<img src=x onerror=...>"}`, `hasil-evaluasi.html` interpolated `data.predikat` directly into `statusBadge.innerHTML`.
- **Verification After Fix**: Lines 265–287 now construct `#displayScore` and `#evalStatusBadge` using `document.createElement('span'|'i')` and `document.createTextNode(...)` with `Math.max(0, Math.min(100, Math.round(Number(data.score) || 0)))`. Any HTML characters in `data.predikat` render strictly as inert literal text rather than parsed markup.

### 2. CSS Style & Attribute Hardening in `assets/js/game.js`
- **Prior Behavior**: If `sibaca_real_life_adventure_v2.teacherOverrides` contained a tampered `badge.color` such as `red; background-image: url(...)` or an arbitrary `badge.icon` class list, `renderResult()` and `renderBadgeGallery()` interpolated them into `style="background: ..."` and `class="bi ..."`.
- **Verification After Fix**: `safeHexColor()` restricts `badge.color` to `/^#[0-9a-fA-F]{3,8}$/` (falling back to `#0284c7`) and `safeBiIcon()` restricts `badge.icon` to `/^bi-[a-z0-9-]+$/i` (falling back to `bi-award-fill`), while `rewardXP` and `id` are coerced via `parseInt(..., 10)`. Both `renderResult()` and `renderBadgeGallery()` were verified by static inspection and `node --check assets/js/game.js`.

### 3. Workspace File Exposure Prevention in `.htaccess`
- **Prior Behavior**: Copying the workspace directly to `C:\xampp\htdocs\SIBACA` allowed direct HTTP requests to `/SIBACA/package.json`, `/SIBACA/vite.config.ts`, `/SIBACA/src/...`, or `/SIBACA/.env.example`.
- **Verification After Fix**: `.htaccess` now denies `src/` and dot-prefixed paths via `mod_rewrite` and denies `.json`, `.lock`, `.ts`, `.tsx`, `.yml`, `.yaml`, `.sh`, `.example`, and dot-prefixed filenames via `FilesMatch`. Verified with `grep` that zero HTML, PHP, or JS runtime files fetch `.json` or `src/` assets over HTTP.
