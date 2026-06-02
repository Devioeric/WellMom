# WellMom OB-GYN Clinic Management System — Security Hardening with Composer & Psalm

This document explains every change made to implement the security requirements described in the project report using **Composer** for dependency management, **Psalm** for static analysis, and a new `src/` security library.

---

## What Was Added

### 1. Composer (`composer.json`)

Replaces the manual `require` calls to the bundled `includes/PHPMailer/` files.

**Dependencies added:**

| Package | Version | Purpose |
|---|---|---|
| `phpmailer/phpmailer` | ^6.9 | Email — replaces the manually bundled copy |
| `vlucas/phpdotenv` | ^5.6 | Loads `.env` into `$_ENV` — keeps credentials out of source code |
| `vimeo/psalm` *(dev)* | ^5.0 | Static analysis for the `src/` library |

**Autoloader:** PSR-4 maps the `WellMom\` namespace to `src/` so all security classes can be used anywhere with `use WellMom\Security\...`.

**Platform pin:** `"php": "8.3.99"` is set in `config.platform` so Composer resolves packages that officially support PHP ≤ 8.3 while the actual runtime is PHP 8.5. This does **not** affect how your code runs.

**After cloning, run:**
```bash
cd WellMom
composer install
```

---

### 2. Environment Variables (`.env`)

**Files added:** `.env`, `.env.example`, `.gitignore`

Credentials that were previously hardcoded in source files are now loaded from `.env`:

| Key | Previously in |
|---|---|
| `DB_HOST / DB_NAME / DB_USER / DB_PASS` | `config/db.php` (plain text) |
| `SMTP_HOST / SMTP_PORT / SMTP_USER / SMTP_PASS` | `config/register.php`, `config/forgot-password.php` |
| `SMTP_FROM / SMTP_FROM_NAME` | same |
| `APP_KEY` | did not exist — new, used for AES-256-GCM encryption |
| `APP_ENV` | did not exist — controls `Secure` cookie flag |

`.env` is listed in `.gitignore` so it is never committed. `.env.example` is the safe template to commit.

**To generate a new APP_KEY:**
```bash
php -r "echo bin2hex(random_bytes(32));"
```

---

### 3. Database Migration (`database/migration_security.sql`)

**Run this once against your `login_app` database** to add the brute-force protection columns referenced by `RateLimiter`:

```sql
ALTER TABLE `users`
    ADD COLUMN `failed_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `status`,
    ADD COLUMN `lock_time` DATETIME DEFAULT NULL AFTER `failed_attempts`;
```

**You must run this before logging in**, otherwise the `RateLimiter` queries will fail.

---

### 4. Security Library (`src/`)

Six new classes under `src/Security/` and `src/Mail/`, all fully type-hinted and analysed by Psalm at error level 3.

#### `src/Security/SessionManager.php`

Centralises PHP session configuration. Call `SessionManager::start()` instead of `session_start()` everywhere.

**What it enforces before `session_start()`:**

| Setting | Value | Effect |
|---|---|---|
| `session.cookie_httponly` | `1` | JavaScript cannot read the session cookie → XSS mitigation |
| `session.cookie_secure` | `1` on HTTPS / `0` on HTTP | Cookie is only sent over encrypted connections in production |
| `session.cookie_samesite` | `Strict` | Cookie is not sent in cross-site requests → CSRF mitigation |
| `session.use_strict_mode` | `1` | Server rejects session IDs it did not create → session fixation |
| `session.use_only_cookies` | `1` | Prevents session ID from appearing in URLs |
| `session.gc_maxlifetime` | `3600` | Sessions expire after 60 min of inactivity |

`SessionManager::regenerate()` regenerates the session ID (and deletes the old one) to prevent **session fixation** — called immediately after every successful login.

#### `src/Security/CSRF.php`

Synchronizer-token pattern for CSRF protection.

- `CSRF::generate()` — creates a cryptographically random 64-hex-char token stored in `$_SESSION` on first call.
- `CSRF::field()` — returns an HTML `<input type="hidden">` element ready to echo into a form.
- `CSRF::verify($submitted)` — compares with `hash_equals()` (constant-time, prevents timing attacks). Returns `false` and rotates the token on failure.
- `CSRF::rotate()` — replaces the token after a successful submission.

