# Security Summary

**Reviewed Files**: 55
**Issues Resolved**: 5

### Issues Resolved
| Area | File | Line | What Was Happening | Impact | Status | How It Was Fixed |
|---|---|---|---|---|---|---|
| Stale Session & Role Sync | `includes/auth.php`, `includes/middleware.php`, `api/auth_status.php` | 39, 40, 14 | `require_login()`, `require_guest()`, and `api/auth_status.php` trusted cached session user data without checking whether `users.is_active` was disabled or `users.role` was changed in MySQL. | Medium | Fixed | Added `sibaca_refresh_session_user()` to verify active status and sync role/profile from MySQL on authenticated checks, destroying inactive sessions immediately. |
| Transaction Rollback Session XP Desync | `includes/helpers.php`, `actions/*.php`, `includes/evaluation_service.php` | 267, 280 | `sibaca_award_xp()` incremented `$_SESSION['auth_user']['xp_total']` while a database transaction was still open; a rollback reverted MySQL XP while leaving session XP inflated. | Low | Fixed | Guarded session XP updates in `sibaca_award_xp()` with `!$pdo->inTransaction()` and added post-commit `sibaca_sync_session_xp()` calls across all XP-awarding controllers. |
| Un-locked Grading Read-Then-Write | `actions/teacher_grade_save.php` | 84, 220 | Teacher grading fetched `evaluation_sessions` and `lkpd_submissions` before `beginTransaction()` and computed final grades without locking the target row inside the transaction. | Medium | Fixed | Re-fetched and locked target `evaluation_sessions` / `lkpd_submissions` rows with `FOR UPDATE` inside each transaction and re-validated status and bounds before updating. |
| Concurrent First-Insert Race | `actions/sq3r_save.php`, `actions/lkpd_save.php`, `actions/evaluation_start.php`, `actions/material_progress.php`, `actions/quest_*.php` | 138, 129, 64 | First-time `SELECT ... FOR UPDATE` checks on child submission/progress tables found zero rows to lock, allowing parallel requests to insert duplicate rows or trigger duplicate-key errors. | Medium | Fixed | Locked the student's parent `users` row (`SELECT id FROM users WHERE id = :uid LIMIT 1 FOR UPDATE`) at transaction start to serialize concurrent first-time inserts per user. |
| Unvalidated Style & Class Sink | `assets/js/dashboard.js` | 1009, 1895 | `updatePrestasiModal()` and `renderPrestasiList()` interpolated `localStorage` badge colors and icon classes into inline `style` and `class` attributes using only HTML escaping. | Low | Fixed | Applied `safeHexColor()` and `safeBiIcon()` allowlist validators in both functions, matching server-synced dashboard rendering. |

### Safeguards Verified
| Area | File | How It's Protected |
|---|---|---|
| Password Hashing & Brute-Force Guard | `includes/auth.php`, `actions/auth_login.php` | Uses `password_hash(..., PASSWORD_BCRYPT)`, `password_verify()`, `password_needs_rehash()`, timing-equalized dummy checks, and session login lockout after repeated failures. |
| Session Cookies & Logout | `includes/session.php`, `logout.php`, `actions/auth_logout.php` | Sets `session.use_strict_mode=1`, `HttpOnly`, `SameSite=Lax`, conditional `Secure`, 15-minute ID rotation, 30-minute idle timeout, and full cookie/session destruction on logout. |
| Role & Class-Scope Access Control | `includes/middleware.php`, `guru/*.php`, `admin/index.php`, `actions/teacher_grade_save.php` | Enforces `require_role()` across pages/endpoints; teachers are strictly scoped to enrolled/assigned classes via `teacher_can_access_student()` and `require_student_scope()`. |
| CSRF & POST Enforcement | `includes/csrf.php`, `includes/middleware.php`, `actions/*.php` | All mutating `actions/*.php` endpoints enforce `require_post_csrf()` using `random_bytes(32)` tokens verified via `hash_equals()`, rotating tokens upon login. |
| Parameterized Queries & Output Escaping | `config/database.php`, `includes/*.php`, `api/*.php`, `actions/*.php` | PDO uses `PDO::ATTR_EMULATE_PREPARES => false` with prepared statements across all user-influenced queries; dynamic HTML values are escaped with `e()` (`htmlspecialchars`). |
| Answer Key Isolation & Server Scoring | `includes/evaluation_service.php`, `includes/quest_service.php`, `api/practice.php`, `actions/practice_submit.php`, `actions/material_progress.php` | Answer keys (`is_correct`, `cek_kunci_opsi`, `kunci_review`, `rubrik_uraian`, `quest_hints`, `pass_criteria`) are withheld from students prior to completion; scoring, timers (`NOW()` / `expires_at`), and XP rewards run server-side. |

