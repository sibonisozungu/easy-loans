-- Rates, fees and limits stay NULL until the company supplies verified values.
-- A product is only offered to applicants when it is active AND fully configured.
CREATE TABLE loan_products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL,
    name VARCHAR(100) NOT NULL,
    category ENUM('personal','business') NOT NULL,
    description VARCHAR(255) NULL,
    min_amount DECIMAL(15,2) NULL,
    max_amount DECIMAL(15,2) NULL,
    min_term_months SMALLINT UNSIGNED NULL,
    max_term_months SMALLINT UNSIGNED NULL,
    interest_rate_annual DECIMAL(6,3) NULL,
    initiation_fee DECIMAL(15,2) NULL,
    monthly_service_fee DECIMAL(15,2) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_products_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO loan_products (slug, name, category, description) VALUES
 ('personal', 'Personal Loan', 'personal', 'Finance for personal needs.'),
 ('emergency', 'Emergency Loan', 'personal', 'Finance for unexpected expenses.'),
 ('business', 'Business Loan', 'business', 'Finance for business needs.');

ALTER TABLE users
    ADD COLUMN approval_limit DECIMAL(15,2) NULL AFTER status,
    ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER approval_limit;
