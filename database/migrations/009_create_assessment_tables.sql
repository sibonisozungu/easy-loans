CREATE TABLE assessments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    assessed_by BIGINT UNSIGNED NOT NULL,
    gross_income DECIMAL(15,2) NOT NULL,
    net_income DECIMAL(15,2) NOT NULL,
    exp_rent DECIMAL(15,2) NOT NULL DEFAULT 0,
    exp_transport DECIMAL(15,2) NOT NULL DEFAULT 0,
    exp_food DECIMAL(15,2) NOT NULL DEFAULT 0,
    exp_debt DECIMAL(15,2) NOT NULL DEFAULT 0,
    exp_other DECIMAL(15,2) NOT NULL DEFAULT 0,
    proposed_installment DECIMAL(15,2) NOT NULL,
    disposable_income DECIMAL(15,2) NOT NULL,
    max_ratio DECIMAL(4,2) NOT NULL,
    affordable TINYINT(1) NOT NULL,
    notes VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_assess_app (application_id, created_at),
    CONSTRAINT fk_assess_app FOREIGN KEY (application_id) REFERENCES applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_notes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    body VARCHAR(2000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notes_app (application_id),
    CONSTRAINT fk_notes_app FOREIGN KEY (application_id) REFERENCES applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    sender_id BIGINT UNSIGNED NOT NULL,
    body VARCHAR(2000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_messages_app (application_id, created_at),
    CONSTRAINT fk_messages_app FOREIGN KEY (application_id) REFERENCES applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
