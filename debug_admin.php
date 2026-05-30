<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM admins");
    $row = $stmt->fetch();
    echo "DB Connected ✅ | Admins: " . $row['count'];
} catch(Exception $e) {
    echo "DB Error ❌: " . $e->getMessage();
}