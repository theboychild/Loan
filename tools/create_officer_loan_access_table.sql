-- Table: officer_loan_access
CREATE TABLE IF NOT EXISTS officer_loan_access (
  id INT AUTO_INCREMENT PRIMARY KEY,
  officer_id INT NOT NULL,
  loan_id INT NOT NULL,
  granted_by INT NOT NULL,
  granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_access_officer FOREIGN KEY (officer_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_access_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id) ON DELETE CASCADE,
  CONSTRAINT fk_access_admin FOREIGN KEY (granted_by) REFERENCES users(user_id) ON DELETE SET NULL,
  UNIQUE KEY officer_loan_unique (officer_id, loan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
