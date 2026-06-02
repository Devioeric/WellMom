# Authentication and Password Management Test Guide

This guide documents the corrected local test workflow for Secure Coding Practice #1: Authentication and Password Management.

Source playbook:

- `REPORTING-AIA-PART-2-SECURITY-TEST-PLAYBOOK.md`
- Section 5: Authentication and Password Management Tests
- Tests: `T-1001` to `T-1010`
- Related session test: `T-5004`

Implementation evidence:

- `config/register.php`
- `config/login.php`
- `config/forgot-password.php`
- `config/reset-password.php`
- `src/Security/RateLimiter.php`
- `src/Security/SessionManager.php`

## Local Setup

Start the PHP development server from the parent web root:

```powershell
cd C:\www
& C:\php\php.exe -S 127.0.0.1:8000 -t C:\www
```

Application URL for commands:

```powershell
$Base = "http://127.0.0.1:8000/WellMom"
$Cookie = "C:\www\WellMom\auth-test-cookies.txt"
```

Application URL for browser testing:

```text
http://127.0.0.1:8000/WellMom/
```

Use the trailing slash in the browser so relative CSS and asset paths resolve correctly.

## Current Confirmed Results

| Test | Status | Evidence |
|---|---|---|
| `T-1001` Registration hashes password | PASS | Registration returned `Location: ../register.php?sent=1`; DB showed password stored as bcrypt hash `$2y$12$...` |
| `T-1002` Login succeeds with correct password | PASS | Login returned `Location: ../dashboard/`, issued `PHPSESSID`, and dashboard returned `200 OK` |
| `T-1003` Login fails with wrong password and generic error | PASS | Wrong-password login returned `Location: ../login.php?error=1` and displayed `Incorrect email or password.` |
| `T-1004` Login fails with unknown email and same generic behavior | PASS | Unknown-email login returned `Location: ../login.php?error=1` and displayed `Incorrect email or password.` |
| `T-1005` Brute-force lockout activates | PASS | Repeated wrong-password login returned `Location: ../login.php?error=locked`; DB showed `failed_attempts = 5` and populated `lock_time` |
| `T-1006` Lockout resets after successful login | PASS | After expired lock, correct-password login returned `Location: ../dashboard/`; DB showed `failed_attempts = 0` and `lock_time = NULL` |
| `T-1007` Forgot-password does not enumerate emails | PASS | Existing and unknown emails both returned `Location: ../forgot-password.php?success=1` and displayed `Email Sent Successfully.` |
| `T-1008` Reset token and expiry generated | PASS | DB showed populated `reset_token` and future `token_expiry` after forgot-password request |
| `T-1009` Reset password updates hash and clears token | PASS | Reset returned `Location: ../login.php?reset=1`; DB showed bcrypt password hash and `reset_token = NULL`, `token_expiry = NULL` |
| `T-1010` Password policy enforced on reset | PASS | Weak reset returned `Location: ../reset-password.php?token=...&error=weak`; DB showed token and expiry still populated |
| `T-5004` Session cookie flags | PASS for local environment | Browser DevTools showed `PHPSESSID` with `HttpOnly` checked and `SameSite=Strict`; `Secure` is blank as expected on local HTTP |

## T-1001 Registration Hashes Password

Purpose:

- Confirm registration stores only a bcrypt password hash, never plaintext.

### Frontend Or Request Test

```powershell
Remove-Item $Cookie -ErrorAction SilentlyContinue

$RegisterPage = curl.exe -s -c $Cookie "$Base/register.php"
$RegisterCsrf = ([regex]::Match($RegisterPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

$TestEmail = "auth-test-001@test.local"
$TestPassword = "StrongP@ss1"

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$RegisterCsrf" `
  --data-urlencode "first_name=Auth" `
  --data-urlencode "middle_name=Test" `
  --data-urlencode "last_name=User" `
  --data-urlencode "phone=09123456789" `
  --data-urlencode "date_of_birth=1999-01-01" `
  --data-urlencode "street=Test Street" `
  --data-urlencode "barangay=Bambang" `
  --data-urlencode "city=Bocaue" `
  --data-urlencode "zip_code=3018" `
  --data-urlencode "emergency_contact_name=Emergency Person" `
  --data-urlencode "emergency_contact_phone=09123456789" `
  --data-urlencode "email=$TestEmail" `
  --data-urlencode "password=$TestPassword" `
  "$Base/config/register.php"
```

