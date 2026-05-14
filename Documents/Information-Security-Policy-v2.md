# University of Mindanao Dining Center — Information Security Policy

| | |
|---|---|
| **Policy No.** | UMDC-ISP-2026-02 (supersedes UMDC-ISP-2026-01) |
| **Title** | Information Security Policy for the University of Mindanao Dining Center System |
| **Issued by** | College of Computing Education |
| **Owners** | Oclarit, Jan Vincent R.   ·   Gella, Crixa Jane C. |
| **Effective date** | 2026-05-14 |
| **Next review** | 2027-05-14 (or after the next CRITICAL/HIGH finding, whichever is sooner) |
| **Audience** | All UMDC personnel, IT Management, vendors, contractors |
| **Authority** | College of Computing Education, University of Mindanao; satisfies the security obligations of CS20/L (2nd Sem, 2nd Term, S.Y. 2025-2026) |

> **What changed since v1 (2026-04-22):** v2 incorporates the findings of audit **UMDC-AUDIT-2026-02** (2026-05-14). Material changes: (i) the policy now states the live application stack as **Laravel 12, PHP 8.2, MySQL** (the original v1 named Laravel 11; this correction matches `composer.json`); (ii) a new control on **secrets and PII in source control** (RISK-011); (iii) a new control on **logout and session persistence on shared terminals** (RISK-012); (iv) the existing inactive-user-bypass control is hardened with a per-request middleware requirement; (v) the §4.13 remediation timelines are now keyed to CVSS *and* OWASP category to remove ambiguity.

---

## 1.0 Purpose and Benefits

This Information Security Policy defines the **mandatory minimum** information security requirements for the University of Mindanao Dining Center (UMDC) System. Any department or individual may, based on specific operational needs and applicable legal or regulatory requirements, exceed these requirements; however, the minimum levels established herein must be achieved at all times.

This policy is the umbrella document governing all security practices for the UMDC System — a five‑subsystem platform built on **Laravel 12 (with `laravel/framework: ^12.0` per `composer.json`), PHP 8.2, and MySQL**, deployed across POS terminals, inventory workstations, kitchen display screens, and the administrative back‑end of the Matina Campus Dining Center. The system processes 1,000–5,000 financial transactions per day, manages sensitive cost and variance data, and controls access to menu pricing, stock levels, and production records. Unauthorized disclosure, modification, or destruction of any of this data is a direct threat to operational continuity, financial integrity, and the University's reputation.

This policy specifically commits to:

- Protect the **confidentiality, integrity, and availability** of UMDC system data and infrastructure assets.
- Manage security exposure across the five subsystems: **POSOTS, MPCS, ISMS, KPMS, CVAM**.
- Assure a stable, auditable IT environment for a high-volume campus food service operation.
- Detect and respond to incidents involving misuse, loss, or unauthorized disclosure of operational data.
- Detect anomalies such as **unauthorized price modification** or **stock-record tampering**.
- Promote security awareness from cashiers and kitchen staff up to system administrators.

Failure to protect the UMDC System can result in financial leakage via record manipulation, disruption of meal service to thousands of students daily, regulatory non-compliance under **RA 10173 (Data Privacy Act of 2012)**, and reputational harm.

UMDC-AUDIT-2026-02 confirmed (a) the **Inactive‑User Login Bypass** described in RISK-002, (b) the **Security Misconfiguration** described in RISK-001, (c) a **Broken Logout** path on shared POS terminals (new RISK-012), and (d) **PII committed in the repository** (new RISK-011). This policy addresses each within §4.10, §4.11, §4.14, and the expanded risk register in §4.4.

---

## 2.0 Authority

This policy is established under the authority of the College of Computing Education, University of Mindanao, and is maintained by the designated **Information Security Officers (ISO)**: Crixa Jane C. Gella and Jan Vincent R. Oclarit. The ISOs are responsible for enforcement, exception review, and quarterly compliance review.

---

## 3.0 Scope

This policy covers all systems, processes, and data assets for which UMDC holds administrative responsibility, including systems managed or hosted by third parties on its behalf. It addresses all information regardless of form or format created or used in support of UMDC food service activities.

Specifically:

