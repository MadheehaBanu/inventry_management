<?php
require_once 'config/config.php';
requireLogin();

$conn = getDBConnection();

$invoice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get admin settings for company info
$stmt = $conn->prepare("SELECT company_name, company_address, company_city_state_zip, payment_method, terms_conditions FROM admins WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $_SESSION['admin_id']);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} else {
    $admin = [];
}

// Get bank accounts for dropdown
$bankResult = $conn->query("SELECT * FROM bank_accounts ORDER BY bank_name");
$banks = $bankResult ? $bankResult->fetch_all(MYSQLI_ASSOC) : [];

// Get signatures for dropdown
$signatureResult = $conn->query("SELECT * FROM signatures ORDER BY name");
$signatures = $signatureResult ? $signatureResult->fetch_all(MYSQLI_ASSOC) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoice_date = $_POST['invoice_date'] ?? '';
    $po_number = $_POST['po_number'] ?? '';
    $bill_to_name = $_POST['bill_to_name'] ?? '';
    $bill_to_address = $_POST['bill_to_address'] ?? '';
    $bill_to_city_state_zip = $_POST['bill_to_city_state_zip'] ?? '';
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $selected_bank_id = ($payment_method === 'bank' && !empty($_POST['selected_bank_id'])) ? intval($_POST['selected_bank_id']) : null;
    $selected_signature_id = !empty($_POST['selected_signature_id']) ? intval($_POST['selected_signature_id']) : null;
    $terms = $admin['terms_conditions'] ?? ''; // Use admin's default terms
    
    // Get items
    $items = [];
    if (isset($_POST['item_description']) && isset($_POST['item_amount'])) {
        $descriptions = $_POST['item_description'];
        $amounts = $_POST['item_amount'];
        
        for ($i = 0; $i < count($descriptions); $i++) {
            if (!empty(trim($descriptions[$i])) && !empty(trim($amounts[$i]))) {
                $items[] = [
                    'description' => trim($descriptions[$i]),
                    'amount' => floatval($amounts[$i])
                ];
            }
        }
    }
    
    // Calculate totals
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += $item['amount'];
    }
    $total = $subtotal;
    
    // Update invoice
    $stmt = $conn->prepare("UPDATE invoices SET
        invoice_date = ?, po_number = ?,
        bill_to_name = ?, bill_to_address = ?, bill_to_city_state_zip = ?,
        selected_bank_id = ?, payment_method = ?, subtotal = ?, total = ?, selected_signature_id = ?, terms = ?
        WHERE id = ?");
    
    $stmt->bind_param("sssssissddii",
        $invoice_date, $po_number,
        $bill_to_name, $bill_to_address, $bill_to_city_state_zip,
        $selected_bank_id, $payment_method, $subtotal, $total, $selected_signature_id, $terms,
        $invoice_id
    );
    
    if ($stmt->execute()) {
        // Delete old items
        $deleteStmt = $conn->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
        $deleteStmt->bind_param("i", $invoice_id);
        $deleteStmt->execute();
        $deleteStmt->close();
        
        // Insert new items
        $itemStmt = $conn->prepare("INSERT INTO invoice_items (invoice_id, description, amount, item_order) VALUES (?, ?, ?, ?)");
        foreach ($items as $index => $item) {
            $order = $index + 1;
            $itemStmt->bind_param("isdi", $invoice_id, $item['description'], $item['amount'], $order);
            $itemStmt->execute();
        }
        $itemStmt->close();
        
        $stmt->close();
        $conn->close();
        
        header('Location: view_invoice.php?id=' . $invoice_id);
        exit();
    } else {
        $error = 'Error updating invoice: ' . $conn->error;
    }
    
    $stmt->close();
}

// Fetch invoice data
$stmt = $conn->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: index.php');
    exit();
}

$invoice = $result->fetch_assoc();
$stmt->close();

// Fetch items
$itemsStmt = $conn->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY item_order");
$itemsStmt->bind_param("i", $invoice_id);
$itemsStmt->execute();
$itemsResult = $itemsStmt->get_result();
$items = $itemsResult->fetch_all(MYSQLI_ASSOC);
$itemsStmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Invoice - Invoice Manager</title>
    <link rel="stylesheet" href="assets/css/invoice_form.css">
