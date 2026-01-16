-- Add terms_conditions field to admins table
ALTER TABLE admins ADD COLUMN terms_conditions TEXT AFTER payment_method;

-- Add selected_bank_id to invoices table to track which bank was selected
ALTER TABLE invoices ADD COLUMN selected_bank_id INT AFTER bill_to_city_state_zip;
ALTER TABLE invoices ADD COLUMN payment_method ENUM('cash', 'bank') DEFAULT 'cash' AFTER selected_bank_id;

-- Add foreign key for bank selection
ALTER TABLE invoices ADD FOREIGN KEY (selected_bank_id) REFERENCES bank_accounts(id) ON DELETE SET NULL;