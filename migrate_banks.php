<?php
require_once 'config/database.php';

try {
    $conn = getDBConnection();
    
    // Create bank accounts table
    $createTable = "CREATE TABLE IF NOT EXISTS bank_accounts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        bank_name VARCHAR(255) NOT NULL,
        account_holder VARCHAR(255) NOT NULL,
        account_number VARCHAR(100) NOT NULL,
        routing_number VARCHAR(50) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($createTable)) {
        echo "✅ Bank accounts table created<br>";
    } else {
        echo "❌ Error creating bank accounts table: " . $conn->error . "<br>";
    }
    
    // Add selected_bank_id to invoices table
    $addColumn = "ALTER TABLE invoices ADD COLUMN selected_bank_id INT DEFAULT NULL";
    $result = $conn->query($addColumn);
    if ($result) {
        echo "✅ Added selected_bank_id column<br>";
    } else {
        echo "⚠️ selected_bank_id column may already exist<br>";
    }
    
    // Add foreign key
    $addFK = "ALTER TABLE invoices ADD FOREIGN KEY (selected_bank_id) REFERENCES bank_accounts(id)";
    $result = $conn->query($addFK);
    if ($result) {
        echo "✅ Added foreign key constraint<br>";
    } else {
        echo "⚠️ Foreign key may already exist<br>";
    }
    
    echo "<br><strong>Migration completed!</strong><br>";
    echo "<a href='settings.php'>Go to Settings to add bank accounts</a><br>";
    echo "<a href='login.php'>Go to Login</a>";
    
    $conn->close();
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>