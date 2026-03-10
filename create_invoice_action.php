<?php
require_once 'includes/db_connect.php';
require_once 'includes/email_helper.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_invoice'])) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        die("Unauthorized access.");
    }

    $request_id = $_POST['request_id'];
    $descriptions = $_POST['description'];
    $quantities = $_POST['qty'];
    $prices = $_POST['price'];
    $tax_rate = (float)$_POST['tax_rate'] / 100;
    $discount = (float)$_POST['discount'];
    $billing_date = $_POST['billing_date'];

    try {
        $pdo->beginTransaction();

        // Calculate totals
        $subtotal = 0;
        $items_to_save = [];
        foreach ($descriptions as $index => $desc) {
            if (!empty($desc)) {
                $qty = (int)$quantities[$index];
                $price = (float)$prices[$index];
                $total = $qty * $price;
                $subtotal += $total;
                $items_to_save[] = [
                    'desc' => $desc,
                    'qty' => $qty,
                    'price' => $price,
                    'total' => $total
                ];
            }
        }

        $tax_amount = $subtotal * $tax_rate;
        $final_amount = $subtotal + $tax_amount - $discount;

        // Insert into invoices
        $stmt = $pdo->prepare("INSERT INTO invoices (request_id, total_amount, tax_amount, discount, final_amount, billing_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$request_id, $subtotal, $tax_amount, $discount, $final_amount, $billing_date]);
        $invoice_id = $pdo->lastInsertId();

        // Insert items
        $stmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
        foreach ($items_to_save as $item) {
            $stmt->execute([$invoice_id, $item['desc'], $item['qty'], $item['price'], $item['total']]);
        }

        // Send Email Notification
        $stmt = $pdo->prepare("SELECT u.email FROM service_requests sr JOIN users u ON sr.customer_id = u.id WHERE sr.id = ?");
        $stmt->execute([$request_id]);
        $customer = $stmt->fetch();
        if ($customer) {
            notifyInvoiceGenerated($customer['email'], $request_id, $final_amount);
        }

        $pdo->commit();
        header("Location: ../frontend/invoice_view.php?invoice_id=" . $invoice_id);
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error generating invoice: " . $e->getMessage());
    }
}
?>
