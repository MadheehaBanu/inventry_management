-- Migration script to add signature functionality
-- Run this script to update your database

-- Create signatures table
CREATE TABLE IF NOT EXISTS signatures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    image_path VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add selected_signature_id to invoices table
ALTER TABLE invoices ADD COLUMN selected_signature_id INT AFTER total;

-- Add foreign key for signature selection
ALTER TABLE invoices ADD FOREIGN KEY (selected_signature_id) REFERENCES signatures(id) ON DELETE SET NULL;