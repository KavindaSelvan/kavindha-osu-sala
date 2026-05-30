<?php
require_once __DIR__ . '/config.php';

if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT name, email, phone FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    jsonResponse([
        'logged_in' => true,
        'name'      => $user['name'],
        'email'     => $user['email'],
        'phone'     => $user['phone'] ?? ''
    ]);
} else {
    jsonResponse(['logged_in' => false]);
}