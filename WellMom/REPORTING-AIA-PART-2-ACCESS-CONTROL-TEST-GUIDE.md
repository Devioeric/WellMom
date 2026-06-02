# Access Control and Authorization Test Evidence Log

This file will record successful test results for Secure Coding Practice #2: Access Control (Authorization).

Source playbook:

- `REPORTING-AIA-PART-2-SECURITY-TEST-PLAYBOOK.md`
- Tests: `T-2001` to `T-2005`, `T-3001` to `T-3007`

Implementation evidence:

- `config/security.php`
- `src/Security/Auth.php`
- `src/Security/CSRF.php`
- Protected handlers in `config/`

## Local Setup

Start the PHP development server from the parent web root:

```powershell
cd C:\www
& C:\php\php.exe -S 127.0.0.1:8000 -t C:\www
```

Application URL for commands:

```powershell
$Base = "http://127.0.0.1:8000/WellMom"
$Cookie = "C:\www\WellMom\access-control-cookies.txt"
```

Browser URL:

```text
http://127.0.0.1:8000/WellMom/
```

## Confirmed Results

## T-2001 Login CSRF Check

Purpose:

- Confirm login POSTs with invalid CSRF tokens are rejected.

Command:

```powershell
$Base = "http://127.0.0.1:8000/WellMom"
$Cookie = "C:\www\WellMom\access-control-cookies.txt"

Remove-Item $Cookie -ErrorAction SilentlyContinue

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=bad-token" `
  --data-urlencode "email=auth-test-001@test.local" `
  --data-urlencode "password=NewStrongP@ss1" `
  "$Base/config/login.php"
```

Confirmed result:

```text
HTTP/1.1 302 Found
Set-Cookie: PHPSESSID=d8066d768afdc37eec0a31dc98c36c82; path=/; HttpOnly; SameSite=Strict
Location: ../login.php?error=1

Incorrect email or password.
```

Conclusion:

```text
T-2001: PASS
```

## T-2002 Register CSRF Check

Purpose:

- Confirm registration POSTs with invalid CSRF tokens are rejected and do not create user accounts.

Command:

```powershell
$Base = "http://127.0.0.1:8000/WellMom"
$Cookie = "C:\www\WellMom\access-control-cookies.txt"

Remove-Item $Cookie -ErrorAction SilentlyContinue

$BadRegisterEmail = "csrf-register-test@test.local"

curl.exe -i -L -b $Cookie -c $Cookie `
  --data-urlencode "csrf_token=bad-token" `
  --data-urlencode "first_name=Csrf" `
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
  --data-urlencode "email=$BadRegisterEmail" `
  --data-urlencode "password=StrongP@ss1" `
  "$Base/config/register.php"
```

Confirmed HTTP result:

```text
HTTP/1.1 302 Found
Set-Cookie: PHPSESSID=20ef562311e5cbe9ee39a8cac62d957d; path=/; HttpOnly; SameSite=Strict
Location: ../register.php?error=1
```

Database verification:

```sql
SELECT id, email
FROM users
WHERE email='csrf-register-test@test.local';
```

Confirmed database result:

```text
MySQL returned an empty result set (i.e. zero rows).
```

Conclusion:

```text
T-2002: PASS
```

## T-3001 Unauthenticated User Blocked From Dashboard

Purpose:

- Confirm logged-out users cannot access protected dashboard pages.

Command:

```powershell
$Base = "http://127.0.0.1:8000/WellMom"
$Cookie = "C:\www\WellMom\access-control-cookies.txt"

Remove-Item $Cookie -ErrorAction SilentlyContinue

curl.exe -i -b $Cookie -c $Cookie "$Base/dashboard/index.php"
```

Confirmed result:

```text
HTTP/1.1 302 Found
Set-Cookie: PHPSESSID=d14e5a0e6063e42716425b74e51de1ca; path=/; HttpOnly; SameSite=Strict
Location: /WellMom/login.php
```

Conclusion:

```text
T-3001: PASS
```

## Pending Tests

```text
T-2003 Record upload CSRF check
T-2004 Announcement create/delete CSRF check
T-2005 Message send/fetch CSRF check
T-3002 Patient cannot view another patient's records
T-3003 Patient cannot view another patient's details endpoint
T-3004 Patient cannot view another patient's invoice
T-3005 Staff roles can access patient records
T-3006 Patient cannot start patient-to-patient chat
T-3007 Admin-only operations restricted
```
