-- Migration: Add verification columns to users and service_providers
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_verified TINYINT(1) DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS verification_token VARCHAR(255) DEFAULT NULL;

ALTER TABLE service_providers ADD COLUMN IF NOT EXISTS verification_token VARCHAR(255) DEFAULT NULL;

-- (Optional) Index for quicker verification lookups
CREATE INDEX IF NOT EXISTS idx_users_ver_token ON users(verification_token);
CREATE INDEX IF NOT EXISTS idx_providers_ver_token ON service_providers(verification_token);
