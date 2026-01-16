-- Add payment status to invoices table
ALTER TABLE invoices ADD COLUMN payment_status ENUM('unpaid', 'paid') DEFAULT 'unpaid' AFTER total;