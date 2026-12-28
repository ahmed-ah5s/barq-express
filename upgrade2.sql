USE barq_express_db;
-- Run ONCE, after upgrade.sql
ALTER TABLE users ADD COLUMN is_agent TINYINT(1) NOT NULL DEFAULT 0;
CREATE TABLE wallet_tx (
  id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(10) NOT NULL,
  from_id INT NULL, to_id INT NULL, amount DECIMAL(12,2) NOT NULL, note VARCHAR(30) NULL,
  status VARCHAR(10) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (from_id), INDEX (to_id));
