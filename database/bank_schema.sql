-- Add bank accounts table for multiple bank details
CREATE TABLE IF NOT EXISTS bank_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(255) NOT NULL,
    account_holder VARCHAR(255) NOT NULL,
    account_number VARCHAR(100) NOT NULL,
    routing_number VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add selected_bank_id to invoices table
ALTER TABLE invoices ADD COLUMN selected_bank_id INT DEFAULT NULL;
ALTER TABLE invoices ADD FOREIGN KEY (selected_bank_id) REFERENCES bank_accounts(id);

-- Remove old bank fields from admins table (optional cleanup)
-- ALTER TABLE admins DROP COLUMN bank_name;
-- ALTER TABLE admins DROP COLUMN account_number;
-- ALTER TABLE admins DROP COLUMN routing_number;
-- ALTER TABLE admins DROP COLUMN account_holder;