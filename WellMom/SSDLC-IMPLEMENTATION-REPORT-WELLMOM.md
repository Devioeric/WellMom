# Secure Software Development Lifecycle (SSDLC) Implementation

## Project Title

Secure Software Development Lifecycle (SSDLC) Implementation for  
**WellMom OB-GYN Clinic Management System**

## I. Group Members

- Group Members: ______________________________________________
- Course/Section: _____________________________________________
- Instructor: _________________________________________________
- Date Submitted: _____________________________________________

---

## II. Introduction

This project implements a full Secure Software Development Lifecycle (SSDLC) for the WellMom OB-GYN Clinic Management System. The SSDLC approach integrates security controls into all phases of development, from requirements and design to coding, testing, deployment, and maintenance.

The objective is to reduce vulnerabilities, protect patient and clinic data, and ensure secure operation of user-facing and administrative workflows. This report demonstrates concrete, code-level implementations already applied in the system, including authentication hardening, role-based authorization, CSRF protection, prepared statements, encryption at rest, secure session handling, and deployment safeguards.

---

## III. System Overview

### A. System Name

**WellMom OB-GYN Clinic Management System**

### B. System Description

The WellMom system is a web-based clinic management platform for OB-GYN operations. It supports multiple user roles and core healthcare workflows while enforcing confidentiality and access control for sensitive records.

#### Purpose of the Application
- Manage patient records, appointments, messages, billing, and clinic operations in one system.
- Securely store and process sensitive medical and personal data.

#### Target Users
- Patients
- Doctors
- Secretary staff
- Administrators

#### Main Features
- User registration, login, verification, and password recovery
- Role-based dashboard and protected endpoints
- Medical record creation and retrieval
- Encrypted sensitive medical fields at rest
- Messaging between authorized users
- Appointment, invoice, and payment handling
- Admin backup and restore operations

### C. Technologies Used

| Component | Technology |
|---|---|
| Frontend | Server-rendered PHP views, HTML, CSS, JavaScript |
| Backend | PHP 8.x (modular security layer in `src/Security`) |
| Database | MySQL / MariaDB |
| Dependency Management | Composer (`composer.json`, `composer.lock`) |
| Mail/Notifications | PHPMailer over SMTP |
| Environment Secrets | `vlucas/phpdotenv` (`.env`) |
| Static Analysis | Psalm (with PHP-version caveat), PHP linter (`php -l`) |
| Authentication | Session-based auth + RBAC (`Auth`, `SessionManager`) |
| External Payment API | PayMongo HTTPS API |
| Web Server Controls | Apache-style `.htaccess` restrictions |

---

## IV. Secure Software Development Lifecycle Implementation

## 1) Risk Assessment

### A. Risk Identification Table

Risk score scale:
- Impact: Low=1, Medium=2, High=3
- Likelihood: Low=1, Medium=2, High=3
- Score = Impact x Likelihood

| Risk | Description | Impact | Likelihood | Score | Mitigation | Current Implementation Evidence |
|---|---|---:|---:|---:|---|---|
| SQL Injection | Malicious SQL payloads in form/API inputs | High | Medium | 6 | Prepared statements + typed validation | `config/*.php` prepared statements, tests `T-4001` to `T-4003` |
| Weak Passwords | Users choose predictable passwords | High | High | 9 | Password policy + hashing | `config/register.php`, `config/reset-password.php`, tests `T-1001`, `T-1010` |
| Unauthorized Access | Users access resources outside role/ownership | High | Medium | 6 | Session auth, RBAC, owner/staff checks | `config/security.php`, `src/Security/Auth.php`, tests `T-3001` to `T-3007` |
| CSRF on State Changes | Forged POST requests trigger actions | High | Medium | 6 | Synchronizer token + verification | `src/Security/CSRF.php`, protected handlers, tests `T-2001` to `T-2005` |
| Brute-force Login | Repeated password guessing | High | Medium | 6 | Failed-attempt counter + lock window | `src/Security/RateLimiter.php`, migration columns, tests `T-1005`, `T-1006` |
| Sensitive Data Exposure at Rest | Medical data stored as plaintext | High | Medium | 6 | AES-256-GCM encryption | `src/Security/Encryption.php`, `config/record.php`, tests `T-5001` to `T-5003` |
| Session Hijack/Fixation | Stolen/fixed session IDs | High | Medium | 6 | HttpOnly/SameSite/Secure cookies, session ID regeneration | `src/Security/SessionManager.php`, test `T-5004` |
| Account Enumeration | Login/forgot-password reveals valid accounts | Medium | High | 6 | Generic error behavior | `config/login.php`, `config/forgot-password.php`, tests `T-1003`, `T-1004`, `T-1007` |
| API/Endpoint Abuse | Excessive or malformed endpoint requests | Medium | Medium | 4 | Method guards, validation, role checks | `require_post()`, `json_response()`, tests in `T-600x` and endpoint inventory |
| Sensitive File Exposure | Direct web access to DB/config scripts | High | Medium | 6 | `.htaccess` deny rules | `config/.htaccess`, `database/.htaccess`, tests `T-4005`, `T-4006` |