**Forms updated:** `login.php`, `register.php`, `forgot-password.php`  
**Handlers updated:** `config/login.php`, `config/register.php`, `config/forgot-password.php`

#### `src/Security/Auth.php`

Role-based access control guard.

- `Auth::require(...$roles)` — redirects unauthenticated users to `/login.php`. If roles are passed, also rejects users whose `$_SESSION['user_role']` is not in the list with HTTP 403.
- `Auth::ownsResource($id)` — checks that the current user owns the given resource ID. Admins, doctors, and secretaries pass automatically.

**`includes/dashboard-header.php` now calls `Auth::require()` immediately after `SessionManager::start()`**, so every dashboard page is protected without needing its own session check. This also fixes the pre-existing bug where `$_SESSION['user']` was read before the session check.

#### `src/Security/Encryption.php`

AES-256-GCM authenticated encryption for sensitive medical data (diagnoses, lab results, prescriptions).

- Each call to `encrypt()` generates a fresh 12-byte random nonce → identical plaintexts produce different ciphertexts.
- The GCM auth tag (16 bytes) is bundled with the ciphertext, so `decrypt()` will throw if the data has been tampered.
- The key is derived from `APP_KEY` in `.env`.

**Storage format** (base64-encoded): `[12-byte nonce][16-byte tag][ciphertext]`

**Usage example** (in `config/record.php` when saving a new test result):
```php
use WellMom\Security\Encryption;

$notes   = Encryption::encrypt($notes);
$findings = Encryption::encrypt($findings);
// store encrypted values in DB

// when displaying:
$notes = Encryption::decrypt($row['notes']);
```

> **Note on existing records:** Records already in the database are stored in plaintext. Use `Encryption::isEncrypted($value)` to detect whether a field needs decrypting before display, allowing a gradual migration without breaking existing data.

#### `src/Security/RateLimiter.php`

Database-backed brute-force protection for the login endpoint.

**Algorithm:**
1. On each failed login attempt, `increment()` adds 1 to `failed_attempts` and sets `lock_time = NOW()` once the threshold is reached (default: 5 attempts).
2. `isLocked()` computes `lock_time + lockSeconds` and compares with `time()`. The lock automatically expires after the configured window (default: 15 minutes).
3. On successful login, `reset()` clears both columns.

Configured in `config/login.php` and requires the migration SQL above.

#### `src/Mail/Mailer.php`

Factory for a pre-configured `PHPMailer` instance. Reads all SMTP settings from `.env`. Replaces the three manual `require_once` calls to `includes/PHPMailer/*.php` in `config/register.php` and `config/forgot-password.php`.

---

### 5. Updated Config Scripts

#### `config/db.php`
- Loads `vendor/autoload.php` and `.env` via phpdotenv.
- Reads credentials from `$_ENV` instead of hardcoded strings.
- On connection failure: logs the error with `error_log()` and shows a generic 500 message — never leaks credentials or driver details.
- Added `$conn->set_charset('utf8mb4')` to prevent charset-based injection.

#### `config/login.php`

Changes from the original:

