-- First administrator for OLUDNAM. Run once in phpMyAdmin (select the database, then SQL) after every
-- file in database/migrations/ has been applied.
--
-- Do not type a plain password into this file. Make the hash on your own computer:
--   docker compose exec web php bin/hash-password.php --admin you@example.com First Last
-- That prints this statement with your details and password hash already filled in. Paste its output
-- here instead of the example below.
--
-- The statement does nothing if an administrator already exists, so running it twice is harmless.
INSERT INTO users (role, email, password_hash, first_name, last_name, email_verified_at, approval_limit)
SELECT 'admin', 'info@nkaztech.com', 'AQAAAAIAAYagAAAAELzSlJ5JHftRdLDG2VfR7keyzxHnIpv+ZxwW4T0ORChjTRwS6eZO5sA0hp4F0V9j2w==', 'Siboniso', 'Zungu', NOW(), 500000
WHERE NOT EXISTS (SELECT 1 FROM users WHERE role = 'admin');
