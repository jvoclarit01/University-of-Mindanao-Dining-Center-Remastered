# UMDC System — Progress Report
**Document No:** UMDC-PROG-2026-05
**Reporting period:** Project inception (Jan 2026) → 2026-05-15 (revised after P0/P1/P2 implementation)
**Prepared by:** Project Leads (Oclarit, Gella) and Development Team (Parondo, Zayas)
**Audience:** Prof. Feranz Salonga (CS12L / CS20L); Operations Manager; College of Computing Education
**Companion documents:**
- `Documents/Security-Audit-Report.md` (UMDC-AUDIT-2026-02)
- `Documents/Information-Security-Policy-v2.md` (UMDC-ISP-2026-02)
- `Documents/Security-Implementation-Plan.md` (UMDC-SECPLAN-2026-01)
- `Documents/University of Mindanao Dining Center System.pdf` (Milestones 1–11)

---

## 1. Project Status — At a Glance

| Dimension | Status | Note |
|---|---|---|
| Functional scope (5 subsystems) | **Implemented (prototype)** | All five subsystems exist in code and have working CRUD/Audit flows. |
| Functional test cases (Milestone 9) | **Documented & sampled passing** | MPCS_001–004 PASS per spec PDF; broader coverage pending. |
| Non-functional test (Milestone 11) | **Usability survey completed** | MMA students surveyed; design refinements noted. |
| Deployment | **Containerized, not yet live** | Dockerfile + `render-start.sh` exist; Render deploy not yet production-cut. |
| Security posture | **Materially hardened; not yet production-ready** | 2 of 3 CRITICAL and 4 of 6 HIGH findings are closed on `security_implementation` branch (P0 + P1 + P2). Remaining blockers: F-03 git-history scrub, F-07 password policy, F-15 write-endpoint throttling, F-13 immutable audit logs. |
| Policy | **v2.2 issued (2026-05-15)** | Supersedes v1 (2026-04-22) and v2.0 (2026-05-14); incorporates audit and the P0/P1/P2 implementation deltas. |
| Implementation plan | **P0 (partial), P1, P2 landed** | Wave P0 file-scrubbing done; git-history rewrite still pending. Waves P1 (4 commits + 3 Pest test files) and P2 (5 commits + 3 Pest test files) merged on the branch. P3 and P4-broader specified. |

**Bottom line:** the application is **feature-complete enough to pilot** and the three CRITICAL audit findings that made it exploitable from a single browser are now resolved in code (with the F-03 git-history scrub still pending). Production deployment additionally requires Wave P3 (password lockout, immutable audit logs, write-endpoint throttling) and the operational P0 actions (history rewrite + admin password rotation).

---

## 2. Completed Work (by subsystem)

### 2.1 POSOTS — Point of Sale & Order Taking
- `POSController` implements `index`, `checkout`, and `history`.
- Atomic transactions for stock decrement during checkout (`DB::beginTransaction` + `Product::lockForUpdate`).
- Order ID generation pattern `P-YYYYMMDD-NNNN`.
- Cash + GCash payment paths with reference-number capture and change calculation.
- Routes guarded by `auth` + `role:admin,cashier` middleware.
- Receipt rendering implemented client-side via the JSON checkout response.

### 2.2 MPCS — Menu and Pricing Configuration
- `ProductController` implements `index`, `store`, `update`, `destroy`, `waste`.
- Audit trail via `ProductAuditLog` with JSON `old_values` / `new_values`.
- Search, category filter, pagination on master list.
- Image upload to `public/storage/products`.
- Routes guarded by `auth` + `role:admin`.

### 2.3 ISMS — Inventory and Stock Management
- `IngredientController` implements full CRUD plus `stockIn`, `stockOut`, `auditLog`, `ingredientHistory`, and `reconcile`.
- Pessimistic locking on stock mutations.
- Audit trail via `IngredientAuditLog` distinguishes `created` / `edited` / `deleted` / `stock_in` / `stock_out`.
- Reconciliation endpoint compares expected vs actual stock across the audit log.
- Routes guarded by `auth` + `role:admin,inventory_manager`; deletions are admin-only.

### 2.4 KPMS — Kitchen Production Management
- `KitchenProductionController` implements `startProduction`, `updateStatus`, `startShift`, `endShift`, `cancelProduction`, `getRecipes`, `logs`.
- Recipe → stock deduction on production start (with refund on cancellation).
- Kanban states: `queued`, `cooking`, `done`, `wasted`, `served`.
- End-of-shift bulk waste marking.
- Routes guarded by `auth` + `role:admin,kitchen_manager`.

