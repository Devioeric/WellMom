# REPORTING-AIA-PART-2 Security Test Playbook

## 1) Purpose
This playbook is a detailed, repeatable test guide to validate that the `REPORTING-AIA-PART-2.pdf` requirements are implemented in the current WellMom project.

Use this for:
- Internal QA
- Defense/demo during project review
- Regression checks after changes

---

## 2) Test Scope

This plan validates:
1. Authentication and password management
2. Access control (authorization)
3. Database security controls
4. Data protection controls (including encrypted medical fields)
5. Input validation and output encoding

---

## 3) Test Environment Prerequisites

## 3.1 App and DB setup
1. Install dependencies in project root:
```powershell
composer install
```
2. Configure `.env` using `.env.example`.
3. Ensure DB is reachable with configured credentials.
4. Apply required migration:
```sql
SOURCE database/migration_security.sql;
```
5. (Recommended) apply restricted DB grants template:
```sql
SOURCE database/restricted_db_user.sql;
```

## 3.2 Required `.env` keys
Ensure these are set:
- `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
- `APP_KEY`
- `APP_ENV` (start with `local` for easy local testing)
- `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM`, `SMTP_FROM_NAME`
- `PAYMONGO_SECRET_KEY` (for payment link flow tests)
- `CONTACT_RECEIVER_EMAIL`

## 3.3 Suggested test accounts
Create at least:
- `admin@test.local` (role: `admin`)
- `doctor@test.local` (role: `doctors`)
- `secretary@test.local` (role: `secretary`)
- `patient1@test.local` (role: `patient`)
- `patient2@test.local` (role: `patient`)

Use known test passwords, for example:
- `StrongP@ss1`

## 3.4 Local URL assumptions
Assume app base URL:
- `http://localhost/WellMom`

If your deployment path differs, replace accordingly.

---

## 4) Quick Sanity Checks (Run First)

## T-0001 Syntax lint
Goal: Ensure no PHP syntax errors.

Command:
```powershell
Get-ChildItem -Recurse -File -Include *.php | ? { $_.FullName -notmatch '\\vendor\\' } | % { php -l $_.FullName }
```
Expected:
- All files report `No syntax errors detected`.

## T-0002 Sensitive secrets not hardcoded
Command:
```powershell
rg -n "sk_test|smtp.mailtrap|PAYMONGO_SECRET_KEY" -g "!vendor/**"
```
Expected:
- No hardcoded production secrets in source.
- `PAYMONGO_SECRET_KEY` should only appear as env lookup, not literal secret values.

## T-0003 Legacy session_start removed from active app code
Command:
```powershell
rg -n "session_start\(" -g "!vendor/**"
```
Expected:
- No direct `session_start()` in active endpoint/view files.
- Session should be managed by `SessionManager`.

---

## 5) Authentication and Password Management Tests

## T-1001 Registration hashes password
Steps:
1. Register a new user through `register.php`.
2. Query DB:
```sql
SELECT email, password FROM users WHERE email='newuser@test.local';
```
Expected:
- `password` starts with a bcrypt prefix like `$2y$`.
- No plaintext password stored.

## T-1002 Login succeeds with correct password
Steps:
1. Login using valid credentials.
Expected:
- Redirect to dashboard.
- Session established.

## T-1003 Login fails with wrong password and generic error
Steps:
1. Attempt login with valid email + wrong password.
Expected:
- Redirect with generic error (`Incorrect email or password` behavior).
- No disclosure whether email exists.

## T-1004 Login fails with unknown email and same generic behavior
Steps:
1. Attempt login with unknown email.
Expected:
- Same generic failure behavior as T-1003.

## T-1005 Brute-force lockout activates
Steps:
1. Submit wrong password for same user repeatedly (>= threshold).
Expected:
- Account becomes temporarily locked.
- UI shows lock message (`error=locked` flow).

DB evidence:
```sql
SELECT failed_attempts, lock_time FROM users WHERE email='patient1@test.local';
```
Expected:
- `failed_attempts` increased.
- `lock_time` populated.

## T-1006 Lockout resets after successful login
Steps:
1. After lock expires, login with correct password.
2. Query DB:
```sql
SELECT failed_attempts, lock_time FROM users WHERE email='patient1@test.local';
```
Expected:
- `failed_attempts = 0`
- `lock_time IS NULL`