### B. Risk Prioritization

Critical/high-priority risks (address first):
1. Weak passwords (Score 9)
2. SQL injection (Score 6)
3. Unauthorized access and privilege abuse (Score 6)
4. Sensitive medical data exposure (Score 6)
5. CSRF and session attacks (Score 6)

Rationale:
- These directly impact confidentiality, integrity, and regulatory trust for patient data.
- Exploitation can lead to unauthorized record access, account compromise, or clinical workflow disruption.
- Controls were implemented at multiple layers (input, session, endpoint, database, and output).

---

## 2) Threat Modeling

### A. STRIDE Analysis

| STRIDE Threat Type | Example in WellMom | Security Control |
|---|---|---|
| Spoofing | Attacker attempts fake login/session usage | Session auth, verified credentials, secure session cookies |
| Tampering | Modified POST payload for records, billing, or messages | CSRF verification, input validation, prepared statements |
| Repudiation | User denies critical action submission | Server-side workflow handling, structured responses, auditable endpoint flows |
| Information Disclosure | Exposure of patient/medical fields | Encryption at rest, role/owner checks, output encoding |
| Denial of Service | Repeated login attempts or endpoint abuse | Brute-force lockout, method restrictions, validation gates |
| Elevation of Privilege | Patient attempts admin/staff actions | RBAC (`require_auth` roles), ownership checks (`require_owner_or_staff`) |

### B. Data Flow Diagram (DFD)

#### Context Diagram

```mermaid
flowchart LR
    U[Users: Patient / Doctor / Secretary / Admin] --> APP[WellMom Web Application]
    APP --> DB[(MySQL Database)]
    APP --> SMTP[SMTP Mail Service]
    APP --> PAY[PayMongo HTTPS API]
    A[Administrator] --> APP
```

#### Level 1 DFD

```mermaid
flowchart TD
    U[User Browser] -->|Login/Register/Forms| P1[Auth and Session Layer]
    P1 -->|Read/Write User Data| DB[(MySQL)]

    U -->|Medical Records Requests| P2[Records Module]
    P2 -->|Encrypted Field Storage| DB
    P2 -->|Decrypted Authorized Response| U

    U -->|Messages| P3[Messaging Module]
    P3 --> DB

    U -->|Appointments/Invoices/Payments| P4[Billing and Scheduling Module]
    P4 --> DB
    P4 --> PAY[PayMongo API]

    A[Admin] -->|Backup/Restore| P5[Data Operations Module]
    P5 --> DB

    P1 -->|Verification / Reset Emails| SMTP[SMTP Mail Service]
```

Key trust boundaries:
- Client browser to application server
- Application server to database
- Application server to third-party services (SMTP, PayMongo over HTTPS)

Security focus points:
- Authentication flow and session issuance
- Authorization checks on every sensitive endpoint
- Data-at-rest protection for clinical fields
- Input/output hardening for user-provided content

---

## 3) Secure Coding Practices

At least three practices were required. This implementation applies multiple practices:

1. Input validation and request method enforcement
2. Password hashing and secure reset
3. Authentication and authorization (RBAC + ownership)
4. CSRF protection
5. Prepared statements (SQL injection prevention)
6. Output encoding (XSS prevention)
7. Encryption at rest for sensitive medical fields