## PoC Verification

### 1. Stale Session Retained After Account Deactivation or Role Demotion

#### Summary
| Field | Value |
|---|---|
| Issue Type | Stale Session Trust After User Status or Role Change |
| Impact | Medium |
| Affected File | `includes/auth.php:39`, `includes/middleware.php:40`, `api/auth_status.php:14` |
| Test Scenario | User signs in as `guru` (`is_active = 1`), then an admin sets `users.is_active = 0` or updates `users.role = 'siswa'` in MySQL while the existing PHP session cookie makes a request to `guru/index.php` or `api/auth_status.php`. |

#### How It Was Fixed
Added `sibaca_refresh_session_user()` in `includes/auth.php` to query `find_user_by_id()` from MySQL, destroy the session immediately when the account is missing or `is_active !== 1`, and synchronize `$_SESSION['auth_user']['role']` and profile fields from the live database record. Wired this check into `require_login()`, `require_guest()`, and `api/auth_status.php`.

#### Step-by-Step Trace
| Step | What Happens in the Code | Outcome |
|---|---|---|
| 1 | Authenticated request arrives with active session cookie at `guru/index.php` -> `require_role(['guru', 'admin'])` -> `require_login()` | Enters auth middleware |
| 2 | `require_login()` calls `sibaca_refresh_session_user()` (`includes/middleware.php:40`), querying `users` by session ID (`includes/auth.php:47`) | Fetches live `is_active` and `role` |
| 3 | If `is_active !== 1`, `sibaca_session_destroy_all()` clears session and `require_login()` responds `401` JSON or redirects to `login.php`; if demoted to `siswa`, `$_SESSION['auth_user']['role']` becomes `'siswa'` and `require_role()` returns `403` | **Handled Safely** |

#### Conclusion
**Fix Verified** - Deactivated or demoted users can no longer continue exercising stale session privileges across protected pages or API endpoints.

---

### 2. Session XP Desync on Transaction Rollback

#### Summary
| Field | Value |
|---|---|
| Issue Type | Non-Atomic Session State Update Inside Database Transaction |
| Impact | Low |
| Affected File | `includes/helpers.php:267`, `actions/*.php`, `includes/evaluation_service.php:460` |
| Test Scenario | `sibaca_award_xp()` runs inside a transaction (`sq3r_save.php`, `lkpd_save.php`, `material_progress.php`, `practice_submit.php`, `quest_submit.php`, or `evaluation_service.php`) and a subsequent query or constraint throws before `commit()`, triggering `rollBack()`. |

#### How It Was Fixed
Prevented `sibaca_award_xp()` from mutating `$_SESSION['auth_user']['xp_total']` when `$pdo->inTransaction()` is true, and added `sibaca_sync_session_xp()` called strictly after `$pdo->commit()`.

#### Step-by-Step Trace
| Step | What Happens in the Code | Outcome |
|---|---|---|
| 1 | Controller opens `$pdo->beginTransaction()` and calls `sibaca_award_xp()` | `xp_transactions` and `users.xp_total` updated in uncommitted TX |
| 2 | `sibaca_award_xp()` checks `!$pdo->inTransaction()` (`includes/helpers.php:267`) and skips premature session mutation | Session stays untouched during TX |
| 3 | On rollback, MySQL reverts XP and session remains accurate; on `commit()`, `sibaca_sync_session_xp($pdo, $userId)` syncs exact committed `users.xp_total` | **Handled Safely** |

#### Conclusion
**Fix Verified** - Session XP values remain consistent with committed MySQL state whether a transaction commits or rolls back.

---

### 3. Concurrent Read-Then-Write During Teacher Grading

#### Summary
| Field | Value |
|---|---|
| Issue Type | Missing Transaction Row Lock During Grade Calculation |
| Impact | Medium |
| Affected File | `actions/teacher_grade_save.php:84`, `actions/teacher_grade_save.php:220` |
| Test Scenario | Teacher submits `POST /actions/teacher_grade_save.php` for an `evaluation_session` or `lkpd_submission` concurrently with a status update or second grading submission. |

#### How It Was Fixed
After running `require_student_scope()` authorization, added `SELECT ... FOR UPDATE` inside `$pdo->beginTransaction()` for both `evaluation_sessions` and `lkpd_submissions`, re-validating ownership, status (`selesai`/`waktu_habis` or `terkumpul`/`dinilai`), and score bounds on the locked row before computing and writing final scores.

