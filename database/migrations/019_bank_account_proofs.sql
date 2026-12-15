-- Proof of bank account (bank letter or stamped statement) uploaded with the banking details.
CREATE TABLE bank_proofs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    business_id BIGINT UNSIGNED NULL,
    account_last4 CHAR(4) NULL,
    original_name VARCHAR(190) NOT NULL,
    stored_name CHAR(40) NOT NULL,
    mime_type VARCHAR(60) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    sha256 CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bank_proofs_stored (stored_name),
    KEY idx_bank_proofs_user (user_id),
    CONSTRAINT fk_bank_proofs_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE applicant_profiles ADD COLUMN bank_proof_id BIGINT UNSIGNED NULL;
ALTER TABLE businesses ADD COLUMN bank_proof_id BIGINT UNSIGNED NULL;
