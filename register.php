<?php
// register.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$name     = sanitize($_POST['name'] ?? '');
$email    = sanitize($_POST['email'] ?? '');
$phone    = sanitize($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';

if (!$name || !$email || !$password) { jsonResponse(['success' => false, 'message' => 'All fields are required']); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { jsonResponse(['success' => false, 'message' => 'Invalid email address']); }
if (strlen($password) < 8) { jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters']); }

$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) { jsonResponse(['success' => false, 'message' => 'Email already registered']); }

$hash = hashPassword($password);
$stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, is_active, email_verified) VALUES (?,?,?,?,1,1)");
$stmt->execute([$name, $email, $phone, $hash]);
$userId = $pdo->lastInsertId();

$_SESSION['user_id']    = $userId;
$_SESSION['user_name']  = $name;
$_SESSION['user_email'] = $email;

jsonResponse(['success' => true, 'message' => 'Account created successfully', 'user_id' => $userId]);
