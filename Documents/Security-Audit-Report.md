# UMDC System — Security Audit Report
**Document No:** UMDC-AUDIT-2026-02
**Audit Date:** 2026-05-14
**System Under Review:** University of Mindanao Dining Center System (Laravel application, repository at `D:\UMDC\SoftEng-2`, branch `main`, HEAD `56dc8af`)
**Auditor:** Information Security Officer (College of Computing Education, UM)
**Scope:** All five subsystems (POSOTS, MPCS, ISMS, KPMS, CVAM), authentication layer, configuration, repository hygiene.
**Reference framework:** OWASP Top 10:2021, UMDC-ISP-2026-01.

---

## 1. Executive Summary

A code-level security review of the UMDC System was performed against the controls defined in UMDC-ISP-2026-01 and OWASP Top 10:2021. Twenty‑three (23) findings were identified — three (3) **CRITICAL**, six (6) **HIGH**, eight (8) **MEDIUM**, and six (6) **LOW**.

The system **must not be deployed to production** until all CRITICAL and HIGH findings are remediated. Two findings (F‑01 Inactive‑User Login Bypass; F‑04 Security Misconfiguration) are direct realizations of the risks already enumerated in the policy register (RISK-001, RISK-002). One previously‑undocumented critical risk was discovered: **F‑03 — production database dump containing real personal data committed to the public git history**, which is a reportable incident under RA 10173 (Data Privacy Act of 2012) if the repository is or has ever been public.

### Findings count by severity

| Severity | Count |
|----------|-------|
| Critical | 3 |
| High     | 6 |
| Medium   | 8 |
| Low      | 6 |
| **Total**| **23** |

---

## 2. Methodology

| Activity | Evidence |
|---|---|
| Repository walk (controllers, models, middleware, routes, views, config, migrations, seeders, env templates, Docker) | All files under `app/`, `routes/`, `config/`, `database/`, `resources/views/`, `bootstrap/`, `.env.example`, `Dockerfile`, `render-start.sh`, `users.sql`, `fix_db.php` |
| Auth flow tracing (login → session → role enforcement → logout) | `app/Http/Controllers/AuthorizationController.php`, `app/Http/Middleware/RoleMiddleware.php`, `routes/web.php`, `resources/views/login.blade.php`, `resources/views/main.blade.php` |
| Static review for OWASP Top 10 patterns (A01 BAC, A02 Crypto, A03 Injection, A04 Insecure Design, A05 Misconfig, A07 Auth, A08 Integrity, A09 Logging) | grep over `DB::raw`, `{!! !!}`, mass-assignment, file uploads, password hashing |
| Repository hygiene — secrets, PII, build artifacts | `users.sql`, `build_output.txt`, `migrate_output.txt`, `fix_db.php` |

---

## 3. Findings

> Each finding maps to (a) the OWASP Top 10:2021 category, (b) the relevant section of UMDC-ISP-2026-01, and (c) a concrete file:line reference.

### 3.1 CRITICAL findings

---

