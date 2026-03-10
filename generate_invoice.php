<?php
require_once '../backend/includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$request_id = $_GET['request_id'] ?? null;
if (!$request_id) {
    die("Invalid request ID.");
}

$stmt = $pdo->prepare("SELECT sr.*, u.full_name as customer_name FROM service_requests sr JOIN users u ON sr.customer_id = u.id WHERE sr.id = ?");
$stmt->execute([$request_id]);
$request = $stmt->fetch();

if (!$request) {
    die("Request not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Invoice | AutoServe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .invoice-form { padding: 8rem 10% 2rem; max-width: 1000px; margin: 0 auto; }
        .item-row { display: grid; grid-template-columns: 3fr 1fr 1.5fr 1.5fr; gap: 1rem; margin-bottom: 1rem; background: rgba(255,255,255,0.05); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--glass-border); }
        .summary-box { background: rgba(255,255,255,0.1); padding: 2rem; border-radius: 15px; margin-top: 2rem; }
        input { background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--glass-border); padding: 0.8rem; border-radius: 8px; width: 100%; outline: none; }
        label { color: rgba(255,255,255,0.7); display: block; margin-bottom: 0.5rem; }
    </style>
</head>
<body>
    <nav>
        <div class="logo">AutoServe Admin</div>
        <div class="nav-links">
            <a href="admin_dashboard.php">Back to Dashboard</a>
        </div>
    </nav>

    <div class="invoice-form">
        <h2>Generate Service Invoice</h2>
        <p style="margin-bottom: 2rem; color: var(--primary-color);">Request #<?php echo $request_id; ?> - <?php echo htmlspecialchars($request['customer_name']); ?></p>

        <form action="../backend/create_invoice_action.php" method="POST">
            <input type="hidden" name="request_id" value="<?php echo $request_id; ?>">
            <input type="hidden" name="billing_date" value="<?php echo date('Y-m-d'); ?>">
            
            <div id="items-container">
                <div class="item-row">
                    <div>
                        <label>Description</label>
                        <input type="text" name="description[]" required placeholder="Engine Oil / Labor / Brake Pads">
                    </div>
                    <div>
                        <label>Qty</label>
                        <input type="number" name="qty[]" value="1" min="1" oninput="calculateTotal()">
                    </div>
                    <div>
                        <label>Price ($)</label>
                        <input type="number" step="0.01" name="price[]" required placeholder="0.00" oninput="calculateTotal()">
                    </div>
                    <div>
                        <label>Total</label>
                        <input type="text" class="row-total" readonly value="0.00">
                    </div>
                </div>
            </div>

            <button type="button" class="btn-primary" onclick="addItem()" style="background: var(--secondary-color); margin-bottom: 2rem;">+ Add Item</button>

            <div class="summary-box">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                    <div>
                        <label>Tax Rate (%)</label>
                        <input type="number" name="tax_rate" id="tax_rate" value="5" oninput="calculateTotal()">
                    </div>
                    <div>
                        <label>Discount ($)</label>
                        <input type="number" name="discount" id="discount" value="0" oninput="calculateTotal()">
                    </div>
                </div>
                <div style="margin-top: 2rem; border-top: 1px solid var(--glass-border); padding-top: 1rem; text-align: right;">
                    <h3 id="final-total">TOTAL: $0.00</h3>
                </div>
            </div>

            <button type="submit" name="create_invoice" class="btn-primary" style="width: 100%; margin-top: 2rem;">Generate & Send Invoice</button>
        </form>
    </div>

    <script>
        function addItem() {
            const container = document.getElementById('items-container');
            const newRow = container.firstElementChild.cloneNode(true);
            newRow.querySelectorAll('input').forEach(i => i.value = (i.type === 'number' && i.name === 'qty[]') ? '1' : '');
            container.appendChild(newRow);
        }

        function calculateTotal() {
            let subtotal = 0;
            document.querySelectorAll('.item-row').forEach(row => {
                const qty = row.querySelector('input[name="qty[]"]').value;
                const price = row.querySelector('input[name="price[]"]').value;
                const total = (qty * price) || 0;
                row.querySelector('.row-total').value = total.toFixed(2);
                subtotal += total;
            });

            const taxRate = document.getElementById('tax_rate').value / 100;
            const discount = document.getElementById('discount').value || 0;
            const tax = subtotal * taxRate;
            const final = subtotal + tax - discount;

            document.getElementById('final-total').innerText = "TOTAL: $" + final.toFixed(2);
        }
    </script>
</body>
</html>
