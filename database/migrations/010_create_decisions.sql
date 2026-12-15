CREATE TABLE recommendations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    consultant_id BIGINT UNSIGNED NOT NULL,
    recommendation ENUM('approve','decline','refer') NOT NULL,
    recommended_amount DECIMAL(15,2) NULL,
    recommended_term SMALLINT UNSIGNED NULL,
    reason VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_reco_app (application_id),
    CONSTRAINT fk_reco_app FOREIGN KEY (application_id) REFERENCES applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE approvals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    approver_id BIGINT UNSIGNED NOT NULL,
    decision ENUM('approved','declined') NOT NULL,
    approved_amount DECIMAL(15,2) NULL,
    approved_term SMALLINT UNSIGNED NULL,
    reason VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_approvals_app (application_id),
    CONSTRAINT fk_approvals_app FOREIGN KEY (application_id) REFERENCES applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE offers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    approval_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    term_months SMALLINT UNSIGNED NOT NULL,
    interest_rate_annual DECIMAL(6,3) NOT NULL,
    initiation_fee DECIMAL(15,2) NOT NULL,
    monthly_service_fee DECIMAL(15,2) NOT NULL,
    installment DECIMAL(15,2) NOT NULL,
    total_repayable DECIMAL(15,2) NOT NULL,
    expires_at DATETIME NOT NULL,
    status ENUM('issued','accepted','declined','expired') NOT NULL DEFAULT 'issued',
    responded_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_offers_app (application_id),
    CONSTRAINT fk_offers_app FOREIGN KEY (application_id) REFERENCES applications(id),
    CONSTRAINT fk_offers_approval FOREIGN KEY (approval_id) REFERENCES approvals(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE agreements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    offer_id BIGINT UNSIGNED NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL,
    reference VARCHAR(40) NOT NULL,
    body_html MEDIUMTEXT NOT NULL,
    accepted_by BIGINT UNSIGNED NOT NULL,
    accepted_name VARCHAR(190) NOT NULL,
    accepted_ip VARCHAR(45) NULL,
    accepted_at DATETIME NOT NULL,
    UNIQUE KEY uq_agreements_offer (offer_id),
    UNIQUE KEY uq_agreements_ref (reference),
    CONSTRAINT fk_agreements_offer FOREIGN KEY (offer_id) REFERENCES offers(id),
    CONSTRAINT fk_agreements_app FOREIGN KEY (application_id) REFERENCES applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