### A. Secure Coding Practice #1 - Input Validation

#### Purpose
Prevent invalid or malicious input from reaching core logic and database operations.

#### Implementation Example (PHP)

```php
$patientId = filter_input(INPUT_POST, 'patients', FILTER_VALIDATE_INT);
$testDate = trim((string)($_POST['date'] ?? ''));
$testType = trim((string)($_POST['test_type'] ?? ''));

$allowedTypes = ['Blood Test', 'Imaging', 'Medication'];
if (!$patientId || $testDate === '' || !in_array($testType, $allowedTypes, true)) {
    http_response_code(422);
    exit('Invalid or missing required fields.');
}

$validDate = \DateTime::createFromFormat('Y-m-d', $testDate);
if (!$validDate || $validDate->format('Y-m-d') !== $testDate) {
    http_response_code(422);
    exit('Invalid date format.');
}
```

#### Explanation
The system validates format, type, required fields, and allowable values before processing.

Evidence:
- `config/record.php`
- Tests `T-6001`, `T-6002`, `T-6003`, `T-6006`

### B. Secure Coding Practice #2 - Password Hashing

#### Purpose
Protect credentials by storing non-reversible hashes instead of plaintext passwords.

#### Implementation Example (PHP)

```php
$passwordHash = password_hash($rawPassword, PASSWORD_BCRYPT);
```

```php
if (!password_verify($password, $hashToVerify)) {
    header('Location: ../login.php?error=1');
    exit();
}
```

#### Explanation
Registration/reset hashes passwords with bcrypt. Login verifies against stored hash.

Evidence:
- `config/register.php`
- `config/login.php`
- `config/reset-password.php`
- Tests `T-1001`, `T-1002`, `T-1009`

### C. Secure Coding Practice #3 - Authentication and Authorization

#### Purpose
Restrict sensitive endpoints and data to legitimate users and allowed roles.

#### Implementation Example (PHP)

```php
function require_auth(array $roles = []): void
{
    SessionManager::start();
    if ($roles === []) {
        Auth::require();
        return;
    }
    Auth::require(...$roles);
}
```

```php
function require_owner_or_staff(int $resourceOwnerId): void
{
    $role = current_user_role();
    if (!in_array($role, ['admin', 'doctors', 'secretary'], true)
        && current_user_id() !== $resourceOwnerId) {
        http_response_code(403);
        exit('Access denied.');
    }
}
```

#### Explanation
The application enforces both role and ownership checks for patient-specific resources.

Evidence:
- `config/security.php`
- `src/Security/Auth.php`
- Tests `T-3001` to `T-3007`

### D. Secure Coding Practice #4 - CSRF Protection

#### Purpose
Prevent cross-site request forgery on state-changing operations.

#### Implementation Example (PHP)

```php
if (!CSRF::verify((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}
```

#### Explanation
Each protected form submits a per-session token; handlers reject invalid or missing tokens.

Evidence:
- `src/Security/CSRF.php`
- Protected handlers in `config/`
- Tests `T-2001` to `T-2005`

### E. Secure Coding Practice #5 - SQL Injection Prevention

#### Purpose
Ensure user input is never concatenated directly into SQL statements.

#### Implementation Example (PHP)

```php
$stmt = $conn->prepare('SELECT id, password, role FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
```

#### Explanation
Prepared statements and parameter binding neutralize SQL payload injection vectors.

Evidence:
- `config/login.php`, `config/get-invoice.php`, `config/send_messages.php`, etc.
- Tests `T-4001`, `T-4002`, `T-4003`

### F. Secure Coding Practice #6 - Output Encoding (XSS Prevention)

#### Purpose
Prevent script execution when rendering user/content data in HTML.

#### Implementation Example (PHP/JS)

```php
<?= htmlspecialchars($item['title']) ?>
```

```javascript
function escapeHtml(value) {
  return String(value)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}
```

#### Explanation
Server-side and client-side output is escaped before DOM/HTML rendering.

Evidence:
- `dashboard/announcements.php`, `dashboard/records.php`, `dashboard/patients.php`
- Tests `T-6004`, `T-6005`

### G. Secure Coding Practice #7 - Encryption of Sensitive Medical Data at Rest

