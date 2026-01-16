<?php
require_once 'config/config.php';
require_once 'includes/number_to_words.php';
requireLogin();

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

// Fetch selected signature details if signature selected
$selectedSignature = null;
if (!empty($invoice['selected_signature_id'])) {
    $stmt = $conn->prepare("SELECT * FROM signatures WHERE id = ?");
    $stmt->bind_param("i", $invoice['selected_signature_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $selectedSignature = $result->fetch_assoc();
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?php echo htmlspecialchars($invoice['invoice_number']); ?> - Invoice Manager</title>
    <link rel="stylesheet" href="assets/css/invoice_view.css">
</head>
<body>
    <div class="invoice-actions">
        <div class="left-actions">
            <a href="index.php" class="btn btn-secondary">Back to List</a>
            <a href="edit_invoice.php?id=<?php echo $invoice_id; ?>" class="btn btn-secondary">Edit</a>
        </div>
        <div class="right-actions">
            <button onclick="window.print()" class="btn btn-primary">Print</button>
            <button onclick="shareInvoice()" class="btn btn-primary">Share</button>
            <a href="generate_pdf.php?id=<?php echo $invoice_id; ?>" class="btn btn-primary">Download PDF</a>
        </div>
    </div>
    
    <div class="invoice-container">
        <div class="invoice-wrapper">
            <!-- Decorative wave pattern on left -->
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
                            <?php if (!empty($invoice['po_number'])): ?>
                            
                            <?php endif; ?>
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
                        <strong></strong> <?php echo amountToWords($invoice['total']); ?>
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
                
                <!-- Paid Seal -->
                <?php if (($invoice['payment_status'] ?? 'unpaid') === 'paid'): ?>
                <div class="paid-seal">
                    <img src="uploads/seal/paid_seal.svg" alt="PAID" class="seal-image">
                </div>
                <?php endif; ?>
                
                <!-- Signature -->
                <?php if ($selectedSignature): ?>
                <div class="signature-section">
                    <div class="signature-label">Signature:</div>
                    <div class="signature-image">
                        <img src="<?php echo htmlspecialchars($selectedSignature['image_path']); ?>" alt="<?php echo htmlspecialchars($selectedSignature['name']); ?>" style="max-height: 80px; max-width: 200px;">
                    </div>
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
    </div>
    
    <style>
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
        
        .amount-words {
            margin-top: 15px;
            padding: 10px;
            background: #f0f0f0;
            border-radius: 5px;
            font-size: 12px;
            font-style: italic;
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
        
        .invoice-wrapper {
            position: relative;
        }
        
        @media print {
            .invoice-actions {
                display: none;
            }
            .invoice-container {
                margin: 0;
                padding: 0;
            }
            body {
                background: white;
            }
        }
    </style>
    </div>
    
    <!-- Share Modal -->
    <div id="shareModal" class="share-modal">
        <div class="share-content">
            <h3>Share Invoice</h3>
            <div class="share-buttons">
                <a href="#" onclick="shareEmail()" class="share-btn share-email">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                    </svg>
                </a>
                <a href="#" onclick="shareWhatsApp()" class="share-btn share-whatsapp">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.890-5.335 11.893-11.893A11.821 11.821 0 0020.893 3.488"/>
                    </svg>
                </a>
            </div>
            <button onclick="closeShareModal()" class="btn btn-secondary" style="margin-top: 15px;">Close</button>
        </div>
    </div>
    
    <style>
        .invoice-actions {
            justify-content: space-between !important;
        }
        
        .left-actions, .right-actions {
            display: flex;
            gap: 10px;
        }
        
        .share-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        
        .share-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
        }
        
        .share-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .share-btn {
            padding: 15px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 20px;
            text-decoration: none;
            display: inline-block;
        }
        
        .share-email {
            background: #007bff;
            color: white;
        }
        
        .share-whatsapp {
            background: #25d366;
            color: white;
        }
    </style>
    
    <script>
        function shareInvoice() {
            document.getElementById('shareModal').style.display = 'block';
        }
        
        function closeShareModal() {
            document.getElementById('shareModal').style.display = 'none';
        }
        
        function shareEmail() {
            const subject = 'Invoice <?php echo htmlspecialchars($invoice['invoice_number']); ?>';
            const body = 'Please find the invoice attached.';
            window.location.href = `mailto:?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
            closeShareModal();
        }
        
        function shareWhatsApp() {
            const text = 'Invoice <?php echo htmlspecialchars($invoice['invoice_number']); ?> - Total: Rs. <?php echo number_format($invoice['total'], 2); ?>';
            window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, '_blank');
            closeShareModal();
        }
    </script>
</body>
</html>

