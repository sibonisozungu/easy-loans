-- Interest can be quoted per month or per year, and the initiation fee can be added to the loan (and earn
-- interest) or charged on top. Staff other than administrators can send change requests to an administrator.
ALTER TABLE loan_products
    CHANGE interest_rate_annual interest_rate DECIMAL(6,3) NULL,
    ADD COLUMN interest_period ENUM('year','month') NOT NULL DEFAULT 'year' AFTER interest_rate,
    ADD COLUMN initiation_fee_mode ENUM('capitalised','separate') NOT NULL DEFAULT 'capitalised' AFTER initiation_fee;

ALTER TABLE offers
    CHANGE interest_rate_annual interest_rate DECIMAL(6,3) NOT NULL,
    ADD COLUMN interest_period ENUM('year','month') NOT NULL DEFAULT 'year' AFTER interest_rate,
    ADD COLUMN initiation_fee_mode ENUM('capitalised','separate') NOT NULL DEFAULT 'capitalised' AFTER initiation_fee;

ALTER TABLE loans
    CHANGE interest_rate_annual interest_rate DECIMAL(6,3) NOT NULL,
    ADD COLUMN interest_period ENUM('year','month') NOT NULL DEFAULT 'year' AFTER interest_rate,
    ADD COLUMN initiation_fee_mode ENUM('capitalised','separate') NOT NULL DEFAULT 'capitalised' AFTER initiation_fee;

ALTER TABLE pending_changes
    MODIFY kind ENUM('product','user','other') NOT NULL,
    ADD COLUMN reason VARCHAR(500) NULL AFTER summary;
