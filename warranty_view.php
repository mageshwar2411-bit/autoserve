<?php
require_once '../backend/includes/db_connect.php';
session_start();

$request_id = $_GET['request_id'] ?? null;
if (!$request_id) {
    die("Invalid request ID.");
}

// Access Control
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Fetch all details: Customer, Request, and Warranties
$stmt = $pdo->prepare("SELECT sr.*, u.full_name as customer_name FROM service_requests sr JOIN users u ON sr.customer_id = u.id WHERE sr.id = ?");
$stmt->execute([$request_id]);
$request = $stmt->fetch();

if (!$request) {
    die("Not found.");
}

// Check if current user is Admin OR the Customer who owns the request
if ($_SESSION['role'] !== 'admin' && $_SESSION['user_id'] != $request['customer_id']) {
    die("Unauthorized access to this warranty card.");
}

$stmt = $pdo->prepare("SELECT * FROM warranties WHERE request_id = ?");
$stmt->execute([$request_id]);
$warranties = $stmt->fetchAll();

if (!$request) {
    die("Not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Warranty Card - #<?php echo $request_id; ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; color: #333; margin: 0; padding: 20px; }
        .warranty-card { max-width: 800px; margin: 0 auto; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border-top: 10px solid #e63946; position: relative; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #eee; padding-bottom: 20px; margin-bottom: 30px; }
        .workshop-info h1 { margin: 0; color: #e63946; letter-spacing: 2px; }
        .customer-section { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .customer-section div p { margin: 5px 0; font-size: 14px; }
        .customer-section div p strong { color: #555; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        table th { background: #f8f9fa; text-align: left; padding: 12px; border-bottom: 2px solid #eee; font-size: 14px; }
        table td { padding: 12px; border-bottom: 1px solid #eee; font-size: 14px; }
        .terms { font-size: 12px; color: #777; line-height: 1.6; border-top: 1px solid #eee; padding-top: 20px; margin-bottom: 40px; }
        .footer { display: flex; justify-content: space-between; align-items: flex-end; }
        .signature { text-align: center; width: 220px; border-top: 1px solid #333; padding-top: 10px; }
        .print-btn { position: fixed; top: 20px; right: 20px; padding: 10px 20px; background: #1d3557; color: white; border: none; border-radius: 5px; cursor: pointer; }
        @media print { .print-btn { display: none; } body { background: white; padding: 0; } .warranty-card { box-shadow: none; max-width: 100%; } }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">Print Warranty Card</button>

    <div class="warranty-card">
        <div class="header">
            <div class="workshop-info">
                <h1>AUTOSERVE ELITE</h1>
                <p>Premium Vehicle Care & Workshop</p>
                <p>123 Service Lane, Auto City</p>
                <p>Contact: +1 234 567 890</p>
            </div>
            <div class="card-meta" style="text-align: right;">
                <h2 style="margin: 0; color: #999;">WARRANTY CARD</h2>
                <p>ID: <strong>W-<?php echo str_pad($request_id, 5, '0', STR_PAD_LEFT); ?></strong></p>
                <p>Date: <?php echo date('d M, Y', strtotime($request['created_at'])); ?></p>
            </div>
        </div>

        <div class="customer-section">
            <div>
                <h3>Customer Details</h3>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($request['customer_name']); ?></p>
                <p><strong>Contact:</strong> Customer #<?php echo $request['customer_id']; ?></p>
            </div>
            <div>
                <h3>Vehicle Details</h3>
                <p><strong>Model:</strong> <?php echo htmlspecialchars($request['vehicle_model']); ?> (<?php echo htmlspecialchars($request['vehicle_name']); ?>)</p>
                <p><strong>Service Date:</strong> <?php echo date('d M, Y', strtotime($request['updated_at'])); ?></p>
            </div>
        </div>

        <h3>Parts Added / Replaced</h3>
        <table>
            <thead>
                <tr>
                    <th>Part Name</th>
                    <th>Part Number</th>
                    <th>Qty</th>
                    <th>Warranty Period</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($warranties as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['part_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['part_number']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><strong style="color: #e63946;"><?php echo htmlspecialchars($item['warranty_period']); ?></strong></td>
                    <td><?php echo htmlspecialchars($item['remarks']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="terms">
            <h4>Warranty Terms & Conditions</h4>
            <ol>
                <li>Warranty applies ONLY to the parts listed above.</li>
                <li>Warranty period starts from the **date of service** mentioned on this card.</li>
                <li>Warranty covers **manufacturing defects only**.</li>
                <li>Damage due to misuse, accidents, racing, or improper handling is **not covered**.</li>
                <li>Warranty claims MUST be accompanied by this card and the original invoice.</li>
            </ol>
        </div>

        <div class="footer">
            <div style="font-style: italic; font-size: 12px; color: #999;">
                This is a computer-generated document and is valid for the specified period.
            </div>
            <div class="signature">
                <p><strong>Workshop Manager</strong></p>
                <p style="font-size: 10px; color: #999;">Authorized Signature & Seal</p>
            </div>
        </div>
    </div>
</body>
</html>
