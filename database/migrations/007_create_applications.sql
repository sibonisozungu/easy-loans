CREATE TABLE applications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(30) NULL,
    applicant_id BIGINT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    business_id BIGINT UNSIGNED NULL,
    amount_requested DECIMAL(15,2) NOT NULL,
    term_months SMALLINT UNSIGNED NOT NULL,
    purpose VARCHAR(255) NULL,
    status ENUM('draft','submitted','in_review','documents_pending','pending_approval','declined','offer_issued','awaiting_disbursement','active','settled','withdrawn','expired') NOT NULL DEFAULT 'draft',
    consultant_id BIGINT UNSIGNED NULL,
    recommended_by BIGINT UNSIGNED NULL,
    escalated TINYINT(1) NOT NULL DEFAULT 0,
    submitted_at DATETIME NULL,
    decided_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_applications_reference (reference),
    KEY idx_applications_status (status),
    KEY idx_applications_applicant (applicant_id),
    KEY idx_applications_consultant (consultant_id),
    CONSTRAINT fk_applications_applicant FOREIGN KEY (applicant_id) REFERENCES users(id),
    CONSTRAINT fk_applications_product FOREIGN KEY (product_id) REFERENCES loan_products(id),
    CONSTRAINT fk_applications_business FOREIGN KEY (business_id) REFERENCES businesses(id),
    CONSTRAINT fk_applications_consultant FOREIGN KEY (consultant_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    from_status VARCHAR(30) NULL,
    to_status VARCHAR(30) NOT NULL,
    changed_by BIGINT UNSIGNED NULL,
    note VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_history_app (application_id, created_at),
    CONSTRAINT fk_history_app FOREIGN KEY (application_id) REFERENCES applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    consultant_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_assign_app (application_id),
    CONSTRAINT fk_assign_app FOREIGN KEY (application_id) REFERENCES applications(id),
    CONSTRAINT fk_assign_consultant FOREIGN KEY (consultant_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
