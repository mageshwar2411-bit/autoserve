<?php
require_once 'includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $request_id = $_POST['request_id'];
    $rating = $_POST['rating'];
    $feedback = $_POST['feedback'];
    $user_id = $_SESSION['user_id'];

    // Verify the request belongs to the user and is completed
    $stmt = $pdo->prepare("SELECT id FROM service_requests WHERE id = ? AND customer_id = ? AND status = 'completed'");
    $stmt->execute([$request_id, $user_id]);
    $request = $stmt->fetch();

    if ($request) {
        $stmt = $pdo->prepare("UPDATE service_requests SET rating = ?, feedback = ? WHERE id = ?");
        if ($stmt->execute([$rating, $feedback, $request_id])) {
            header("Location: ../frontend/dashboard.php?msg=Feedback submitted successfully!");
            exit;
        } else {
            echo "Error updating feedback.";
        }
    } else {
        echo "Invalid request or request not completed.";
    }
}
?>
