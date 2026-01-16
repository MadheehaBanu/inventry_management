<?php
require_once 'config/config.php';

$conn = getDBConnection();

echo "Running signature migration...\n";

try {
    // Create signatures table
    $sql = "CREATE TABLE IF NOT EXISTS signatures (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        image_path VARCHAR(500) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($sql)) {
        echo "✓ Signatures table created successfully\n";
    } else {
        echo "✗ Error creating signatures table: " . $conn->error . "\n";
    }
    
    // Check if selected_signature_id column exists
    $result = $conn->query("SHOW COLUMNS FROM invoices LIKE 'selected_signature_id'");
    if ($result->num_rows == 0) {
        // Add selected_signature_id to invoices table
        $sql = "ALTER TABLE invoices ADD COLUMN selected_signature_id INT AFTER total";
        if ($conn->query($sql)) {
            echo "✓ Added selected_signature_id column to invoices table\n";
        } else {
            echo "✗ Error adding selected_signature_id column: " . $conn->error . "\n";
        }
        
        // Add foreign key constraint
        $sql = "ALTER TABLE invoices ADD FOREIGN KEY (selected_signature_id) REFERENCES signatures(id) ON DELETE SET NULL";
        if ($conn->query($sql)) {
            echo "✓ Added foreign key constraint for signatures\n";
        } else {
            echo "✗ Error adding foreign key constraint: " . $conn->error . "\n";
        }
    } else {
        echo "✓ selected_signature_id column already exists\n";
    }
    
    echo "\nMigration completed successfully!\n";
    echo "You can now:\n";
    echo "1. Go to Settings page to add signatures\n";
    echo "2. Create/edit invoices with signature dropdown\n";
    
} catch (Exception $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
}

$conn->close();
?>