### 2.5 CVAM — Cost and Variance Analysis
- `ReportController` implements `dashboard`, `costVariance`, `yieldForecasting`, `endOfDay`.
- Single-query aggregation for cost/variance after a refactor (commit `ad29de3`).
- 7-day projection in yield/forecasting.
- End-of-day combines POS, kitchen, inventory, and waste data into one report.
- Routes guarded by `auth` + `role:admin`.

### 2.6 Cross-cutting infrastructure
- Database migrations (24 files) covering users, products, ingredients, recipes, batch sizes, kitchen production logs, transactions, audit logs.
- `RoleMiddleware` registered as alias `role` in `bootstrap/app.php`.
- `ExportController` produces CSV downloads for POS history, pricing history, stock history, ingredient history, kitchen logs, waste logs (repaired in P2-B; now uses the shared `streamCsv` helper), cost-variance, and yield-forecasting reports.
- Dockerfile (PHP 8.2 + Apache) and `render-start.sh` for Render.

### 2.7 Documentation
- Compiled documentation (PDF, 97 pages) covering Milestones 1–11.
- v1 Information Security Policy (35 pages, 2026-04-22).
- **v2.2 Information Security Policy (2026-05-15, this period).**
- **Security Audit Report (2026-05-14, this period).**
- **Security Implementation Plan (2026-05-14, this period).**
- **`production.env.example` template and `.githooks/pre-commit` secret scanner** (2026-05-15).

### 2.8 Security implementation (this reporting period)

Branch `security_implementation` (15 commits, 6 source files + 6 Pest test files modified or added):

- **P0**: scrub `users.sql`, `fix_db.php`, build/migrate output from working tree; harden `.gitignore`. (Git-history rewrite still pending — operational task.)
- **P1-A**: `AuthorizationController` rejects inactive users at the login layer with a generic failure message.
- **P1-B**: real `POST /logout` that invalidates the session; CSRF-protected POST form in `main.blade.php`.
- **P1-C**: `.env.example` hardened (`SESSION_LIFETIME=30`, `SESSION_ENCRYPT=true`, `SESSION_SAME_SITE=strict`); new `production.env.example`; `render-start.sh` exits 1 when `APP_DEBUG=true && APP_ENV=production`, refuses to start without `APP_KEY`, runs `composer audit`.
- **P1-D**: `EnsureUserIsActive` middleware on the web group — deactivation mid-session takes effect on the next request.
- **P2-A**: seeder refuses to run in production; bootstrap admin gets a 32-char random password printed once.
- **P2-B**: repaired `ExportController::wasteLogs` (was throwing `Undefined variable` and leaking stack traces).
- **P2-D**: `GET /recipes/{product}` and `GET /ingredients/all` now restricted to `admin,inventory_manager,kitchen_manager`.
- **P2-E**: `SecureHeaders` middleware — X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, CSP, HSTS (HTTPS only).
- **P2-G**: product image upload now enforces `max:2048` KB and `dimensions` bounds.
- **P2-H**: `.githooks/pre-commit` blocks bcrypt hashes, PEM private keys, AWS keys, hardcoded credentials, and known dangerous filenames.
- **P4**: 8 Pest feature tests across 6 files (`tests/Feature/Auth/`, `tests/Feature/Security/`, `tests/Feature/Exports/`) pin every CRITICAL/HIGH fix in this period. Full suite passes (`Tests: 17 deprecated, 1 passed (47 assertions); 0 failed`).

---

## 3. Security Audit Highlights (UMDC-AUDIT-2026-02)

Twenty-three (23) findings were identified; the most consequential are summarized below. Full detail in `Documents/Security-Audit-Report.md`.

### CRITICAL (3)
| ID | Title | Status |
|---|---|---|
| F-01 | Inactive-User Login Bypass — `Auth::attempt()` does not check `is_active` | **Resolved (P1-A)**. Pinned by `InactiveLoginBlockedTest`. |
| F-02 | Broken Logout — GET form to `/login`, no `Auth::logout()` | **Resolved (P1-B)**. Pinned by `LogoutInvalidatesSessionTest`. |
| F-03 | Sensitive PII committed in `users.sql` (real name, email, mobile, bcrypt hash) | **Partial.** Working tree scrubbed (P0-1); `.gitignore` + pre-commit hook block reintroduction. **Git-history rewrite still pending** — operational task before any PR merges to `main`. |

### HIGH (6)
- **F-04** `APP_DEBUG=true` in `.env.example` (RISK-001 confirmed). **Resolved (P1-C).** `render-start.sh` exits 1 if `APP_DEBUG=true && APP_ENV=production`.
- **F-05** Default seed credentials (`admin@example.com / password`). **Resolved (P2-A).** Seeder refuses prod and generates a 32-char random password per run.
- **F-06** `ExportController::wasteLogs` references undefined variables. **Resolved (P2-B).** Pinned by `WasteLogsExportTest`.
- **F-07** No password complexity, no rotation, no lockout. **Open** — scheduled for P3-A.
- **F-08** No live-session check for users deactivated mid-session. **Resolved (P1-D).** Pinned by `DeactivatedSessionInvalidatedTest`.
- **F-09** `/recipes/{product}` and `/ingredients/all` reachable by any authenticated role. **Resolved (P2-D).** Pinned by `RbacEnforcementTest`.

