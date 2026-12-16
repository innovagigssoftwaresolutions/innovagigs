-- Crescias payment-settlement upgrade for databases that already imported
-- 2026_12_16_bachs_financial_upgrade.sql.
-- Back up the database first. Import once; do not run the initial financial
-- upgrade file again on an existing installation.

ALTER TABLE payments
    ADD COLUMN processing_fee_bearer VARCHAR(12) NULL AFTER processing_fee_currency,
    ADD COLUMN settlement_amount DECIMAL(20,2) NULL AFTER actual_collected_amount,
    ADD COLUMN settlement_currency CHAR(3) NULL AFTER settlement_amount,
    ADD COLUMN earnings_available_at TIMESTAMP NULL AFTER succeeded_at,
    ADD COLUMN earnings_released_at TIMESTAMP NULL AFTER earnings_available_at;

-- Payments finalized by the previous implementation already credited the
-- available wallet. Mark them released to prevent duplicate credits.
UPDATE payments
SET earnings_released_at = COALESCE(succeeded_at, updated_at, created_at, CURRENT_TIMESTAMP)
WHERE status = 'successful'
  AND earnings_released_at IS NULL;
