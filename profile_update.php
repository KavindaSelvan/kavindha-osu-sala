<?php
// ===================================================
// KAVINDHA OSU SALA – Profile Update
// File: php/profile_update.php
// ===================================================
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json');

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_POST['action'] ?? $_GET['action'] ?? 'update';
$userId = currentUser();

switch ($action) {

  // ─── Get Profile ───
  case 'get':
    $user = getUserById($pdo, $userId);
    if (!$user) jsonResponse(['success' => false, 'message' => 'User not found'], 404);
    jsonResponse(['success' => true, 'user' => $user]);
    break;

  // ─── Update Basic Info ───
  case 'update':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $name  = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');

    if (!$name) jsonResponse(['success' => false, 'message' => 'Name is required']);

    $data = ['name' => $name, 'phone' => $phone];

    // Handle profile image upload
    if (!empty($_FILES['profile_image']['name'])) {
      $imgPath = uploadImage($_FILES['profile_image'], 'profiles');
      if ($imgPath) {
        $data['profile_image'] = $imgPath;
        // Update session
        $_SESSION['user_avatar'] = $imgPath;
      }
    }

    updateUser($pdo, $userId, $data);

    // Update session name
    $_SESSION['user_name'] = $name;

    jsonResponse(['success' => true, 'message' => 'Profile updated successfully!']);
    break;

  // ─── Change Password ───
  case 'change_password':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $currentPw = $_POST['current_password'] ?? '';
    $newPw     = $_POST['new_password'] ?? '';
    $confirmPw = $_POST['confirm_password'] ?? '';

    if (!$currentPw || !$newPw || !$confirmPw) {
      jsonResponse(['success' => false, 'message' => 'All password fields are required']);
    }
    if ($newPw !== $confirmPw) {
      jsonResponse(['success' => false, 'message' => 'New passwords do not match']);
    }
    if (strlen($newPw) < 8) {
      jsonResponse(['success' => false, 'message' => 'New password must be at least 8 characters']);
    }

    // Verify current password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row || !verifyPassword($currentPw, $row['password'])) {
      jsonResponse(['success' => false, 'message' => 'Current password is incorrect']);
    }

    updateUser($pdo, $userId, ['password' => $newPw]);
    jsonResponse(['success' => true, 'message' => 'Password changed successfully!']);
    break;

  // ─── Add Address ───
  case 'add_address':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $label    = sanitize($_POST['label'] ?? 'Home');
    $fullName = sanitize($_POST['full_name'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $line1    = sanitize($_POST['address_line1'] ?? '');
    $line2    = sanitize($_POST['address_line2'] ?? '');
    $city     = sanitize($_POST['city'] ?? '');
    $state    = sanitize($_POST['state'] ?? '');
    $postal   = sanitize($_POST['postal_code'] ?? '');
    $country  = sanitize($_POST['country'] ?? 'Sri Lanka');
    $isDefault = isset($_POST['is_default']) ? 1 : 0;

    if (!$line1 || !$city) jsonResponse(['success' => false, 'message' => 'Address and city are required']);

    // Remove default from others if this is set as default
    if ($isDefault) {
      $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
    }

    $pdo->prepare("INSERT INTO addresses (user_id, label, full_name, phone, address_line1, address_line2, city, state, postal_code, country, is_default)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?)")
        ->execute([$userId, $label, $fullName, $phone, $line1, $line2, $city, $state, $postal, $country, $isDefault]);

    jsonResponse(['success' => true, 'message' => 'Address added successfully!', 'id' => $pdo->lastInsertId()]);
    break;

  // ─── Get Addresses ───
  case 'get_addresses':
    $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
    $stmt->execute([$userId]);
    jsonResponse(['success' => true, 'addresses' => $stmt->fetchAll()]);
    break;

  // ─── Update Address ───
  case 'update_address':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $addrId = (int)($_POST['address_id'] ?? 0);
    if (!$addrId) jsonResponse(['success' => false, 'message' => 'Address ID required']);

    // Verify ownership
    $check = $pdo->prepare("SELECT id FROM addresses WHERE id = ? AND user_id = ?");
    $check->execute([$addrId, $userId]);
    if (!$check->fetch()) jsonResponse(['success' => false, 'message' => 'Address not found'], 404);

    $fields = []; $params = [];
    $allowed = ['label','full_name','phone','address_line1','address_line2','city','state','postal_code','country'];
    foreach ($allowed as $f) {
      if (isset($_POST[$f])) { $fields[] = "$f = ?"; $params[] = sanitize($_POST[$f]); }
    }
    if (isset($_POST['is_default'])) {
      if ((int)$_POST['is_default']) {
        $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
      }
      $fields[] = 'is_default = ?'; $params[] = (int)$_POST['is_default'];
    }
    if (empty($fields)) jsonResponse(['success' => false, 'message' => 'Nothing to update']);

    $params[] = $addrId;
    $pdo->prepare("UPDATE addresses SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);

    jsonResponse(['success' => true, 'message' => 'Address updated successfully!']);
    break;

  // ─── Delete Address ───
  case 'delete_address':
    $addrId = (int)($_POST['address_id'] ?? 0);
    if (!$addrId) jsonResponse(['success' => false, 'message' => 'Address ID required']);

    $pdo->prepare("DELETE FROM addresses WHERE id = ? AND user_id = ?")->execute([$addrId, $userId]);
    jsonResponse(['success' => true, 'message' => 'Address removed']);
    break;

  // ─── Set Default Address ───
  case 'set_default_address':
    $addrId = (int)($_POST['address_id'] ?? 0);
    if (!$addrId) jsonResponse(['success' => false, 'message' => 'Address ID required']);

    $check = $pdo->prepare("SELECT id FROM addresses WHERE id = ? AND user_id = ?");
    $check->execute([$addrId, $userId]);
    if (!$check->fetch()) jsonResponse(['success' => false, 'message' => 'Address not found'], 404);

    $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
    $pdo->prepare("UPDATE addresses SET is_default = 1 WHERE id = ?")->execute([$addrId]);

    jsonResponse(['success' => true, 'message' => 'Default address updated']);
    break;

  // ─── Delete Account ───
  case 'delete_account':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $password = $_POST['password'] ?? '';
    if (!$password) jsonResponse(['success' => false, 'message' => 'Password confirmation required']);

    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row || !verifyPassword($password, $row['password'])) {
      jsonResponse(['success' => false, 'message' => 'Password is incorrect']);
    }

    // Soft delete
    $pdo->prepare("UPDATE users SET is_active = 0, email = CONCAT(email, '_deleted_', ?) WHERE id = ?")
        ->execute([time(), $userId]);

    // Clear session
    session_destroy();

    jsonResponse(['success' => true, 'message' => 'Account deleted. We are sorry to see you go.', 'redirect' => '../index.html']);
    break;

  default:
    jsonResponse(['success' => false, 'message' => 'Unknown action'], 400);
}
