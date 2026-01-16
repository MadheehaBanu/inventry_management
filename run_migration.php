<?php
require_once 'config/config.php';

$conn = getDBConnection();

echo "Running database migration...\n";

try {
    // Add terms_conditions field to admins table if it doesn't exist
    $result = $conn->query("SHOW COLUMNS FROM admins LIKE 'terms_conditions'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE admins ADD COLUMN terms_conditions TEXT AFTER payment_method");
        echo "✓ Added terms_conditions to admins table\n";
    } else {
        echo "✓ terms_conditions already exists in admins table\n";
    }

    // Add selected_bank_id to invoices table if it doesn't exist
    $result = $conn->query("SHOW COLUMNS FROM invoices LIKE 'selected_bank_id'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE invoices ADD COLUMN selected_bank_id INT AFTER bill_to_city_state_zip");
        echo "✓ Added selected_bank_id to invoices table\n";
    } else {
        echo "✓ selected_bank_id already exists in invoices table\n";
    }

    // Add payment_method to invoices table if it doesn't exist
    $result = $conn->query("SHOW COLUMNS FROM invoices LIKE 'payment_method'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE invoices ADD COLUMN payment_method ENUM('cash', 'bank') DEFAULT 'cash' AFTER selected_bank_id");
        echo "✓ Added payment_method to invoices table\n";
    } else {
        echo "✓ payment_method already exists in invoices table\n";
    }

    // Check if bank_accounts table exists, if not create it
    $result = $conn->query("SHOW TABLES LIKE 'bank_accounts'");
    if ($result->num_rows == 0) {
        $conn->query("CREATE TABLE bank_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            bank_name VARCHAR(255) NOT NULL,
            account_holder VARCHAR(255) NOT NULL,
            account_number VARCHAR(100) NOT NULL,
            routing_number VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        echo "✓ Created bank_accounts table\n";
    } else {
        echo "✓ bank_accounts table already exists\n";
    }

    // Add foreign key constraint if it doesn't exist
    $result = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                           WHERE TABLE_NAME = 'invoices' AND COLUMN_NAME = 'selected_bank_id' 
                           AND CONSTRAINT_NAME != 'PRIMARY'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE invoices ADD FOREIGN KEY (selected_bank_id) REFERENCES bank_accounts(id) ON DELETE SET NULL");
        echo "✓ Added foreign key constraint for selected_bank_id\n";
    } else {
        echo "✓ Foreign key constraint already exists\n";
    }

    echo "\nMigration completed successfully!\n";

} catch (Exception $e) {
    echo "Error during migration: " . $e->getMessage() . "\n";
}

$conn->close();
?>