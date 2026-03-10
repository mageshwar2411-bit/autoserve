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

// Fetch request and customer details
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
    <title>Generate Warranty | AutoServe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600&display=swap" rel="stylesheet">
    <style>
        .warranty-form-container { padding: 8rem 10% 2rem; max-width: 900px; margin: 0 auto; }
        .part-row { background: rgba(255,255,255,0.05); padding: 1.5rem; border-radius: 12px; margin-bottom: 1rem; border: 1px solid var(--glass-border); }
        .form-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 1rem; }
        input, textarea { background: rgba(255,255,255,0.1); color: white; border: 1px solid var(--glass-border); padding: 0.8rem; border-radius: 8px; width: 100%; }
        label { display: block; margin-bottom: 0.5rem; font-size: 0.9rem; color: rgba(255,255,255,0.7); }
    </style>
</head>
<body>
    <nav>
        <div class="logo">AutoServe Admin</div>
        <div class="nav-links">
            <a href="admin_dashboard.php">Back to Dashboard</a>
        </div>
    </nav>

    <div class="warranty-form-container">
        <h2>Generate Warranty Card</h2>
        <p style="margin-bottom: 2rem; color: var(--primary-color);">Request #<?php echo $request_id; ?> - <?php echo htmlspecialchars($request['customer_name']); ?></p>

        <form action="../backend/add_warranty_action.php" method="POST">
            <input type="hidden" name="request_id" value="<?php echo $request_id; ?>">
            
            <div id="parts-container">
                <div class="part-row">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Part Name</label>
                            <input type="text" name="part_name[]" required placeholder="Engine Oil / Brake Pad">
                        </div>
                        <div class="form-group">
                            <label>Part Number</label>
                            <input type="text" name="part_number[]" placeholder="SN-12345">
                        </div>
                        <div class="form-group">
                            <label>Qty</label>
                            <input type="number" name="quantity[]" value="1" min="1">
                        </div>
                        <div class="form-group">
                            <label>Warranty</label>
                            <input type="text" name="warranty_period[]" placeholder="6 Months" required>
                        </div>
                    </div>
                    <div class="form-group" style="margin-top: 1rem;">
                        <label>Remarks</label>
                        <textarea name="remarks[]" rows="1"></textarea>
                    </div>
                </div>
            </div>

            <button type="button" class="btn-primary" onclick="addPartRow()" style="background: var(--secondary-color); margin-bottom: 2rem;">+ Add Another Part</button>
            <button type="submit" name="generate_warranty" class="btn-primary" style="width: 100%;">Create Warranty & View Card</button>
        </form>
    </div>

    <script>
        function addPartRow() {
            const container = document.getElementById('parts-container');
            const newRow = container.firstElementChild.cloneNode(true);
            newRow.querySelectorAll('input, textarea').forEach(input => input.value = '');
            newRow.querySelector('input[type="number"]').value = '1';
            container.appendChild(newRow);
        }
    </script>
</body>
</html>