## T-1007 Forgot-password does not enumerate emails
Steps:
1. Submit existing email in forgot-password form.
2. Submit non-existing email in forgot-password form.
Expected:
- Both requests return same success UX pattern.
- No "email does not exist" leak.

## T-1008 Reset token and expiry generated
DB check after forgot-password request:
```sql
SELECT reset_token, token_expiry FROM users WHERE email='patient1@test.local';
```
Expected:
- `reset_token` populated.
- `token_expiry` set to future timestamp.

## T-1009 Reset password updates hash and clears token
Steps:
1. Open reset link and submit new valid password.
2. Query:
```sql
SELECT password, reset_token, token_expiry FROM users WHERE email='patient1@test.local';
```
Expected:
- `password` changed hash.
- `reset_token` and `token_expiry` cleared.

## T-1010 Password policy enforced on reset
Steps:
1. Attempt reset with weak password (for example `abc123`).
Expected:
- Request rejected and user not updated.

---

## 6) CSRF Protection Tests

## T-2001 Login CSRF check
Steps:
1. In browser devtools, remove `csrf_token` from login form submission.
Expected:
- Login rejected (`error=1`).

## T-2002 Register CSRF check
Steps:
1. Remove/alter `csrf_token` on register POST.
Expected:
- Registration rejected.

## T-2003 Record upload CSRF check
Steps:
1. Tamper `csrf_token` in record upload form (`result-modal`).
Expected:
- `403 Invalid CSRF token`.

## T-2004 Announcement create/delete CSRF check
Steps:
1. Tamper token in add/edit announcement.
2. Tamper token in delete announcement request.
Expected:
- API returns CSRF error response.

## T-2005 Message send/fetch CSRF check
Steps:
1. Send request to `config/send_messages.php` or `config/get_messages.php` without token.
Expected:
- `403` CSRF error JSON.

---

## 7) Access Control and Authorization Tests

## T-3001 Unauthenticated user blocked from dashboard
Steps:
1. Open `/dashboard/index.php` in logged-out browser.
Expected:
- Redirect to login page.

## T-3002 Patient cannot view another patient's records
Steps:
1. Login as `patient1`.
2. Open:
`/config/fetch-records.php?patient_id=<patient2_user_id>`
Expected:
- `403 Access denied`.

## T-3003 Patient cannot view another patient's details endpoint
Steps:
1. Login as `patient1`.
2. Open:
`/config/patient-details.php?user_id=<patient2_user_id>`
Expected:
- `403 Access denied`.

## T-3004 Patient cannot view another patient's invoice
Steps:
1. Login as `patient1`.
2. Open:
`/config/get-invoice.php?id=<invoice_of_patient2>`
Expected:
- `403 Access denied` or protected result not rendered.

## T-3005 Staff roles can access patient records
Steps:
1. Login as admin/doctor/secretary.
2. Access records and patient details endpoints for different patient IDs.
Expected:
- Authorized responses returned.

## T-3006 Patient cannot start patient-to-patient chat
Steps:
1. Login as `patient1`.
2. Attempt to fetch/send message to `patient2`.
Expected:
- `403 Access denied`.

## T-3007 Admin-only operations restricted
Targets:
- backup restore
- user management delete path

Steps:
1. Login as non-admin.
2. Call admin-only endpoints directly.
Expected:
- `403 Access denied`.

---

## 8) Database Security Tests

## T-4001 SQL injection attempt in login email is neutralized
Steps:
1. Submit email:
`' OR 1=1 --`
2. Provide any password.
Expected:
- Login fails safely.
- No SQL error leakage.

## T-4002 SQL injection attempt in invoice ID blocked
Steps:
1. Request:
`/config/get-invoice.php?id=1 OR 1=1`
Expected:
- Invalid ID behavior (blocked by integer validation).

## T-4003 SQL injection attempt in message body does not alter queries
Steps:
1. Send message containing SQL payload text.
Expected:
- Message stored as text only.
- No query behavior change.

## T-4004 DB credentials loaded from env
Steps:
1. Review `config/db.php`.
2. Temporarily invalidate env DB password and refresh app.
Expected:
- Connection fails with generic system message.
- No raw DB credentials displayed to user.

## T-4005 Direct access to DB script blocked by web server
Steps:
1. Open:
`/WellMom/config/db.php`
Expected:
- Access denied (`403`) due to `.htaccess` or equivalent server rule.

