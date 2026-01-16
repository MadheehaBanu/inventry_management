<?php
require_once 'config/config.php';
requireLogin();

$conn = getDBConnection();

// Handle payment status update
if (isset($_POST['update_status']) && isset($_POST['invoice_id']) && isset($_POST['payment_status'])) {
    $invoiceId = intval($_POST['invoice_id']);
    $paymentStatus = $_POST['payment_status'];
    $stmt = $conn->prepare("UPDATE invoices SET payment_status = ? WHERE id = ?");
    $stmt->bind_param("si", $paymentStatus, $invoiceId);
    $stmt->execute();
    $stmt->close();
    header('Location: index.php');
    exit();
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $invoiceId = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM invoices WHERE id = ?");
    $stmt->bind_param("i", $invoiceId);
    $stmt->execute();
    $stmt->close();
    header('Location: index.php');
    exit();
}

// Fetch all invoices
$sql = "SELECT id, invoice_number, invoice_date, bill_to_name, total, payment_status, created_at 
        FROM invoices 
        ORDER BY id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Manager - Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        
        .header {
            background: white;
            padding: 20px 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #1a1a1a;
            font-size: 24px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info span {
            color: #666;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 30px;
        }
        
        .actions {
            margin-bottom: 20px;
        }
        
        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: #f8f9fa;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        tbody tr:hover {
            background: #f8f9fa;
        }
        
        .actions-cell {
            display: flex;
            gap: 8px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state h2 {
            margin-bottom: 10px;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Invoice Manager</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
            <a href="logout.php" class="btn btn-secondary">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="actions">
            <a href="create_invoice.php" class="btn btn-primary">+ Create New Invoice</a>
            <a href="settings.php" class="btn btn-secondary">Settings</a>
        </div>
        
        <div class="table-container">
            <?php if ($result && $result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Date</th>
                            <th>Bill To</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($invoice = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($invoice['invoice_date'])); ?></td>
                                <td><?php echo htmlspecialchars($invoice['bill_to_name']); ?></td>
                                <td>Rs. <?php echo number_format($invoice['total'], 2); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="invoice_id" value="<?php echo $invoice['id']; ?>">
                                        <input type="hidden" name="update_status" value="1">
                                        <label style="margin-right: 10px;">
                                            <input type="radio" name="payment_status" value="unpaid" 
                                                   <?php echo ($invoice['payment_status'] ?? 'unpaid') === 'unpaid' ? 'checked' : ''; ?>
                                                   onchange="this.form.submit()"> Unpaid
                                        </label>
                                        <label>
                                            <input type="radio" name="payment_status" value="paid" 
                                                   <?php echo ($invoice['payment_status'] ?? 'unpaid') === 'paid' ? 'checked' : ''; ?>
                                                   onchange="this.form.submit()"> Paid
                                        </label>
                                    </form>
                                </td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="view_invoice.php?id=<?php echo $invoice['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                        <a href="edit_invoice.php?id=<?php echo $invoice['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                                        <a href="?delete=<?php echo $invoice['id']; ?>" 
                                           class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Are you sure you want to delete this invoice?');">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <h2>No Invoices Yet</h2>
                    <p>Create your first invoice to get started.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php $conn->close(); ?>
</body>
</html>

