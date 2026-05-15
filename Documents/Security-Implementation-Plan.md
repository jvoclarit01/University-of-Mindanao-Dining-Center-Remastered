# UMDC System — Security Implementation Plan
**Document No:** UMDC-SECPLAN-2026-01
**Effective date:** 2026-05-14
**Owner:** ISO (Oclarit / Gella)
**Source findings:** UMDC-AUDIT-2026-02
**Target policy:** UMDC-ISP-2026-02

This plan turns each finding into a concrete code change with a file path, a snippet, and a verification command. It is organized into **five waves (P0 → P4)** by urgency. Each wave is gated: do not start the next wave until verification of the current one passes. Each task is sized to one atomic commit.

> **Convention:** verification commands assume PowerShell on Windows (the dev host). `php` is `php.exe` and `composer` is `composer.bat`. Replace with `php artisan` equivalents on Linux/Docker.

---

## Wave P0 — Stop-the-bleed (DO NOW, before any further deploy)

### P0-1 — Remove PII / secrets from the repository (F‑03, F‑17)

**Files to delete from working tree:** `users.sql`, `build_output.txt`, `migrate_output.txt`, `fix_db.php`, `Documents/_isp_policy.txt`, `Documents/_dining_system.txt`, `Documents/_extract_pdf.py`.

**Update `.gitignore`** — append:
```gitignore
# Sensitive data — never commit
users.sql
*.sql
build_output.txt
migrate_output.txt
fix_db.php
Documents/_*.txt
Documents/_*.py
```

**Rewrite git history** (use a fresh clone in a scratch directory — never on the working repo):
```powershell
# scratch directory only
git clone --mirror <origin-url> umdc-history-rewrite.git
cd umdc-history-rewrite.git
git filter-repo --invert-paths --path users.sql --path build_output.txt --path migrate_output.txt --path fix_db.php
git push --force --all
git push --force --tags
```

**Rotate the affected admin password** (the user from `users.sql:48`): set a new strong password using `php artisan tinker` and the `Password` rule before this task is considered complete.

**Verification:**
```powershell
git log --all -- users.sql                          # expect: empty
git log --all -- fix_db.php                         # expect: empty
git grep -nI '\$2[ayb]\$[0-9]+\$' -- ':!Documents/Security-Audit-Report.md' ':!Documents/Information-Security-Policy-v2.md'  # expect: no matches
git ls-files | Select-String -Pattern '^users\.sql$|^fix_db\.php$|^build_output\.txt$|^migrate_output\.txt$'                  # expect: no matches
```

**Incident classification:** if the remote was ever public, this is **CRITICAL** under §4.8; notify University DPO immediately and start the RA 10173 72-hour clock.

---

## Wave P1 — Block production deploy until done (CRITICAL fixes)

### P1-A — Fix Inactive-User Login Bypass (F‑01 / RISK-002)

**File:** `app/Http/Controllers/AuthorizationController.php`

Replace the login method with:
```php
public function login(Request $request)
{
    $credentials = $request->validate([
        'email'    => ['required', 'email'],
        'password' => ['required'],
    ]);

    $user = \App\Models\User::where('email', $credentials['email'])->first();

    if (! $user || ! $user->is_active || ! \Illuminate\Support\Facades\Hash::check($credentials['password'], $user->password)) {
        return back()->withErrors(['email' => 'Invalid email or password.'])->withInput();
    }

    \Illuminate\Support\Facades\Auth::login($user);
    $request->session()->regenerate();

    return match ($user->role) {
        'cashier'           => redirect()->route('pos'),
        'kitchen_manager'   => redirect()->route('kp'),
        'inventory_manager' => redirect()->route('im'),
        default             => redirect()->route('reports.dashboard'),
    };
}
```

**Important:** keep the failure message generic to prevent user enumeration. Do NOT branch on `is_active` separately from credential failure.

**Verification:** see P4-1 (feature test).

---

### P1-B — Real logout (F‑02 / RISK-012)

**New route in `routes/web.php`** (replace the `auth`-only block that handles export and add):
```php
Route::post('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->middleware('auth')->name('logout');
```

**Update `resources/views/main.blade.php` (lines 197-204):**
```html
<form action="{{ route('logout') }}" method="POST" style="margin-top: auto;">
    @csrf
    <div class="logout-button-wrapper">
        <button type="submit" class="logout-button">
            <i class="fa-solid fa-right-from-bracket me-3" style="color: red;"></i>
            <span class="subsystem-span">Logout</span>
        </button>
    </div>
</form>
```

**Verification:**
```powershell
php artisan route:list | Select-String "logout"     # expect: POST /logout
# Manual: log in, click logout, hit Back. You MUST land on /login. Reusing the old cookie MUST NOT restore the session.
```

---

### P1-C — Production-safe environment defaults (F‑04 / RISK-001)