## T-4006 SQL/log files not directly downloadable
Steps:
1. Try:
`/WellMom/database/migration_security.sql`
2. Try:
`/WellMom/config/debug.log` (if exists)
Expected:
- Access denied.

---

## 9) Data Protection Tests (Medical Data, Confidentiality, Transport)

## T-5001 Medical record fields encrypted at rest
Steps:
1. Upload a new test result with known note text:
`SENSITIVE_NOTE_123`
2. Query:
```sql
SELECT notes, findings, result, reference_range, dosage, duration, refills
FROM test_results
ORDER BY id DESC
LIMIT 1;
```
Expected:
- Stored values are encrypted-looking base64 payloads.
- Plain string `SENSITIVE_NOTE_123` does not appear in DB.

## T-5002 Medical data decrypts correctly in app view
Steps:
1. Open records page and view details of the just-created record.
Expected:
- Human-readable values displayed correctly in UI.

## T-5003 Legacy plaintext compatibility
Steps:
1. Keep an old row in plaintext (pre-encryption).
2. Open records list/details.
Expected:
- Data still viewable (compatibility path in fetch-records).

## T-5004 Session cookie flags
Steps:
1. Login and inspect cookies in browser devtools.
Expected:
- Session cookie is `HttpOnly`.
- `SameSite=Strict`.
- `Secure` behavior follows environment (`APP_ENV` and HTTPS).

## T-5005 HTTPS redirect behavior in production mode
Precondition:
- `APP_ENV=production`
- HTTPS endpoint is available

Steps:
1. Open `http://.../WellMom/...`
Expected:
- Redirect to `https://...`.

## T-5006 Backup temp file cleanup
Steps:
1. Trigger backup download as admin.
2. Verify no persistent backup temp file remains in system temp directory after response.
Expected:
- Temp backup file is removed after stream.

## T-5007 Restore upload temp file cleanup
Steps:
1. Trigger restore upload using a test SQL file.
2. Confirm uploaded temp is deleted by endpoint after read.
Expected:
- No lingering uploaded temp file for that request.

## T-5008 Payment endpoint ownership enforcement
Steps:
1. Login as patient1.
2. Attempt payment creation on appointment belonging to patient2.
Expected:
- `403 Access denied`.

---

## 10) Input Validation and Output Encoding Tests

## T-6001 Invalid date rejected in medical record upload
Steps:
1. Submit `record.php` with invalid `date` format.
Expected:
- `422 Invalid date format`.

## T-6002 Invalid amount rejected in payment link creation
Steps:
1. Submit negative/zero/non-numeric amount.
Expected:
- `422 Invalid payment request`.

## T-6003 Invalid receiver ID rejected in message APIs
Steps:
1. POST invalid receiver IDs to `get_messages.php` and `send_messages.php`.
Expected:
- `422` JSON error.

## T-6004 XSS payload stored as text, not executed in records UI
Steps:
1. Insert message/notes containing:
`<script>alert(1)</script>`
2. View rendered output.
Expected:
- Script is displayed as text.
- No script execution.

## T-6005 XSS payload in patient detail modal not executed
Steps:
1. Inject unsafe characters into a patient field in test DB (controlled env only).
2. Open patient detail modal.
Expected:
- Output escaped.
- No script execution.

## T-6006 Input length constraints in messaging
Steps:
1. Send message > 2000 characters.
Expected:
- `422 Message is too long`.

---

## 11) Endpoint Protection Inventory Tests

Run a spot test against each class of endpoint:
- Records: `fetch-records`, `record`
- Patient profile: `patient-details`, `edit-profile`, `change-password`, `change-email`
- Messaging: `get_users`, `get_messages`, `send_messages`
- Scheduling: `booking-appointment`, `cancel`, `complete`, `inprogress`, `noshow`, `reschedule`
- Pregnancy: `pregnancy`, `pregnancy-journey`
- Announcements: `save_announcement`, `delete-announcement`
- Closures/calendar: `clinic-closure`, `add-closure`, `get-closed-dates`, `get-booked-times`
- Billing: `add-invoice`, `get-invoice`, `create_payment`
- Data ops: `backup`, `restore`

Expected:
- Unauthenticated requests fail.
- Wrong roles fail where role-restricted.
- Owner/staff policies enforced for patient-specific resources.

---

## 12) Suggested Evidence Collection for Final Report