#### Purpose
Protect confidentiality of clinical fields stored in the database.

#### Implementation Example (PHP)

```php
$notes = Encryption::encrypt($notesPlaintext);
$findings = Encryption::encrypt($findingsPlaintext);
```

```php
if (Encryption::isEncrypted($value)) {
    $value = Encryption::decrypt($value);
}
```

#### Explanation
AES-256-GCM is used with random nonce and auth tag. Tampered ciphertext fails decryption.

Evidence:
- `src/Security/Encryption.php`
- `config/record.php`
- `config/fetch-records.php`
- Tests `T-5001`, `T-5002`, `T-5003`

---

## 4) Static Analysis Implementation

### A. Tools Used

| Tool | Purpose | Status in Current Environment |
|---|---|---|
| `php -l` | Syntax/static parse validation for PHP files | Executed successfully |
| Psalm (`vimeo/psalm`) | Deeper static analysis and type checks | Present but incompatible with PHP 8.5 runtime in this environment |
| `rg` targeted scans | Hardcoded secret/session anti-pattern checks | Executed successfully |

### B. Implementation Commands

#### PHP Lint (executed)

```powershell
Get-ChildItem -Recurse -File -Include *.php |
  ? { $_.FullName -notmatch '\\vendor\\' } |
  % { php -l $_.FullName }
```

Observed outcome:
- `ALL_PHP_LINT_PASS`

#### Psalm (attempted)

```powershell
php vendor/bin/psalm --no-cache --no-progress
```

Observed outcome:
- Tool crashes on PHP 8.5 due upstream deprecations (`E_STRICT` and null-offset behavior in Psalm internals).

#### Pattern Scan for Hardcoded Secrets (executed)

```powershell
rg -n "sk_test|smtp\.mailtrap|PAYMONGO_SECRET_KEY" -g "!vendor/**"
```

Observed outcome:
- No hardcoded production secrets detected in application source.

#### Pattern Scan for Legacy Session Calls (executed)

```powershell
rg -n "session_start\(" -g "!vendor/**"
```

Observed outcome:
- No direct legacy `session_start()` usage outside centralized `SessionManager`.

### C. Findings

| Issue Detected | Severity | Resolution |
|---|---|---|
| Hardcoded DB/SMTP/payment secrets risk | High | Moved to `.env` + `phpdotenv` loading |
| Missing CSRF validation in auth/critical handlers (initial state) | High | Added `CSRF::field()` and `CSRF::verify()` checks |
| Brute-force login vulnerability (initial state) | High | Added `RateLimiter` + DB columns (`failed_attempts`, `lock_time`) |
| Account enumeration risk in forgot-password (initial state) | Medium | Unified success response regardless of account existence |
| Session fixation risk (initial state) | High | Added `SessionManager::regenerate()` on successful login |
| Potential XSS output points (initial state) | High | Added server/client escaping (`htmlspecialchars`, `escapeHtml`) |
| Sensitive file exposure (`db.php`, `.sql`, `.log`) risk | High | Added `.htaccess` deny rules |
| Static analyzer compatibility issue under PHP 8.5 | Medium | Run Psalm under supported PHP (8.3) in CI/developer tooling |

### D. Screenshot Evidence

Insert screenshots of:
1. Lint execution output (`ALL_PHP_LINT_PASS`)
2. Psalm execution output showing compatibility issue in PHP 8.5
3. `rg` scan outputs for:
- no hardcoded secrets
- no direct `session_start(`
4. Before/after evidence for resolved findings (from security test playbook)

Suggested screenshot IDs:
- `SAST-01-php-lint-pass.png`
- `SAST-02-psalm-php85-compatibility.png`
- `SAST-03-secret-scan.png`
- `SAST-04-session-scan.png`

---

## 5) Secure Configuration Techniques

### A. Environment Variables

Implemented:
- All sensitive keys and credentials are read from `.env`.
- `.env.example` contains safe placeholders for onboarding.

Example:

```php
$host = $_ENV['DB_HOST'];
$db   = $_ENV['DB_NAME'];
$user = $_ENV['DB_USER'];
$pass = $_ENV['DB_PASS'];
```

Additional keys used:
- `APP_KEY`
- `APP_ENV`
- SMTP keys
- `PAYMONGO_SECRET_KEY`

