-- Administrators can switch individual privileges off for consultants and finance officers.
ALTER TABLE users ADD COLUMN revoked_privileges VARCHAR(255) NULL AFTER approval_limit;
