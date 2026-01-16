<?php
require_once 'config/config.php';
require_once 'includes/number_to_words.php';
requireLogin();

// Load Composer autoloader
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    die('Composer dependencies not installed. Please run: composer install');
}

// Check if DomPDF is available
if (!class_exists('Dompdf\Dompdf')) {
    die('DomPDF library not found. Please run: composer install');
}

use Dompdf\Dompdf;
use Dompdf\Options;

$conn = getDBConnection();

$invoice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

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

// Fetch admin settings for company info and payment method
$stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->bind_param("i", $_SESSION['admin_id']);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch selected bank details if bank payment
$selectedBank = null;
if (!empty($invoice['selected_bank_id'])) {
    $stmt = $conn->prepare("SELECT * FROM bank_accounts WHERE id = ?");
    $stmt->bind_param("i", $invoice['selected_bank_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $selectedBank = $result->fetch_assoc();
    }
    $stmt->close();
}

// Fetch items
$itemsStmt = $conn->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY item_order");
$itemsStmt->bind_param("i", $invoice_id);
$itemsStmt->execute();
$itemsResult = $itemsStmt->get_result();
$items = $itemsResult->fetch_all(MYSQLI_ASSOC);
$itemsStmt->close();

$conn->close();

// Generate HTML for PDF (copy exact structure from view_invoice.php)
ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: white;
            color: #333;
        }
        
        .invoice-wrapper {
            position: relative;
            background: white;
            min-height: 800px;
        }
        
        .wave-pattern {
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 80px;
            background: linear-gradient(135deg, 
                rgba(144, 238, 144, 0.3) 0%,
                rgba(64, 224, 208, 0.3) 25%,
                rgba(255, 255, 0, 0.2) 50%,
                rgba(64, 224, 208, 0.3) 75%,
                rgba(144, 238, 144, 0.3) 100%);
            z-index: 0;
        }
        
        .invoice-content {
            position: relative;
            z-index: 1;
            padding: 40px 40px 40px 120px;
        }
                .paid-seal {
            position: absolute;
            bottom: 20px;
            left: 130px;
            z-index: 100;
        }
        
        .seal-image {
            width: 300px;
            height: auto;
            opacity: 0.9;
        }
        .invoice-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        
        .invoice-title-section {
            flex: 1;
        }
        
        .invoice-title {
            font-size: 48px;
            font-weight: bold;
            color: #1a3a5f;
            margin-bottom: 20px;
            letter-spacing: 2px;
        }
        
        .company-info {
            color: #333;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .company-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .invoice-details-section {
            display: flex;
            gap: 40px;
            flex: 1;
        }
        
        .billing-shipping {
            display: flex;
            gap: 30px;
            flex: 1;
        }
        
        .bill-to-section {
            flex: 1;
        }
        
        .section-heading {
            font-size: 12px;
            font-weight: bold;
            color: #1a3a5f;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .address-block {
            color: #333;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .invoice-meta {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 200px;
        }
        
        .meta-row {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        
        .meta-label {
            font-size: 11px;
            font-weight: bold;
            color: #1a3a5f;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .meta-value {
            font-size: 14px;
            color: #333;
        }
        
        .separator-line {
            height: 2px;
            background: #4caf50;
            margin: 25px 0;
        }
        
        .items-table {
            margin: 20px 0;
        }
        
        .table-header {
            display: flex;
            border-bottom: 2px solid #4caf50;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        
        .table-header .col-description,
        .table-header .col-amount {
            font-size: 12px;
            font-weight: bold;
            color: #1a3a5f;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .table-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        
        .col-description {
            flex: 2;
            color: #333;
            font-size: 14px;
        }
        
        .col-amount {
            flex: 1;
            text-align: right;
            color: #333;
            font-size: 14px;
            font-weight: 500;
        }
        
        .totals-section {
            margin-top: 30px;
            margin-left: auto;
            width: 300px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
            color: #333;
        }
        
        .total-label {
            font-weight: 500;
        }
        
        .total-value {
            font-weight: 500;
        }
        
        .total-final {
            font-size: 20px;
            font-weight: bold;
            color: #1a3a5f;
            padding-top: 10px;
            margin-top: 10px;
            border-top: 2px solid #ddd;
        }
        
        .amount-words {
            margin-top: 15px;
            padding: 10px;
            background: #f0f0f0;
            border-radius: 5px;
            font-size: 12px;
            font-style: italic;
        }
        
        .payment-section {
            margin-top: 30px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: #f9f9f9;
        }
        
        .payment-heading {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        
        .payment-content {
            font-size: 12px;
            line-height: 1.4;
        }
        
        .payment-content div {
            margin-bottom: 3px;
        }
        
        .signature-section {
            margin-top: 40px;
            text-align: right;
        }
        
        .signature {
            font-family: 'Brush Script MT', cursive;
            font-size: 24px;
            color: #333;
            display: inline-block;
        }
        
        .terms-section {
            margin-top: 50px;
            padding-top: 20px;
        }
        
        .terms-heading {
            font-size: 12px;
            font-weight: bold;
            color: #1a3a5f;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .terms-content {
            font-size: 13px;
            color: #333;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="invoice-wrapper">
        <div class="wave-pattern"></div>
        
        <div class="invoice-content">
            <!-- Header Section -->
            <div class="invoice-header">
                <div class="invoice-title-section">
                    <h1 class="invoice-title">INVOICE</h1>
                    <div class="company-info">
                        <div class="company-name"><?php echo htmlspecialchars($admin['company_name'] ?? 'Company Name'); ?></div>
                        <div class="company-address"><?php echo htmlspecialchars($admin['company_address'] ?? ''); ?></div>
                        <div class="company-city"><?php echo htmlspecialchars($admin['company_city_state_zip'] ?? ''); ?></div>
                    </div>
                </div>
                
                <div class="invoice-details-section">
                    <div class="billing-shipping">
                        <div class="bill-to-section">
                            <h3 class="section-heading">BILL TO</h3>
                            <div class="address-block">
                                <div><?php echo htmlspecialchars($invoice['bill_to_name']); ?></div>
                                <div><?php echo htmlspecialchars($invoice['bill_to_address']); ?></div>
                                <div><?php echo htmlspecialchars($invoice['bill_to_city_state_zip']); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="invoice-meta">
                        <div class="meta-row">
                            <span class="meta-label">INVOICE #</span>
                            <span class="meta-value"><?php echo htmlspecialchars($invoice['invoice_number']); ?></span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">INVOICE DATE</span>
                            <span class="meta-value"><?php echo date('m/d/Y', strtotime($invoice['invoice_date'])); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Separator Line -->
            <div class="separator-line"></div>
            
            <!-- Items Table -->
            <div class="items-table">
                <div class="table-header">
                    <div class="col-description">DESCRIPTION</div>
                    <div class="col-amount">AMOUNT</div>
                </div>
                
                <?php foreach ($items as $item): ?>
                <div class="table-row">
                    <div class="col-description"><?php echo htmlspecialchars($item['description']); ?></div>
                    <div class="col-amount">Rs. <?php echo number_format($item['amount'], 2); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Separator Line -->
            <div class="separator-line"></div>
            
            <!-- Totals Section -->
            <div class="totals-section">
                <div class="total-row total-final">
                    <span class="total-label">TOTAL</span>
                    <span class="total-value">Rs. <?php echo number_format($invoice['total'], 2); ?></span>
                </div>
                <div class="amount-words">
                    <strong>Amount in Words:</strong> <?php echo amountToWords($invoice['total']); ?>
                </div>
            </div>
            
            <!-- Payment Method -->
            <?php if ($selectedBank): ?>
            <div class="payment-section">
                <h3 class="payment-heading">PAYMENT DETAILS</h3>
                <div class="payment-content">
                    <div><strong>Bank:</strong> <?php echo htmlspecialchars($selectedBank['bank_name']); ?></div>
                    <div><strong>Account Holder:</strong> <?php echo htmlspecialchars($selectedBank['account_holder']); ?></div>
                    <div><strong>Account Number:</strong> <?php echo htmlspecialchars($selectedBank['account_number']); ?></div>
                    <div><strong>Routing Number:</strong> <?php echo htmlspecialchars($selectedBank['routing_number']); ?></div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Signature -->
            <?php if (!empty($invoice['signature'])): ?>
            <div class="signature-section">
                <div class="signature"><?php echo htmlspecialchars($invoice['signature']); ?></div>
            </div>
            <?php endif; ?>
            
            <!-- Terms & Conditions -->
            <?php if (!empty($invoice['terms'])): ?>
            <div class="terms-section">
                <h3 class="terms-heading">TERMS & CONDITIONS</h3>
                <div class="terms-content"><?php echo nl2br(htmlspecialchars($invoice['terms'])); ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();

// Configure DomPDF
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');

// Create DomPDF instance
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Output PDF
$dompdf->stream('invoice-' . $invoice['invoice_number'] . '.pdf', ['Attachment' => 1]);
?>