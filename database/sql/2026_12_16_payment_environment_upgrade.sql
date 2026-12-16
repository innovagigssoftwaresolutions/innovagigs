-- Add an environment snapshot for new payment records.
-- Existing rows remain NULL because their original Bachs environment cannot
-- be established safely from the current application configuration.

ALTER TABLE payments
    ADD COLUMN gateway_environment VARCHAR(10) NULL AFTER currency,
    ADD INDEX payments_gateway_environment_index (gateway_environment);