Collect:
1. Screenshots of:
- lockout message
- CSRF rejection behavior
- access-denied behavior for unauthorized record access
- encrypted DB values for medical fields
- successful decrypted display in UI
2. SQL output snippets:
- `failed_attempts/lock_time`
- encrypted record columns
3. Server/network traces:
- role-protected endpoint returning 403
- production HTTP -> HTTPS redirect (if enabled)
4. Static checks:
- `php -l` pass output
- grep outputs for no hardcoded secrets and no raw session usage

---

## 13) Known Operational Dependencies

These must be true in target deployment for full pass:
- Web server enforces `.htaccess` (or equivalent rules)
- HTTPS is enabled when using `APP_ENV=production`
- SMTP and PayMongo env keys are valid
- DB migration for lockout columns has been applied

---

## 14) Regression Checklist (Post-change)

After any security-related change, re-run:
1. T-0001 syntax lint
2. T-1003/T-1005 auth failure + lockout
3. T-2001/T-2003 CSRF checks
4. T-3002 owner access control
5. T-5001 encryption-at-rest
6. T-6004 output encoding/XSS check

If any fails, block release until fixed.

---

## 15) Test-to-Implementation Traceability (Code Citations)

This section maps each test case to the exact implementation areas it validates.

## 15.1 Quick Sanity Checks

## T-0001 Syntax lint
Implementation under test:
- All non-vendor PHP source files targeted by the lint command in this playbook (Section 4), including representative critical files:
  - `config/login.php`
  - `config/register.php`
  - `config/record.php`
  - `src/Security/SessionManager.php`
  - `src/Security/CSRF.php`
  - `src/Security/RateLimiter.php`

## T-0002 Sensitive secrets not hardcoded
Implementation under test:
- `config/db.php:9` (required env keys), `config/db.php:11`, `config/db.php:12`, `config/db.php:13`, `config/db.php:14` (DB creds from env)
- `config/create_payment.php:11` (PayMongo secret from env), `config/create_payment.php:12`
- `.env.example:2`, `.env.example:3`, `.env.example:4`, `.env.example:5`, `.env.example:8`, `.env.example:19` (documented placeholders, not literal secrets)

## T-0003 Legacy session_start removed from active app code
Implementation under test:
- `src/Security/SessionManager.php:13`, `src/Security/SessionManager.php:54` (centralized session start)
- `includes/header.php:13`, `includes/dashboard-header.php:14`, `config/security.php:20` (entrypoints call `SessionManager::start()`)

## 15.2 Authentication and Password Management

## T-1001 Registration hashes password
Implementation under test:
- `config/register.php:59` (`password_hash(..., PASSWORD_BCRYPT)`)
- `config/register.php:78` (hash inserted into `users.password`)

## T-1002 Login succeeds with correct password
Implementation under test:
- `config/login.php:44`, `config/login.php:50`, `config/login.php:52` (load user by email via prepared stmt)
- `config/login.php:59` (password verification)
- `config/login.php:84`, `config/login.php:85`, `config/login.php:86`, `config/login.php:101` (session set + redirect to dashboard)

## T-1003 Login fails with wrong password and generic error
Implementation under test:
- `config/login.php:59`, `config/login.php:63`, `config/login.php:64` (generic failure path)

## T-1004 Login fails with unknown email and same generic behavior
Implementation under test:
- `config/login.php:55`, `config/login.php:56`, `config/login.php:57` (dummy hash timing normalization)
- `config/login.php:59`, `config/login.php:64` (same generic error redirect)

## T-1005 Brute-force lockout activates
Implementation under test:
- `config/login.php:37`, `config/login.php:38`, `config/login.php:39` (`isLocked` check and locked response)
- `config/login.php:61` (`increment` failed attempts)
- `src/Security/RateLimiter.php:32`, `src/Security/RateLimiter.php:50`, `src/Security/RateLimiter.php:65`, `src/Security/RateLimiter.php:69`, `src/Security/RateLimiter.php:70` (lockout logic and lock timestamp set)
- `database/migration_security.sql:5`, `database/migration_security.sql:7` (`failed_attempts`, `lock_time` columns)

## T-1006 Lockout resets after successful login
Implementation under test:
- `config/login.php:76` (`RateLimiter->reset(...)` on success)
- `src/Security/RateLimiter.php:85`, `src/Security/RateLimiter.php:88` (reset SQL sets `failed_attempts=0`, `lock_time=NULL`)

