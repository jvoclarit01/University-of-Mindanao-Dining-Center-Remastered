# UMDC System — Progress Report
**Document No:** UMDC-PROG-2026-05
**Reporting period:** Project inception (Jan 2026) → 2026-05-14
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
| Security posture | **NOT production-ready** | 3 CRITICAL + 6 HIGH findings (UMDC-AUDIT-2026-02). |
| Policy | **v2 issued (2026-05-14)** | Supersedes v1 from 2026-04-22; incorporates audit. |
| Implementation plan | **Drafted, P0 unstarted** | Five-wave plan (P0–P4) in UMDC-SECPLAN-2026-01. |

**Bottom line:** the application is **feature-complete enough to pilot** but **must not be exposed to production traffic** until Waves P0 and P1 of the Implementation Plan are completed and verified.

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
- `ExportController` produces CSV downloads for POS history, pricing history, stock history, ingredient history, kitchen logs, **waste logs (BROKEN — see §3)**, cost-variance, and yield-forecasting reports.
- Dockerfile (PHP 8.2 + Apache) and `render-start.sh` for Render.

### 2.7 Documentation
- Compiled documentation (PDF, 97 pages) covering Milestones 1–11.
- v1 Information Security Policy (35 pages, 2026-04-22).
- **v2 Information Security Policy (2026-05-14, this period).**
- **Security Audit Report (2026-05-14, this period).**
- **Security Implementation Plan (2026-05-14, this period).**

---

## 3. Security Audit Highlights (UMDC-AUDIT-2026-02)

Twenty-three (23) findings were identified; the most consequential are summarized below. Full detail in `Documents/Security-Audit-Report.md`.

### CRITICAL (3)
| ID | Title | Status |
|---|---|---|
| F-01 | Inactive-User Login Bypass — `Auth::attempt()` does not check `is_active` | Confirmed exploitable; matches policy RISK-002 |
| F-02 | Broken Logout — GET form to `/login`, no `Auth::logout()` | Confirmed; on a shared POS tablet, the prior cashier's session can be hijacked |
| F-03 | Sensitive PII committed in `users.sql` (real name, email, mobile, bcrypt hash) | Reportable under RA 10173 if repo is or has been public; new RISK-011 |

### HIGH (6)
- **F-04** `APP_DEBUG=true` in `.env.example` (RISK-001 confirmed).
- **F-05** Default seed credentials (`admin@example.com / password`).
- **F-06** `ExportController::wasteLogs` references undefined variables — any call throws a fatal error and leaks a stack trace if F-04 is also present.
- **F-07** No password complexity, no rotation, no lockout (only 5/2-min IP throttle on login).
- **F-08** No live-session check for users deactivated mid-session.
- **F-09** `/recipes/{product}` and `/ingredients/all` reachable by any authenticated role, including cashier (RBAC matrix violation).

### MEDIUM (8) — security headers absent, session cookie flags unset (`SESSION_ENCRYPT=false`, `SESSION_SECURE_COOKIE` unset, `SESSION_SAME_SITE=lax`), 120-minute session lifetime, mutable audit logs, missing upload size/dimension limits, no throttle on writes, no password reset flow, build/dev artifacts in the repo.

### LOW (6) — `LOG_LEVEL=debug` default, no `composer audit` in CI, `role` column is plain string (not ENUM), duplicate `password` in `$fillable`, FK ON DELETE behavior unreviewed, no tests for security-critical paths.

---

## 4. Security Implementation Plan (UMDC-SECPLAN-2026-01)

The plan is organized into **five waves**:

| Wave | Scope | Target SLA | Status |
|---|---|---|---|
| **P0** | Scrub repo of PII and dev artifacts; rotate the exposed admin password; rewrite git history | **Immediate (≤24 h)** | **Not started — BLOCKING** |
| **P1** | Inactive-user fix (F-01), real logout (F-02), production `.env` defaults (F-04), `EnsureUserIsActive` middleware (F-08) | **Before any prod deploy (≤7 d)** | Drafted; awaiting commit |
| **P2** | Seeder hardening, broken export fix, RBAC tightening, security headers middleware, cookie hardening, file upload limits, pre-commit hook for secrets | **≤7 d** | Drafted; awaiting commit |
| **P3** | Failed-login lockout, per-role idle timeout, immutable audit log triggers, write-endpoint throttling, password change flow | **≤30 d** | Specified |
| **P4** | Pest feature tests for every CRITICAL/HIGH fix; `composer audit` + `php artisan test` in deploy gate | **≤30 d, parallel to P3** | Specified |

Each task includes a concrete file path, an exact code snippet, and a verification command. Wave gates require quoted verification output in the commit message.

---

## 5. Current Risks & Mitigations

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Repo public history exposing `users.sql` (RISK-011) | Unknown (depends on remote visibility) | Critical (RA 10173) | Confirm remote visibility; execute P0; notify DPO if public |
| Production deploy with `APP_DEBUG=true` (RISK-001) | High while v1 is in effect | Critical (info disclosure → escalation) | P1-C hardens `.env.example` and `render-start.sh` |
| Deactivated user retains access (RISK-002, RISK-012) | High under v1 | High (financial integrity) | P1-A + P1-B + P1-D, gated by Pest tests in P4 |
| Cashier reading recipes/ingredients (RBAC drift) | Medium | Medium (cost data leak) | P2-D adds role middleware |
| Audit log tampering by Admin role (RISK-003, RISK-004) | Medium | High | P3-C adds DB triggers for append-only |
| Build artifacts leaking dev info | Medium | Low | P0 removes them; pre-commit hook (P2-H) blocks reintroduction |

---

## 6. Schedule & Next Milestones

| Date | Milestone | Owner |
|---|---|---|
| 2026-05-15 | **P0 complete**: repo scrubbed, admin password rotated, hooks installed | Dev team |
| 2026-05-22 | **P1 complete**: 4 critical-path code changes committed and pest-verified | Dev team + ISO |
| 2026-05-29 | **P2 complete**: hardening commits merged | Dev team |
| 2026-06-15 | **P3 + P4 complete**: lockout, idle timeout, audit immutability, full test suite, CI gate | Dev team |
| 2026-06-22 | Re-audit (internal); produce UMDC-AUDIT-2026-03 | ISO |
| 2026-06-30 | Operations Manager sign-off; **production cut-over candidate date** | ISO + Ops Manager |
| 2026-09-30 | First quarterly access-review per §4.10.h | IT Management + ISO |

---

## 7. Open Items Requiring Decisions

1. **Repository remote history** — Was the repo ever public? Answering this triggers (or rules out) the RA 10173 NPC 72-hour clock for F-03. *Owner: ISO. Deadline: today.*
2. **Production hosting** — The `Dockerfile` targets Render; the policy mentions Supabase + GoDaddy. Which is the production target for the cut-over? Affects §4.4 RISK-010 mitigations. *Owner: IT Management.*
3. **Password reset for terminal users** — Anonymous password reset is **out of scope** for shared POS terminals (per audit recommendation). Authenticated self-service password change (P3-E) is in scope. Confirm with Ops Manager.
4. **EXIF stripping on uploads** — Requires Intervention Image dependency. Approve before P2-G ships, or accept residual risk (no EXIF strip; size/MIME/dimension limits only).
5. **Tablet kiosk mode** — POS tablets should run in Android/iPadOS kiosk mode to block escape-to-OS. *Owner: IT Management. Not in software scope but a §4.12 control.*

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