### B. HTTPS Enforcement and Secure Sessions

Implemented:
- Production HTTP requests are redirected to HTTPS by `SessionManager`.
- Session cookie flags:
  - `HttpOnly`
  - `SameSite=Strict`
  - `Secure` in production/HTTPS contexts
- Session strict mode and cookie-only session ID transport enabled.

### C. Server Access Restriction Rules

Implemented:
- `config/.htaccess`:
  - Denies direct access to `db.php`
  - Denies `.sql` and `.log` file access
- `database/.htaccess`:
  - Denies direct `.sql` file access

### D. Database Least Privilege

Implemented/Documented:
- `database/restricted_db_user.sql` defines a least-privilege grant template for the app user.

### E. Error Handling and Secret Leakage Prevention

Implemented:
- DB connection failures are logged server-side.
- Client receives generic error response (no credential or stack leak).

### F. CORS Configuration Status

Current architecture:
- Same-origin server-rendered web app; no separate cross-origin API service currently required.

Recommendation:
- If frontend/backend are split across domains in future, apply explicit origin allowlist and blocked-by-default CORS policy.

---

## 6) Dependency Management Techniques

### A. Dependency Monitoring

Current package baseline (from `composer.lock`):
- `phpmailer/phpmailer` `6.12.0`
- `vlucas/phpdotenv` `5.6.3`
- `vimeo/psalm` `5.26.1`

Command used:

```powershell
composer show --direct --locked
```

### B. Version Control and Reproducibility

Implemented:
- `composer.json` defines required package versions.
- `composer.lock` pins exact resolved versions for reproducible builds.

Recommended maintenance command:

```powershell
composer update --with-all-dependencies
```

### C. Vulnerability Scanning

Command:

```powershell
composer audit --locked --no-interaction
```

Observed in this environment:
- Audit could not complete due sandbox/network restriction to Packagist.

Recommended execution:
- Run in CI or internet-enabled dev environment on each release branch.

### D. Updating Vulnerable Packages

Policy:
1. Run audit and changelog review.
2. Patch vulnerable package within compatible semver range.
3. Re-run test playbook regression checks.
4. Update release notes and evidence pack.

---

## 7) Server Deployment Requirements and Implementation

### A. Server Requirements

| Requirement | Specification |
|---|---|
| OS | Ubuntu Linux LTS (recommended production) |
| Runtime | PHP 8.2/8.3 recommended for best analyzer compatibility; application code supports PHP 8+ |
| RAM | 2 GB minimum (4 GB recommended) |
| Storage | 20 GB minimum |
| Web Server | Apache or Nginx (must enforce equivalent deny rules) |
| SSL Certificate | Required (TLS enabled) |
| Database Backup | Required (scheduled + restore tested) |
| Secrets Management | Environment variables outside VCS |

### B. Deployment Architecture

```mermaid
flowchart LR
    C[Client Browser] -->|HTTPS| WAF[Firewall / Reverse Proxy]
    WAF --> APP[WellMom App Server]
    APP --> DB[(MySQL Database)]
    APP --> SMTP[SMTP Service]
    APP --> PAY[PayMongo HTTPS API]
```

### C. Deployment Security Measures

#### 1. HTTPS Enabled
- TLS certificate required for production endpoint.
- Redirect HTTP to HTTPS via security session bootstrap in production mode.

#### 2. Firewall Configuration

Example:

```bash
sudo ufw allow 443
sudo ufw allow 80
sudo ufw enable
```

Recommended:
- Restrict DB port access to app server private network only.
- Deny all unnecessary inbound services.

#### 3. Environment Variables
- Store all secrets outside source code repository.
- Rotate credentials on schedule and after incidents.

#### 4. Database Access Restriction
- Use least-privilege DB user grants.
- Do not use root/admin DB account in application runtime.

#### 5. Backup and Recovery
- Backup export and restore workflows exist (`config/backup.php`, `config/restore.php`).
- Temporary files are deleted after use.
- Recovery drills should be scheduled and documented.

---

## V. Testing and Validation

### A. Security Testing Performed