- **All five subsystems:** POSOTS, MPCS, ISMS, KPMS, CVAM.
- **All hardware:** POS tablets, admin workstations, the local PC server, the kitchen display TV, receipt printers, cash drawers.
- **All data stores:** the MySQL production database, audit trail tables (`product_audit_logs`, `ingredient_audit_logs`, `kitchen_production_logs`), exported financial reports, **and the git repository itself**.
- **All software components:** the Laravel 12 / PHP 8.2 application, Composer dependencies, the Dockerfile / Render deployment configuration, cloud-hosted MySQL (Supabase), domain/SSL (GoDaddy).
- **All personnel:** administrators, cashiers, inventory managers, kitchen managers, executive chefs, accountants/auditors, and any third-party contractors.
- **All network infrastructure:** LAN cabling, switches, wireless access points, and any remote access channels.

---

## 4.0 Information Statement

### 4.1 Organizational Security

A. The **UMDC System Administrator**, in coordination with the University's Director of IT Services, serves as the designated ISO and is responsible for ensuring risk-related decisions consider the University's mission and financial integrity.
B. Information security risk decisions must be made between the ISO and the **UMDC Operations Manager**.
C. Although technical functions may be partially fulfilled through third‑party hosting and support (e.g. Supabase, GoDaddy), the University of Mindanao retains overall and ultimate responsibility for the security of all information the system owns or processes.

### 4.2 Functional Responsibilities

Unchanged from v1; see UMDC-ISP-2026-01 §4.2.1–§4.2.5. The functional roles below are reaffirmed:

- **Executive Management** — accept residual risk, allocate budget, comply with breach notification under RA 10173.
- **ISO** — annual CPE, quarterly compliance review, advise on architecture and procurement, escalate unresolved vulnerabilities.
- **IT Management** — implement controls, patch, configure encryption, train technical staff on Laravel/OWASP secure coding.
- **Workforce** — abide by Acceptable Use, report suspected incidents promptly.
- **University CISO / IT Director** — enterprise-level oversight, incident-response coordination, monitor external threat intel for the Laravel/PHP/MySQL ecosystem.

### 4.3 Separation of Duties

a. Separation of duties shall be enforced through the application's RBAC configuration. At minimum:
   - The **Administrator** role (full MPCS and CVAM access) must not be simultaneously assigned to a POSOTS **Cashier**.
   - **Inventory record creation** and **stock-out approval** must not be performed by the same individual without supervisory review.
   - **Price modification** (MPCS) is restricted to Administrator/Manager; not accessible to kitchen staff or cashiers.
   - **CVAM financial reporting** is restricted to management roles and must be separated from front-line transaction entry.
b. Where separation is infeasible: mandatory audit-trail review by a second authorized individual within 24 hours, supervised execution of sensitive operations, and automated alerting for high-risk actions — including **price modifications exceeding 10% of the previous price** and **stock deletions above 20% of the on‑hand quantity**.
c. The audit and approval of security controls must remain independent from the implementation of those controls.

### 4.4 Information Risk Management

Risk assessments are conducted at least annually and on any of: a new feature, a hardware/software change, a hosting migration, a Laravel/PHP version upgrade, or the discovery of a significant vulnerability.

The risk register (v2) is:

| ID | Risk | L / I | Mitigation Refs |
|----|------|-------|-----------------|
| RISK-001 | OWASP A05 — Security Misconfiguration (e.g., `APP_DEBUG=true`, missing security headers, weak session flags) | H / Critical | §4.11, §4.13, §4.14 |
| RISK-002 | Inactive‑User Login Bypass — deactivated accounts able to authenticate | H / High | §4.10 |
| RISK-003 | Unauthorized Price Modification — exploitation of MPCS to alter menu prices fraudulently | M / High | §4.3, §4.10, §4.11 |
| RISK-004 | Inventory Record Tampering — manipulation of ISMS stock-out records to conceal theft/waste | M / High | §4.3, §4.5, §4.11 |
| RISK-005 | SQL Injection against MySQL data stores | M / Critical | §4.11 |
| RISK-006 | Physical theft or unauthorized access to POS hardware | M / Medium | §4.6, §4.9 |
| RISK-007 | Data loss from server failure without adequate backup | L / Critical | §4.14 |
| RISK-008 | XSS via user input fields (product/ingredient names) | M / Medium | §4.11 |
| RISK-009 | Insecure file upload in MPCS (product images) | L / Critical | §4.11 |
| RISK-010 | Third-party hosting / registrar breach (Supabase, GoDaddy) | L / High | §4.4, §4.11 |
| **RISK-011 (NEW)** | **Sensitive Data in Source Control** — PII or secrets committed to the git repository; reportable under RA 10173 if repo is public | M / Critical | §4.5, §4.11.3 (new), §4.8 |
| **RISK-012 (NEW)** | **Broken Logout / Session Persistence on Shared Terminals** — POS tablet remains authenticated after "logout" | H / High | §4.10.e, §4.10.k |

