ALTER TABLE users
  ADD COLUMN IF NOT EXISTS avatar_path VARCHAR(255) NULL AFTER phone;

ALTER TABLE chat_messages
  ADD COLUMN IF NOT EXISTS attachment_path VARCHAR(255) NULL AFTER body,
  ADD COLUMN IF NOT EXISTS attachment_mime VARCHAR(100) NULL AFTER attachment_path;

ALTER TABLE user_verifications
  ADD COLUMN IF NOT EXISTS personal_data_ciphertext MEDIUMTEXT NULL AFTER identifier_masked,
  ADD COLUMN IF NOT EXISTS bank_account_masked VARCHAR(24) NULL AFTER personal_data_ciphertext,
  ADD COLUMN IF NOT EXISTS pdpa_consent_at DATETIME NULL AFTER bank_account_masked,
  ADD COLUMN IF NOT EXISTS pdpa_notice_version VARCHAR(32) NULL AFTER pdpa_consent_at;

ALTER TABLE listing_images
  ADD COLUMN IF NOT EXISTS image_url VARCHAR(255) NULL AFTER listing_id,
  ADD COLUMN IF NOT EXISTS thumb_url VARCHAR(255) NULL AFTER image_url;

ALTER TABLE listings
  ADD COLUMN IF NOT EXISTS video_url VARCHAR(500) NULL AFTER video_path;
