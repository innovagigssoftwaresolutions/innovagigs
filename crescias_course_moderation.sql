-- =====================================================================
-- Crescias — Course moderation + auth login audit upgrade
-- =====================================================================
-- Safe, additive upgrade for an EXISTING Crescias database.
-- Import with phpMyAdmin (or mysql CLI). It never drops/recreates tables,
-- never changes existing course content, enrolments, purchases or users,
-- and can be executed more than once.
--
-- Existing public courses keep moderation_status = 'published'.
-- Existing drafts keep moderation_status = 'draft' and stay hidden.
-- `courses.published` remains the public visibility flag.
-- =====================================================================

SET @old_sql_mode = @@sql_mode;
SET @@sql_mode = '';

DELIMITER $$

DROP PROCEDURE IF EXISTS crescias_apply_course_moderation $$

CREATE PROCEDURE crescias_apply_course_moderation()
BEGIN
    DECLARE db_name VARCHAR(64) DEFAULT DATABASE();

    -- ----------------------------- courses -----------------------------
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'moderation_status'
    ) THEN
        ALTER TABLE `courses`
            ADD COLUMN `moderation_status` VARCHAR(32) NOT NULL DEFAULT 'draft' AFTER `published`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'submitted_at'
    ) THEN
        ALTER TABLE `courses` ADD COLUMN `submitted_at` TIMESTAMP NULL AFTER `moderation_status`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'approved_at'
    ) THEN
        ALTER TABLE `courses` ADD COLUMN `approved_at` TIMESTAMP NULL AFTER `submitted_at`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'reviewed_at'
    ) THEN
        ALTER TABLE `courses` ADD COLUMN `reviewed_at` TIMESTAMP NULL AFTER `approved_at`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'reviewed_by'
    ) THEN
        ALTER TABLE `courses` ADD COLUMN `reviewed_by` BIGINT UNSIGNED NULL AFTER `reviewed_at`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'moderation_note'
    ) THEN
        ALTER TABLE `courses` ADD COLUMN `moderation_note` TEXT NULL AFTER `reviewed_by`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'rejection_reason'
    ) THEN
        ALTER TABLE `courses` ADD COLUMN `rejection_reason` TEXT NULL AFTER `moderation_note`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'content_hash'
    ) THEN
        ALTER TABLE `courses` ADD COLUMN `content_hash` VARCHAR(64) NULL AFTER `rejection_reason`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'courses' AND INDEX_NAME = 'courses_moderation_status_index'
    ) THEN
        ALTER TABLE `courses` ADD INDEX `courses_moderation_status_index` (`moderation_status`);
    END IF;

    -- ------------------------------ users ------------------------------
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'users' AND COLUMN_NAME = 'last_login_at'
    ) THEN
        ALTER TABLE `users` ADD COLUMN `last_login_at` TIMESTAMP NULL AFTER `email_verified_at`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = db_name AND TABLE_NAME = 'users' AND COLUMN_NAME = 'last_login_ip'
    ) THEN
        ALTER TABLE `users` ADD COLUMN `last_login_ip` VARCHAR(45) NULL AFTER `last_login_at`;
    END IF;
END $$

DELIMITER ;

CALL crescias_apply_course_moderation();
DROP PROCEDURE IF EXISTS crescias_apply_course_moderation;

-- Backfill moderation state from the existing visibility flag.
-- A freshly added column defaults to 'draft' for every existing row, so
-- published rows must be promoted explicitly. Only untouched states are
-- changed: a later re-run can never downgrade a pending/rejected course.
UPDATE `courses`
SET `moderation_status` = 'published'
WHERE `published` = 1 AND (`moderation_status` IS NULL OR `moderation_status` IN ('', 'draft'));

UPDATE `courses`
SET `moderation_status` = 'draft'
WHERE `published` = 0 AND (`moderation_status` IS NULL OR `moderation_status` = '');

-- Existing published courses receive an approval timestamp (display only).
UPDATE `courses`
SET `approved_at` = COALESCE(`updated_at`, `created_at`, NOW())
WHERE `published` = 1 AND `approved_at` IS NULL;

-- content_hash intentionally stays NULL here. The application cannot match a
-- MySQL SHA2/CONCAT_WS digest against its PHP JSON fingerprint. A missing
-- baseline is handled safely: the next creator edit withdraws the course from
-- public discovery until an administrator approves it and records a fresh
-- baseline hash.

SET @@sql_mode = @old_sql_mode;

-- =====================================================================
-- Verification (optional — safe read-only queries)
-- =====================================================================
-- SELECT moderation_status, COUNT(*) AS courses FROM courses GROUP BY moderation_status;
-- SELECT id, name, slug, published, moderation_status, approved_at FROM courses ORDER BY id;
