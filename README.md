# UMDC Dining Center System

Laravel-based web application for the **University of Mindanao Dining Center (UMDC)**, covering five integrated subsystems:

| Code | Subsystem |
|------|-----------|
| POSOTS | Point-of-Sale & Order-Taking System |
| MPCS   | Menu & Pricing Configuration System |
| ISMS   | Inventory & Stock Management System |
| KPMS   | Kitchen Production Management System |
| CVAM   | Cost & Variance Analysis Module |

**Repository:** [github.com/jvoclarit01/University-of-Mindanao-Dining-Center-Remastered](https://github.com/jvoclarit01/University-of-Mindanao-Dining-Center-Remastered)

Security hardening has been completed per **UMDC-SECPLAN-2026-01** (see [`Documents/Security-Implementation-Plan.md`](Documents/Security-Implementation-Plan.md)).

---

## Requirements

- PHP **8.2+**
- Composer 2.x
- Node.js 18+ / npm
- MySQL 8.x (production) or SQLite (local dev/test)

## Setup (local dev)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
git config core.hooksPath .githooks   # enable pre-commit secret scan (UMDC-ISP-2026-02 §4.8)
php artisan serve
```

Combined dev runner (server + queue + Vite):

```bash
composer dev
```

## Tests

```bash
php artisan test                    # full Pest suite
php artisan test --filter Security  # security-only subset
```

---

## Security Posture

Security work is tracked across waves P0 → P4 of the implementation plan:

| Wave | Scope | Status |
|------|-------|--------|
| P0   | Sensitive-file scrub, hardened `.gitignore`, pre-commit secret hook | Done |
| P1   | Reject inactive users at login, real `POST /logout`, hardened env defaults, `EnsureUserIsActive` middleware | Done |
| P2   | Refuse seeder in prod, RBAC on recipe/ingredient reads, `SecureHeaders`, image upload validation | Done |
| P3-A | Account lockout after 5 failed logins (15-min window) | Done |
| P3-B | Per-role idle timeout (cashier 15 min, others 30 min) | Done |
| P3-C | Append-only audit log tables (DB triggers + `ImmutableAuditLog` trait) | Done |
| P3-D | Rate limits on state-changing endpoints (writes 60/min, sensitive 10/min) | Done |
| P3-E | Authenticated password change (12-char min, history of last 5, HIBP `uncompromised()`, session rotation, 90-day rotation middleware) | Done |
| P4   | Pest feature/unit tests (13 tests, 101 assertions), `composer audit` boot gate, CI workflow | Done |

### Known dependency suppression

`composer.json` ignores Packagist advisory **PKSA-z3gr-8qht-p93v** during `composer audit`. The suppression must be re-evaluated whenever the affected package is upgraded, and removed once a fixed version is adopted.

### Relevant artifacts

- [`Documents/Security-Implementation-Plan.md`](Documents/Security-Implementation-Plan.md) — plan of record
- [`VERIFICATION.md`](VERIFICATION.md) — phase verification log
- [`CONTEXT.md`](CONTEXT.md) — security-work context summary

> The full UMDC Information Security Policy and Security Audit Log are kept **out of this repository** by policy. Contact the ISO for access.

## Reporting a Vulnerability

Do **not** open a public issue. Email the project maintainer with reproduction steps and impact assessment. Disclosures are handled per UMDC-ISP-2026-02 §4.13.

## License

The Laravel framework is MIT-licensed. UMDC-specific code is the property of the University of Mindanao Dining Center.
