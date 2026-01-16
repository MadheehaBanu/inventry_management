<?php
require_once 'config/config.php';
requireLogin();

$success = '';
$error = '';

// Get current admin settings
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->bind_param("i", $_SESSION['admin_id']);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get all bank accounts
$bankResult = $conn->query("SELECT * FROM bank_accounts ORDER BY bank_name");
$banks = $bankResult ? $bankResult->fetch_all(MYSQLI_ASSOC) : [];

// Get all signatures
$signatureResult = $conn->query("SELECT * FROM signatures ORDER BY name");
$signatures = $signatureResult ? $signatureResult->fetch_all(MYSQLI_ASSOC) : [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_company') {
            $company_name = trim($_POST['company_name'] ?? '');
            $company_address = trim($_POST['company_address'] ?? '');
            $company_city_state_zip = trim($_POST['company_city_state_zip'] ?? '');
            $payment_method = $_POST['payment_method'] ?? 'cash';
            $terms_conditions = trim($_POST['terms_conditions'] ?? '');
            
            if (empty($company_name)) {
                $error = 'Company name is required';
            } else {
                $stmt = $conn->prepare("UPDATE admins SET company_name = ?, company_address = ?, company_city_state_zip = ?, payment_method = ?, terms_conditions = ? WHERE id = ?");
                $stmt->bind_param("sssssi", $company_name, $company_address, $company_city_state_zip, $payment_method, $terms_conditions, $_SESSION['admin_id']);
                
                if ($stmt->execute()) {
                    $success = 'Company settings updated successfully!';
                    // Refresh admin data
                    $stmt->close();
                    $stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
                    $stmt->bind_param("i", $_SESSION['admin_id']);
                    $stmt->execute();
                    $admin = $stmt->get_result()->fetch_assoc();
                } else {
                    $error = 'Error updating settings';
                }
                $stmt->close();
            }
        } elseif ($_POST['action'] === 'add_bank') {
            $bank_name = trim($_POST['bank_name'] ?? '');
            $account_holder = trim($_POST['account_holder'] ?? '');
            $account_number = trim($_POST['account_number'] ?? '');
            $routing_number = trim($_POST['routing_number'] ?? '');
            
            if (empty($bank_name) || empty($account_holder) || empty($account_number)) {
                $error = 'All bank fields are required';
            } else {
                $stmt = $conn->prepare("INSERT INTO bank_accounts (bank_name, account_holder, account_number, routing_number) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $bank_name, $account_holder, $account_number, $routing_number);
                
                if ($stmt->execute()) {
                    $success = 'Bank account added successfully!';
                    // Refresh bank list
                    $bankResult = $conn->query("SELECT * FROM bank_accounts ORDER BY bank_name");
                    $banks = $bankResult ? $bankResult->fetch_all(MYSQLI_ASSOC) : [];
                } else {
                    $error = 'Error adding bank account';
                }
                $stmt->close();
            }
        } elseif ($_POST['action'] === 'delete_bank' && isset($_POST['bank_id'])) {
            $bank_id = intval($_POST['bank_id']);
            $stmt = $conn->prepare("DELETE FROM bank_accounts WHERE id = ?");
            $stmt->bind_param("i", $bank_id);
            
            if ($stmt->execute()) {
                $success = 'Bank account deleted successfully!';
                // Refresh bank list
                $bankResult = $conn->query("SELECT * FROM bank_accounts ORDER BY bank_name");
                $banks = $bankResult ? $bankResult->fetch_all(MYSQLI_ASSOC) : [];
            } else {
                $error = 'Error deleting bank account';
            }
            $stmt->close();
        } elseif ($_POST['action'] === 'add_signature') {
            $signature_name = trim($_POST['signature_name'] ?? '');
            
            if (empty($signature_name)) {
                $error = 'Signature name is required';
            } elseif (!isset($_FILES['signature_image']) || $_FILES['signature_image']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Please select a valid image file';
            } else {
                $file = $_FILES['signature_image'];
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif','image/svg+xml'];
                
                if (!in_array($file['type'], $allowed_types)) {
                    $error = 'Only JPG, PNG, and GIF files are allowed';
                } elseif ($file['size'] > 2 * 1024 * 1024) { // 2MB limit
                    $error = 'File size must be less than 2MB';
                } else {
                    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $new_filename = 'signature_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $upload_path = 'uploads/signatures/' . $new_filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        $stmt = $conn->prepare("INSERT INTO signatures (name, image_path) VALUES (?, ?)");
                        $stmt->bind_param("ss", $signature_name, $upload_path);
                        
                        if ($stmt->execute()) {
                            $success = 'Signature added successfully!';
                            // Refresh signature list
                            $signatureResult = $conn->query("SELECT * FROM signatures ORDER BY name");
                            $signatures = $signatureResult ? $signatureResult->fetch_all(MYSQLI_ASSOC) : [];
                        } else {
                            $error = 'Error saving signature to database';
                            unlink($upload_path); // Delete uploaded file on database error
                        }
                        $stmt->close();
                    } else {
                        $error = 'Error uploading file';
                    }
                }
            }
        } elseif ($_POST['action'] === 'delete_signature' && isset($_POST['signature_id'])) {
            $signature_id = intval($_POST['signature_id']);
            
            // Get signature info before deleting
            $stmt = $conn->prepare("SELECT image_path FROM signatures WHERE id = ?");
            $stmt->bind_param("i", $signature_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $signature = $result->fetch_assoc();
            $stmt->close();
            
            if ($signature) {
                $stmt = $conn->prepare("DELETE FROM signatures WHERE id = ?");
                $stmt->bind_param("i", $signature_id);
                
                if ($stmt->execute()) {
                    // Delete the image file
                    if (file_exists($signature['image_path'])) {
                        unlink($signature['image_path']);
                    }
                    $success = 'Signature deleted successfully!';
                    // Refresh signature list
                    $signatureResult = $conn->query("SELECT * FROM signatures ORDER BY name");
                    $signatures = $signatureResult ? $signatureResult->fetch_all(MYSQLI_ASSOC) : [];
                } else {
                    $error = 'Error deleting signature';
                }
                $stmt->close();
            }
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Invoice Manager</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
        }
        
        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .nav {
            margin-bottom: 30px;
            text-align: center;
        }
        
        .nav a {
            color: #667eea;
            text-decoration: none;
            margin: 0 15px;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        
        .form-section h3 {
            color: #333;
            margin-bottom: 15px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 5px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: 500;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        textarea {
            height: 80px;
            resize: vertical;
        }
        
        .bank-details {
            display: none;
        }
        
        .btn {
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
        }
        
        .btn:hover {
            background: #5568d3;
        }
        
        .bank-list {
            margin-bottom: 20px;
        }
        
        .bank-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 10px;
            background: #f9f9f9;
        }
        
        .bank-info {
            flex: 1;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Admin Settings</h1>
        
        <div class="nav">
            <a href="index.php">← Back to Dashboard</a>
        </div>
        
        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="action" value="update_company">
            <div class="form-section">
                <h3>Company Information</h3>
                
                <div class="form-group">
                    <label for="company_name">Company Name *</label>
                    <input type="text" id="company_name" name="company_name" value="<?php echo htmlspecialchars($admin['company_name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="company_address">Company Address</label>
                    <textarea id="company_address" name="company_address"><?php echo htmlspecialchars($admin['company_address'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="company_city_state_zip">City, State, ZIP</label>
                    <input type="text" id="company_city_state_zip" name="company_city_state_zip" value="<?php echo htmlspecialchars($admin['company_city_state_zip'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method">
                        <option value="cash" <?php echo ($admin['payment_method'] ?? 'cash') === 'cash' ? 'selected' : ''; ?>>Cash</option>
                        <option value="bank" <?php echo ($admin['payment_method'] ?? 'cash') === 'bank' ? 'selected' : ''; ?>>Bank Transfer</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="terms_conditions">Default Terms & Conditions</label>
                    <textarea id="terms_conditions" name="terms_conditions" rows="4"><?php echo htmlspecialchars($admin['terms_conditions'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn">Save Company Settings</button>
            </div>
        </form>
        
        <div class="form-section">
            <h3>Bank Accounts</h3>
            
            <?php if (!empty($banks)): ?>
                <div class="bank-list">
                    <?php foreach ($banks as $bank): ?>
                        <div class="bank-item">
                            <div class="bank-info">
                                <strong><?php echo htmlspecialchars($bank['bank_name']); ?></strong><br>
                                <small><?php echo htmlspecialchars($bank['account_holder']); ?> - <?php echo htmlspecialchars($bank['account_number']); ?></small>
                            </div>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="delete_bank">
                                <input type="hidden" name="bank_id" value="<?php echo $bank['id']; ?>">
                                <button type="submit" class="btn-delete" onclick="return confirm('Delete this bank account?')">Delete</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="action" value="add_bank">
                <h4>Add New Bank Account</h4>
                
                <div class="form-group">
                    <label for="bank_name">Bank Name</label>
                    <input type="text" id="bank_name" name="bank_name" required>
                </div>
                
                <div class="form-group">
                    <label for="account_holder">Account Holder Name</label>
                    <input type="text" id="account_holder" name="account_holder" required>
                </div>
                
                <div class="form-group">
                    <label for="account_number">Account Number</label>
                    <input type="text" id="account_number" name="account_number" required>
                </div>
                
                <div class="form-group">
                    <label for="routing_number">Routing Number</label>
                    <input type="text" id="routing_number" name="routing_number">
                </div>
                
                <button type="submit" class="btn">Add Bank Account</button>
            </form>
        </div>
        
        <div class="form-section">
            <h3>Signatures</h3>
            
            <?php if (!empty($signatures)): ?>
                <div class="bank-list">
                    <?php foreach ($signatures as $signature): ?>
                        <div class="bank-item">
                            <div class="bank-info">
                                <strong><?php echo htmlspecialchars($signature['name']); ?></strong><br>
                                <img src="<?php echo htmlspecialchars($signature['image_path']); ?>" alt="Signature" style="max-height: 50px; max-width: 150px; margin-top: 5px;">
                            </div>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="delete_signature">
                                <input type="hidden" name="signature_id" value="<?php echo $signature['id']; ?>">
                                <button type="submit" class="btn-delete" onclick="return confirm('Delete this signature?')">Delete</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_signature">
                <h4>Add New Signature</h4>
                
                <div class="form-group">
                    <label for="signature_name">Signature Name</label>
                    <input type="text" id="signature_name" name="signature_name" required>
                </div>
                
                <div class="form-group">
                    <label for="signature_image">Signature Image</label>
                    <input type="file" id="signature_image" name="signature_image" accept="image/*" required>
                    <small style="color: #666; font-size: 12px;">Supported formats: JPG, PNG, GIF. Max size: 2MB</small>
                </div>
                
                <button type="submit" class="btn">Add Signature</button>
            </form>
        </div>
    </div>
    
    <script>
        function toggleBankDetails() {
            const paymentMethod = document.getElementById('payment_method').value;
            const bankDetails = document.getElementById('bankDetails');
            
            if (paymentMethod === 'bank') {
                bankDetails.style.display = 'block';
            } else {
                bankDetails.style.display = 'none';
            }
        }
        
        // Show bank details on page load if bank is selected
        document.addEventListener('DOMContentLoaded', function() {
            toggleBankDetails();
        });
    </script>
</body>
</html>