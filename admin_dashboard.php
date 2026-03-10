<?php
require_once '../backend/includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$message = $_GET['msg'] ?? '';

// Handle Admin Updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_request'])) {
    $req_id = $_POST['request_id'];
    $status = $_POST['status'];
    $admin_notes = $_POST['admin_notes'];
    
    // Condition Image upload by Admin
    $condition_image_path = $_POST['existing_condition_image'];
    if (isset($_FILES['condition_image']) && $_FILES['condition_image']['error'] == 0) {
        $ext = pathinfo($_FILES['condition_image']['name'], PATHINFO_EXTENSION);
        $filename = "condition_" . time() . "_" . $req_id . "." . $ext;
        $target = "../backend/uploads/" . $filename;
        if (move_uploaded_file($_FILES['condition_image']['tmp_name'], $target)) {
            $condition_image_path = "uploads/" . $filename;
        }
    }

    require_once '../backend/includes/email_helper.php';
    
    $stmt = $pdo->prepare("UPDATE service_requests SET status = ?, admin_notes = ?, condition_image_url = ? WHERE id = ?");
    if ($stmt->execute([$status, $admin_notes, $condition_image_path, $req_id])) {
        $message = "Request #$req_id updated successfully!";
        
        // Notify customer
        $stmt_cust = $pdo->prepare("SELECT email FROM users WHERE id = ?");
        $stmt_cust->execute([$_POST['customer_id'] ?? 0]); // Need to ensure customer_id is available or fetch it
        // Better way: fetch email from service_requests JOIN users
        $stmt_email = $pdo->prepare("SELECT u.email FROM service_requests sr JOIN users u ON sr.customer_id = u.id WHERE sr.id = ?");
        $stmt_email->execute([$req_id]);
        $customer = $stmt_email->fetch();
        if ($customer) {
            notifyStatusChange($customer['email'], $req_id, $status);
        }
    }
}

// Fetch all requests with customer names and invoice status
$stmt = $pdo->prepare("
    SELECT sr.*, u.full_name as customer_name,
    (SELECT status FROM invoices i WHERE i.request_id = sr.id LIMIT 1) as invoice_status
    FROM service_requests sr 
    JOIN users u ON sr.customer_id = u.id 
    ORDER BY sr.created_at DESC
");
$stmt->execute();
$all_requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | AutoServe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600&display=swap" rel="stylesheet">
    <style>
        .admin-container { padding: 8rem 5% 2rem; }
        .request-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 2rem; }
        .admin-card { background: var(--glass-bg); padding: 2rem; border-radius: 20px; border: 1px solid var(--glass-border); position: relative; }
        .form-row { display: flex; gap: 1rem; margin-top: 1.5rem; }
        .admin-card img { width: 100%; border-radius: 10px; margin: 1rem 0; object-fit: cover; max-height: 200px; }
        select, textarea { background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--glass-border); padding: 0.5rem; border-radius: 5px; width: 100%; }
        .badge { position: absolute; top: 1rem; right: 1rem; }
    </style>
