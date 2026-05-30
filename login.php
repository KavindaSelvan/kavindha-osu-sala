<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') { jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405); }

$email    = sanitize($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) { jsonResponse(['success' => false, 'message' => 'Email and password are required']); }

// Check admin first
$stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND is_active = 1");
$stmt->execute([$email]);
$admin = $stmt->fetch();
if ($admin && verifyPassword($password, $admin['password'])) {
    $_SESSION['admin_id']   = $admin['id'];
    $_SESSION['admin_name'] = $admin['name'];
    $_SESSION['admin_role'] = $admin['role'];
    $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")->execute([$admin['id']]);
    jsonResponse(['success' => true, 'admin' => true, 'name' => $admin['name']]);
}

// Check user
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
$stmt->execute([$email]);
$user = $stmt->fetch();
if ($user && verifyPassword($password, $user['password'])) {
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email']= $user['email'];
    jsonResponse(['success' => true, 'admin' => false, 'name' => $user['name']]);
}

jsonResponse(['success' => false, 'message' => 'Invalid email or password']);
