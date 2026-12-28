USE barq_express_db;
-- Run ONCE
ALTER TABLE users ADD COLUMN loan_limit DECIMAL(12,2) NOT NULL DEFAULT 2000;
ALTER TABLE loans ADD COLUMN due_date DATE NULL;
UPDATE loans SET due_date = DATE_ADD(CURDATE(), INTERVAL 30 DAY) WHERE status = 'approved';