Expected response:

```text
HTTP/1.1 302 Found
Location: ../register.php?sent=1
```

This confirms the registration request was accepted.

### Required DB Evidence

Open phpMyAdmin:

```text
http://127.0.0.1:8000/phpmyadmin/phpMyAdmin-5.2.3-all-languages/
```

Then run:

```sql
SELECT email, password, is_verified
FROM users
WHERE email='auth-test-001@test.local';
```

Expected:

```text
password starts with $2y$
password is not StrongP@ss1
```

Confirmed DB result from testing:

```text
email: auth-test-001@test.local
password: $2y$12$...
```

Conclusion:

```text
T-1001: PASS
```

Note:

- The account password was later reset during `T-1009`, so the final stored hash corresponds to the latest test password.
- This still satisfies `T-1001` because the stored password is a bcrypt hash and not plaintext.

Why DB evidence is required:

- The frontend must never reveal stored password hashes.
- The request result only proves registration succeeded.
- The DB query proves `password_hash(..., PASSWORD_BCRYPT)` was used.

Before login tests, verify the test account:

```sql
UPDATE users
SET is_verified = 1, failed_attempts = 0, lock_time = NULL
WHERE email='auth-test-001@test.local';
```

## T-1002 Login Succeeds With Correct Password

Purpose:

- Confirm `password_verify()` accepts the correct password.
- Confirm the app redirects to dashboard.
- Confirm an authenticated session is issued.

### Command

```powershell
Remove-Item $Cookie -ErrorAction SilentlyContinue

$LoginPage = curl.exe -s -c $Cookie "$Base/login.php"
$LoginCsrf = ([regex]::Match($LoginPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

$TestEmail = "auth-test-001@test.local"
$TestPassword = "StrongP@ss1"

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$LoginCsrf" `
  --data-urlencode "email=$TestEmail" `
  --data-urlencode "password=$TestPassword" `
  "$Base/config/login.php"
```

Expected login evidence:

```text
HTTP/1.1 302 Found
Set-Cookie: PHPSESSID=...; path=/; HttpOnly; SameSite=Strict
Location: ../dashboard/
```

Expected redirect-follow evidence:

```text
HTTP/1.1 200 OK
Dashboard
Logout
```

Confirmed result from testing:

```text
HTTP/1.1 302 Found
Set-Cookie: PHPSESSID=0b40edcdaf4d2efe9c5579327716d4b1; path=/; HttpOnly; SameSite=Strict
Location: ../dashboard/

HTTP/1.1 200 OK
```

Conclusion:

```text
T-1002: PASS
```

## T-1003 Login Fails With Wrong Password And Generic Error

Purpose:

- Confirm a known existing email with the wrong password is rejected.
- Confirm the response uses a generic error message.
- Confirm the UI does not disclose whether the email exists.

### Command

```powershell
Remove-Item $Cookie -ErrorAction SilentlyContinue