</head>
<body>
    <nav>
        <div class="logo">AutoServe Admin</div>
        <div class="nav-links">
            <span>Welcome, Administrator</span>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="admin-container">
        <h2 style="margin-bottom: 2rem;">Manage Customer Requests</h2>
        <?php if($message): ?><p style="color: #06d6a0; margin-bottom: 2rem;"><?php echo $message; ?></p><?php endif; ?>

        <div class="request-grid">
            <?php foreach($all_requests as $req): ?>
                <div class="admin-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                        <h3>Request #<?php echo $req['id']; ?></h3>
                        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                            <span class="status-badge status-<?php echo $req['status']; ?>" style="font-size: 0.7rem; padding: 0.3rem 0.6rem; border-radius: 5px; background: rgba(255,255,255,0.1); border: 1px solid var(--glass-border);">
                                <?php echo ucfirst($req['status']); ?>
                            </span>
                            <?php if($req['invoice_status']): ?>
                                <span style="font-size: 0.7rem; padding: 0.3rem 0.6rem; border-radius: 5px; font-weight: 600; background: <?php echo $req['invoice_status'] === 'paid' ? 'rgba(6, 214, 160, 0.2)' : 'rgba(255, 209, 102, 0.2)'; ?>; color: <?php echo $req['invoice_status'] === 'paid' ? '#06d6a0' : '#ffd166'; ?>; border: 1px solid <?php echo $req['invoice_status'] === 'paid' ? '#06d6a0' : '#ffd166'; ?>;">
                                    <?php echo $req['invoice_status'] === 'paid' ? 'PAID' : 'UNPAID'; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <p style="color: var(--primary-color);">Customer: <?php echo htmlspecialchars($req['customer_name']); ?></p>
                    <p><strong>Vehicle:</strong> <?php echo htmlspecialchars($req['vehicle_name']); ?> (<?php echo htmlspecialchars($req['vehicle_model']); ?>)</p>
                    <p><strong>Issue:</strong> <?php echo htmlspecialchars($req['issue_description']); ?></p>
                    <p style="margin-top: 0.5rem;"><strong>📞 Phone:</strong> <?php echo htmlspecialchars($req['customer_phone']); ?></p>
                    <p><strong>📍 Address:</strong> <?php echo htmlspecialchars($req['customer_address']); ?></p>
                    
                    <?php if($req['vehicle_image_url']): ?>
                        <p><small>Customer Image:</small></p>
                        <img src="../backend/<?php echo $req['vehicle_image_url']; ?>" alt="Vehicle Image">
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" style="margin-top: 2rem; border-top: 1px solid var(--glass-border); padding-top: 1rem;">
                        <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                        <input type="hidden" name="existing_condition_image" value="<?php echo $req['condition_image_url']; ?>">
                        
                        <div class="form-group">
                            <label>Update Status</label>
                            <select name="status">
                                <option value="pending" <?php echo $req['status']=='pending'?'selected':''; ?>>Pending</option>
                                <option value="in-progress" <?php echo $req['status']=='in-progress'?'selected':''; ?>>In-Progress</option>
                                <option value="completed" <?php echo $req['status']=='completed'?'selected':''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $req['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
                            </select>
                        </div>

                        <div class="form-group" style="margin-top: 1rem;">
                            <label>Workshop Verified Image (Vehicle Condition)</label>
                            <input type="file" name="condition_image" accept="image/*" style="font-size: 0.8rem;">
                            <?php if($req['condition_image_url']): ?>
                                <p><small>Current Workshop Image: <a href="../backend/<?php echo $req['condition_image_url']; ?>" target="_blank" style="color: #06d6a0;">View</a></small></p>
                            <?php endif; ?>
                        </div>

                        <div class="form-group" style="margin-top: 1rem;">
                            <label>Admin Notes</label>
                            <textarea name="admin_notes" rows="2"><?php echo htmlspecialchars($req['admin_notes']); ?></textarea>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-top: 1.5rem;">
                            <button type="submit" name="update_request" class="btn-primary" style="width: 100%;">Save Changes</button>
                            <?php if($req['status'] === 'completed'): ?>
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="generate_warranty.php?request_id=<?php echo $req['id']; ?>" class="btn-primary" style="flex: 1; text-align: center; background: #1d3557; text-decoration: none; font-size: 0.8rem; padding: 0.8rem 0;">Generate Warranty</a>
                                    <a href="generate_invoice.php?request_id=<?php echo $req['id']; ?>" class="btn-primary" style="flex: 1; text-align: center; background: #28a745; text-decoration: none; font-size: 0.8rem; padding: 0.8rem 0;">Create Invoice</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </form>

                    <?php if($req['rating']): ?>
                        <div style="margin-top: 1.5rem; padding: 1rem; background: rgba(255, 209, 102, 0.1); border-radius: 10px; border: 1px solid rgba(255, 209, 102, 0.3);">
                            <h5 style="color: #ffd166; margin-bottom: 0.5rem;">Customer Feedback</h5>
                            <div class="rating-display">
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <?php echo $i <= $req['rating'] ? '★' : '☆'; ?>
                                <?php endfor; ?>
                            </div>
                            <p style="font-size: 0.9rem; color: rgba(255,255,255,0.7); font-style: italic;">"<?php echo htmlspecialchars($req['feedback']); ?>"</p>
                        </div>
                    <?php endif; ?>

                    <form action="../backend/delete_request.php" method="POST" style="margin-top: 1rem;" onsubmit="return confirm('Are you sure you want to delete this request? This will also delete associated invoices and warranties.');">
                        <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                        <button type="submit" name="delete_request" class="btn-primary" style="width: 100%; background: #dc3545; font-size: 0.8rem; padding: 0.5rem;">Delete Request</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
