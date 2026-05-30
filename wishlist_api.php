<?php
// ===================================================
// KAVINDHA OSU SALA – Wishlist API
// File: php/wishlist_api.php
// ===================================================
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_POST['action'] ?? $_GET['action'] ?? 'get';
$userId = currentUser();

// All wishlist actions require login
if (!$userId) {
  jsonResponse(['success' => false, 'message' => 'Please login to use wishlist', 'redirect' => 'login.html'], 401);
}

switch ($action) {

  // ─── Get Wishlist ───
  case 'get':
    $items = getUserWishlist($pdo, $userId);
    jsonResponse([
      'success' => true,
      'items'   => $items,
      'count'   => count($items),
    ]);
    break;

  // ─── Add to Wishlist ───
  case 'add':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $productId = (int)($_POST['product_id'] ?? 0);
    if (!$productId) jsonResponse(['success' => false, 'message' => 'Product ID required'], 400);

    // Check product exists
    $product = getProductById($pdo, $productId);
    if (!$product) jsonResponse(['success' => false, 'message' => 'Product not found'], 404);

    // Check already in wishlist
    $check = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $check->execute([$userId, $productId]);
    if ($check->fetch()) {
      jsonResponse(['success' => true, 'message' => 'Already in wishlist', 'already_added' => true]);
    }

    $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?,?)")->execute([$userId, $productId]);

    // Count
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $cnt->execute([$userId]);
    jsonResponse([
      'success' => true,
      'message' => "'{$product['name']}' added to wishlist!",
      'count'   => (int)$cnt->fetchColumn(),
    ]);
    break;

  // ─── Remove from Wishlist ───
  case 'remove':
    $productId = (int)($_POST['product_id'] ?? 0);
    if (!$productId) jsonResponse(['success' => false, 'message' => 'Product ID required'], 400);

    $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?")->execute([$userId, $productId]);

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $cnt->execute([$userId]);
    jsonResponse(['success' => true, 'message' => 'Removed from wishlist', 'count' => (int)$cnt->fetchColumn()]);
    break;

  // ─── Toggle (add if not present, remove if present) ───
  case 'toggle':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $productId = (int)($_POST['product_id'] ?? 0);
    if (!$productId) jsonResponse(['success' => false, 'message' => 'Product ID required'], 400);

    $check = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $check->execute([$userId, $productId]);
    $existing = $check->fetch();

    if ($existing) {
      $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?")->execute([$userId, $productId]);
      $inWishlist = false;
      $msg = 'Removed from wishlist';
    } else {
      $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?,?)")->execute([$userId, $productId]);
      $inWishlist = true;
      $msg = 'Added to wishlist!';
    }

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $cnt->execute([$userId]);
    jsonResponse([
      'success'     => true,
      'message'     => $msg,
      'in_wishlist' => $inWishlist,
      'count'       => (int)$cnt->fetchColumn(),
    ]);
    break;

  // ─── Check if product is in wishlist ───
  case 'check':
    $productId = (int)($_GET['product_id'] ?? 0);
    if (!$productId) jsonResponse(['success' => false, 'message' => 'Product ID required'], 400);

    $check = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $check->execute([$userId, $productId]);
    jsonResponse(['success' => true, 'in_wishlist' => (bool)$check->fetch()]);
    break;

  // ─── Move Wishlist Item to Cart ───
  case 'move_to_cart':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $productId = (int)($_POST['product_id'] ?? 0);
    if (!$productId) jsonResponse(['success' => false, 'message' => 'Product ID required'], 400);

    $product = getProductById($pdo, $productId);
    if (!$product) jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
    if ($product['stock_qty'] < 1) jsonResponse(['success' => false, 'message' => 'Product out of stock']);

    addToCartDB($pdo, $productId, 1, $userId, session_id());
    $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?")->execute([$userId, $productId]);

    jsonResponse(['success' => true, 'message' => "'{$product['name']}' moved to cart!"]);
    break;

  // ─── Clear Wishlist ───
  case 'clear':
    $pdo->prepare("DELETE FROM wishlist WHERE user_id = ?")->execute([$userId]);
    jsonResponse(['success' => true, 'message' => 'Wishlist cleared']);
    break;

  default:
    jsonResponse(['success' => false, 'message' => 'Unknown action'], 400);
}