### MEDIUM (8)
- Security headers absent. **Resolved (P2-E).** Pinned by `SecureHeadersTest`.
- Session cookie flags unset. **Partially resolved (P1-C).** Production template sets `SESSION_SECURE_COOKIE=true` / `SESSION_ENCRYPT=true` / `SESSION_SAME_SITE=strict`.
- 120-minute session lifetime. **Partially resolved (P1-C).** Now 30 min for all roles; cashier 15-min cap deferred to P3-B (`ScopedIdleTimeout` middleware).
- Mutable audit logs. **Open** — scheduled for P3-C (DB triggers).
- Missing upload size/dimension limits. **Resolved (P2-G).**
- No throttle on writes. **Open** — scheduled for P3-D.
- No password reset flow. **Open** — scheduled for P3-E.
- Build/dev artifacts in repo. **Resolved (P0-1).**

### LOW (6) — `LOG_LEVEL=debug` default (production template sets `warning`), no `composer audit` in CI (running in `render-start.sh` now; CI gate still pending), `role` column is plain string (still open), duplicate `password` in `$fillable` (still open — trivially low risk), FK ON DELETE behavior unreviewed, no tests for security-critical paths (8 Pest tests now cover the P1/P2 fixes).

---

## 4. Security Implementation Plan (UMDC-SECPLAN-2026-01)

The plan is organized into **five waves**:

| Wave | Scope | Target SLA | Status |
|---|---|---|---|
| **P0** | Scrub repo of PII and dev artifacts; rotate the exposed admin password; rewrite git history | **Immediate (≤24 h)** | **Partial.** Working-tree scrub + `.gitignore` + pre-commit hook landed. Git history rewrite + admin password rotation still pending (operational tasks). |
| **P1** | Inactive-user fix (F-01), real logout (F-02), production `.env` defaults (F-04), `EnsureUserIsActive` middleware (F-08) | **Before any prod deploy (≤7 d)** | **Complete.** 4 atomic commits + 3 Pest test files. |
| **P2** | Seeder hardening, broken export fix, RBAC tightening, security headers middleware, cookie hardening, file upload limits, pre-commit hook for secrets | **≤7 d** | **Complete.** 5 atomic commits + 3 Pest test files. P2-H hook landed during P0. P2-F cookie hardening landed during P1-C. |
| **P3** | Failed-login lockout, per-role idle timeout, immutable audit log triggers, write-endpoint throttling, password change flow | **≤30 d** | Specified; not yet started. |
| **P4** | Pest feature tests for every CRITICAL/HIGH fix; `composer audit` + `php artisan test` in deploy gate | **≤30 d, parallel to P3** | **In progress.** 8 Pest tests for P1/P2 fixes landed. `composer audit` runs in `render-start.sh`; CI gate pending. |

Each task includes a concrete file path, an exact code snippet, and a verification command. Wave gates require quoted verification output in the commit message.

---

## 5. Current Risks & Mitigations

| Risk | Likelihood | Impact | Status |
|---|---|---|---|
| Repo public history exposing `users.sql` (RISK-011) | Unknown (depends on remote visibility) | Critical (RA 10173) | **Open.** Working tree scrubbed; history rewrite + DPO notification (if applicable) still pending. |
| Production deploy with `APP_DEBUG=true` (RISK-001) | Was high under v1 | Critical | **Closed (P1-C).** `render-start.sh` refuses to start; production template ships `APP_DEBUG=false`. |
| Deactivated user retains access (RISK-002, RISK-012) | Was high under v1 | High (financial integrity) | **Closed (P1-A + P1-B + P1-D).** Pinned by three Pest tests. |
| Cashier reading recipes/ingredients (RBAC drift) | Was medium | Medium (cost data leak) | **Closed (P2-D).** Pinned by `RbacEnforcementTest`. |
| Broken export leaking stack traces (F-06) | Was high — every admin click | Medium | **Closed (P2-B).** Pinned by `WasteLogsExportTest`. |
| Audit log tampering by Admin role (RISK-003, RISK-004) | Medium | High | **Open.** Scheduled for P3-C (DB triggers + Eloquent observer). |
| No write-endpoint throttling (RISK-003) | Medium | High | **Open.** Scheduled for P3-D. |
| Default seed credentials | Was high | High | **Closed (P2-A).** Random per-run; seeder refuses production. |
| File upload size/dimension abuse (RISK-009) | Was low | Critical (storage exhaustion / RCE adjacency) | **Closed (P2-G).** EXIF stripping pending dependency approval. |
| Build artifacts leaking dev info | Was medium | Low | **Closed (P0-1 + P2-H).** Pre-commit hook blocks reintroduction. |