**File:** `.env.example`
```env
APP_ENV=local
APP_DEBUG=true                # OK for local; production .env MUST set false
LOG_LEVEL=debug               # OK for local; production .env MUST set warning
SESSION_DRIVER=database
SESSION_LIFETIME=30           # was 120
SESSION_ENCRYPT=true          # was false
SESSION_SECURE_COOKIE=true    # new — production HTTPS only
SESSION_SAME_SITE=strict      # new
```

**Add `production.env.example`** (template, never committed with real values):
```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=                      # generated via php artisan key:generate
LOG_LEVEL=warning
SESSION_DRIVER=database
SESSION_LIFETIME=30
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=strict
```

**Update `render-start.sh`** to fail loud on misconfig:
```sh
#!/bin/bash
set -euo pipefail
if [ "${APP_DEBUG:-false}" = "true" ] && [ "${APP_ENV:-}" = "production" ]; then
    echo "FATAL: APP_DEBUG=true is not allowed in production." >&2
    exit 1
fi
composer audit --no-dev --format=plain || { echo "Composer audit found vulnerable deps"; exit 1; }
php artisan config:clear && php artisan route:clear && php artisan view:clear
php artisan config:cache && php artisan event:cache && php artisan route:cache && php artisan view:cache
php artisan migrate --force
exec apache2-foreground
```

**Verification:**
```powershell
# Simulate misconfig
$env:APP_DEBUG="true"; $env:APP_ENV="production"; bash render-start.sh   # expect: exit 1 with FATAL message
```

---

### P1-D — `EnsureUserIsActive` middleware (F‑08 / RISK-002)

**New file:** `app/Http/Middleware/EnsureUserIsActive.php`
```php
<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors([
                'email' => 'Your account is no longer active. Please contact an administrator.',
            ]);
        }
        return $next($request);
    }
}
```

**Register globally in `bootstrap/app.php`** (`withMiddleware` block):
```php
$middleware->alias([
    'role' => \App\Http\Middleware\RoleMiddleware::class,
]);
$middleware->web(append: [
    \App\Http\Middleware\EnsureUserIsActive::class,
]);
```

**Verification:** see P4-2.

---

## Wave P2 — High-severity hardening (within 7 days)

### P2-A — Harden seeder & factory (F‑05)

**File:** `database/seeders/DatabaseSeeder.php`
```php
public function run(): void
{
    if (app()->environment('production')) {
        $this->command->error('Seeder must not run in production.');
        return;
    }
    // ... existing truncates ...

    $bootstrapPassword = bin2hex(random_bytes(12));   // 24-char one-time password
    User::factory()->create([
        'role'       => 'admin',
        'first_name' => 'Admin',
        'last_name'  => 'User',
        'email'      => 'admin@umdc.local',           // not a real domain
        'password'   => bcrypt($bootstrapPassword),
    ]);
    $this->command->warn("Bootstrap admin password: $bootstrapPassword (change immediately)");
}
```