#### Step-by-Step Trace
| Step | What Happens in the Code | Outcome |
|---|---|---|
| 1 | `POST` passes `require_role(['guru', 'admin'])`, `require_post_csrf()`, and `require_student_scope()` | Authorized teacher enters TX |
| 2 | Inside `$pdo->beginTransaction()`, `$stmtLockSes` / `$stmtLockSub` executes with `FOR UPDATE` (`actions/teacher_grade_save.php:84, 220`) | Row locked against concurrent edits |
| 3 | Server validates status and bounds using locked row data (`skor_pg`, `kkm`, `skor_maks`), updates grades, logs audit entry, and commits | **Handled Safely** |

#### Conclusion
**Fix Verified** - Grading calculations and status checks execute atomically against locked rows, eliminating stale read-then-write updates.

---

### 4. Concurrent First-Time Insert Race Conditions

#### Summary
| Field | Value |
|---|---|
| Issue Type | Missing Parent Lock Before First-Time Existence Check & Insert |
| Impact | Medium |
| Affected File | `actions/sq3r_save.php:138`, `actions/lkpd_save.php:129`, `actions/evaluation_start.php:64`, `actions/material_progress.php:64`, `actions/quest_start.php:67`, `actions/quest_hint.php:78`, `actions/quest_submit.php:144` |
| Test Scenario | A student triggers two parallel `POST` requests (e.g., double-clicking submit on `sq3r_save.php`, `lkpd_save.php`, `evaluation_start.php`, or `quest_submit.php`) when no submission/session/progress row exists yet in the target table. |

#### How It Was Fixed
Added `SELECT id FROM users WHERE id = :uid LIMIT 1 FOR UPDATE` at the start of each transaction before querying for existing child rows, serializing concurrent first-time requests per user without altering the 31-table database schema.

#### Step-by-Step Trace
| Step | What Happens in the Code | Outcome |
|---|---|---|
| 1 | Two parallel `POST` requests pass auth + CSRF and call `$pdo->beginTransaction()` | Both attempt parent lock |
| 2 | Request A acquires `users WHERE id = :uid FOR UPDATE`; Request B blocks waiting for Request A | Serialized per user |
| 3 | Request A inserts/commits the first row; Request B acquires lock, sees the committed row in `$stmtExisting` / `$stmtActive` / `$stmtLock`, and resumes/updates/blocks cleanly instead of duplicating | **Handled Safely** |

#### Conclusion
**Fix Verified** - Parallel first-time requests by the same student no longer race past empty existence checks to create duplicate submissions or concurrent exam sessions.

---

### 5. Unvalidated `localStorage` Color & Icon Classes in Dashboard Modal/List

#### Summary
| Field | Value |
|---|---|
| Issue Type | Weak Attribute/Style Validation on Client Storage Data |
| Impact | Low |
| Affected File | `assets/js/dashboard.js:1009`, `assets/js/dashboard.js:1895` |
| Test Scenario | Tampered `sibaca_crud_prestasi` entry in `localStorage` contains `color: "red; background-image: url(https://evil.example/x)"` or `icon: "bi-star onclick=alert(1)"` when `updatePrestasiModal()` or `renderPrestasiList()` renders DOM markup. |

#### How It Was Fixed
Replaced raw `esc(item.color)` and `esc(item.icon)` interpolation with `safeHexColor(item.color, '#2563eb')` and `safeBiIcon(item.icon, 'bi-award-fill')`.

#### Step-by-Step Trace
| Step | What Happens in the Code | Outcome |
|---|---|---|
| 1 | `updatePrestasiModal()` (`dashboard.js:1009`) or `renderPrestasiList()` (`dashboard.js:1895`) reads stored badge metadata | Enters template builder |
| 2 | `safeHexColor()` (`/^#[0-9a-fA-F]{3,8}$/`) and `safeBiIcon()` (`/^bi-[a-z0-9-]+$/i`) test the values (`dashboard.js:494-500`) | Malformed CSS/class strings rejected |
| 3 | Safe defaults `#2563eb` and `bi-award-fill` are interpolated instead | **Handled Safely** |

#### Conclusion
**Fix Verified** - Arbitrary CSS directives or extra space-separated class attributes from `localStorage` can no longer be injected into dashboard badge elements.

---
*Static verification note: JavaScript syntax checks (`node --check assets/js/*.js`) and applet build/lint checks were run in the workspace. Live PHP/MySQL runtime execution tests were not executed because the Google AI Studio environment does not provide a PHP/MySQL server runtime.*
