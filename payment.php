<?php
require_once '../backend/includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$invoice_id = $_GET['invoice_id'] ?? null;
if (!$invoice_id) {
    die("Invalid Invoice ID.");
}

// Fetch invoice and verify ownership
$stmt = $pdo->prepare("
    SELECT i.*, sr.vehicle_name, sr.vehicle_model 
    FROM invoices i 
    JOIN service_requests sr ON i.request_id = sr.id 
    WHERE i.id = ? AND sr.customer_id = ? AND i.status = 'unpaid'
");
$stmt->execute([$invoice_id, $_SESSION['user_id']]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die("Invoice not found or already paid.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Secure Checkout | AutoServe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600&display=swap" rel="stylesheet">
    <style>
        .payment-container { padding: 8rem 5% 2rem; display: flex; justify-content: center; }
        .payment-card { background: var(--glass-bg); padding: 3rem; border-radius: 25px; border: 1px solid var(--glass-border); width: 100%; max-width: 500px; backdrop-filter: blur(10px); }
        .invoice-summary { background: rgba(255,255,255,0.05); padding: 1.5rem; border-radius: 15px; margin-bottom: 2rem; border: 1px solid rgba(255,255,255,0.1); }
        .payment-method { display: flex; gap: 1rem; margin-bottom: 1.5rem; }
        .method-item { flex: 1; padding: 1rem; border-radius: 12px; border: 1px solid var(--glass-border); text-align: center; cursor: pointer; transition: 0.3s; background: rgba(255,255,255,0.02); }
        .method-item:hover { border-color: var(--primary-color); background: rgba(230, 57, 70, 0.05); }
        .method-item i { font-size: 1.5rem; display: block; margin-bottom: 0.5rem; }
    </style>
     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav>
        <div class="logo">AutoServe</div>
        <div class="nav-links">
            <a href="dashboard.php">Back to Dashboard</a>
        </div>
    </nav>

    <div class="payment-container">
        <div class="payment-card">
            <h2 style="margin-bottom: 0.5rem; text-align: center;">Secure Checkout</h2>
            <p style="text-align: center; color: rgba(255,255,255,0.6); margin-bottom: 2rem;">Invoice #INV-<?php echo str_pad($invoice_id, 5, '0', STR_PAD_LEFT); ?></p>

            <div class="invoice-summary">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                    <span>Vehicle:</span>
                    <span style="color: var(--primary-color); font-weight: 600;"><?php echo htmlspecialchars($invoice['vehicle_name']); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; font-size: 0.9rem; color: rgba(255,255,255,0.6);">
                    <span>Model:</span>
                    <span><?php echo htmlspecialchars($invoice['vehicle_model']); ?></span>
                </div>
                <div style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: 1rem; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 1.1rem;">Amount Due:</span>
                    <span style="font-size: 1.5rem; font-weight: 800; color: #06d6a0;">$<?php echo number_format($invoice['final_amount'], 2); ?></span>
                </div>
            </div>

            <h4 style="margin-bottom: 1rem;">Select Payment Method</h4>
            <div class="payment-method">
                <div class="method-item" style="border-color: var(--primary-color);">
                    <i class="fas fa-credit-card"></i>
                    <small>Card</small>
                </div>
                <div class="method-item">
                    <i class="fab fa-paypal"></i>
                    <small>PayPal</small>
                </div>
                <div class="method-item">
                    <i class="fab fa-google-pay"></i>
                    <small>GPay</small>
                </div>
            </div>

            <form action="../backend/process_payment.php" method="POST">
                <input type="hidden" name="invoice_id" value="<?php echo $invoice_id; ?>">
                
                <div class="form-group" style="margin-bottom: 1.2rem;">
                    <label style="display: block; margin-bottom: 0.5rem; color: rgba(255,255,255,0.7); font-size: 0.9rem;">Card Number</label>
                    <input type="text" placeholder="XXXX XXXX XXXX XXXX" style="width: 100%; padding: 0.8rem; border-radius: 10px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.05); color: white;" readonly value="4242 4242 4242 4242">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
                    <div>
                        <label style="display: block; margin-bottom: 0.5rem; color: rgba(255,255,255,0.7); font-size: 0.9rem;">Expiry (MM/YY)</label>
                        <input type="text" placeholder="12/26" style="width: 100%; padding: 0.8rem; border-radius: 10px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.05); color: white;" readonly value="12/26">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 0.5rem; color: rgba(255,255,255,0.7); font-size: 0.9rem;">CVV</label>
                        <input type="text" placeholder="***" style="width: 100%; padding: 0.8rem; border-radius: 10px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.05); color: white;" readonly value="123">
                    </div>
                </div>

                <button type="submit" name="pay_invoice" class="btn-primary" style="width: 100%; font-size: 1.1rem; padding: 1rem;">Complete Payment</button>
            </form>
            
            <p style="text-align: center; margin-top: 1.5rem; font-size: 0.8rem; color: rgba(255,255,255,0.4);">
                <i class="fas fa-lock" style="margin-right: 5px;"></i> End-to-end encrypted & secure payment
            </p>
        </div>
    </div>
</body>
</html>