A Plan of Action and Milestones (POA&M) is maintained for every finding and reviewed quarterly; all documentation is retained for a minimum of **three (3) years**.

### 4.5 Information Classification and Handling

Three classification tiers apply (unchanged from v1):

| Tier | Examples | Handling |
|------|----------|----------|
| **CONFIDENTIAL** | Financial cost/variance reports (CVAM), supplier pricing, system credentials, DB connection strings, SSL private keys, **bcrypt password hashes** | Encrypted at rest and in transit; access strictly limited to Administrator/Manager; never committed to source control |
| **INTERNAL USE ONLY** | Menu pricing (MPCS), inventory stock levels (ISMS), POS transactions, kitchen production logs (KPMS), audit trails, user account details | Accessible only via RBAC; not transmitted over unencrypted channels |
| **PUBLIC** | Item availability shown to customers at the POS | May be displayed without restriction; reviewed by management before publication |

New v2 rule: **CONFIDENTIAL and INTERNAL USE ONLY data must never be committed to the git repository.** A pre-commit hook (see §4.11.3) shall scan for these patterns.

### 4.6 IT Asset Management

Asset inventory (POS tablets, kitchen TV, local PC server, LAN, cloud services, application software) is maintained and reviewed quarterly. Asset records include name, version/model, network/MAC address, location, custodian. Unsupported software is flagged for immediate upgrade. End-of-life assets are sanitized per the Sanitization/Secure Disposal Standard.

### 4.7 Personnel Security

a. General security awareness training within **30 days** of hire; role-specific training before access is granted.
b. Annual reinforcement, tracked by IT Management.
c. Signed acknowledgment of the UM Acceptable Use of IT Resources Policy.
d. Access granted under **least privilege** per the §4.10 RBAC matrix.
e. Suitability checks for CONFIDENTIAL access (CVAM, MPCS, ISMS).
f. On separation: hardware returned; **all accounts disabled within 1 business day**; ISO notified. The application MUST enforce this via the live-session check in §4.10.

### 4.8 Cyber Incident Management

a. The System Administrator maintains an Incident Response Plan.
b. All suspected incidents — unauthorized login attempts, unexplained price changes, anomalous inventory deductions, CVAM discrepancies, **commits containing PII or credentials** — must be reported to the Operations Manager and ISO immediately.
c. Severity classification & response targets:

| Severity | Description | UMDC example | Response |
|---|---|---|---|
| CRITICAL | Mass data breach or system-down event | Active ransomware; full DB exfiltration; commit of CONFIDENTIAL data to a public repo | < 1 hour; escalate to CISO and University President |
| HIGH | Significant breach or integrity failure with financial impact | Inactive-user login bypass exploited; broken logout exploited on a shared terminal | Contain within 4 hours |
| MEDIUM | Control failure with escalation potential | OWASP misconfiguration discovered; spike in failed logins | Investigate within 24 hours |
| LOW | Anomaly with no confirmed breach | Single failed login; minor audit-trail discrepancy | Investigate within 72 hours |

d. Root cause analysis (RCA) required within **5 business days** for CRITICAL and HIGH.
e. **RA 10173 breach** notifications: University Data Protection Officer notified immediately; National Privacy Commission notified within **72 hours**.

### 4.9 Physical and Environmental Security

Server room, POS stations, and the kitchen display area have defined physical perimeters with access controls. POS tablets are tethered (cable lock) and run in protective cases; the kitchen display is IP54-rated. USB ports on workstations are disabled or restricted. Visitor logs are maintained for the server room.

### 4.10 Account Management and Access Control

a. Every account has an assigned individual or role responsible for it. IT Management provisions accounts; the Operations Manager approves new accounts or access elevation.
b. **No shared accounts**, except a read-only service account for the kitchen display (KPMS) used solely for the public queue view, with no write privileges.
c. **RBAC matrix** (unchanged from v1, restated for clarity):

