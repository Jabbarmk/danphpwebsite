<?php
// "Notify me when back in stock" subscription endpoint.
// Logged-in storefront customers only - the alert goes to their account email.
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method']);
    exit;
}

if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'user') {
    http_response_code(401);
    echo json_encode(['error' => 'login']);
    exit;
}

$pid = (int)($_POST['product_id'] ?? 0);
$p_stmt = $pdo->prepare("SELECT id, name FROM products WHERE id = ?");
$p_stmt->execute([$pid]);
if (!$p_stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['error' => 'product']);
    exit;
}

$u_stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$u_stmt->execute([$_SESSION['user_id']]);
$email = $u_stmt->fetchColumn();
if (!$email) {
    http_response_code(400);
    echo json_encode(['error' => 'email']);
    exit;
}

$pdo->exec("CREATE TABLE IF NOT EXISTS stock_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT DEFAULT NULL,
    email VARCHAR(150) NOT NULL,
    notified_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_alert (product_id, email)
)");

// Re-subscribing re-arms an already-notified alert
$stmt = $pdo->prepare("INSERT INTO stock_alerts (product_id, user_id, email) VALUES (?,?,?)
                       ON DUPLICATE KEY UPDATE notified_at = NULL, user_id = VALUES(user_id)");
$stmt->execute([$pid, (int)$_SESSION['user_id'], $email]);

echo json_encode(['ok' => true]);
