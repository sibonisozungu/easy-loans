-- Administrators can grant extra privileges, such as finance duties for a consultant.
ALTER TABLE users ADD COLUMN granted_privileges VARCHAR(255) NULL AFTER revoked_privileges;
