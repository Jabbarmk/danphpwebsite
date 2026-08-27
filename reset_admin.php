<?php
require_once 'config.php';

$username = 'admin';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
$email = 'admin@example.com';

try {
    // Check if admin exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        // Update existing admin
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->execute([$hash, $username]);
        echo "Admin password has been reset to: <strong>$password</strong>";
    } else {
        // Create admin if not exists
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$username, $hash, $email]);
        echo "Admin user created with password: <strong>$password</strong>";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
<br><br>
<a href="dashboard/login">Go to Login</a>
