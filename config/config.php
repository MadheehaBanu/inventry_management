<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
require_once __DIR__ . '/database.php';

// Base URL configuration
define('BASE_URL', 'http://localhost/invoice_management/');

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_username']);
}

// Redirect to login if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

// Get next invoice number
function getNextInvoiceNumber($conn) {
    $sql = "SELECT invoice_number FROM invoices ORDER BY id DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastNumber = $row['invoice_number'];
        
        // Extract number from format INV-001
        if (preg_match('/INV-(\d+)/', $lastNumber, $matches)) {
            $nextNum = intval($matches[1]) + 1;
            return 'INV-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
        }
    }
    
    return 'INV-001';
}
?>

