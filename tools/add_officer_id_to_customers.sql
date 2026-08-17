-- Add officer_id column to customers table if it does not exist
ALTER TABLE customers ADD COLUMN officer_id INT NULL AFTER user_id;

-- (Optional) Add foreign key constraint if you want referential integrity
-- ALTER TABLE customers ADD CONSTRAINT fk_customers_officer FOREIGN KEY (officer_id) REFERENCES users(user_id);

-- You may want to backfill officer_id for existing customers if you know which officer added them.
-- Example: UPDATE customers SET officer_id = ... WHERE ...;