## T-1007 Forgot-password does not enumerate emails
Implementation under test:
- `config/forgot-password.php:29`, `config/forgot-password.php:30` (invalid email still returns success UX)
- `config/forgot-password.php:42`, `config/forgot-password.php:43`, `config/forgot-password.php:75` (same success flow whether user exists or not)

## T-1008 Reset token and expiry generated
Implementation under test:
- `config/forgot-password.php:44` (secure token generation)
- `config/forgot-password.php:45` (future expiry)
- `config/forgot-password.php:47`, `config/forgot-password.php:48` (persist token + expiry)

## T-1009 Reset password updates hash and clears token
Implementation under test:
- `config/reset-password.php:51`, `config/reset-password.php:52` (new bcrypt hash + clear token/expiry)
- `config/reset-password.php:53`, `config/reset-password.php:54` (update execution)

## T-1010 Password policy enforced on reset
Implementation under test:
- `config/reset-password.php:31`, `config/reset-password.php:32`, `config/reset-password.php:33`, `config/reset-password.php:34`, `config/reset-password.php:35` (server-side password policy)
- `config/reset-password.php:37` (reject weak password path)

## 15.3 CSRF Protection

## T-2001 Login CSRF check
Implementation under test:
- `login.php:36` (token field in login form)
- `config/login.php:21`, `config/login.php:22` (token verification + reject on failure)

## T-2002 Register CSRF check
Implementation under test:
- `register.php:25` (token field)
- `config/register.php:21`, `config/register.php:22` (verification + reject)

## T-2003 Record upload CSRF check
Implementation under test:
- `includes/result-modal.php:9` (token field)
- `config/record.php:15`, `config/record.php:16`, `config/record.php:17` (verification + `403`)

## T-2004 Announcement create/delete CSRF check
Implementation under test:
- `dashboard/announcements.php:169` (token field in form)
- `dashboard/announcements.php:292` (token sent in delete request body)
- `config/save_announcement.php:11`, `config/save_announcement.php:12` (create/update CSRF verification)
- `config/delete-announcement.php:11`, `config/delete-announcement.php:12` (delete CSRF verification)

## T-2005 Message send/fetch CSRF check
Implementation under test:
- `config/send_messages.php:11`, `config/send_messages.php:12` (send CSRF verification + `403`)
- `config/get_messages.php:11`, `config/get_messages.php:12` (fetch CSRF verification + `403`)

## 15.4 Access Control and Authorization

## T-3001 Unauthenticated user blocked from dashboard
Implementation under test:
- `includes/dashboard-header.php:14`, `includes/dashboard-header.php:15` (start session + auth guard)
- `src/Security/Auth.php:22`, `src/Security/Auth.php:23`, `src/Security/Auth.php:24` (redirect unauthenticated users)

## T-3002 Patient cannot view another patient's records
Implementation under test:
- `config/fetch-records.php:13` (validated `patient_id`)
- `config/fetch-records.php:18` (owner/staff enforcement)
- `config/security.php:47`, `config/security.php:50`, `config/security.php:51` (owner/staff policy + `403`)

## T-3003 Patient cannot view another patient's details endpoint
Implementation under test:
- `config/patient-details.php:10` (validated `user_id`)
- `config/patient-details.php:15` (owner/staff enforcement)
- `config/security.php:50`, `config/security.php:51`

## T-3004 Patient cannot view another patient's invoice
Implementation under test:
- `config/get-invoice.php:10` (validated invoice ID)
- `config/get-invoice.php:31` (owner/staff enforcement on resolved invoice patient)
- `config/security.php:50`, `config/security.php:51`

## T-3005 Staff roles can access patient records
Implementation under test:
- `config/security.php:50` (staff allowlist: `admin`, `doctors`, `secretary`)
- `config/fetch-records.php:10`, `config/fetch-records.php:18` (protected records endpoint + owner/staff)
- `config/patient-details.php:7`, `config/patient-details.php:15` (protected patient detail endpoint + owner/staff)

## T-3006 Patient cannot start patient-to-patient chat
Implementation under test:
- `config/send_messages.php:32`, `config/send_messages.php:37`, `config/send_messages.php:38`
- `config/get_messages.php:27`, `config/get_messages.php:33`, `config/get_messages.php:34`

