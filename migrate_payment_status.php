<?php
require_once 'config/config.php';

$conn = getDBConnection();

echo "Running payment status migration...\n";

try {
    // Check if payment_status column exists
    $result = $conn->query("SHOW COLUMNS FROM invoices LIKE 'payment_status'");
    if ($result->num_rows == 0) {
        // Add payment_status to invoices table
        $sql = "ALTER TABLE invoices ADD COLUMN payment_status ENUM('unpaid', 'paid') DEFAULT 'unpaid' AFTER total";
        if ($conn->query($sql)) {
            echo "✓ Added payment_status column to invoices table\n";
        } else {
            echo "✗ Error adding payment_status column: " . $conn->error . "\n";
        }
    } else {
        echo "✓ payment_status column already exists\n";
    }
    
    echo "\nMigration completed successfully!\n";
    echo "You can now:\n";
    echo "1. Mark invoices as paid/unpaid from the dashboard\n";
    echo "2. Upload a paid seal image to uploads/seal/paid_seal.png\n";
    echo "3. View invoices to see the paid seal on paid invoices\n";
    
} catch (Exception $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
}

$conn->close();
?>