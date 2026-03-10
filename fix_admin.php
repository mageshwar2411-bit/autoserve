<?php
// fix_admin.php - Comprehensive Fix for Admin Login
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>AutoServe Admin Repair Tool</h1>";

// 1. Check if db_connect.php exists
$db_file = 'backend/includes/db_connect.php';
if (!file_exists($db_file)) {
    die("<p style='color:red;'>Error: Could not find $db_file. Please ensure you have a 'backend/includes' folder.</p>");
}

require_once $db_file;

$email = 'admin@autoserve.com';
$password_plain = 'admin123';
$password_hash = password_hash($password_plain, PASSWORD_DEFAULT);
$full_name = 'System Administrator';

try {
    // 2. Check Connection
    echo "<p style='color:blue;'>Database connection successful.</p>";

    // 3. Clear existing admin
    $delete = $pdo->prepare("DELETE FROM users WHERE email = ?");
    $delete->execute([$email]);
    echo "<p>Clearing old admin records...</p>";

    // 4. Insert Fresh Admin
    $insert = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'admin')");
    $insert->execute([$full_name, $email, $password_hash]);
    
    echo "<h2 style='color:green;'>SUCCESS! Admin account has been reset.</h2>";
    echo "<div style='background:#f0f0f0; padding:15px; border-radius:10px;'>";
    echo "<p><b>Email:</b> $email</p>";
    echo "<p><b>Password:</b> $password_plain</p>";
    echo "</div>";
    echo "<p><a href='frontend/login.php' style='padding:10px 20px; background:red; color:white; text-decoration:none; border-radius:5px;'>GO TO LOGIN PAGE</a></p>";

    // 5. Diagnostics: Show current users
    echo "<h3>Current Users in Database:</h3>";
    $stmt = $pdo->query("SELECT id, full_name, email, role FROM users");
    echo "<table border='1' cellpadding='5' style='border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
    while ($row = $stmt->fetch()) {
        echo "<tr><td>{$row['id']}</td><td>{$row['full_name']}</td><td>{$row['email']}</td><td>{$row['role']}</td></tr>";
    }
    echo "</table>";

} catch (Exception $e) {
    echo "<h2 style='color:red;'>Repair Failed!</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<hr>";
    echo "<h3>Alternative: Run this SQL manually in phpMyAdmin</h3>";
    echo "<pre style='background:#eee; padding:10px;'>";
    echo "USE car_service_db;\n";
    echo "DELETE FROM users WHERE email = '$email';\n";
    echo "INSERT INTO users (full_name, email, password, role) \nVALUES ('$full_name', '$email', '$password_hash', 'admin');";
    echo "</pre>";
}
?>
