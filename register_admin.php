<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$name     = sanitize($_POST['name'] ?? '');
$email    = sanitize($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$name || !$email || !$password) { jsonResponse(['success' => false, 'message' => 'All fields are required']); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { jsonResponse(['success' => false, 'message' => 'Invalid email address']); }
if (strlen($password) < 8) { jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters']); }

$stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) { jsonResponse(['success' => false, 'message' => 'Email already registered']); }

$hash = hashPassword($password);
$stmt = $pdo->prepare("INSERT INTO admins (name, email, password, role, is_active) VALUES (?,?,?,'admin',1)");
$stmt->execute([$name, $email, $hash]);
$adminId = $pdo->lastInsertId();

$_SESSION['admin_id']   = $adminId;
$_SESSION['admin_name'] = $name;
$_SESSION['admin_role'] = 'admin';

jsonResponse(['success' => true, 'message' => 'Admin account created successfully', 'admin_id' => $adminId]);