</head>
<body>
    <div class="header">
        <h1>Edit Invoice: <?php echo htmlspecialchars($invoice['invoice_number']); ?></h1>
        <a href="index.php" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="container">
        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST" id="invoiceForm" class="invoice-form">
            <div class="form-section">
                <h2>Invoice Details</h2>
                <div class="form-row two-columns">
                    <div class="form-group">
                        <label>Invoice Date *</label>
                        <input type="date" name="invoice_date" value="<?php echo $invoice['invoice_date']; ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2>Bill To</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label>Customer Name *</label>
                        <input type="text" name="bill_to_name" value="<?php echo htmlspecialchars($invoice['bill_to_name']); ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Customer Address *</label>
                        <input type="text" name="bill_to_address" value="<?php echo htmlspecialchars($invoice['bill_to_address']); ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>City, State, ZIP *</label>
                        <input type="text" name="bill_to_city_state_zip" value="<?php echo htmlspecialchars($invoice['bill_to_city_state_zip']); ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2>Line Items</h2>
                <div id="itemsContainer">
                    <?php if (count($items) > 0): ?>
                        <?php foreach ($items as $item): ?>
                            <div class="item-row">
                                <div class="form-group item-description">
                                    <label>Description *</label>
                                    <input type="text" name="item_description[]" value="<?php echo htmlspecialchars($item['description']); ?>" required>
                                </div>
                                <div class="form-group item-amount">
                                    <label>Amount *</label>
                                    <input type="number" name="item_amount[]" step="0.01" min="0" class="item-amount-input" value="<?php echo $item['amount']; ?>" required>
                                </div>
                                <button type="button" class="btn-remove-item" onclick="removeItem(this)">Remove</button>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="item-row">
                            <div class="form-group item-description">
                                <label>Description *</label>
                                <input type="text" name="item_description[]" required>
                            </div>
                            <div class="form-group item-amount">
                                <label>Amount *</label>
                                <input type="number" name="item_amount[]" step="0.01" min="0" class="item-amount-input" required>
                            </div>
                            <button type="button" class="btn-remove-item" onclick="removeItem(this)">Remove</button>
                        </div>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-secondary" onclick="addItem()">+ Add Item</button>
            </div>
            
            <div class="form-section">
                <h2>Totals</h2>
                <div class="totals-display">
                    <div class="total-row total-final">
                        <span>TOTAL:</span>
                        <span id="total">Rs. 0.00</span>
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2>Payment Method</h2>
                <div class="form-row two-columns">
                    <div class="form-group">
                        <label>Payment Method *</label>
                        <select name="payment_method" id="payment_method" onchange="toggleBankSelection()" required>
                            <option value="cash" <?php echo ($invoice['payment_method'] ?? 'cash') === 'cash' ? 'selected' : ''; ?>>Cash</option>
                            <option value="bank" <?php echo ($invoice['payment_method'] ?? 'cash') === 'bank' ? 'selected' : ''; ?>>Bank Transfer</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row" id="bankSelection" style="display: <?php echo ($invoice['payment_method'] ?? 'cash') === 'bank' ? 'block' : 'none'; ?>;">
                    <div class="form-group">
                        <label>Select Bank Account *</label>
                        <select name="selected_bank_id" id="selected_bank_id" onchange="showBankDetails()">
                            <option value="">-- Select Bank --</option>
                            <?php foreach ($banks as $bank): ?>
                                <option value="<?php echo $bank['id']; ?>" <?php echo ($invoice['selected_bank_id'] == $bank['id']) ? 'selected' : ''; ?>
                                        data-bank-name="<?php echo htmlspecialchars($bank['bank_name']); ?>"
                                        data-account-holder="<?php echo htmlspecialchars($bank['account_holder']); ?>"
                                        data-account-number="<?php echo htmlspecialchars($bank['account_number']); ?>"
                                        data-routing-number="<?php echo htmlspecialchars($bank['routing_number']); ?>">
                                    <?php echo htmlspecialchars($bank['bank_name'] . ' - ' . $bank['account_holder']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="bankDetails" class="bank-details" style="display: none;">
                            <h4>Bank Details</h4>
                            <p><strong>Bank Name:</strong> <span id="detailBankName"></span></p>
                            <p><strong>Account Holder:</strong> <span id="detailAccountHolder"></span></p>
                            <p><strong>Account Number:</strong> <span id="detailAccountNumber"></span></p>
                            <p><strong>Routing Number:</strong> <span id="detailRoutingNumber"></span></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h2>Additional Information</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label>Signature</label>
                        <select name="selected_signature_id">
                            <option value="">-- No Signature --</option>
                            <?php foreach ($signatures as $signature): ?>
                                <option value="<?php echo $signature['id']; ?>" <?php echo ($invoice['selected_signature_id'] == $signature['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($signature['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Update Invoice</button>
                <a href="view_invoice.php?id=<?php echo $invoice_id; ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
    
    <script src="assets/js/invoice_form.js"></script>
    <script>
        function toggleBankSelection() {
            const paymentMethod = document.getElementById('payment_method').value;
            const bankSelection = document.getElementById('bankSelection');
            const bankSelect = document.getElementById('selected_bank_id');
            const bankDetails = document.getElementById('bankDetails');
            
            if (paymentMethod === 'bank') {
                bankSelection.style.display = 'block';
                bankSelect.required = true;
                // Show bank details if a bank is already selected
                if (bankSelect.value) {
                    showBankDetails();
                }
            } else {
                bankSelection.style.display = 'none';
                bankSelect.required = false;
                bankSelect.value = '';
                bankDetails.style.display = 'none';
            }
        }
        
        function showBankDetails() {
            const bankSelect = document.getElementById('selected_bank_id');
            const bankDetails = document.getElementById('bankDetails');
            const selectedOption = bankSelect.options[bankSelect.selectedIndex];
            
            if (bankSelect.value && selectedOption.dataset.bankName) {
                document.getElementById('detailBankName').textContent = selectedOption.dataset.bankName;
                document.getElementById('detailAccountHolder').textContent = selectedOption.dataset.accountHolder;
                document.getElementById('detailAccountNumber').textContent = selectedOption.dataset.accountNumber;
                document.getElementById('detailRoutingNumber').textContent = selectedOption.dataset.routingNumber || 'N/A';
                bankDetails.style.display = 'block';
            } else {
                bankDetails.style.display = 'none';
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleBankSelection();
        });
    </script>
</body>
</html>

