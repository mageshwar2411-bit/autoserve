<?php
require_once 'includes/db_connect.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_warranty'])) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        die("Unauthorized access.");
    }

    $request_id = $_POST['request_id'];
    $part_names = $_POST['part_name'];
    $part_numbers = $_POST['part_number'];
    $quantities = $_POST['quantity'];
    $warranty_periods = $_POST['warranty_period'];
    $remarks = $_POST['remarks'];

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO warranties (request_id, part_name, part_number, quantity, warranty_period, remarks) VALUES (?, ?, ?, ?, ?, ?)");

        foreach ($part_names as $index => $name) {
            if (!empty($name)) {
                $stmt->execute([
                    $request_id,
                    $name,
                    $part_numbers[$index],
                    $quantities[$index],
                    $warranty_periods[$index],
                    $remarks[$index]
                ]);
            }
        }

        $pdo->commit();
        header("Location: ../frontend/warranty_view.php?request_id=" . $request_id);
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error generating warranty: " . $e->getMessage());
    }
}
?>
