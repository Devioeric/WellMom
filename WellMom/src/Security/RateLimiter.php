<?php

declare(strict_types=1);

namespace WellMom\Security;

/**
 * Database-backed brute-force protection for login attempts.
 *
 * Requires the `users` table to have two extra columns added by
 * database/migration_security.sql:
 *   - failed_attempts  TINYINT UNSIGNED NOT NULL DEFAULT 0
 *   - lock_time        DATETIME DEFAULT NULL
 */
class RateLimiter
{
    private \mysqli $conn;
    private int $maxAttempts;
    private int $lockSeconds;

    public function __construct(\mysqli $conn, int $maxAttempts = 5, int $lockMinutes = 15)
    {
        $this->conn        = $conn;
        $this->maxAttempts = $maxAttempts;
        $this->lockSeconds = $lockMinutes * 60;
    }

    /**
     * Returns true if the account is currently locked.
     * Automatically resets an expired lock.
     */
    public function isLocked(string $email): bool
    {
        $stmt = $this->conn->prepare(
            'SELECT failed_attempts, lock_time FROM users WHERE email = ?'
        );
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return false;
        }

        if ((int)$row['failed_attempts'] >= $this->maxAttempts && $row['lock_time'] !== null) {
            $lockExpiry = strtotime((string)$row['lock_time']) + $this->lockSeconds;
            if (time() < $lockExpiry) {
                return true;
            }
            $this->reset($email);
        }

        return false;
    }

    /**
     * Increments the failed-attempts counter and sets lock_time when
     * the threshold is reached.
     */
    public function increment(string $email): void
    {
        $stmt = $this->conn->prepare(
            'UPDATE users
             SET failed_attempts = failed_attempts + 1,
                 lock_time = IF(failed_attempts + 1 >= ?, NOW(), lock_time)
             WHERE email = ?'
        );
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('is', $this->maxAttempts, $email);
        $stmt->execute();
        $stmt->close();
    }

    /**
     * Clears the counter and lock after a successful login.
     */
    public function reset(string $email): void
    {
        $stmt = $this->conn->prepare(
            'UPDATE users SET failed_attempts = 0, lock_time = NULL WHERE email = ?'
        );
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->close();
    }

    /**
     * Returns the number of seconds remaining in the current lockout,
     * or 0 if the account is not locked.
     */
    public function secondsRemaining(string $email): int
    {
        $stmt = $this->conn->prepare(
            'SELECT lock_time FROM users WHERE email = ?'
        );
        if (!$stmt) {
            return 0;
        }

        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || $row['lock_time'] === null) {
            return 0;
        }

        $remaining = (strtotime((string)$row['lock_time']) + $this->lockSeconds) - time();
        return max(0, (int)$remaining);
    }
}