| Item | Before | After |
|---|---|---|
| CSRF protection | None | Verifies `csrf_token` POST field with `hash_equals()` |
| Brute-force lock | None | `RateLimiter` checks/increments/resets |
| Session fixation | None | `SessionManager::regenerate()` after login |
| Error messages | Generic (good) | Still generic — also returns the same error for "wrong email" and "wrong password" to prevent user enumeration |
| Timing attack on missing user | Vulnerable (early exit) | Verifies against a dummy hash even when user is not found |
| `$_SESSION['user_name']` | `$user['fullName']` (column doesn't exist → null) | `$user['first_name'] . ' ' . $user['last_name']` (fixed bug) |
| Remember-me cookie | No `httponly`/`samesite` flags | `httponly: true`, `samesite: Strict`, `secure` on HTTPS |

#### `config/register.php`
- Replaced manual PHPMailer requires with `WellMom\Mail\Mailer::create()`.
- Added CSRF verification.
- Added server-side password policy check (min 8 chars, uppercase, digit, symbol) — mirrors the client-side JS so policy is enforced even without JavaScript.
- Uses `password_hash(..., PASSWORD_BCRYPT)` explicitly (was `PASSWORD_DEFAULT`).
- All user input sanitised with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` before storing in session.

#### `config/forgot-password.php`
- Replaced manual PHPMailer requires with `WellMom\Mail\Mailer::create()`.
- Added CSRF verification.
- **Fixed email enumeration:** The original code returned `?error=1` when the email was not found, revealing whether an account exists. Now it **always** redirects to `?success=1` regardless of whether the email matched a user. Any mail-send error is swallowed silently (logged via `error_log()`).

---

### 6. Updated Include Files

#### `includes/header.php`
- Replaced `session_start()` with `require_once vendor/autoload.php` + `SessionManager::start()`.
- Added `htmlspecialchars()` around `$page_title` output (was unescaped).

#### `includes/dashboard-header.php`
- Same as above, plus `Auth::require()` immediately after session start.
- This means **every** dashboard page is automatically protected — no more per-page `if (!isset($_SESSION['user']))` blocks that were placed too late.

---

### 7. Psalm (`psalm.xml`)

Psalm scans only the `src/` directory at **error level 3** — strict enough to catch real issues (undefined variables, wrong argument types, nullable mismatches) without reporting noise from the legacy procedural code.

```xml
<psalm errorLevel="3" findUnusedVariablesAndParams="true">
    <projectFiles>
        <directory name="src" />
        <ignoreFiles><directory name="vendor" /></ignoreFiles>
    </projectFiles>
</psalm>
```

**Run Psalm:**
```bash
php vendor/bin/psalm
```

> **PHP 8.5 note:** Psalm 5.x does not yet officially support PHP 8.5. The binary crashes at runtime due to PHP 8.5 deprecating `null` as an array offset, which affects Psalm's own internal analysis code. To run Psalm, use PHP 8.3:
> ```bash
> "C:\php83\php.exe" vendor/bin/psalm
> ```
> All `src/` files pass PHP's built-in linter (`php -l`) without errors on PHP 8.5, confirming there are no syntax issues.

---

## Setup Checklist

```
[ ] Run: composer install
[ ] Copy .env.example to .env and fill in real values
[ ] Generate APP_KEY: php -r "echo bin2hex(random_bytes(32));"
[ ] Run database/migration_security.sql against login_app
[ ] Verify APP_ENV=production and HTTPS before going live
```

---

## Security Features Summary (cross-referenced to report)

| Report Section | Feature | Implementation |
|---|---|---|
| 1. Authentication | `password_hash(PASSWORD_BCRYPT)` | `config/register.php` |
| 1. Authentication | `password_verify()` | `config/login.php` |
| 1. Authentication | Secure reset token (`random_bytes(32)`) | `config/forgot-password.php` |
| 1. Authentication | Failed attempts counter + lock | `RateLimiter`, `config/login.php`, migration SQL |
| 1. Authentication | Generic error messages | `config/login.php`, `config/forgot-password.php` |
| 2. Access Control | `$_SESSION['role']` gate | `Auth::require()` in `dashboard-header.php` |
| 2. Access Control | Resource ownership check | `Auth::ownsResource()` |
| 3. Database Security | Prepared statements | All `config/*.php` use `$conn->prepare()` / `bind_param()` |
| 3. Database Security | Credentials in `.env` | `config/db.php` + phpdotenv |
| 4. Data Protection | AES-256-GCM encryption | `Encryption::encrypt()` / `decrypt()` |
| 4. Data Protection | HttpOnly + Secure + SameSite cookies | `SessionManager::start()` |
| 4. Data Protection | HTTPS/TLS (server-level) | `APP_ENV=production` enables Secure flag |
| 4. Data Protection | Session fixation prevention | `SessionManager::regenerate()` on login |
| 5. Input Validation | `filter_input(FILTER_SANITIZE_EMAIL)` | `config/login.php`, `config/register.php`, `config/forgot-password.php` |
| 5. Input Validation | `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')` | All output in views + new register processing |
| 5. Input Validation | CSRF tokens on all forms | `CSRF::field()` + `CSRF::verify()` |
