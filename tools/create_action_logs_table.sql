-- Create a simple action log table to trace booking/request flow
CREATE TABLE IF NOT EXISTS action_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(100) NOT NULL,
  details TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Usage examples:
-- INSERT INTO action_logs (action, details) VALUES ('request_created', 'request_id=123 user_id=5 provider_id=8');
