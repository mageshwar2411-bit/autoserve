<?php
require_once '../backend/includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = $_GET['msg'] ?? '';

// Handle Service Request Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_request'])) {
    $vehicle_name = $_POST['vehicle_name'];
    $vehicle_model = $_POST['vehicle_model'];
    $issue = $_POST['issue_description'];
    $address = $_POST['customer_address'];
    $phone = $_POST['customer_phone'];
    
    // Image upload
    $image_path = '';
    if (isset($_FILES['vehicle_image']) && $_FILES['vehicle_image']['error'] == 0) {
        $ext = pathinfo($_FILES['vehicle_image']['name'], PATHINFO_EXTENSION);
        $filename = "vehicle_" . time() . "." . $ext;
        $target = "../backend/uploads/" . $filename;
        if (move_uploaded_file($_FILES['vehicle_image']['tmp_name'], $target)) {
            $image_path = "uploads/" . $filename;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO service_requests (customer_id, vehicle_name, vehicle_model, issue_description, customer_address, customer_phone, vehicle_image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $vehicle_name, $vehicle_model, $issue, $address, $phone, $image_path])) {
        $message = "Request submitted successfully!";
    }
}

// Fetch user's requests with warranty and invoice status
$stmt = $pdo->prepare("
    SELECT sr.*, 
    (SELECT COUNT(*) FROM warranties w WHERE w.request_id = sr.id) as warranty_count,
    (SELECT id FROM invoices i WHERE i.request_id = sr.id LIMIT 1) as invoice_id,
    (SELECT status FROM invoices i WHERE i.request_id = sr.id LIMIT 1) as invoice_status
    FROM service_requests sr 
    WHERE sr.customer_id = ? 
    ORDER BY sr.created_at DESC
");
$stmt->execute([$user_id]);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Dashboard | AutoServe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600&display=swap" rel="stylesheet">
    <style>
        .dashboard-container { padding: 8rem 5% 2rem; display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; }
        .request-form, .request-list { background: var(--glass-bg); padding: 2rem; border-radius: 20px; border: 1px solid var(--glass-border); }
        .form-group { margin-bottom: 1.2rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: rgba(255,255,255,0.7); }
        .form-group input, .form-group textarea { width: 100%; padding: 0.7rem; border-radius: 10px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.05); color: white; outline: none; }
        .status-badge { padding: 0.3rem 0.8rem; border-radius: 50px; font-size: 0.8rem; font-weight: 600; }
        .status-pending { background: #ffd166; color: #000; }
        .status-in-progress { background: #118ab2; color: #fff; }
        .status-completed { background: #06d6a0; color: #fff; }
        .request-item { background: rgba(255,255,255,0.05); padding: 1.2rem; border-radius: 15px; margin-bottom: 1rem; border: 1px solid transparent; transition: 0.3s; }
        .request-item:hover { border-color: var(--primary-color); }
    </style>
</head>
<body>
    <nav>
        <div class="logo">AutoServe</div>
        <div class="nav-links">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <!-- New Request Form -->
        <div class="request-form">
            <h3 style="margin-bottom: 1.5rem;">Request Vehicle Service</h3>
            <?php if($message): ?><p style="color: #06d6a0; margin-bottom: 1rem;"><?php echo $message; ?></p><?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Vehicle Name</label>
                    <input type="text" name="vehicle_name" required placeholder="Example: Toyota Camry">
                </div>
                <div class="form-group">
                    <label>Model/Year</label>
                    <input type="text" name="vehicle_model" required placeholder="Example: 2022 SE">
                </div>
                <div class="form-group">
                    <label>Issue Description</label>
                    <textarea name="issue_description" rows="3" required placeholder="Describe the problem..."></textarea>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="customer_phone" required placeholder="Example: +1 234 567 890">
                </div>
                <div class="form-group">
                    <label>Service Address</label>
                    <textarea name="customer_address" rows="2" required placeholder="Where should we pick up the vehicle?"></textarea>
                </div>
                <div class="form-group">
                    <label>Vehicle Image (Condition)</label>
                    <input type="file" name="vehicle_image" accept="image/*">
                </div>
                <button type="submit" name="submit_request" class="btn-primary" style="width: 100%;">Submit Request</button>
            </form>
        </div>

        <!-- Previous Requests -->
        <div class="request-list">
            <h3 style="margin-bottom: 1.5rem;">Your Service History</h3>
            <?php if(empty($requests)): ?>
                <p style="color: rgba(255,255,255,0.5);">No requests found. Start by submitting the form!</p>
            <?php else: ?>
                <?php foreach($requests as $req): ?>
                    <div class="request-item">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <div>
                                <h4 style="margin-bottom: 0.3rem;"><?php echo htmlspecialchars($req['vehicle_name']); ?> (<?php echo htmlspecialchars($req['vehicle_model']); ?>)</h4>
                                <p style="font-size: 0.9rem; color: rgba(255,255,255,0.7);"><?php echo htmlspecialchars($req['issue_description']); ?></p>
                                <small style="display: block; margin-top: 0.5rem; color: rgba(255,255,255,0.4);">Submitted: <?php echo date('M j, Y', strtotime($req['created_at'])); ?></small>
                            </div>
                            <span class="status-badge status-<?php echo $req['status']; ?>"><?php echo ucfirst($req['status']); ?></span>
                        </div>
                        
                        <?php if($req['warranty_count'] > 0 || $req['invoice_id']): ?>
                        <div style="margin-top: 1rem; display: flex; flex-direction: column; gap: 0.5rem; background: rgba(255, 255, 255, 0.05); padding: 1rem; border-radius: 10px;">
                            <?php if($req['warranty_count'] > 0): ?>
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <span style="font-size: 0.85rem; color: #06d6a0;">🛡️ Warranty Card Available</span>
                                    <a href="warranty_view.php?request_id=<?php echo $req['id']; ?>" class="btn-primary" style="padding: 0.4rem 1rem; font-size: 0.8rem; text-decoration: none;" target="_blank">Download Card</a>
                                </div>
                            <?php endif; ?>
                            <?php if($req['invoice_id']): ?>
                                <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 0.5rem;">
                                    <span style="font-size: 0.85rem; color: #118ab2;">📄 Service Invoice Available</span>
                                    <a href="invoice_view.php?invoice_id=<?php echo $req['invoice_id']; ?>" class="btn-primary" style="padding: 0.4rem 1rem; font-size: 0.8rem; text-decoration: none; background: #118ab2;" target="_blank">Download Invoice</a>
                                </div>
                                <?php if($req['invoice_status'] === 'unpaid'): ?>
                                    <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 0.5rem;">
                                        <span style="font-size: 0.85rem; color: #ffd166;">💳 Payment Required</span>
                                        <a href="payment.php?invoice_id=<?php echo $req['invoice_id']; ?>" class="btn-primary" style="padding: 0.4rem 1rem; font-size: 0.8rem; text-decoration: none; background: #e63946;">Pay Now</a>
                                    </div>
                                <?php else: ?>
                                    <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 0.5rem;">
                                        <span style="font-size: 0.85rem; color: #06d6a0;">✅ Fees Paid (Completed)</span>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <?php if($req['condition_image_url']): ?>
                            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--glass-border);">
                                <small style="color: var(--primary-color);">Admin Update: Vehicle Condition Verified</small>
                                <br><a href="../backend/<?php echo $req['condition_image_url']; ?>" target="_blank" style="color: white; font-size: 0.8rem;">View Workshop Image</a>
                            </div>
                        <?php endif; ?>

                        <?php if($req['status'] === 'completed'): ?>
                            <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--glass-border);">
                                <?php if($req['rating']): ?>
                                    <h5 style="color: #ffd166; margin-bottom: 0.5rem;">Your Feedback</h5>
                                    <div class="rating-display">
                                        <?php for($i=1; $i<=5; $i++): ?>
                                            <?php echo $i <= $req['rating'] ? '★' : '☆'; ?>
                                        <?php endfor; ?>
                                    </div>
                                    <p style="font-size: 0.9rem; color: rgba(255,255,255,0.7); font-style: italic;">"<?php echo htmlspecialchars($req['feedback']); ?>"</p>
                                <?php else: ?>
                                    <h5 style="margin-bottom: 1rem;">Rate Our Service</h5>
                                    <form action="../backend/submit_feedback.php" method="POST">
                                        <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                        <div class="rating-group">
                                            <input type="radio" name="rating" value="5" id="star5-<?php echo $req['id']; ?>" required><label for="star5-<?php echo $req['id']; ?>">★</label>
                                            <input type="radio" name="rating" value="4" id="star4-<?php echo $req['id']; ?>"><label for="star4-<?php echo $req['id']; ?>">★</label>
                                            <input type="radio" name="rating" value="3" id="star3-<?php echo $req['id']; ?>"><label for="star3-<?php echo $req['id']; ?>">★</label>
                                            <input type="radio" name="rating" value="2" id="star2-<?php echo $req['id']; ?>"><label for="star2-<?php echo $req['id']; ?>">★</label>
                                            <input type="radio" name="rating" value="1" id="star1-<?php echo $req['id']; ?>"><label for="star1-<?php echo $req['id']; ?>">★</label>
                                        </div>
                                        <textarea name="feedback" rows="2" placeholder="Tell us about your experience..." style="width: 100%; background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--glass-border); padding: 0.5rem; border-radius: 5px; margin-bottom: 0.5rem;" required></textarea>
                                        <button type="submit" class="btn-primary" style="width: 100%; font-size: 0.8rem; padding: 0.5rem;">Submit Feedback</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
