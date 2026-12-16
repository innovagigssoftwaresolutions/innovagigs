-- Crescias Bachs financial upgrade
-- Import only after a full database backup.
-- Import once on a copy of production, then in phpMyAdmin production.
-- Order: this file only. It intentionally does not alter existing financial data.

ALTER TABLE courses
    ADD COLUMN price_ngn DECIMAL(20,2) NULL AFTER price,
    ADD COLUMN price_usd DECIMAL(20,2) NULL AFTER price_ngn;

CREATE TABLE IF NOT EXISTS payments (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    course_id BIGINT UNSIGNED NOT NULL,
    creator_id BIGINT UNSIGNED NOT NULL,
    internal_reference VARCHAR(100) NOT NULL UNIQUE,
    gateway_checkout_id VARCHAR(100) NULL UNIQUE,
    gateway_charge_id VARCHAR(100) NULL UNIQUE,
    gateway_transaction_reference VARCHAR(100) NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'initiated',
    currency CHAR(3) NOT NULL,
    gross_amount DECIMAL(20,2) NOT NULL,
    processing_fee DECIMAL(20,2) NOT NULL DEFAULT 0,
    processing_fee_currency CHAR(3) NULL,
    processing_fee_bearer VARCHAR(12) NULL,
    commission_percentage DECIMAL(8,4) NOT NULL DEFAULT 0,
    commission_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
    educator_net DECIMAL(20,2) NOT NULL DEFAULT 0,
    actual_collected_amount DECIMAL(20,2) NULL,
    settlement_amount DECIMAL(20,2) NULL,
    settlement_currency CHAR(3) NULL,
    gateway_payload JSON NULL,
    failure_reason TEXT NULL,
    expires_at TIMESTAMP NULL,
    verified_at TIMESTAMP NULL,
    succeeded_at TIMESTAMP NULL,
    earnings_available_at TIMESTAMP NULL,
    earnings_released_at TIMESTAMP NULL,
    refunded_at TIMESTAMP NULL,
    last_reconciliation_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX payments_status_currency_index (status,currency),
    INDEX payments_reconciliation_index (status,last_reconciliation_at),
    INDEX payments_user_course_index (user_id,course_id),
    CONSTRAINT payments_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT payments_course_fk FOREIGN KEY (course_id) REFERENCES courses(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT payments_creator_fk FOREIGN KEY (creator_id) REFERENCES creators(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_webhook_events (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    event_id VARCHAR(100) NOT NULL UNIQUE,
    event_type VARCHAR(100) NOT NULL,
    payload JSON NOT NULL,
    signature_valid TINYINT(1) NOT NULL DEFAULT 0,
    received_at TIMESTAMP NOT NULL,
    processed_at TIMESTAMP NULL,
    processing_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    last_error TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX payment_webhook_event_type_index (event_type)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallets (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    creator_id BIGINT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL,
    available_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
    pending_amount DECIMAL(20,2) NOT NULL DEFAULT 0,
    locked_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY wallet_creator_currency_unique (creator_id,currency),
    CONSTRAINT wallets_creator_fk FOREIGN KEY (creator_id) REFERENCES creators(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallet_ledger_entries (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    creator_id BIGINT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL,
    entry_type VARCHAR(40) NOT NULL,
    amount DECIMAL(20,2) NOT NULL,
    balance_before DECIMAL(20,2) NOT NULL,
    balance_after DECIMAL(20,2) NOT NULL,
    source_type VARCHAR(100) NOT NULL,
    source_id BIGINT UNSIGNED NOT NULL,
    reason TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY wallet_ledger_source_unique (source_type,source_id,entry_type,currency),
    INDEX wallet_ledger_creator_currency_index (creator_id,currency,created_at),
    CONSTRAINT wallet_ledger_creator_fk FOREIGN KEY (creator_id) REFERENCES creators(id) ON DELETE RESTRICT,
    CONSTRAINT wallet_ledger_created_by_fk FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS creator_bachs_accounts (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    creator_id BIGINT UNSIGNED NOT NULL UNIQUE,
    account_id VARCHAR(100) NOT NULL UNIQUE,
    environment VARCHAR(10) NOT NULL DEFAULT 'sandbox',
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    capabilities JSON NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT creator_bachs_creator_fk FOREIGN KEY (creator_id) REFERENCES creators(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS educator_kyc_submissions (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    creator_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    legal_name VARCHAR(255) NOT NULL,
    country CHAR(2) NOT NULL,
    date_of_birth DATE NULL,
    address TEXT NULL,
    id_type VARCHAR(50) NULL,
    id_document_number VARCHAR(255) NULL,
    id_document_path VARCHAR(255) NOT NULL,
    supporting_document_path VARCHAR(255) NULL,
    review_note TEXT NULL,
    rejection_reason TEXT NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    submitted_at TIMESTAMP NOT NULL,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX educator_kyc_creator_status_index (creator_id,status),
    CONSTRAINT educator_kyc_creator_fk FOREIGN KEY (creator_id) REFERENCES creators(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT educator_kyc_reviewer_fk FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS educator_payout_profiles (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    creator_id BIGINT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL,
    gateway_destination_id VARCHAR(100) NOT NULL UNIQUE,
    destination_type VARCHAR(50) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    is_usable TINYINT(1) NOT NULL DEFAULT 0,
    destination_metadata JSON NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY payout_profile_unique (creator_id,currency,gateway_destination_id),
    CONSTRAINT payout_profile_creator_fk FOREIGN KEY (creator_id) REFERENCES creators(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS withdrawals (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    creator_id BIGINT UNSIGNED NOT NULL,
    payout_profile_id BIGINT UNSIGNED NOT NULL,
    internal_reference VARCHAR(100) NOT NULL UNIQUE,
    gateway_payout_id VARCHAR(100) NULL UNIQUE,
    gateway_reference VARCHAR(100) NULL UNIQUE,
    currency CHAR(3) NOT NULL,
    amount DECIMAL(20,2) NOT NULL,
    fee DECIMAL(20,2) NOT NULL DEFAULT 0,
    total_debited DECIMAL(20,2) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'requested',
    failure_reason TEXT NULL,
    requested_at TIMESTAMP NOT NULL,
    approved_at TIMESTAMP NULL,
    processing_at TIMESTAMP NULL,
    successful_at TIMESTAMP NULL,
    failed_at TIMESTAMP NULL,
    last_reconciliation_at TIMESTAMP NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX withdrawals_creator_currency_status_index (creator_id,currency,status),
    INDEX withdrawals_status_index (status),
    CONSTRAINT withdrawals_creator_fk FOREIGN KEY (creator_id) REFERENCES creators(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT withdrawals_profile_fk FOREIGN KEY (payout_profile_id) REFERENCES educator_payout_profiles(id) ON DELETE RESTRICT,
    CONSTRAINT withdrawals_reviewer_fk FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS withdrawal_otps (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    withdrawal_id BIGINT UNSIGNED NOT NULL,
    otp_hash VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_sent_at TIMESTAMP NOT NULL,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX withdrawal_otps_withdrawal_expiry_index (withdrawal_id,expires_at),
    CONSTRAINT withdrawal_otps_withdrawal_fk FOREIGN KEY (withdrawal_id) REFERENCES withdrawals(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS financial_settings (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(100) NOT NULL UNIQUE,
    `value` TEXT NOT NULL,
    updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

INSERT INTO financial_settings (`key`,`value`,`updated_at`)
VALUES ('commission_percentage','20.0000',NOW())
ON DUPLICATE KEY UPDATE `key`=`key`;

CREATE TABLE IF NOT EXISTS financial_audit_logs (
    id BIGINT UNSIGNED NOT AUTO_INCREMENT PRIMARY KEY,
    actor_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    subject_type VARCHAR(100) NOT NULL,
    subject_id BIGINT UNSIGNED NOT NULL,
    `before` JSON NULL,
    `after` JSON NULL,
    reason TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX financial_audit_action_index (action),
    INDEX financial_audit_subject_index (subject_type,subject_id),
    CONSTRAINT financial_audit_actor_fk FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE enrollments
    ADD COLUMN payment_id BIGINT UNSIGNED NULL AFTER course_id,
    ADD CONSTRAINT enrollments_payment_fk FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL;
