<?php
// ===================================================
// KAVINDHA OSU SALA – Configuration
// ===================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'ayurveda_shop');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'Kavindha Osu Sala');
define('SITE_URL', 'http://localhost/kavindha-osu-sala');
define('SITE_EMAIL', 'info@kavindha.lk');
define('CURRENCY', 'LKR');
define('FREE_SHIPPING_MIN', 5000);
define('SHIPPING_FEE', 350);

define('UPLOAD_DIR', __DIR__ . '/../images/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_TYPES', ['image/jpeg','image/png','image/webp']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function isLoggedIn() { return isset($_SESSION['user_id']); }
function isAdmin()    { return isset($_SESSION['admin_id']); }
function currentUser(){ return $_SESSION['user_id'] ?? null; }

function sanitize($v) { return htmlspecialchars(strip_tags(trim($v))); }

function hashPassword($pw)   { return password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]); }
function verifyPassword($pw, $hash) { return password_verify($pw, $hash); }

function generateToken($len = 32) { return bin2hex(random_bytes($len)); }

function generateOrderNumber() {
    return 'KOS-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function uploadImage($file, $subdir = '') {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > MAX_FILE_SIZE) return null;
    if (!in_array($file['type'], ALLOWED_TYPES)) return null;
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_') . '.' . $ext;
    $dest = UPLOAD_DIR . ($subdir ? $subdir . '/' : '') . $filename;
    if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'images/' . ($subdir ? $subdir . '/' : '') . $filename;
    }
    return null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'Authentication required', 'redirect' => SITE_URL . '/login.html']);
    }
}
function requireAdmin() {
    if (!isAdmin()) {
        jsonResponse(['success' => false, 'message' => 'Admin access required']);
    }
}
