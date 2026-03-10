<?php
require_once 'includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo "Unauthorized";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_request'])) {
    $request_id = $_POST['request_id'];

    // Due to ON DELETE CASCADE, deleting from service_requests will delete associated warranties and invoices
    $stmt = $pdo->prepare("DELETE FROM service_requests WHERE id = ?");
    if ($stmt->execute([$request_id])) {
        header("Location: ../frontend/admin_dashboard.php?msg=Request #$request_id deleted successfully!");
        exit;
    } else {
        echo "Error deleting request.";
    }
}
?>
