<?php
require_once 'includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pay_invoice'])) {
    $invoice_id = $_POST['invoice_id'];
    $user_id = $_SESSION['user_id'];

    // Verify invoice belongs to this custom and is unpaid
    $stmt = $pdo->prepare("
        SELECT i.id 
        FROM invoices i 
        JOIN service_requests sr ON i.request_id = sr.id 
        WHERE i.id = ? AND sr.customer_id = ? AND i.status = 'unpaid'
    ");
    $stmt->execute([$invoice_id, $user_id]);
    $invoice = $stmt->fetch();

    if ($invoice) {
        // Simulate payment success and update status
        $stmt = $pdo->prepare("UPDATE invoices SET status = 'paid' WHERE id = ?");
        if ($stmt->execute([$invoice_id])) {
            header("Location: ../frontend/dashboard.php?msg=Payment successful! Thank you.");
            exit;
        } else {
            echo "Error processing payment.";
        }
    } else {
        echo "Invalid invoice or already paid.";
    }
}
?>