---

## 6. Schedule & Next Milestones

| Date | Milestone | Status / Owner |
|---|---|---|
| 2026-05-15 | **P0 (partial)**: working tree scrubbed; hooks installed; admin password rotation + git-history rewrite pending | Dev team — code part **done**, operational part pending |
| 2026-05-15 | **P1 complete**: 4 critical-path code changes committed and Pest-verified | **Done.** |
| 2026-05-15 | **P2 complete**: 5 hardening commits merged with 3 Pest test files | **Done.** |
| 2026-05-22 | **P0 operational**: history rewrite executed on mirror clone; force-push to remote; admin password rotated | Dev team + ISO |
| 2026-06-08 | **P3 complete**: lockout (P3-A), idle timeout (P3-B), audit immutability (P3-C), write throttling (P3-D), password change (P3-E) | Dev team |
| 2026-06-15 | **P4 broader**: composer audit + php artisan test in CI gate; RBAC negative tests for the other write endpoints | Dev team |
| 2026-06-22 | Re-audit (internal); produce UMDC-AUDIT-2026-03 | ISO |
| 2026-06-30 | Operations Manager sign-off; **production cut-over candidate date** | ISO + Ops Manager |
| 2026-09-30 | First quarterly access-review per §4.10.h | IT Management + ISO |

---

## 7. Open Items Requiring Decisions

1. **Repository remote history** — Was the repo ever public? Answering this triggers (or rules out) the RA 10173 NPC 72-hour clock for F-03. *Owner: ISO. Deadline: immediate.* **Still open.**
2. **Production hosting** — The `Dockerfile` targets Render; the policy mentions Supabase + GoDaddy. Which is the production target for the cut-over? Affects §4.4 RISK-010 mitigations. *Owner: IT Management.*
3. **Password reset for terminal users** — Anonymous password reset is out of scope for shared POS terminals (per audit recommendation). Authenticated self-service password change (P3-E) is in scope. Confirm with Ops Manager.
4. **EXIF stripping on uploads** — P2-G shipped without EXIF stripping (size/MIME/dimension limits only). Approve Intervention Image dependency to close the residual gap, or accept as a documented exception.
5. **Tablet kiosk mode** — POS tablets should run in Android/iPadOS kiosk mode to block escape-to-OS. *Owner: IT Management.* Not in software scope but a §4.12 control.
6. **CSP `'unsafe-inline'` carve-out** — P2-E ships CSP with `'unsafe-inline'` for style and script because the legacy Blade views inline both. Decide whether to schedule the nonce migration (P3-F, new) or accept the residual risk.

---

## 8. Commit Activity (last 20 commits)

```
56dc8af Add Render deployment config
add4750 fixed cart issue + made ingredient and product name field to be unique
5303bbe 12
d37a169 asdf
1dade00 d
96d7141 changes
f6c6ab2 f
c927277 added date functionality sa product audit log + made product name sa add ingredient to be required + made ready_made products editable
6a08ca3 kalimut diay kog push nimal
6cf6ab8 adjusted print UI. moved EOD button to CVAM subsystem. adjusted time and date of audit logs. Made all export buttons to be functional. Product stock in now included in audit log
5780b6b seeders removed
2a89564 limpyo code final
25c5135 limpyohan code for clarity and easy debugging
2e1bc0f few adjustments to export button text and main page subsystem names for consistency and clarity.
46d2b0e g debug ang bogok nga EOD kay sigeg error
ad29de3 Optimize controllers: fix N+1 queries in reports and add transactions for data integrity
a102b7a feat: implement End of Day report feature with POS, Kitchen, Inventory, and Sales summary tabs
87b1da6 end of day feature
3e680fa fd
854a098 adf
```

**Observation on hygiene:** several commit subjects (`asdf`, `d`, `f`, `fd`) are uninformative. Recommend adopting Conventional Commits (`feat:`, `fix:`, `chore:`, `docs:`, `security:`) going forward. This is a low-cost change that pays for itself the next time an audit needs to be tied to specific commits.

---

## 9. Sign-off Block

| Role | Name | Date | Signature |
|---|---|---|---|
| Project Lead | Oclarit, Jan Vincent R. | 2026-05-14 | _________________ |
| Project Lead | Gella, Crixa Jane C. | 2026-05-14 | _________________ |
| Developer | Parondo, Airo | 2026-05-14 | _________________ |
| Developer | Zayas, Rolemir | 2026-05-14 | _________________ |
| Instructor (acknowledgment) | Prof. Feranz Salonga | | _________________ |

*End of Document UMDC-PROG-2026-05.*
