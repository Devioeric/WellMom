-- Example least-privilege MySQL grants for the WellMom app user.
-- Run as a privileged MySQL account and adjust username/host/password.

CREATE USER IF NOT EXISTS 'wellmom_app'@'localhost' IDENTIFIED BY 'replace_with_strong_password';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `login_app`.*
TO 'wellmom_app'@'localhost';

FLUSH PRIVILEGES;

