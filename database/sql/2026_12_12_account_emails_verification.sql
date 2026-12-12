-- Crescias — account emails, verification and login alerts
-- Production-safe, idempotent schema check for MySQL 5.7+/8.0 and MariaDB.
--
-- Import with phpMyAdmin. The script does NOT delete or alter existing data.
-- Every column is only added when it is missing, so it is safe to run more
-- than once. If your production database was migrated with the application,
-- importing this file is a no-op.
--
-- Required tables (already created by Laravel's base migrations):
--   users, password_reset_tokens, sessions, jobs, failed_jobs
--
-- If any of those tables is missing, run the normal application migrations
-- first (`php artisan migrate --force`) instead of creating them by hand.

DROP PROCEDURE IF EXISTS crescias_add_column_if_missing;

DELIMITER $$

CREATE PROCEDURE crescias_add_column_if_missing(
    IN p_table VARCHAR(64),
    IN p_column VARCHAR(64),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = p_table
          AND column_name = p_column
    ) THEN
        SET @crescias_ddl = CONCAT(
            'ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition
        );
        PREPARE crescias_stmt FROM @crescias_ddl;
        EXECUTE crescias_stmt;
        DEALLOCATE PREPARE crescias_stmt;
    END IF;
END$$

DELIMITER ;

-- Email verification for every role (students, educators, administrators).
CALL crescias_add_column_if_missing('users', 'email_verified_at', 'TIMESTAMP NULL DEFAULT NULL AFTER `email`');

-- Forced password change after an approved educator receives a temporary password.
CALL crescias_add_column_if_missing('users', 'must_change_password', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `password`');

-- Sign-in audit trail used by the login notification.
CALL crescias_add_column_if_missing('users', 'last_login_at', 'TIMESTAMP NULL DEFAULT NULL AFTER `email_verified_at`');
CALL crescias_add_column_if_missing('users', 'last_login_ip', 'VARCHAR(45) NULL DEFAULT NULL AFTER `last_login_at`');

DROP PROCEDURE IF EXISTS crescias_add_column_if_missing;

-- Optional rollout choice (commented out by default):
-- Existing accounts created before this release may have a NULL
-- email_verified_at. They will still be able to sign in and browse their
-- dashboard, but educators will be asked to verify before publishing courses.
-- Uncomment the statement below only if you want to grandfather existing
-- accounts and require verification for new accounts only.
--
-- UPDATE users
-- SET email_verified_at = COALESCE(created_at, NOW())
-- WHERE email_verified_at IS NULL;

-- Verification report (SELECT only, safe to inspect in phpMyAdmin).
SELECT
    'users.email_verified_at' AS requirement,
    IF(COUNT(*) = 1, 'OK', 'MISSING') AS status
FROM information_schema.columns
WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'email_verified_at'
UNION ALL
SELECT
    'users.must_change_password',
    IF(COUNT(*) = 1, 'OK', 'MISSING')
FROM information_schema.columns
WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'must_change_password'
UNION ALL
SELECT
    'users.last_login_at',
    IF(COUNT(*) = 1, 'OK', 'MISSING')
FROM information_schema.columns
WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'last_login_at'
UNION ALL
SELECT
    'users.last_login_ip',
    IF(COUNT(*) = 1, 'OK', 'MISSING')
FROM information_schema.columns
WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'last_login_ip'
UNION ALL
SELECT
    'jobs table',
    IF(COUNT(*) = 1, 'OK', 'MISSING')
FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_name = 'jobs'
UNION ALL
SELECT
    'failed_jobs table',
    IF(COUNT(*) = 1, 'OK', 'MISSING')
FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_name = 'failed_jobs'
UNION ALL
SELECT
    'sessions table',
    IF(COUNT(*) = 1, 'OK', 'MISSING')
FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_name = 'sessions';
