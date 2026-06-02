-- Security migration: adds brute-force protection columns to users table
-- Run once against your `login_app` database before deploying the updated login.php

ALTER TABLE `users`
    ADD COLUMN `failed_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0
        COMMENT 'Consecutive failed login attempts' AFTER `status`,
    ADD COLUMN `lock_time` DATETIME DEFAULT NULL
        COMMENT 'Timestamp when account was locked due to too many failed attempts' AFTER `failed_attempts`;