#### F‑01 — Inactive‑User Login Bypass (CONFIRMED)
- **OWASP:** A07:2021 Identification and Authentication Failures
- **Policy ref.:** §4.10.d (CRITICAL CONTROL), RISK-002
- **CVSS (est.):** 8.6 (High → treated as Critical because it's an explicitly documented blocking control)
- **Evidence:** `app/Http/Controllers/AuthorizationController.php:13`
  ```php
  if (Auth::attempt($credentials)) {           // <-- no is_active check
      $request->session()->regenerate();
      ...
  }
  ```
- **Impact:** A deactivated or terminated user (e.g., a former cashier or a contractor whose contract ended) retains the ability to authenticate. They can immediately access the POS, kitchen, inventory, or admin surfaces tied to their `role`. This directly contradicts the mandatory control in §4.10.d of UMDC-ISP-2026-01.
- **Note:** The `is_active` column exists in the `users` table (`database/migrations/0001_01_01_000000_create_users_table.php:22`) and is in the model's `$fillable` (`app/Models/User.php:26`) but is never read.
- **Remediation:** Reject deactivated accounts at the authentication layer; invalidate their existing sessions on the next request. (See Implementation Plan, P1‑A.)

---

#### F‑02 — Broken Logout (no session invalidation)
- **OWASP:** A07:2021 Identification and Authentication Failures
- **Policy ref.:** §4.10.e (session management), §4.14.1 (auth event logging)
- **CVSS (est.):** 7.5 (High → treated as Critical because shared/unattended POS terminals are explicitly in scope)
- **Evidence:** `resources/views/main.blade.php:197-204`
  ```html
  <form action="{{ route('login') }}" style="margin-top: auto;">
      <button class="logout-button">… Logout</button>
  </form>
  ```
  This is a **GET** form to the `login` route. There is no `Auth::logout()`, no `session()->invalidate()`, no `session()->regenerateToken()`, and no CSRF protection. There is no `POST /logout` route anywhere in `routes/web.php`.
- **Impact:** Clicking "Logout" only navigates to the login screen; the user remains authenticated. The session cookie remains valid until `SESSION_LIFETIME` (currently 120 min) elapses. On a shared POS tablet the next person at the terminal can press Back / reuse the session and assume the prior cashier's identity. Combined with the absence of `is_active` enforcement (F‑01), there is no path to forcibly end a user's session.
- **Remediation:** Implement a real `POST /logout` controller action and replace the markup with a CSRF‑protected POST form. (See Implementation Plan, P1‑B.)

---

#### F‑03 — Sensitive PII committed in repository (`users.sql`)
- **OWASP:** A02:2021 Cryptographic Failures (data at rest exposure) / A05:2021 Security Misconfiguration
- **Policy ref.:** §4.5 (CONFIDENTIAL handling), §4.7.f (separation cleanup), §4.8.f (RA 10173 notification)
- **CVSS (est.):** 8.2 (High → treated as Critical because real, named PII is in scope)
- **Evidence:** `users.sql:47-48`
  ```sql
  INSERT INTO `users` (...) VALUES
  (1, 'Rolemir Kirk', 'Zayas', 'role@gmail.com', 'admin', '09614319252',
      '$2y$12$cQgbb6g8ougVpjKtMVsDe.DQeEAcobg/L3tWK3grXmmdFWTPsfr2S', 1, ...);
  ```
  The file contains a real first name, last name, email, mobile phone number, and a real bcrypt hash of a privileged ("admin") account. The file is tracked by git and shipped in the working tree of the `main` branch.
- **Impact:** If the repository is now or has ever been public, this constitutes a personal data disclosure under RA 10173 (Data Privacy Act of 2012). The bcrypt hash, while not directly readable, is offline-crackable; the phone number is directly usable for vishing/phishing.
- **Remediation:** Delete the file from the working tree **and** rewrite git history (`git filter-repo` / `git filter-branch`). Rotate the affected user's password and treat as a possible incident under §4.8.f if any external clone exists. (See Implementation Plan, P0.)

---

### 3.2 HIGH findings

---

#### F‑04 — `APP_DEBUG` defaults to `true` (RISK-001)
- **OWASP:** A05:2021 Security Misconfiguration
- **Policy ref.:** §4.4.RISK-001, §4.11.1
- **Evidence:** `.env.example:4` — `APP_DEBUG=true`. `config/app.php:42` correctly defaults to `false` only when env is absent, but the example file primes new deployments to copy the insecure default.
- **Impact:** Detailed stack traces, env variable names, and DB query traces are exposed on any uncaught exception (and many are uncaught — see F‑08). Combined with F‑08 this becomes a 0‑click info disclosure.
- **Remediation:** Set `APP_DEBUG=false` in `.env.example` and document a production deployment checklist. (See Implementation Plan, P1‑C.)

---

#### F‑05 — Default credentials in seeder and factory
- **OWASP:** A07:2021 Identification and Authentication Failures
- **Policy ref.:** §4.10.f
- **Evidence:**
  - `database/seeders/DatabaseSeeder.php:41-47` — creates `admin@example.com` with `bcrypt('password')`.
  - `database/factories/UserFactory.php:32` — `Hash::make('password')` is the default factory password.
- **Impact:** If the seeder is run in or near production (e.g., during a quick deploy reset), an admin account exists with a trivially guessable password. The factory password leaks the convention to all developers.
- **Remediation:** Require interactive prompt or fail-loud if `APP_ENV=production`; use a random one-time password for seeded admin. (See Implementation Plan, P2‑A.)

---

#### F‑06 — Broken `ExportController::wasteLogs` (runtime fatal + potential info disclosure)
- **OWASP:** A05:2021 Security Misconfiguration / A09:2021 Security Logging and Monitoring Failures
- **Policy ref.:** §4.11 (SSDLC), §4.14
- **Evidence:** `app/Http/Controllers/ExportController.php:170-183`
  ```php
  return response()->streamDownload(function () use ($title, $dateLabel, $headers, $data) {
      ...
  }, $fullFilename, ['Content-Type' => 'text/csv; charset=UTF-8']);
  ```
  Inside `wasteLogs()`, the variables `$title`, `$dateLabel`, `$headers`, `$data`, `$fullFilename` are **never defined** — the body of the streamCsv helper was copy-pasted into the wrong method.
- **Impact:** Any authenticated user hitting `/export/waste-logs` triggers a fatal `Undefined variable` error. If `APP_DEBUG=true` (F‑04) this dumps a full stack trace, file paths, and partial code, undoing all other hardening.
- **Remediation:** Replace the broken block with a call to the existing `streamCsv()` helper (see Implementation Plan, P2‑B).

---

#### F‑07 — Password policy missing (no complexity, no lockout, no rotation)
- **OWASP:** A07:2021
- **Policy ref.:** §4.10.f
- **Evidence:** `app/Http/Controllers/AuthorizationController.php:9-12`
  ```php
  'password' => ['required'],
  ```
  No complexity rules anywhere in the codebase. No account lockout middleware (only IP-based `throttle:5,2` on `POST /login`). No password change flow. No `password_changed_at` column.
- **Impact:** Users can keep a 1‑character password forever. Policy §4.10.f mandates 12 chars + complexity, 90‑day rotation, lockout after 5 failed attempts, history of last 5 passwords.
- **Remediation:** Enforce `Password` validation rule on registration/change endpoints, add a `password_changed_at` column, implement lockout via the `auth.failed` event. (See Implementation Plan, P2‑C and P3‑A.)

---

#### F‑08 — Live‑session check missing for deactivated users
- **OWASP:** A01:2021 Broken Access Control
- **Policy ref.:** §4.10.d (third bullet) — "Laravel must implement a forced re-authentication check on each request for users whose account status has changed since their session was created."
- **Evidence:** There is no global middleware that calls `auth()->user()->is_active` on every request. `App\Http\Middleware\RoleMiddleware` only checks role membership.
- **Impact:** Even after fixing F‑01, a user deactivated mid‑session keeps their access until session timeout (120 min default).
- **Remediation:** Add an `EnsureUserIsActive` middleware to the `web` group; call `Auth::logout()` and `session()->invalidate()` when `is_active === false`. (See Implementation Plan, P1‑D.)

---

#### F‑09 — Recipe/ingredient endpoints leak data across roles (RBAC violation)
- **OWASP:** A01:2021 Broken Access Control
- **Policy ref.:** §4.10.c (RBAC matrix — cashier/kitchen staff must NOT have full Recipe/Ingredient master access)
- **Evidence:** `routes/web.php:47-48`
  ```php
  Route::get('/recipes/{product}', [RecipeController::class, 'show'])->middleware('auth');
  Route::get('/ingredients/all', fn() => Ingredient::select('id','name','unit')->get())->middleware('auth');
  ```
  Only `auth` is required — any logged‑in role (cashier, kitchen_manager, inventory_manager) can list ingredients and read recipes. The RBAC matrix in §4.10.c restricts ISMS to Inventory Manager and Admin.
- **Impact:** Cashier or kitchen staff can enumerate the full ingredient catalog and read recipes (proprietary cost data).
- **Remediation:** Add `role:admin,inventory_manager,kitchen_manager` (or appropriate subset) middleware. (See Implementation Plan, P2‑D.)

---

### 3.3 MEDIUM findings

---

#### F‑10 — Security HTTP response headers not configured
- **OWASP:** A05:2021
- **Policy ref.:** §4.11.1 (Security Misconfiguration Prevention)
- **Evidence:** No middleware, server config, or `.htaccess` adds `X-Frame-Options`, `X-Content-Type-Options`, `Strict-Transport-Security`, `Content-Security-Policy`, or `Referrer-Policy`. The Apache config in `Dockerfile` does not set them either.
- **Remediation:** Add a `SecureHeaders` middleware to the `web` group. (See Implementation Plan, P2‑E.)

---

#### F‑11 — Session cookie hardening incomplete
- **OWASP:** A05:2021 / A07:2021
- **Policy ref.:** §4.11.1, §4.10.e
- **Evidence:**
  - `.env.example:32` — `SESSION_ENCRYPT=false`
  - `.env.example` — `SESSION_SECURE_COOKIE` not defined (defaults to `null`, allowing cookies over plain HTTP)
  - `.env.example` — `SESSION_SAME_SITE` not defined (`config/session.php:202` defaults to `lax`; policy mandates `strict`)
- **Remediation:** Set `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=strict` in production env. (See Implementation Plan, P2‑F.)

---

#### F‑12 — Session lifetime too generous; no idle timeout per role
- **OWASP:** A07:2021
- **Policy ref.:** §4.10.e — Admin/CVAM ≤30 min idle; cashier POS ≤15 min idle
- **Evidence:** `.env.example:31` — `SESSION_LIFETIME=120` (minutes), applied identically to all roles.
- **Remediation:** Reduce to 30; implement a per-role idle timer via a `ScopedIdleTimeout` middleware and front-end heartbeat. (See Implementation Plan, P3‑B.)

---

#### F‑13 — Audit logs are mutable
- **OWASP:** A09:2021 Security Logging and Monitoring Failures
- **Policy ref.:** §4.14.1 — "immutable audit log entries"
- **Evidence:** Models `ProductAuditLog`, `IngredientAuditLog`, `KitchenProductionLog` are regular Eloquent models. No DB trigger, no observer blocking UPDATE/DELETE. Admin role has effective UPDATE on the underlying tables.
- **Remediation:** Add MySQL `BEFORE UPDATE` / `BEFORE DELETE` triggers on audit log tables that `SIGNAL SQLSTATE '45000'`. Or, at minimum, an Eloquent `saving` observer that rejects updates. (See Implementation Plan, P3‑C.)

---

#### F‑14 — File upload size and MIME enforcement weak
- **OWASP:** A04:2021 Insecure Design / A05:2021
- **Policy ref.:** §4.11.1 (File Upload Security)
- **Evidence:** `ProductController::store` and `update`:
  ```php
  'image' => 'nullable|image|mimes:jpg,jpeg,png',
  ```
  No `max:` size constraint. Laravel's `|image` rule validates by GD-decode, but content-type spoofing via crafted polyglot images is still possible without `max:` and `dimensions:`.
- **Remediation:** Add `max:2048`, `dimensions:min_width=64,min_height=64,max_width=2400,max_height=2400`. Strip EXIF on upload. (See Implementation Plan, P2‑G.)

---

#### F‑15 — Throttling absent on state‑changing endpoints
- **OWASP:** A04:2021 Insecure Design
- **Evidence:** Only `POST /login` has `throttle:5,2`. Endpoints that mutate price, stock, or kitchen state (`PUT /products/{id}`, `POST /ingredients/stock-in`, `POST /ingredients/stock-out`, `POST /kitchen/start-production`, etc.) have no rate limiter.
- **Impact:** Compromised credentials can be used to bulk-modify pricing or drain stock counters at full DB speed. The policy specifically calls for "automated alerting for high-risk actions such as price modifications exceeding 10% or stock deletions above defined thresholds" (§4.3.b).
- **Remediation:** Apply `throttle:60,1` (per-minute) on writes and a separate `throttle:10,1` on price/stock-delete endpoints; emit an alert via a logged channel on threshold breach. (See Implementation Plan, P3‑D.)

---

#### F‑16 — No password reset / change flow
- **OWASP:** A07:2021
- **Policy ref.:** §4.10.f (rotation every 90 days), §4.10.h (revoke within 1 business day on role change)
- **Evidence:** No `/password/reset`, `/password/change`, or controller logic for it. The `password_reset_tokens` table exists but is never written.
- **Remediation:** Implement `php artisan make:auth`‑equivalent password change for logged‑in users; do **not** expose forgot‑password to anonymous users on a POS terminal (out of scope). (See Implementation Plan, P3‑E.)

---

#### F‑17 — Build / migration / dev artifacts committed
- **OWASP:** A05:2021
- **Evidence:**
  - `build_output.txt` — contains Windows dev path `C:/Users/Acer/universityDiningCenter/...`
  - `migrate_output.txt` — similar
  - `fix_db.php` — ad-hoc schema bootstrap script at repo root
- **Impact:** Information disclosure (developer username, project layout). `fix_db.php`, while located outside `/public`, is an attractive target if file routing is ever misconfigured.
- **Remediation:** Delete the three files, add patterns to `.gitignore`, and run `git filter-repo` to scrub history. (See Implementation Plan, P0 — same step as F‑03.)

---

### 3.4 LOW findings

| ID | Title | Evidence | Remediation Pointer |
|----|-------|----------|---------------------|
| F‑18 | `LOG_LEVEL=debug` in `.env.example` | `.env.example:21` | Set to `warning` in production env template |
| F‑19 | No `composer audit` step in CI / `render-start.sh` | `render-start.sh` | Add `composer audit --no-dev --abort-on-failure` |
| F‑20 | `role` column is a plain `string`, not an `ENUM`, allowing typos to grant unintended access | `database/migrations/0001_01_01_000000_create_users_table.php:19` | Migrate to ENUM('admin','cashier','kitchen_manager','inventory_manager','accountant') |
| F‑21 | `User::$fillable` lists `password` twice — minor sloppiness | `app/Models/User.php:21,25` | Deduplicate |
| F‑22 | Migration `2026_02_07_191507_recipes.php` and friends not reviewed for FK ON DELETE behaviour (cascading deletes can lose audit context) | (sample inspection only) | Verify all FKs use `restrict` or `nullOnDelete` for audit-bearing tables |
| F‑23 | No tests for security-critical paths (login, RBAC, audit append-only) | `tests/` not enumerated; only Pest default kit installed | Add Pest features tests per Plan P4 |

---

## 4. Findings ↔ Policy Risk Register Mapping

| Audit Finding | Policy Risk ID | Status |
|---|---|---|
| F‑01 Inactive‑user login bypass | RISK-002 | Confirmed exploitable |
| F‑04 APP_DEBUG=true default | RISK-001 | Confirmed exposed in `.env.example` |
| F‑10 Missing security headers | RISK-001 | Confirmed missing |
| F‑11/F‑12 Session hardening | RISK-001, RISK-002 | Confirmed insecure defaults |
| F‑13 Mutable audit logs | RISK-003, RISK-004 | New — adds gap to existing risk |
| F‑14 File upload weakness | RISK-009 | Confirmed |
| F‑15 No throttling on writes | RISK-003 | New control gap |
| F‑09 RBAC over-permissive | RISK-003 | New finding |
| F‑03 PII in git | (none) | **New CRITICAL** — extend the risk register |

---

## 5. Recommendations Summary

1. **Stop all production deployment activity** until P0 + P1 of the Implementation Plan are complete and verified.
2. **Treat F‑03 as an incident** under §4.8: confirm repository visibility history, file an NPC notification if the repository was ever public.
3. **Extend the policy risk register** with RISK-011 (Sensitive Data in Source Control) and RISK-012 (Broken Logout / Session Persistence on Shared Terminals).
4. **Build a Pest test suite** (P4) so that fixed CRITICAL/HIGH findings cannot regress silently.
5. **Schedule the first full vulnerability scan** within 7 calendar days of remediation per §4.13.d.

---

## 6. Sign-off Block

| Role | Name | Date | Signature |
|---|---|---|---|
| Information Security Officer (ISO) | Oclarit, Jan Vincent R. | 2026-05-14 | _________________ |
| Information Security Officer (ISO) | Gella, Crixa Jane C.   | 2026-05-14 | _________________ |
| Operations Manager (reviewer)      |                         |            | _________________ |
| University CISO (escalation, CRITICAL findings) | | | _________________ |

---

*End of Document UMDC-AUDIT-2026-02.*
