<?php
require_once '../backend/includes/db_connect.php';
session_start();

$invoice_id = $_GET['invoice_id'] ?? null;
if (!$invoice_id) {
    die("Invalid invoice ID.");
}

// Fetch invoice details
$stmt = $pdo->prepare("
    SELECT i.*, sr.vehicle_name, sr.vehicle_model, sr.customer_id, u.full_name as customer_name, u.email as customer_email 
    FROM invoices i 
    JOIN service_requests sr ON i.request_id = sr.id 
    JOIN users u ON sr.customer_id = u.id 
    WHERE i.id = ?
");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die("Invoice not found.");
}

// Access Control
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin' && $_SESSION['user_id'] != $invoice['customer_id']) {
    die("Unauthorized access.");
}

$stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ?");
$stmt->execute([$invoice_id]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #INV-<?php echo $invoice_id; ?></title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f9; padding: 40px; color: #333; }
        .invoice-container { max-width: 900px; margin: 0 auto; background: white; padding: 50px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .invoice-header { display: flex; justify-content: space-between; border-bottom: 2px solid #eee; padding-bottom: 30px; margin-bottom: 30px; }
        .brand h1 { margin: 0; color: #e63946; font-size: 2.5rem; letter-spacing: -1px; }
        .brand p { margin: 5px 0; color: #777; }
        .invoice-meta h2 { margin: 0; color: #1d3557; }
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 40px; }
        .details-grid h3 { border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px; font-size: 1.1rem; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 40px; }
        table th { background: #1d3557; color: white; padding: 15px; text-align: left; }
        table td { padding: 15px; border-bottom: 1px solid #eee; }
        .totals { margin-left: auto; width: 300px; }
        .total-row { display: flex; justify-content: space-between; padding: 10px 0; }
        .total-row.final { border-top: 2px solid #1d3557; margin-top: 10px; padding-top: 15px; font-weight: 800; font-size: 1.3rem; color: #e63946; }
        .print-btn { position: fixed; top: 20px; right: 20px; background: #e63946; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: 600; }
        @media print { .print-btn { display: none; } body { background: white; padding: 0; } .invoice-container { box-shadow: none; max-width: 100%; border: none; } }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">Print Invoice</button>

    <div class="invoice-container">
        <div class="invoice-header">
            <div class="brand">
                <h1>AUTOSERVE ELITE</h1>
                <p>Premium Vehicle Service & Care</p>
                <p>123 Service Lane, Tech City</p>
                <p>contact@autoserve.com | +1 234 567 890</p>
            </div>
            <div class="invoice-meta" style="text-align: right;">
                <h2>INVOICE</h2>
                <p>Number: <strong>#INV-<?php echo str_pad($invoice_id, 5, '0', STR_PAD_LEFT); ?></strong></p>
                <p>Date: <?php echo date('M d, Y', strtotime($invoice['billing_date'])); ?></p>
                <p>Request: #<?php echo $invoice['request_id']; ?></p>
            </div>
        </div>

        <div class="details-grid">
            <div>
                <h3>Billed To</h3>
                <p><strong><?php echo htmlspecialchars($invoice['customer_name']); ?></strong></p>
                <p><?php echo htmlspecialchars($invoice['customer_email']); ?></p>
                <p>Customer ID: #<?php echo $invoice['request_id']; ?></p>
            </div>
            <div>
                <h3>Vehicle Information</h3>
                <p><strong><?php echo htmlspecialchars($invoice['vehicle_name']); ?></strong></p>
                <p>Model: <?php echo htmlspecialchars($invoice['vehicle_model']); ?></p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Unit Price</th>
                    <th style="text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['description']); ?></td>
                    <td style="text-align: center;"><?php echo $item['quantity']; ?></td>
                    <td style="text-align: right;">$<?php echo number_format($item['unit_price'], 2); ?></td>
                    <td style="text-align: right;">$<?php echo number_format($item['total_price'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>$<?php echo number_format($invoice['total_amount'], 2); ?></span>
            </div>
            <div class="total-row">
                <span>Tax:</span>
                <span>$<?php echo number_format($invoice['tax_amount'], 2); ?></span>
            </div>
            <?php if($invoice['discount'] > 0): ?>
            <div class="total-row">
                <span>Discount:</span>
                <span style="color: #28a745;">-$<?php echo number_format($invoice['discount'], 2); ?></span>
            </div>
            <?php endif; ?>
            <div class="total-row final">
                <span>Final Total:</span>
                <span>$<?php echo number_format($invoice['final_amount'], 2); ?></span>
            </div>
        </div>

        <div style="margin-top: 50px; border-top: 1px solid #eee; padding-top: 20px; font-size: 0.9rem; color: #777; text-align: center;">
            <p>Thank you for choosing AutoServe Elite for your vehicle care!</p>
            <p>Please make payment within 15 days of receiving this invoice.</p>
        </div>
    </div>
</body>
</html>
