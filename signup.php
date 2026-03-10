<?php
require_once '../backend/includes/db_connect.php';
session_start();

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role']; // 'customer' or 'admin' (for demo purposes)

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $error = "Email already registered.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$full_name, $email, $password, $role])) {
            header("Location: login.php");
            exit;
        } else {
            $error = "Registration failed.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Signup | AutoServe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600&display=swap" rel="stylesheet">
    <style>
        .auth-container { height: 100vh; display: flex; justify-content: center; align-items: center; background: var(--gradient-hero); }
        .auth-card { background: var(--glass-bg); padding: 3rem; border-radius: 20px; border: 1px solid var(--glass-border); backdrop-filter: blur(10px); width: 400px; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: rgba(255,255,255,0.7); }
        .form-group input, .form-group select { width: 100%; padding: 0.8rem; border-radius: 10px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.05); color: white; outline: none; }
        .error { color: var(--primary-color); margin-bottom: 1rem; font-size: 0.9rem; }
    </style>
</head>
<body class="auth-container">
    <div class="auth-card">
        <h2 style="margin-bottom: 1.5rem; text-align: center;">Join AutoServe</h2>
        <?php if($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" required placeholder="John Doe">
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="john@example.com">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role">
                    <option value="customer">Customer</option>
                    <option value="admin">Workshop Administrator</option>
                </select>
            </div>
            <button type="submit" class="btn-primary" style="width: 100%;">Create Account</button>
            <p style="text-align: center; margin-top: 1.5rem; color: rgba(255,255,255,0.6);">Already have an account? <a href="login.php" style="color: var(--primary-color);">Login</a></p>
        </form>
    </div>
</body>
</html>