| Role | POSOTS | MPCS | ISMS | KPMS | CVAM |
|------|--------|------|------|------|------|
| Administrator / Manager | Full | Full | Full | Full | Full |
| Cashier | Full | Read | None | None | None |
| Inventory Manager | None | None | Full | None | None |
| Kitchen Manager / Chef | None | None | Read (Stock-Out only) | Full | None |
| Accountant / Auditor | Read | Read | Read | Read | Full |

   v2 clarification: read-only access to the `/recipes/{product}` and `/ingredients/all` endpoints is restricted to Admin, Inventory Manager, and Kitchen Manager. Cashiers must not reach them. Implemented in `routes/web.php` (the two endpoints are now inside `role:admin,inventory_manager,kitchen_manager`) and verified by `tests/Feature/Security/RbacEnforcementTest.php`.

d. **CRITICAL CONTROL — Inactive-User & Live-Session Enforcement (RISK-002, RISK-012).** Prior to any production deployment, all four of the following MUST be implemented and tested:

   1. The login controller MUST explicitly check `is_active === true` **before** issuing a session, rejecting otherwise with a generic "Invalid email or password" message (no enumeration).
   2. A `web` middleware (`EnsureUserIsActive`) MUST run on every authenticated request; if `is_active === false`, it MUST call `Auth::logout()`, invalidate the session, regenerate the CSRF token, and redirect to login.
   3. Account deactivation by an Administrator MUST mark all the user's active sessions for invalidation (e.g., delete rows from the `sessions` table where `user_id = X`).
   4. **A real `POST /logout` route exists**, calls `Auth::logout()`, calls `session()->invalidate()` and `session()->regenerateToken()`, and is invoked from a CSRF-protected POST form. The previous "logout-as-GET-to-login" pattern is prohibited.

   These controls are covered by the following automated feature tests, which are gating for any release:
   - `tests/Feature/Auth/InactiveLoginBlockedTest.php` — confirms a deactivated user cannot log in and that failure messages do not disclose which condition failed.
   - `tests/Feature/Auth/DeactivatedSessionInvalidatedTest.php` — confirms a user deactivated mid-session is logged out on the next request.
   - `tests/Feature/Auth/LogoutInvalidatesSessionTest.php` — confirms `POST /logout` invalidates the session, that GET is rejected, and that the route requires authentication.

e. **Idle session limits**:
   - Administrator / CVAM / MPCS roles: **30 minutes** — enforced today by `SESSION_LIFETIME=30` in `.env.example` and `production.env.example`.
   - POSOTS cashier terminals: **15 minutes** — pending the `ScopedIdleTimeout` middleware (UMDC-SECPLAN-2026-01 P3-B). Until that ships, cashier terminals inherit the 30-minute cap; this is a recorded residual risk reviewed quarterly.
   - Session lock or blank screen during idle period; re-authentication required to resume.