## T-3007 Admin-only operations restricted
Implementation under test:
- `config/backup.php:7` (admin-only guard)
- `config/restore.php:7` (admin-only guard)
- `config/delete-users.php:7` (admin-only guard)
- `src/Security/Auth.php:27`, `src/Security/Auth.php:29`, `src/Security/Auth.php:30`, `src/Security/Auth.php:31` (role enforcement + `403`)

## 15.5 Database Security

## T-4001 SQL injection attempt in login email is neutralized
Implementation under test:
- `config/login.php:44`, `config/login.php:50` (prepared statement + bound email)
- `config/login.php:59`, `config/login.php:64` (auth still fails generically)

## T-4002 SQL injection attempt in invoice ID blocked
Implementation under test:
- `config/get-invoice.php:10` (`FILTER_VALIDATE_INT`)
- `config/get-invoice.php:11`, `config/get-invoice.php:12` (invalid ID rejection)
- `config/get-invoice.php:16`, `config/get-invoice.php:22` (prepared statement path)

## T-4003 SQL injection attempt in message body does not alter queries
Implementation under test:
- `config/send_messages.php:42`, `config/send_messages.php:43` (message inserted as bound parameter)
- `config/get_messages.php:38`, `config/get_messages.php:45` (message retrieval query parameterized)

## T-4004 DB credentials loaded from env
Implementation under test:
- `config/db.php:9`, `config/db.php:11`, `config/db.php:12`, `config/db.php:13`, `config/db.php:14`, `config/db.php:16` (env-driven DB connection)
- `config/db.php:20`, `config/db.php:21` (error logged + generic 500)

## T-4005 Direct access to DB script blocked by web server
Implementation under test:
- `config/.htaccess:7`, `config/.htaccess:8`, `config/.htaccess:9` (deny direct `db.php`)

## T-4006 SQL/log files not directly downloadable
Implementation under test:
- `config/.htaccess:3`, `config/.htaccess:4`, `config/.htaccess:5` (deny `.sql` and `.log`)
- `database/.htaccess:3`, `database/.htaccess:4`, `database/.htaccess:5` (deny `.sql`)

## 15.6 Data Protection (Medical Data, Confidentiality, Transport)

## T-5001 Medical record fields encrypted at rest
Implementation under test:
- `src/Security/Encryption.php:49`, `src/Security/Encryption.php:69` (AES-GCM encrypt + encoded payload output)
- `config/record.php:54`, `config/record.php:55`, `config/record.php:56`, `config/record.php:57`, `config/record.php:58` (encrypted fields before insert)
- `config/record.php:72`, `config/record.php:73`, `config/record.php:118`, `config/record.php:119` (blood test result/range encryption)

## T-5002 Medical data decrypts correctly in app view
Implementation under test:
- `config/fetch-records.php:35`, `config/fetch-records.php:40` (decrypt path when payload is encrypted)
- `dashboard/records.php:163`, `dashboard/records.php:166`, `dashboard/records.php:207`, `dashboard/records.php:215` (decrypted values displayed in UI)

## T-5003 Legacy plaintext compatibility
Implementation under test:
- `config/fetch-records.php:35`, `config/fetch-records.php:36` (skip decryption for non-encrypted/legacy plaintext values)

## T-5004 Session cookie flags
Implementation under test:
- `src/Security/SessionManager.php:36` (`HttpOnly`)
- `src/Security/SessionManager.php:40` (`Secure`)
- `src/Security/SessionManager.php:43` (`SameSite=Strict`)
- `src/Security/SessionManager.php:46`, `src/Security/SessionManager.php:49` (strict/cookie-only session hardening)

## T-5005 HTTPS redirect behavior in production mode
Implementation under test:
- `src/Security/SessionManager.php:27`, `src/Security/SessionManager.php:29`, `src/Security/SessionManager.php:31`, `src/Security/SessionManager.php:32`

## T-5006 Backup temp file cleanup
Implementation under test:
- `config/backup.php:45` (create temp file)
- `config/backup.php:64`, `config/backup.php:65` (stream + delete temp file)

## T-5007 Restore upload temp file cleanup
Implementation under test:
- `config/restore.php:23`, `config/restore.php:24` (read uploaded temp + unlink)

## T-5008 Payment endpoint ownership enforcement
Implementation under test:
- `config/create_payment.php:25`, `config/create_payment.php:35`, `config/create_payment.php:36`, `config/create_payment.php:37`

## 15.7 Input Validation and Output Encoding

