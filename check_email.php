<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

if (isset($_GET['email']) && !empty($_GET['email'])) {
    $email = trim($_GET['email']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['registered' => false, 'valid' => false]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE user_email = ?");
    $stmt->execute([$email]);
    $isRegistered = (int)$stmt->fetchColumn() > 0;

    echo json_encode(['registered' => $isRegistered, 'valid' => true]);
} else {
    echo json_encode(['registered' => false, 'valid' => false]);
}