f. **Password policy** (enforced via Laravel's `Password` rule and a custom rule for history):
   - Minimum **12** characters.
   - Mix of uppercase, lowercase, digits, special characters.
   - Stored using **bcrypt** with cost ≥ **12** (already true in `config/hashing.php` and `BCRYPT_ROUNDS=12`).
  - **No static default passwords.** The seeder (`database/seeders/DatabaseSeeder.php`) refuses to run when `APP_ENV=production` and generates a fresh 32-character hex bootstrap password per run (printed once to the operator console). The user factory (`database/factories/UserFactory.php`) uses an explicitly-labeled `factory-fixture-only` password for automated tests and is not used by the seeder.
   - Rotation every **90 days** (tracked via `password_changed_at`).
   - History — last **5** passwords disallowed.
   - Lockout after **5** consecutive failed attempts → 15-minute lock or manual unlock.

g. Credentials must not be stored on paper, plaintext files, browsers, or any unencrypted digital form. An approved password manager is required.
h. Access rights reviewed quarterly by IT Management and the ISO. Revocation within **1 business day** of role change or separation.
i. Privileged accounts must not be used for routine tasks; a separate non-privileged account is required.
j. **Logon banner** on the login screen: "This system is for authorized UMDC business use only. Activity is monitored and logged."
k. Remote administration is pre-authorized by the Operations Manager and ISO, conducted over an encrypted VPN tunnel, and logged.

### 4.11 Systems Security

#### 4.11.1 Secure Coding Requirements (Laravel 12 / PHP 8.2)

- **SQL injection:** Eloquent ORM and the parameterized Query Builder only. Raw SQL with user-supplied values is prohibited. `DB::raw` may be used for static SQL fragments only; user-supplied values must be passed via bindings. (Mitigates RISK-005.)
- **XSS:** All user-supplied data rendered in Blade templates must use `{{ }}`. `{!! !!}` is permitted **only** for values originating from constant arrays defined in the same view. (Mitigates RISK-008.)
- **CSRF:** Laravel's CSRF middleware remains enabled for all state-changing routes. **The logout route MUST be POST and CSRF-protected.**
- **File uploads (MPCS images):** allowlist MIME types `image/jpeg`, `image/png`; enforce `max:2048` KB; enforce `dimensions:min_width=64,min_height=64,max_width=2400,max_height=2400`; rename to a random filename via `store()`; strip EXIF before save. Implemented in `ProductController::store()` and `ProductController::update()` as of revision 2.2; EXIF stripping is the only remaining open item and is deferred pending dependency approval. (Mitigates RISK-009.)
- **Security misconfiguration (RISK-001):**
  - `APP_DEBUG=false` and `APP_ENV=production` in production env. The deployment entrypoint `render-start.sh` exits with code 1 if `APP_DEBUG=true` while `APP_ENV=production`, and refuses to start if `APP_KEY` is empty. A `production.env.example` template at the repository root documents the required values.
  - Stack traces and detailed errors never reach end users.
  - **Security headers** are set by `App\Http\Middleware\SecureHeaders`, registered on the `web` middleware group in `bootstrap/app.php`: `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()`, `Strict-Transport-Security: max-age=15552000; includeSubDomains` (only over HTTPS), `Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com 'unsafe-inline'; font-src 'self' https://cdnjs.cloudflare.com data:; script-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'`. Tightening the `'unsafe-inline'` carve-out to nonces is a P3 task. Verified by `tests/Feature/Security/SecureHeadersTest.php`.
  - A signed production deployment checklist must accompany every release.
- **Session & cookie security:** `SESSION_DRIVER=database`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=strict`, `http_only=true` (default). Cookie name from `APP_NAME` is acceptable.
- **Dependency security:** `composer audit` runs in `render-start.sh` on every deploy. Findings are logged at WARN level so the ISO weekly audit review (§4.14.1) surfaces them; CRITICAL findings additionally trigger the response in §4.13.d.
- **Rate limiting:** `POST /login` keeps `throttle:5,2`. State-changing endpoints (`/products`, `/ingredients/stock-*`, `/kitchen/*`, `/recipes/*`) carry `throttle:60,1`. Bulk price/stock-delete endpoints carry `throttle:10,1` and trigger an audit-channel WARN when the threshold of §4.3.b is breached.

#### 4.11.2 Network Systems

a. Connections between the local server, POS terminals, kitchen display, and cloud hosting are authorized and protected.
b. The LAN implements tiered segmentation: POS segment ↔ admin segment ↔ kitchen segment; the server is behind a NAT/firewall boundary.
c. All web traffic is encrypted using **TLS 1.2 or higher**. Certificate renewal and validity are monitored.
d. Network-level auth (WPA3 for wireless).
e. Traffic capture is restricted to authorized IT staff.
f. Risk assessment precedes any wireless or topology change.

#### 4.11.3 Secrets and Source Control (NEW in v2 — RISK-011)

a. **No CONFIDENTIAL data ever in source control.** Specifically forbidden in the repository: database dumps containing real user data, bcrypt password hashes for real accounts, API keys, OAuth client secrets, private keys, `.env` files, exported financial reports, exported CSVs of audit logs.
b. **`.gitignore` MUST exclude** at minimum: `.env`, `.env.*` (except `.env.example` with placeholder values), `*.sql`, `*.pem`, `*.key`, `storage/*.key`, `auth.json`, `build_output.txt`, `migrate_output.txt`, `fix_db.php`, `_*.txt`, `Documents/_*.txt`.
c. **A pre-commit hook** lives at `.githooks/pre-commit` (POSIX shell) and is activated per-clone with `git config core.hooksPath .githooks`. It scans staged content for: bcrypt hashes (`\$2[ayb]\$\d{2}\$`), PEM private keys, AWS access keys (`AKIA[0-9A-Z]{16}`), and hardcoded `(password|secret|api_key)='…'` assignments of six characters or more. It also rejects staged files named `users.sql`, `fix_db.php`, `build_output.txt`, `migrate_output.txt`, `.env`, `.env.production`, `.env.backup`, or `auth.json`. The four canonical security documents in `Documents/` are allowlisted (they reference these patterns by name as examples). The commit is blocked on a match; bypassing the hook with `--no-verify` is a logged security event (§4.14.1) and requires written ISO justification.
d. **On discovery of committed secrets:** treat as a CRITICAL incident under §4.8. Rotate the affected credential immediately; rewrite git history with `git filter-repo`; notify the ISO.
e. Adhoc database fix scripts (e.g., `fix_db.php`) are prohibited from the working tree. Schema corrections must be expressed as migrations.

### 4.12 Collaborative Computing Devices

- Kitchen display (Android Smart TV) must disable ADB and remote debugging in production.
- POS tablets must engage a screen lock when idle and must not permit unattended unlocked operation.
- A physical disconnect (power / network) must be available for the kitchen display in case of emergency.

### 4.13 Vulnerability Management

a. All components scanned for vulnerabilities before each production deployment and at minimum **quarterly** thereafter. The CI pipeline runs `composer audit` and an SCA scan on every push to `main`.
b. Penetration tests at minimum **annually**, mandatory for POSOTS and MPCS.
c. Penetration tests are pre-authorized by the ISO; the University CISO is notified in advance.
d. Remediation timelines (CVSS × OWASP):

| CVSS Severity | Example | Required SLA |
|---------------|---------|--------------|
| Critical (9.0–10.0) | RCE via file upload; full auth bypass; CONFIDENTIAL data in public repo | Patch **within 24 hours** OR apply compensating control immediately; escalate to CISO |
| High (7.0–8.9) | Inactive-user login bypass; SQLi in a query parameter; broken logout on shared terminal; OWASP A05 misconfig in production | Patch within **7 calendar days** |
| Medium (4.0–6.9) | XSS in product name field; outdated dependency with known CVE; weak session flags | Patch within **30 calendar days** |
| Low (0.1–3.9) | Missing response header; minor info disclosure | Patch within **90 calendar days** |

e. Every finding tracked in a POA&M reviewed by the ISO.
f. Vulnerabilities in third-party hosted components (Supabase, GoDaddy) are coordinated with the vendor and recorded in the service agreement.

### 4.14 Operations Security

#### 4.14.1 Security Logging and Monitoring

- **Authentication events:** all login attempts (success/fail), session creations and terminations, account lockouts — with timestamp, user ID, source IP, and user agent.
- **Data modification audit trails:** every create/update/delete on products, ingredients, transactions, kitchen production logs generates an audit entry with user ID, action, old/new values, timestamp. **Audit log tables (`product_audit_logs`, `ingredient_audit_logs`, `kitchen_production_logs`) MUST be append-only** at the database layer (via `BEFORE UPDATE`/`BEFORE DELETE` triggers or equivalent observer enforcement).
- **Privileged actions:** Admin actions — user provisioning, RBAC change, CVAM export — are logged.
- **Application errors:** PHP/Laravel errors go to a centralized file outside the web root. Errors never reach end users.

Audit logs are reviewed by the ISO at least **weekly**. Anomalies (repeated failed logins, off-hours price modifications, bulk inventory deletions, **commits containing PII patterns**) trigger immediate investigation. **Audit log retention: minimum one (1) year**; auth event logs and CVAM export logs retained **three (3) years**.

#### 4.14.2 Business Continuity and Disaster Recovery

- **Backups:** full daily MySQL backup after operating hours; incremental every 4 hours during operating hours. Backups encrypted at rest, stored on-site and off-site.
- **RTO:** 4 hours. Manual paper fallback procedures activate during the recovery window.
- **RPO:** ≤ 4 hours of data loss.
- **Backup testing:** quarterly restoration test; documented and reviewed by the ISO. Separation of duties enforced (backup operator ≠ restoration verifier).
- **Offline functionality:** POSOTS "Store and Forward" tested monthly.
- **Continuity procedures:** paper-based fallback documented and rehearsed annually.

Subsystem criticality (most → least): POSOTS → ISMS → KPMS → MPCS → CVAM.

---

## 5.0 Compliance

This policy takes effect on the date of issuance. Compliance is required of all UMDC personnel, IT Management, and applicable third parties.

**Exception requests** must be submitted in writing to the ISO and identify (a) the specific clause, (b) the reason, (c) the compensating controls in place, (d) the timeline to achieve full compliance. Exceptions for CRITICAL or HIGH residual risk require additional written approval from the University CISO.

**Non-compliance** may result in disciplinary action up to and including termination of employment or contract, suspension of system access, and referral to relevant authorities. Non-compliance causing a personal data breach may constitute a violation of RA 10173 with additional legal consequences.

---

## 6.0 Definitions

| Term | Definition |
|---|---|
| UMDC System | The five-subsystem platform (POSOTS, MPCS, ISMS, KPMS, CVAM) built on Laravel 12 / PHP 8.2 / MySQL |
| POSOTS | Point of Sale and Order Taking System |
| MPCS | Menu and Pricing Configuration System |
| ISMS | Inventory and Stock Management System |
| KPMS | Kitchen Production Management System |
| CVAM | Cost and Variance Analysis Module |
| ISO | Information Security Officer |
| CISO | Chief Information Security Officer / University IT Director |
| RBAC | Role-Based Access Control |
| POA&M | Plan of Action and Milestones |
| RTO / RPO | Recovery Time Objective / Recovery Point Objective |
| OWASP A05:2021 | Security Misconfiguration |
| RA 10173 | Republic Act 10173 — Data Privacy Act of 2012 |

---

## 7.0 Contact Information

Submit all inquiries and enhancement requests to:

> University of Mindanao Dining Center, Davao City, Philippines
> Attention: Dining Center Manager / UMDCS Development Team
> ISO contact: Oclarit, Jan Vincent R. / Gella, Crixa Jane C.

---

## 8.0 Related Documents

- **RA 10173 (Data Privacy Act of 2012)** — the primary Philippine legal framework for collection and processing of personal data.
- **UM Student Handbook — Acceptable Use of IT Resources**.
- **UMDCS Software Requirement Specifications (Milestones 1–11)** — `Documents/University of Mindanao Dining Center System.pdf`.
- **UMDC-AUDIT-2026-02** — Security Audit Report (`Documents/Security-Audit-Report.md`).
- **UMDC-SECPLAN-2026-01** — Security Implementation Plan (`Documents/Security-Implementation-Plan.md`).
- **`production.env.example`** — production environment template (repo root); copied to `.env` on the production host with secret values filled in.
- **`.githooks/pre-commit`** and **`.githooks/README.md`** — pre-commit secret scanner (§4.11.3.c).
- **ISO/IEC 27001:2022** — ISMS best practices.
- **NIST SP 800-53** — Least Privilege & Incident Response.
- **UMDC Operational Manual** — manual procedures for inventory and cashiering (paper fallback).

---

## 9.0 Revision History

| Date | Version | Description | Reviewer |
|---|---|---|---|
| 2026-04-22 | 1.0 | Initial draft of Information Security Policy | Gella, Oclarit |
| 2026-05-14 | 2.0 | Adds RISK-011 (PII in source control), RISK-012 (Broken Logout), §4.11.3 (Secrets and Source Control), tightened §4.10.d (Inactive-User & Live-Session), corrected framework version to Laravel 12, sharpened §4.13 SLA table | Gella, Oclarit |
| 2026-05-15 | 2.1 | Implementation pass on the `security_implementation` branch (P0 + P1). §4.10.d now names the three Pest tests that gate the control (committed in `tests/Feature/Auth/`). §4.10.e records that the 15-minute cashier cap is a residual gap until P3-B ships. §4.11.1 notes that `render-start.sh` enforces the `APP_DEBUG`/`APP_KEY`/`composer audit` deploy gates and references `production.env.example`. §4.11.3.c documents the actual hook path (`.githooks/pre-commit`), activation command, and allowlist behavior. §8.0 adds `production.env.example` and `.githooks/` to Related Documents. | Gella, Oclarit |
| **2026-05-15** | **2.2** | Wave P2 landed on the `security_implementation` branch. §4.10.c now references the implementing route group and the `RbacEnforcementTest` that pins it (F-09). §4.10.f explicitly forbids static default passwords and points at the hardened seeder + factory (F-05). §4.11.1 — file upload section now states the limits are implemented in `ProductController` (F-14), and the security-headers paragraph names the `SecureHeaders` middleware, lists every header it emits, and references `SecureHeadersTest` (F-10). The `ExportController::wasteLogs` runtime crash (F-06) was repaired in the same wave; no policy clause needed a wording change because the broken state never matched the policy's stated behavior. | Gella, Oclarit |

*End of Policy UMDC-ISP-2026-02.*
