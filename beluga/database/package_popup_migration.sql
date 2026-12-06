ALTER TABLE payments
  ADD COLUMN IF NOT EXISTS subtotal_amount DECIMAL(14,2) NULL AFTER amount,
  ADD COLUMN IF NOT EXISTS vat_amount DECIMAL(14,2) NULL AFTER subtotal_amount,
  ADD COLUMN IF NOT EXISTS payment_account_snapshot MEDIUMTEXT NULL AFTER method,
  ADD COLUMN IF NOT EXISTS request_key CHAR(64) NULL UNIQUE AFTER idempotency_key;
