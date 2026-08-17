-- Add created_by to loans table
ALTER TABLE loans ADD COLUMN created_by INT DEFAULT NULL AFTER officer_id;
ALTER TABLE loans ADD CONSTRAINT fk_loan_created_by FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL;

-- Add loan_status_history table
CREATE TABLE IF NOT EXISTS loan_status_history (
  history_id INT NOT NULL AUTO_INCREMENT,
  loan_id INT NOT NULL,
  status ENUM('pending','approved','rejected','disbursed','active','completed','overdue') NOT NULL,
  changed_by INT DEFAULT NULL,
  changed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  comment TEXT,
  PRIMARY KEY (history_id),
  KEY loan_id (loan_id),
  KEY changed_by (changed_by),
  CONSTRAINT fk_history_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id) ON DELETE CASCADE,
  CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (Optional) Add created_by to form_fees, payments, and other tables if you want to track creators
-- Example for payments:
ALTER TABLE payments ADD COLUMN created_by INT DEFAULT NULL AFTER received_by;
ALTER TABLE payments ADD CONSTRAINT fk_payment_created_by FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL;

-- Example for form_fees:
ALTER TABLE form_fees ADD COLUMN created_by INT DEFAULT NULL AFTER collected_by;
ALTER TABLE form_fees ADD CONSTRAINT fk_formfee_created_by FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL;

-- Add indexes for performance if needed
CREATE INDEX idx_loans_created_by ON loans(created_by);
CREATE INDEX idx_payments_created_by ON payments(created_by);
CREATE INDEX idx_formfees_created_by ON form_fees(created_by);

-- End of migration