| Test Type | Purpose | Evidence Source |
|---|---|---|
| Authentication Testing | Verify login, reset, lockout, anti-enumeration behavior | `T-1001` to `T-1010` |
| CSRF Testing | Verify token enforcement on state-changing requests | `T-2001` to `T-2005` |
| Authorization Testing | Verify role and owner/staff access boundaries | `T-3001` to `T-3007` |
| SQL Injection Testing | Verify prepared statement protections | `T-4001` to `T-4003` |
| Secure Config Testing | Verify access denial for sensitive files | `T-4005`, `T-4006` |
| Data Protection Testing | Verify encryption at rest and secure session flags | `T-5001` to `T-5008` |
| Input/XSS Testing | Verify invalid input rejection and safe output rendering | `T-6001` to `T-6006` |
| Static Baseline Checks | Lint and secret/session pattern checks | `T-0001` to `T-0003` |

### B. Results Summary

Validated outcomes:
1. PHP syntax baseline passed (`php -l` result: `ALL_PHP_LINT_PASS`).
2. Security controls are implemented across authentication, access control, data protection, and input/output handling.
3. Test playbook and implementation mapping provide traceable evidence between requirements and code.

Known validation constraints in this environment:
1. Psalm execution under PHP 8.5 fails due upstream compatibility issues in the tool itself.
2. Composer advisory audit requires external network access and should be executed in CI or an internet-enabled environment.

Residual risk and follow-up:
1. Add CI job with a supported Psalm runtime (PHP 8.3) plus `composer audit`.
2. Keep quarterly dependency updates and re-run full regression/security suite.

---

## VI. Conclusion

The SSDLC implementation for WellMom significantly improved the system's security posture by embedding security controls into design, coding, validation, and deployment layers.

Key improvements achieved:
1. Stronger authentication and password management.
2. Role- and ownership-based access enforcement across sensitive endpoints.
3. Robust input validation, CSRF protection, and SQL injection defenses.
4. Encryption at rest for sensitive medical fields.
5. Hardened session configuration and secure production transport behavior.
6. Safer secret management and restricted direct access to sensitive files.

Lessons learned:
1. Security controls are most effective when centralized and consistently reused (for example, `config/security.php` and `src/Security/*`).
2. Security tooling must be version-compatible with runtime environments.
3. Test traceability (test-to-code mapping) is essential for review, defense, and regression confidence.

Recommendations:
1. Add automated CI/CD security checks (lint, static analysis, dependency audit, and selected security tests).
2. Implement structured security event logging and alerting for production.
3. Formalize periodic penetration testing and disaster recovery drills.

---

## VII. Appendices

Include the following evidence package:

### A. Required Documents
1. `REPORTING-AIA-PART-2-IMPLEMENTATION-MAPPING.md`
2. `REPORTING-AIA-PART-2-SECURITY-TEST-PLAYBOOK.md`
3. This SSDLC report file

### B. Screenshot Index
1. Static analysis execution and output
2. Authentication and lockout behavior
3. CSRF rejection evidence
4. Access-denied enforcement evidence
5. SQL injection prevention behavior
6. Encrypted-at-rest SQL evidence
7. Decrypted authorized UI evidence
8. Session cookie security flags
9. Input validation rejection responses
10. XSS payload safely escaped in UI

### C. Source Code Snippets
Attach the exact snippets used in Section IV:
- `config/login.php`
- `config/register.php`
- `config/reset-password.php`
- `config/security.php`
- `src/Security/CSRF.php`
- `src/Security/SessionManager.php`
- `src/Security/Encryption.php`
- `config/record.php`
- `.htaccess` security files

### D. Architecture and DFD Artifacts
- Context diagram
- Level 1 DFD
- Deployment architecture diagram

### E. Testing Evidence and Traceability
- Evidence files mapped to `T-xxxx` test IDs
- Requirement-to-screenshot mapping from implementation guide
- Final pass/fail summary sheet with date, tester, and environment

---

## Optional Submission Metadata (Recommended)

Use this template for traceability:

| Item | Value |
|---|---|
| Report Version | 1.0 |
| Generated Date | 2026-05-29 |
| System Version | [Insert release/tag/commit if available] |
| Environment | Local/QA/Production |
| Prepared By | [Insert name] |
| Reviewed By | [Insert name] |

