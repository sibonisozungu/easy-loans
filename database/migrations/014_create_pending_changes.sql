-- Dual control: changes to loan products, approval limits and roles take effect only after a second administrator approves them.
CREATE TABLE pending_changes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    kind ENUM('product','user') NOT NULL,
    target_id BIGINT UNSIGNED NOT NULL,
    summary VARCHAR(255) NOT NULL,
    payload JSON NOT NULL,
    proposed_by BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
    decided_by BIGINT UNSIGNED NULL,
    decided_at DATETIME NULL,
    decision_note VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_changes_status (status, created_at),
    KEY idx_changes_target (kind, target_id, status),
    CONSTRAINT fk_changes_proposer FOREIGN KEY (proposed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
