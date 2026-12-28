USE barq_express_db;
-- Run ONCE on barq_express_db
ALTER TABLE users ADD COLUMN balance DECIMAL(12,2) NOT NULL DEFAULT 0;
UPDATE users u SET balance = (SELECT COALESCE(SUM(amount),0) FROM loans WHERE user_id = u.id AND status = 'approved');
CREATE TABLE transfers (
  id INT AUTO_INCREMENT PRIMARY KEY, sender_id INT NOT NULL, receiver_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY, attempt_key VARCHAR(190) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (attempt_key, created_at));
CREATE TABLE IF NOT EXISTS email_outbox (
  id INT AUTO_INCREMENT PRIMARY KEY, to_email VARCHAR(190) NOT NULL, subject VARCHAR(255),
  body MEDIUMTEXT, status VARCHAR(20), sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