$LoginPage = curl.exe -s -c $Cookie "$Base/login.php"
$LoginCsrf = ([regex]::Match($LoginPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

$TestEmail = "auth-test-001@test.local"
$WrongPassword = "WrongP@ss1"

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$LoginCsrf" `
  --data-urlencode "email=$TestEmail" `
  --data-urlencode "password=$WrongPassword" `
  "$Base/config/login.php"
```

Expected evidence:

```text
HTTP/1.1 302 Found
Location: ../login.php?error=1
```

Expected redirected UI text:

```text
Incorrect email or password.
```

Confirmed result from testing:

```text
HTTP/1.1 302 Found
Location: ../login.php?error=1

Incorrect email or password.
```

Conclusion:

```text
T-1003: PASS
```

Note:

- This evidence is strongest when `$TestEmail` is a known existing email and only the password is wrong.
- Compare this with `T-1004`; the unknown-email test should produce the same generic failure behavior.

## T-1004 Login Fails With Unknown Email And Same Generic Behavior

Purpose:

- Confirm login with a non-existing email is rejected.
- Confirm the response matches the same generic failure behavior as `T-1003`.
- Confirm the app does not disclose whether the submitted email exists.

### Command

```powershell
Remove-Item $Cookie -ErrorAction SilentlyContinue

$LoginPage = curl.exe -s -c $Cookie "$Base/login.php"
$LoginCsrf = ([regex]::Match($LoginPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

$UnknownEmail = "does-not-exist@test.local"
$AnyPassword = "WrongP@ss1"

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$LoginCsrf" `
  --data-urlencode "email=$UnknownEmail" `
  --data-urlencode "password=$AnyPassword" `
  "$Base/config/login.php"
```

Expected evidence:

```text
HTTP/1.1 302 Found
Location: ../login.php?error=1
```

Expected redirected UI text:

```text
Incorrect email or password.
```

Confirmed result from testing:

```text
HTTP/1.1 302 Found
Location: ../login.php?error=1

Incorrect email or password.
```

Conclusion:

```text
T-1004: PASS
```

Account-enumeration check:

- No `Email not found` message.
- No `User does not exist` message.
- No `Account not registered` message.
- Same generic failure behavior as `T-1003`.

## T-1005 Brute-Force Lockout Activates

Purpose:

- Confirm repeated failed login attempts increment the account failure counter.
- Confirm the app temporarily locks the account at the configured threshold.
- Confirm locked accounts are redirected to the lockout error flow.

### Reset Counters Before Testing

Run in phpMyAdmin:

```sql
UPDATE users
SET failed_attempts = 0, lock_time = NULL
WHERE email='auth-test-001@test.local';
```

Optional pre-test check:

```sql
SELECT email, failed_attempts, lock_time
FROM users
WHERE email='auth-test-001@test.local';
```

Expected before test:

```text
failed_attempts = 0
lock_time = NULL
```

### Wrong-Password Attempts

```powershell
$TestEmail = "auth-test-001@test.local"
$WrongPassword = "WrongP@ss1"

1..5 | ForEach-Object {
  Remove-Item $Cookie -ErrorAction SilentlyContinue

  $LoginPage = curl.exe -s -c $Cookie "$Base/login.php"
  $LoginCsrf = ([regex]::Match($LoginPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

  "Attempt $_"

  curl.exe -s -i -b $Cookie -c $Cookie `
    --data-urlencode "csrf_token=$LoginCsrf" `
    --data-urlencode "email=$TestEmail" `
    --data-urlencode "password=$WrongPassword" `
    "$Base/config/login.php" | Select-String "Location:"
}
```

### Confirm Lockout

```powershell
Remove-Item $Cookie -ErrorAction SilentlyContinue

$LoginPage = curl.exe -s -c $Cookie "$Base/login.php"
$LoginCsrf = ([regex]::Match($LoginPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$LoginCsrf" `
  --data-urlencode "email=$TestEmail" `
  --data-urlencode "password=$WrongPassword" `
  "$Base/config/login.php"
```

Expected HTTP evidence:

```text
HTTP/1.1 302 Found
Location: ../login.php?error=locked
```

Expected redirected UI text:

```text
Too many failed attempts. Your account is temporarily locked. Please try again later.
```

### Required DB Evidence

Run in phpMyAdmin:

```sql
SELECT email, failed_attempts, lock_time
FROM users
WHERE email='auth-test-001@test.local';
```

Expected:

```text
failed_attempts >= 5
lock_time is not NULL
```

Confirmed DB result from testing:

```text
email: auth-test-001@test.local
failed_attempts: 5
lock_time: 2026-06-02 18:36:55
```

Conclusion:

```text
T-1005: PASS
```

## T-1006 Lockout Resets After Successful Login

Purpose:

- Confirm an expired lock no longer blocks a valid login.
- Confirm successful login resets the brute-force tracking fields.

### Expire Lock For Local Testing

The lockout duration is 15 minutes. For local testing, set the lock to a clearly expired timestamp:

```sql
UPDATE users
SET failed_attempts = 5,
    lock_time = '2000-01-01 00:00:00'
WHERE email='auth-test-001@test.local';
```

Confirm the precondition:

```sql
SELECT email, failed_attempts, lock_time
FROM users
WHERE email='auth-test-001@test.local';
```

Expected before retry:

```text
failed_attempts = 5
lock_time = 2000-01-01 00:00:00
```

### Correct-Password Login

```powershell
Remove-Item $Cookie -ErrorAction SilentlyContinue

$LoginPage = curl.exe -s -c $Cookie "$Base/login.php"
$LoginCsrf = ([regex]::Match($LoginPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

$TestEmail = "auth-test-001@test.local"
$TestPassword = "StrongP@ss1"

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$LoginCsrf" `
  --data-urlencode "email=$TestEmail" `
  --data-urlencode "password=$TestPassword" `
  "$Base/config/login.php"
```

Expected HTTP evidence:

```text
HTTP/1.1 302 Found
Set-Cookie: PHPSESSID=...; path=/; HttpOnly; SameSite=Strict
Location: ../dashboard/
```

Expected redirect-follow evidence:

```text
HTTP/1.1 200 OK
Dashboard
Logout
```

Confirmed login result from testing:

```text
HTTP/1.1 302 Found
Set-Cookie: PHPSESSID=2d786d689ee2a0a7b242999bf36dbed0; path=/; HttpOnly; SameSite=Strict
Location: ../dashboard/

HTTP/1.1 200 OK
```

### Required DB Reset Evidence

Run after the successful login:

```sql
SELECT email, failed_attempts, lock_time
FROM users
WHERE email='auth-test-001@test.local';
```

Expected:

```text
failed_attempts = 0
lock_time = NULL
```

Confirmed DB result from testing:

```text
email: auth-test-001@test.local
failed_attempts: 0
lock_time: NULL
```

Conclusion:

```text
T-1006: PASS
```

## T-1007 Forgot-Password Does Not Enumerate Emails

Purpose:

- Confirm the forgot-password flow does not reveal whether an email address exists.
- Confirm existing and unknown emails receive the same success UX.

### Existing Email Request

```powershell
Remove-Item $Cookie -ErrorAction SilentlyContinue

$ForgotPage = curl.exe -s -c $Cookie "$Base/forgot-password.php"
$ForgotCsrf = ([regex]::Match($ForgotPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

$ExistingEmail = "auth-test-001@test.local"

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$ForgotCsrf" `
  --data-urlencode "email=$ExistingEmail" `
  "$Base/config/forgot-password.php"
```

Expected existing-email evidence:

```text
HTTP/1.1 302 Found
Location: ../forgot-password.php?success=1

Email Sent Successfully.
```

Confirmed existing-email result from testing:

```text
HTTP/1.1 302 Found
Location: ../forgot-password.php?success=1

Email Sent Successfully.
```

### Unknown Email Request

```powershell
Remove-Item $Cookie -ErrorAction SilentlyContinue

$ForgotPage = curl.exe -s -c $Cookie "$Base/forgot-password.php"
$ForgotCsrf = ([regex]::Match($ForgotPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

$UnknownEmail = "no-such-user@test.local"

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$ForgotCsrf" `
  --data-urlencode "email=$UnknownEmail" `
  "$Base/config/forgot-password.php"
```

Expected unknown-email evidence:

```text
HTTP/1.1 302 Found
Location: ../forgot-password.php?success=1

Email Sent Successfully.
```

Confirmed unknown-email result from testing:

```text
HTTP/1.1 302 Found
Location: ../forgot-password.php?success=1

Email Sent Successfully.
```

Account-enumeration check:

- No `Email not found` message.
- No `Account does not exist` message.
- No `User not registered` message.
- Existing and unknown emails used the same success flow.

Conclusion:

```text
T-1007: PASS
```

## T-1008 Reset Token And Expiry Generated

Purpose:

- Confirm a forgot-password request for an existing account generates a reset token.
- Confirm the reset token has an expiration timestamp in the future.

### DB Check

Run after the existing-email forgot-password request:

```sql
SELECT email, reset_token, token_expiry, NOW() AS current_db_time
FROM users
WHERE email='auth-test-001@test.local';
```

Expected:

```text
reset_token is populated
token_expiry is not NULL
token_expiry is later than current_db_time
```

Confirmed DB result from testing:

```text
email: auth-test-001@test.local
reset_token: 55c6f160...
token_expiry: 2026-06-02 19:58:14
current_db_time: 2026-06-02 19:01:36
```

Security note:

- Do not expose a full reset token in a public report.
- Mask it, for example `55c6f160...`, because reset tokens grant password-reset capability until they expire.

Conclusion:

```text
T-1008: PASS
```

## T-1009 Reset Password Updates Hash And Clears Token

Purpose:

- Confirm a valid reset token can update the account password.
- Confirm the new password is stored as a bcrypt hash.
- Confirm the reset token and expiry are cleared after successful reset.

### Reset Password Request

Use the full reset token generated in `T-1008`.

```powershell
$ResetToken = "PASTE_FULL_RESET_TOKEN_HERE"
$NewPassword = "NewStrongP@ss1"

Remove-Item $Cookie -ErrorAction SilentlyContinue

$ResetPage = curl.exe -s -c $Cookie "$Base/reset-password.php?token=$ResetToken"
$ResetCsrf = ([regex]::Match($ResetPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$ResetCsrf" `
  --data-urlencode "token=$ResetToken" `
  --data-urlencode "password=$NewPassword" `
  "$Base/config/reset-password.php"
```

Expected HTTP evidence:

```text
HTTP/1.1 302 Found
Location: ../login.php?reset=1
```

Expected redirected UI text:

```text
Reset password successfully.
```

Confirmed reset result from testing:

```text
HTTP/1.1 302 Found
Location: ../login.php?reset=1

Reset password successfully.
```

### Required DB Evidence

Run after the successful reset:

```sql
SELECT email, password, reset_token, token_expiry
FROM users
WHERE email='auth-test-001@test.local';
```

Expected:

```text
password starts with $2y$
reset_token = NULL
token_expiry = NULL
```

Confirmed DB result from testing:

```text
email: auth-test-001@test.local
password: $2y$12$...
reset_token: NULL
token_expiry: NULL
```

Conclusion:

```text
T-1009: PASS
```

Current test account password:

```text
NewStrongP@ss1
```

## T-1010 Password Policy Enforced On Reset

Purpose:

- Confirm weak reset passwords are rejected.
- Confirm rejected reset requests do not update the stored password.
- Confirm the reset token remains available after a failed weak-password attempt.

### Generate Fresh Reset Token

Because `T-1009` clears the reset token, generate a new one first:

```powershell
Remove-Item $Cookie -ErrorAction SilentlyContinue

$ForgotPage = curl.exe -s -c $Cookie "$Base/forgot-password.php"
$ForgotCsrf = ([regex]::Match($ForgotPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

$ExistingEmail = "auth-test-001@test.local"

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$ForgotCsrf" `
  --data-urlencode "email=$ExistingEmail" `
  "$Base/config/forgot-password.php"
```

Expected setup evidence:

```text
HTTP/1.1 302 Found
Location: ../forgot-password.php?success=1
```

### Weak Password Reset Attempt

Copy the full reset token from DB, then submit a weak password:

```powershell
$ResetToken = "PASTE_FULL_RESET_TOKEN_HERE"
$WeakPassword = "abc123"

Remove-Item $Cookie -ErrorAction SilentlyContinue

$ResetPage = curl.exe -s -c $Cookie "$Base/reset-password.php?token=$ResetToken"
$ResetCsrf = ([regex]::Match($ResetPage, 'name="csrf_token" value="([^"]+)"')).Groups[1].Value

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=$ResetCsrf" `
  --data-urlencode "token=$ResetToken" `
  --data-urlencode "password=$WeakPassword" `
  "$Base/config/reset-password.php"
```

Expected HTTP evidence:

```text
HTTP/1.1 302 Found
Location: ../reset-password.php?token=...&error=weak
```

Expected redirected UI text:

```text
Password must be at least 8 characters with an uppercase letter, number, and symbol.
```

Confirmed weak-reset result from testing:

```text
HTTP/1.1 302 Found
Location: ../reset-password.php?token=...&error=weak

Password must be at least 8 characters with an uppercase letter, number, and symbol.
```

### Required DB Evidence

Run after the weak reset attempt:

```sql
SELECT email, password, reset_token, token_expiry
FROM users
WHERE email='auth-test-001@test.local';
```

Expected:

```text
password remains the existing bcrypt hash
reset_token is still populated
token_expiry is still populated
```

Confirmed DB result from testing:

```text
email: auth-test-001@test.local
password: $2y$12$...
reset_token: 03d5c39f...
token_expiry: 2026-06-02 20:32:54
```

Conclusion:

```text
T-1010: PASS
```

## T-5004 Session Cookie Flags

Purpose:

- Confirm session cookies are configured with secure flags.

T-1002 already produced useful session-cookie evidence:

```text
Set-Cookie: PHPSESSID=...; path=/; HttpOnly; SameSite=Strict
```

Expected locally:

```text
HttpOnly present
SameSite=Strict present
Secure may be absent on local HTTP
```

Why `Secure` may be absent:

- Local test URL is `http://127.0.0.1:8000`.
- `Secure` cookies require HTTPS or production secure-cookie mode.
- In production over HTTPS, `Secure` should be present.

Browser check:

1. Log in through `http://127.0.0.1:8000/WellMom/login.php`.
2. Open Chrome DevTools.
3. Go to Application > Cookies > `http://127.0.0.1:8000`.
4. Inspect `PHPSESSID`.

Expected:

```text
HttpOnly: true
SameSite: Strict
Secure: false locally, true in production HTTPS
```

Confirmed browser DevTools result from testing:

```text
Cookie: PHPSESSID
Domain: 127.0.0.1
Path: /
HttpOnly: checked
SameSite: Strict
Secure: blank
```

Conclusion:

```text
T-5004: PASS for local HTTP environment
```

Evidence statement:

```text
Session cookie PHPSESSID is HttpOnly and SameSite=Strict. Secure is not set in local HTTP, which matches environment-dependent behavior; Secure should be enabled under HTTPS/production configuration.
```

## Common Troubleshooting

### CSS Not Loading

Use:

```text
http://127.0.0.1:8000/WellMom/
```

Do not use:

```text
http://127.0.0.1:8000/WellMom
```

The missing trailing slash can make the browser resolve `./assets/styles.css` incorrectly.

### phpMyAdmin Not Found

The phpMyAdmin files are nested here:

```text
C:\www\phpmyadmin\phpMyAdmin-5.2.3-all-languages
```

Use:

```text
http://127.0.0.1:8000/phpmyadmin/phpMyAdmin-5.2.3-all-languages/
```

### Login Redirects To `error=verify`

This means the password may be correct, but the account is not verified.

Fix for test account:

```sql
UPDATE users
SET is_verified = 1
WHERE email='auth-test-001@test.local';
```

### Login Redirects To `error=1`

This means one of the following:

- Wrong password.
- Wrong email.
- Missing or invalid CSRF token.
- The account does not exist.

Check CSRF capture:

```powershell
$LoginCsrf
$LoginCsrf.Length
```

Expected:

```text
64
```

## Remaining Tests To Run

All Authentication and Password Management tests covered in this guide are complete for the local test environment.

## Frontend-Only Test Guide

This section explains how to test the same Authentication and Password Management controls using only the browser UI.

Important limitation:

- Frontend-only testing can validate user-facing behavior.
- Frontend-only testing cannot directly prove stored password hashing, reset token storage, token expiry, or DB counter changes because those values must never be exposed to users.
- For those controls, the browser can provide supporting evidence, while DB or response-header evidence is required for full proof.

Use this URL:

```text
http://127.0.0.1:8000/WellMom/
```

Use a test account:

```text
Email: auth-test-001@test.local
Current password: NewStrongP@ss1
```

### Frontend Coverage Summary

| Test | Frontend-only result | Notes |
|---|---|---|
| `T-1001` Registration hashes password | Partial only | Browser can confirm registration success, but cannot prove DB hash. |
| `T-1002` Login succeeds with correct password | Full frontend evidence | Dashboard loads after valid login. |
| `T-1003` Wrong password generic error | Full frontend evidence | Login page shows generic error. |
| `T-1004` Unknown email generic error | Full frontend evidence | Same generic error as wrong-password case. |
| `T-1005` Brute-force lockout activates | Frontend behavior evidence | Browser shows lockout message; DB proves counters. |
| `T-1006` Lockout resets after successful login | Partial only | Browser can show successful login after expiry; DB proves counters reset. |
| `T-1007` Forgot-password does not enumerate emails | Full frontend evidence | Existing and unknown emails show same success UX. |
| `T-1008` Reset token and expiry generated | Not directly testable | Token and expiry must not be visible in UI. Email link or DB proves this. |
| `T-1009` Reset updates hash and clears token | Partial only | Browser shows reset success; DB proves hash changed and token cleared. |
| `T-1010` Weak reset password rejected | Full frontend behavior evidence | Reset page shows weak-password error. |
| `T-5004` Session cookie flags | Full frontend evidence for cookie flags | Browser DevTools shows `HttpOnly` and `SameSite=Strict`. |

### T-1001 Registration

1. Open:

```text
http://127.0.0.1:8000/WellMom/register.php
```

2. Register a new test account with a strong password:

```text
Password: StrongP@ss1
```

3. Expected frontend result:

```text
Email has been sent. Verify your email account.
```

Frontend-only conclusion:

```text
Registration flow works.
```

Not frontend-testable:

```text
Whether password is stored as bcrypt hash.
```

### T-1002 Correct Login

1. Open:

```text
http://127.0.0.1:8000/WellMom/login.php
```

2. Log in with:

```text
Email: auth-test-001@test.local
Password: NewStrongP@ss1
```

3. Expected:

```text
Dashboard opens.
Logout button is visible.
```

Frontend-only conclusion:

```text
T-1002 frontend behavior: PASS
```

### T-1003 Wrong Password Generic Error

1. Open the login page.
2. Enter the existing test email.
3. Enter a wrong password.

Expected:

```text
Incorrect email or password.
```

Frontend-only conclusion:

```text
T-1003 frontend behavior: PASS
```

### T-1004 Unknown Email Generic Error

1. Open the login page.
2. Enter:

```text
Email: no-such-user@test.local
Password: WrongP@ss1
```

Expected:

```text
Incorrect email or password.
```

The error must match `T-1003`.

Frontend-only conclusion:

```text
T-1004 frontend behavior: PASS
```

### T-1005 Brute-Force Lockout

1. Open the login page.
2. Use the existing test email.
3. Submit a wrong password repeatedly until the lockout message appears.

Expected:

```text
Too many failed attempts. Your account is temporarily locked. Please try again later.
```

Frontend-only conclusion:

```text
T-1005 frontend behavior: PASS
```

Not frontend-testable:

```text
failed_attempts and lock_time DB values.
```

### T-1006 Lockout Reset

Frontend-only practical path:

1. Wait until the lockout expires, or use DB setup in the full guide to expire the lock.
2. Log in with the correct password.

Expected:

```text
Dashboard opens.
```

Frontend-only conclusion:

```text
T-1006 login-after-expiry behavior: PASS
```

Not frontend-testable:

```text
failed_attempts = 0
lock_time = NULL
```

### T-1007 Forgot-Password Anti-Enumeration

1. Open:

```text
http://127.0.0.1:8000/WellMom/forgot-password.php
```

2. Submit existing email:

```text
auth-test-001@test.local
```

Expected:

```text
Email Sent Successfully.
```

3. Submit unknown email:

```text
no-such-user@test.local
```

Expected:

```text
Email Sent Successfully.
```

Frontend-only conclusion:

```text
T-1007 frontend behavior: PASS
```

### T-1008 Reset Token And Expiry

Frontend-only result:

```text
Not directly testable.
```

Why:

```text
The reset token and expiry are security-sensitive server-side values.
They should not be shown in the frontend except as a reset link delivered by email.
```

Frontend supporting evidence:

```text
Forgot-password form returns Email Sent Successfully.
```

Full proof requires DB or email-link evidence.

### T-1009 Successful Password Reset

Frontend path:

1. Open the reset link from email, or use a local test reset URL:

```text
http://127.0.0.1:8000/WellMom/reset-password.php?token=PASTE_TOKEN_HERE
```

2. Enter a strong new password:

```text
NewStrongP@ss1
```

Expected:

```text
Reset password successfully.
```

Frontend-only conclusion:

```text
T-1009 frontend behavior: PASS
```

Not frontend-testable:

```text
Password hash changed.
reset_token cleared.
token_expiry cleared.
```

### T-1010 Weak Reset Password

1. Open a valid reset link.
2. Enter:

```text
abc123
```

Expected:

```text
Password must be at least 8 characters with an uppercase letter, number, and symbol.
```

Frontend-only conclusion:

```text
T-1010 frontend behavior: PASS
```

### T-5004 Cookie Flags

1. Log in successfully.
2. Open Chrome DevTools.
3. Go to:

```text
Application > Storage > Cookies > http://127.0.0.1:8000
```

4. Inspect:

```text
PHPSESSID
```

Expected locally:

```text
HttpOnly: checked
SameSite: Strict
Secure: blank or unchecked on local HTTP
```

Frontend-only conclusion:

```text
T-5004: PASS for local HTTP environment
```
