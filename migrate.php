<?php
require_once 'config/database.php';

try {
    $conn = getDBConnection();
    
    // Add missing columns to admins table
    $alterQueries = [
        "ALTER TABLE admins ADD COLUMN company_name VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE admins ADD COLUMN company_address VARCHAR(500) DEFAULT NULL", 
        "ALTER TABLE admins ADD COLUMN company_city_state_zip VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE admins ADD COLUMN payment_method ENUM('cash', 'bank') DEFAULT 'cash'",
        "ALTER TABLE admins ADD COLUMN bank_name VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE admins ADD COLUMN account_number VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE admins ADD COLUMN routing_number VARCHAR(50) DEFAULT NULL",
        "ALTER TABLE admins ADD COLUMN account_holder VARCHAR(255) DEFAULT NULL"
    ];
    
    foreach ($alterQueries as $query) {
        $result = $conn->query($query);
        if ($result) {
            echo "✅ " . substr($query, 0, 50) . "...<br>";
        } else {
            echo "⚠️ " . substr($query, 0, 50) . "... (may already exist)<br>";
        }
    }
    
    echo "<br><strong>Migration completed!</strong><br>";
    echo "<a href='login.php'>Go to Login</a>";
    
    $conn->close();
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>