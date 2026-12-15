CREATE TABLE loans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    applicant_id BIGINT UNSIGNED NOT NULL,
    loan_number VARCHAR(30) NOT NULL,
    principal DECIMAL(15,2) NOT NULL,
    interest_rate_annual DECIMAL(6,3) NOT NULL,
    term_months SMALLINT UNSIGNED NOT NULL,
    installment DECIMAL(15,2) NOT NULL,
    initiation_fee DECIMAL(15,2) NOT NULL,
    monthly_service_fee DECIMAL(15,2) NOT NULL,
    total_repayable DECIMAL(15,2) NOT NULL,
    disbursed_on DATE NOT NULL,
    first_due_date DATE NOT NULL,
    status ENUM('active','settled','written_off') NOT NULL DEFAULT 'active',
    settled_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_loans_app (application_id),
    UNIQUE KEY uq_loans_number (loan_number),
    KEY idx_loans_applicant (applicant_id),
    CONSTRAINT fk_loans_app FOREIGN KEY (application_id) REFERENCES applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE repayment_schedule (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    number SMALLINT UNSIGNED NOT NULL,
    due_date DATE NOT NULL,
    principal_due DECIMAL(15,2) NOT NULL,
    interest_due DECIMAL(15,2) NOT NULL,
    fee_due DECIMAL(15,2) NOT NULL,
    total_due DECIMAL(15,2) NOT NULL,
    paid_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    paid_at DATETIME NULL,
    status ENUM('pending','partial','paid') NOT NULL DEFAULT 'pending',
    UNIQUE KEY uq_schedule (loan_id, number),
    KEY idx_schedule_due (due_date, status),
    CONSTRAINT fk_schedule_loan FOREIGN KEY (loan_id) REFERENCES loans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE disbursements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    status ENUM('banking_verified','pending_verification','verified','rejected') NOT NULL,
    beneficiary_enc TEXT NOT NULL,
    banking_verified_by BIGINT UNSIGNED NOT NULL,
    banking_verified_at DATETIME NOT NULL,
    maker_id BIGINT UNSIGNED NULL,
    paid_date DATE NULL,
    bank_reference VARCHAR(80) NULL,
    proof_document_id BIGINT UNSIGNED NULL,
    checker_id BIGINT UNSIGNED NULL,
    checked_at DATETIME NULL,
    check_note VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_disb_app (application_id, status),
    CONSTRAINT fk_disb_app FOREIGN KEY (application_id) REFERENCES applications(id),
    CONSTRAINT fk_disb_proof FOREIGN KEY (proof_document_id) REFERENCES documents(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE repayments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    paid_date DATE NOT NULL,
    method ENUM('eft','cash_deposit','debit_order','other') NOT NULL DEFAULT 'eft',
    bank_reference VARCHAR(80) NOT NULL,
    note VARCHAR(255) NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    reconciled_by BIGINT UNSIGNED NULL,
    reconciled_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_repayments_loan (loan_id, paid_date),
    CONSTRAINT fk_repayments_loan FOREIGN KEY (loan_id) REFERENCES loans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE repayment_allocations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    repayment_id BIGINT UNSIGNED NOT NULL,
    schedule_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    CONSTRAINT fk_alloc_repayment FOREIGN KEY (repayment_id) REFERENCES repayments(id),
    CONSTRAINT fk_alloc_schedule FOREIGN KEY (schedule_id) REFERENCES repayment_schedule(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settlement_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    requested_by BIGINT UNSIGNED NOT NULL,
    status ENUM('requested','provided') NOT NULL DEFAULT 'requested',
    settlement_amount DECIMAL(15,2) NULL,
    valid_until DATE NULL,
    provided_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    provided_at DATETIME NULL,
    KEY idx_settle_loan (loan_id),
    CONSTRAINT fk_settle_loan FOREIGN KEY (loan_id) REFERENCES loans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
