<?php
// Database connection check and admin setup
require_once 'config/database.php';

echo "<h2>Database Connection Test</h2>";

try {
    // Test database connection
    $conn = getDBConnection();
    echo "✅ Database connection successful<br>";
    
    // Check if admins table exists
    $result = $conn->query("SHOW TABLES LIKE 'admins'");
    if ($result->num_rows > 0) {
        echo "✅ Admins table exists<br>";
        
        // Check if admin user exists
        $stmt = $conn->prepare("SELECT username FROM admins WHERE username = 'admin'");
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo "✅ Admin user exists<br>";
            echo "<p><strong>Try logging in with:</strong></p>";
            echo "<ul><li>Username: admin</li><li>Password: admin123</li></ul>";
        } else {
            echo "❌ Admin user does not exist<br>";
            echo "<p><a href='setup_admin.php'>Click here to create admin user</a></p>";
        }
        
        $stmt->close();
    } else {
        echo "❌ Admins table does not exist<br>";
        echo "<p>Please import the database schema:</p>";
        echo "<ol>";
        echo "<li>Go to <a href='http://localhost/phpmyadmin' target='_blank'>phpMyAdmin</a></li>";
        echo "<li>Click 'Import' tab</li>";
        echo "<li>Choose file: database/schema.sql</li>";
        echo "<li>Click 'Go'</li>";
        echo "</ol>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    echo "<p>Make sure:</p>";
    echo "<ul>";
    echo "<li>MySQL is running in XAMPP</li>";
    echo "<li>Database credentials are correct in config/database.php</li>";
    echo "</ul>";
}

echo "<br><a href='login.php'>← Back to Login</a>";
?>