## T-6001 Invalid date rejected in medical record upload
Implementation under test:
- `config/record.php:48`, `config/record.php:49`, `config/record.php:50`, `config/record.php:51`

## T-6002 Invalid amount rejected in payment link creation
Implementation under test:
- `config/create_payment.php:17`, `config/create_payment.php:20`, `config/create_payment.php:21`, `config/create_payment.php:22`

## T-6003 Invalid receiver ID rejected in message APIs
Implementation under test:
- `config/get_messages.php:17`, `config/get_messages.php:19`, `config/get_messages.php:20`
- `config/send_messages.php:17`, `config/send_messages.php:20`, `config/send_messages.php:21`

## T-6004 XSS payload stored as text, not executed in records UI
Implementation under test:
- `dashboard/records.php:133` (`escapeHtml` helper)
- `dashboard/records.php:163`, `dashboard/records.php:166`, `dashboard/records.php:168`, `dashboard/records.php:207`, `dashboard/records.php:215`, `dashboard/records.php:229`, `dashboard/records.php:230`, `dashboard/records.php:231` (escaped output into HTML template)

## T-6005 XSS payload in patient detail modal not executed
Implementation under test:
- `dashboard/patients.php:113` (`escapeHtml` helper)
- `dashboard/patients.php:131`, `dashboard/patients.php:132`, `dashboard/patients.php:133`, `dashboard/patients.php:134`, `dashboard/patients.php:135` (escaped modal fields)
- `config/patient-details.php:37`, `config/patient-details.php:45` (JSON-only output path, no server-rendered HTML)

## T-6006 Input length constraints in messaging
Implementation under test:
- `config/send_messages.php:28`, `config/send_messages.php:29` (`>2000` rejected with `422`)

## 15.8 Endpoint Protection Inventory Traceability

Records:
- `config/fetch-records.php:10`, `config/fetch-records.php:18`
- `config/record.php:11`, `config/record.php:12`, `config/record.php:15`

Patient profile:
- `config/patient-details.php:7`, `config/patient-details.php:15`
- `config/edit-profile.php:7`, `config/edit-profile.php:8`, `config/edit-profile.php:11`, `config/edit-profile.php:22`
- `config/change-password.php:12`, `config/change-password.php:13`, `config/change-password.php:16`
- `config/change-email.php:12`, `config/change-email.php:13`, `config/change-email.php:16`

Messaging:
- `config/get_users.php:7`
- `config/get_messages.php:7`, `config/get_messages.php:8`, `config/get_messages.php:11`
- `config/send_messages.php:7`, `config/send_messages.php:8`, `config/send_messages.php:11`

Scheduling:
- `config/booking-appointment.php:10`, `config/booking-appointment.php:11`, `config/booking-appointment.php:14`
- `config/cancel-appointment.php:7`, `config/cancel-appointment.php:8`
- `config/complete-appointment.php:7`, `config/complete-appointment.php:8`
- `config/inprogress-appointment.php:7`, `config/inprogress-appointment.php:8`
- `config/noshow-appointment.php:7`, `config/noshow-appointment.php:8`
- `config/reschedule-appointment.php:7`, `config/reschedule-appointment.php:8`

Pregnancy:
- `config/pregnancy.php:10`, `config/pregnancy.php:11`, `config/pregnancy.php:14`, `config/pregnancy.php:28`
- `config/pregnancy-journey.php:10`, `config/pregnancy-journey.php:11`, `config/pregnancy-journey.php:14`, `config/pregnancy-journey.php:27`

Announcements:
- `config/save_announcement.php:7`, `config/save_announcement.php:8`, `config/save_announcement.php:11`
- `config/delete-announcement.php:7`, `config/delete-announcement.php:8`, `config/delete-announcement.php:11`

Closures/calendar:
- `config/clinic-closure.php:7`
- `config/add-closure.php:7`, `config/add-closure.php:10`, `config/add-closure.php:16`
- `config/get-closed-dates.php:7`
- `config/get-booked-times.php:7`

Billing:
- `config/add-invoice.php:10`, `config/add-invoice.php:11`, `config/add-invoice.php:14`
- `config/get-invoice.php:7`, `config/get-invoice.php:31`
- `config/create_payment.php:7`, `config/create_payment.php:8`, `config/create_payment.php:35`

Data operations:
- `config/backup.php:7`
- `config/restore.php:7`, `config/restore.php:8`