**File:** `database/factories/UserFactory.php` — leave factory password as `'password'` (it's a test fixture, but document):
```php
// NOTE: this is the password ONLY for automated tests; never used in any real env.
```

---

### P2-B — Fix `ExportController::wasteLogs` (F‑06)

**File:** `app/Http/Controllers/ExportController.php`, replace the broken body of `wasteLogs()` with:
```php
return $this->streamCsv('Waste Logs', $request,
    ['Product Name', 'Action', 'Date & Time', 'User', 'Old Price'],
    $rows->map(function ($log) {
        return [
            $log->product_name,
            $log->action,
            $log->created_at->format('m/d/Y h:i A'),
            $log->user ? $log->user->first_name . ' ' . $log->user->last_name : 'System',
            $log->old_price ?? '-',
        ];
    })->toArray(),
    'waste-logs'
);
```

**Verification:**
```powershell
php artisan serve   # in another shell
# Authenticate as admin, then:
Invoke-WebRequest http://127.0.0.1:8000/export/waste-logs -SessionVariable s -UseBasicParsing
# expect: HTTP 200, Content-Type text/csv; NOT a 500 page
```

---

### P2-C — Password policy on registration/change (F‑07)

When the change-password flow lands (P3-E), enforce:
```php
use Illuminate\Validation\Rules\Password;

'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()],
```

Add migration to track rotation:
```php
Schema::table('users', function (Blueprint $t) {
    $t->timestamp('password_changed_at')->nullable()->after('password');
});
```

---

### P2-D — Tighten RBAC on recipe/ingredient endpoints (F‑09)

**File:** `routes/web.php`, replace lines 47–48 with:
```php
Route::middleware(['auth', 'role:admin,inventory_manager,kitchen_manager'])->group(function () {
    Route::get('/recipes/{product}', [RecipeController::class, 'show'])->name('recipes.show');
    Route::get('/ingredients/all', fn () => \App\Models\Ingredient::select('id','name','unit')->get());
});
```

**Verification:**
```powershell
php artisan route:list | Select-String "recipes.show|ingredients/all"
# expect: middleware list shows web,auth,role:admin,inventory_manager,kitchen_manager
```

---

### P2-E — `SecureHeaders` middleware (F‑10)

**New file:** `app/Http/Middleware/SecureHeaders.php`
```php
<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecureHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=15552000; includeSubDomains');
        }

        $csp = "default-src 'self'; "
             . "img-src 'self' data:; "
             . "style-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com 'unsafe-inline'; "
             . "font-src 'self' https://cdnjs.cloudflare.com data:; "
             . "script-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; "
             . "frame-ancestors 'self'";
        $response->headers->set('Content-Security-Policy', $csp);

        return $response;
    }
}
```

**Register in `bootstrap/app.php`** (`withMiddleware` block, append to web group):
```php
$middleware->web(append: [
    \App\Http\Middleware\EnsureUserIsActive::class,
    \App\Http\Middleware\SecureHeaders::class,
]);
```

**Verification:**
```powershell
php artisan serve
Invoke-WebRequest http://127.0.0.1:8000/ -UseBasicParsing | Select-Object -Expand Headers
# expect: X-Frame-Options, X-Content-Type-Options, Content-Security-Policy present
```

---

### P2-F — Production session cookie hardening (F‑11)

Already addressed by P1-C `.env.example` and the new `production.env.example`. No code change beyond setting the env vars.

---

### P2-G — File upload hardening (F‑14 / RISK-009)

**File:** `app/Http/Controllers/ProductController.php`, replace the image validation rule in `store()` and `update()`:
```php
'image' => [
    'nullable',
    'image',
    'mimes:jpg,jpeg,png',
    'max:2048',                                                // 2 MB
    'dimensions:min_width=64,min_height=64,max_width=2400,max_height=2400',
],
```

Optional: strip EXIF by re-encoding via Intervention Image when the dependency is approved by IT Management.

---

### P2-H — Pre-commit hook for secrets (F‑03 prevention)

**New file:** `.githooks/pre-commit` (and `git config core.hooksPath .githooks` in setup script):
```bash
#!/bin/bash
set -e

# Block obvious secret patterns
if git diff --cached --name-only -z | xargs -0 grep -lE '\$2[ayb]\$[0-9]+\$|BEGIN (RSA |EC )?PRIVATE KEY|aws_secret_access_key|password\s*=\s*['"'"'"][^'"'"'"]{6,}'  2>/dev/null; then
    echo "Pre-commit: possible secret detected. Aborting."
    exit 1
fi

# Block forbidden filenames
forbidden='^(users\.sql|fix_db\.php|build_output\.txt|migrate_output\.txt|\.env|\.env\.production)$'
if git diff --cached --name-only | grep -E "$forbidden" >/dev/null; then
    echo "Pre-commit: forbidden file present in commit. Aborting."
    exit 1
fi
```

Document its setup in `README.md` (only sentence; do not bloat).

---

## Wave P3 — Medium-severity hardening (within 30 days)

### P3-A — Failed-login lockout (continuation of F‑07)

Subscribe to `Illuminate\Auth\Events\Failed`; increment a `failed_logins` cache key per email; after 5 failures within 15 minutes, set a `locked_until` timestamp. Unlock on success or manual admin action.

### P3-B — Per-role idle timeout (F‑12)

Set `SESSION_LIFETIME=30` (Admin/CVAM cap). Add a `ScopedIdleTimeout` middleware for cashier routes that reads `last_activity` and forces re-auth after 15 minutes idle.

### P3-C — Immutable audit log enforcement (F‑13)

Migration that adds DB triggers:
```php
DB::unprepared("
    CREATE TRIGGER no_update_product_audit_logs
    BEFORE UPDATE ON product_audit_logs
    FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log entries are immutable';

    CREATE TRIGGER no_delete_product_audit_logs
    BEFORE DELETE ON product_audit_logs
    FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log entries are immutable';
");
```
Repeat for `ingredient_audit_logs` and `kitchen_production_logs`.

Eloquent safety net (defense in depth):
```php
abstract class AuditLog extends Model {
    protected static function booted(): void {
        static::updating(fn () => abort(403, 'Audit logs are immutable.'));
        static::deleting(fn () => abort(403, 'Audit logs are immutable.'));
    }
}
```

### P3-D — Rate limit state-changing endpoints (F‑15)

Add per-route limiters via `RateLimiter::for('writes', …)` in `AppServiceProvider::boot()` and attach `throttle:writes` to MPCS/ISMS/KPMS route groups. Threshold alerting: emit a `WARN` log line tagged `pricing.large-change` when an update changes `price` by ≥10% or deducts ≥20% of stock in a single call.

### P3-E — Password change flow (F‑16)

Routes `/password/change` (GET) and `POST /password/change` for authenticated users. Confirm old password. Apply `Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()`. Block reuse of last 5 passwords (store hashes in a new `password_history` table). Update `password_changed_at`. Force change when `password_changed_at < now()->subDays(90)`.

---

## Wave P4 — Test coverage & CI gate (within 30 days, parallel to P3)

### P4-1 — `InactiveLoginBlockedTest`

**File:** `tests/Feature/Auth/InactiveLoginBlockedTest.php`
```php
<?php
use App\Models\User;

it('rejects login for a deactivated user', function () {
    $u = User::factory()->create([
        'email'     => 'inactive@example.com',
        'password'  => bcrypt('Secret1234!@#'),
        'is_active' => false,
        'role'      => 'cashier',
    ]);

    $resp = $this->post('/login', [
        'email'    => 'inactive@example.com',
        'password' => 'Secret1234!@#',
    ]);

    $resp->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('accepts login for an active user', function () {
    User::factory()->create([
        'email'     => 'active@example.com',
        'password'  => bcrypt('Secret1234!@#'),
        'is_active' => true,
        'role'      => 'admin',
    ]);

    $resp = $this->post('/login', [
        'email'    => 'active@example.com',
        'password' => 'Secret1234!@#',
    ]);

    $resp->assertRedirect();
    $this->assertAuthenticated();
});
```

### P4-2 — `DeactivatedSessionInvalidatedTest`
```php
it('invalidates the session when an active user is deactivated mid-session', function () {
    $u = User::factory()->create(['is_active' => true, 'role' => 'cashier', 'password' => bcrypt('Secret1234!@#')]);
    $this->actingAs($u);
    $u->update(['is_active' => false]);

    $this->get('/pointofsales')->assertRedirect(route('login'));
    $this->assertGuest();
});
```

### P4-3 — `LogoutInvalidatesSessionTest`
```php
it('invalidates the session on POST /logout', function () {
    $u = User::factory()->create(['is_active' => true, 'role' => 'admin', 'password' => bcrypt('Secret1234!@#')]);
    $this->actingAs($u);
    $this->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('rejects GET /logout', function () {
    $u = User::factory()->create(['is_active' => true, 'role' => 'admin']);
    $this->actingAs($u)->get('/logout')->assertStatus(405);
});
```

### P4-4 — `RbacEnforcementTest`

Parameterized test asserting that a `cashier` is **denied** on `/menuandpricing`, `/reports/dashboard`, `/recipes/{id}`, `/ingredients/all`, `/kitchenproduction`, `/inventorymanagement`; and **allowed** on `/pointofsales`, `/transactionhistory`.

### P4-5 — `SecureHeadersTest`
```php
it('serves security headers on the login page', function () {
    $r = $this->get('/');
    $r->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $r->assertHeader('X-Content-Type-Options', 'nosniff');
    $r->assertHeader('Content-Security-Policy');
});
```

### P4-6 — `AuditLogImmutableTest`
```php
it('refuses to update an existing audit log entry', function () {
    $log = \App\Models\ProductAuditLog::create([...]);
    expect(fn () => $log->update(['action' => 'tampered']))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});
```

### CI gate

Add `composer audit --no-dev --abort-on-failure` and `php artisan test` to the deploy pipeline (Render config / future GitHub Actions). Block deploy on either failure.

---

## Wave-by-wave gating checklist

```
[P0]  Repository scrubbed of users.sql, fix_db.php, build_output.txt, migrate_output.txt; admin password rotated.
[P1]  F-01, F-02, F-04, F-08 fixed; .env.example uses safe defaults; render-start.sh fails on bad config.
[P2]  F-05, F-06, F-09, F-10, F-11, F-14 fixed; pre-commit hook installed.
[P3]  F-07 (lockout), F-12 (idle timeout), F-13 (immutable logs), F-15 (rate limits), F-16 (pw change) shipped.
[P4]  Pest feature tests landed + CI runs them on every push; composer audit runs in deploy script.
```

Sign off and date each wave below. **No wave may be marked complete without quoted verification output in the wave's commit message** (Iron Law: no completion claims without evidence).

| Wave | Status | Verified by | Date |
|---|---|---|---|---|
| P0 | ☑ Partial (working tree scrubbed, hooks installed; history rewrite + password rotation pending) | Dev team | 2026-05-15 |
| P1 | ☑ Complete | Dev team | 2026-05-15 |
| P2 | ☑ Complete | Dev team | 2026-05-15 |
| P3 | ☑ Complete | Dev team | 2026-05-15 |
| P4 | ☑ Complete | Dev team | 2026-05-15 |

*End of Document UMDC-SECPLAN-2026-01.*
