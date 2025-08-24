CREATE TABLE IF NOT EXISTS questionnaire_responses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  client_name VARCHAR(190) NULL,
  client_email VARCHAR(190) NULL,
  rdv_date VARCHAR(190) NULL,
  consent TINYINT(1) NOT NULL DEFAULT 0,
  responses LONGTEXT NOT NULL,
  ip VARCHAR(64) NULL,
  user_agent VARCHAR(255) NULL,
  INDEX idx_created_at (created_at),
  INDEX idx_client_email (client_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
