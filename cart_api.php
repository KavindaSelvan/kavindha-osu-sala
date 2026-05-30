<?php
// ===================================================
// KAVINDHA OSU SALA – Cart API
// File: php/cart_api.php
// ===================================================
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json');

$method  = $_SERVER['REQUEST_METHOD'];
$action  = $_POST['action'] ?? $_GET['action'] ?? 'get';
$userId  = currentUser();
$sessId  = session_id();

switch ($action) {

  // ─── Get Cart Items ───
  case 'get':
    $items    = getCartItems($pdo, $userId, $sessId);
    $subtotal = 0;
    foreach ($items as &$item) {
      $item['effective_price'] = $item['sale_price'] ?? $item['price'];
      $item['line_total']      = $item['effective_price'] * $item['qty'];
      $subtotal               += $item['line_total'];
    }
    $shipping = $subtotal >= FREE_SHIPPING_MIN ? 0 : SHIPPING_FEE;
    jsonResponse([
      'success'  => true,
      'items'    => $items,
      'count'    => array_sum(array_column($items, 'qty')),
      'subtotal' => $subtotal,
      'shipping' => $shipping,
      'total'    => $subtotal + $shipping,
    ]);
    break;

  // ─── Add to Cart ───
  case 'add':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $productId = (int)($_POST['product_id'] ?? 0);
    $qty       = max(1, (int)($_POST['qty'] ?? 1));

    if (!$productId) jsonResponse(['success' => false, 'message' => 'Product ID required'], 400);

    // Verify product exists and is in stock
    $product = getProductById($pdo, $productId);
    if (!$product) jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
    if ($product['stock_qty'] < $qty) {
      jsonResponse(['success' => false, 'message' => "Only {$product['stock_qty']} units available"]);
    }

    addToCartDB($pdo, $productId, $qty, $userId, $sessId);

    // Return updated count
    $countStmt = $pdo->prepare("SELECT SUM(qty) FROM cart WHERE " . ($userId ? "user_id = ?" : "session_id = ?"));
    $countStmt->execute([$userId ?? $sessId]);
    $count = (int)$countStmt->fetchColumn();

    jsonResponse([
      'success' => true,
      'message' => "'{$product['name']}' added to cart!",
      'count'   => $count,
    ]);
    break;

  // ─── Update Quantity ───
  case 'update':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $cartId = (int)($_POST['cart_id'] ?? 0);
    $qty    = max(1, (int)($_POST['qty'] ?? 1));

    if (!$cartId) jsonResponse(['success' => false, 'message' => 'Cart item ID required'], 400);

    // Check stock
    $cartItem = $pdo->prepare("SELECT c.*, p.stock_qty FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = ?");
    $cartItem->execute([$cartId]);
    $item = $cartItem->fetch();

    if (!$item) jsonResponse(['success' => false, 'message' => 'Cart item not found'], 404);
    if ($qty > $item['stock_qty']) {
      jsonResponse(['success' => false, 'message' => "Only {$item['stock_qty']} units available"]);
    }

    $field = $userId ? 'user_id' : 'session_id';
    $val   = $userId ?? $sessId;
    $pdo->prepare("UPDATE cart SET qty = ? WHERE id = ? AND $field = ?")->execute([$qty, $cartId, $val]);

    jsonResponse(['success' => true, 'message' => 'Cart updated']);
    break;

  // ─── Remove Item ───
  case 'remove':
    $cartId    = (int)($_POST['cart_id'] ?? 0);
    $productId = (int)($_POST['product_id'] ?? 0);

    $field = $userId ? 'user_id' : 'session_id';
    $val   = $userId ?? $sessId;

    if ($cartId) {
      $pdo->prepare("DELETE FROM cart WHERE id = ? AND $field = ?")->execute([$cartId, $val]);
    } elseif ($productId) {
      $pdo->prepare("DELETE FROM cart WHERE product_id = ? AND $field = ?")->execute([$productId, $val]);
    } else {
      jsonResponse(['success' => false, 'message' => 'Cart or Product ID required'], 400);
    }

    jsonResponse(['success' => true, 'message' => 'Item removed from cart']);
    break;

  // ─── Clear Cart ───
  case 'clear':
    $field = $userId ? 'user_id' : 'session_id';
    $val   = $userId ?? $sessId;
    $pdo->prepare("DELETE FROM cart WHERE $field = ?")->execute([$val]);
    jsonResponse(['success' => true, 'message' => 'Cart cleared']);
    break;

  // ─── Count ───
  case 'count':
    $field = $userId ? 'user_id' : 'session_id';
    $val   = $userId ?? $sessId;
    $stmt  = $pdo->prepare("SELECT COALESCE(SUM(qty),0) FROM cart WHERE $field = ?");
    $stmt->execute([$val]);
    jsonResponse(['success' => true, 'count' => (int)$stmt->fetchColumn()]);
    break;

  // ─── Merge Guest Cart into User Cart (on login) ───
  case 'merge':
    if (!$userId) jsonResponse(['success' => false, 'message' => 'Login required']);
    // Get guest cart
    $guestItems = $pdo->prepare("SELECT * FROM cart WHERE session_id = ? AND user_id IS NULL");
    $guestItems->execute([$sessId]);
    foreach ($guestItems->fetchAll() as $gi) {
      addToCartDB($pdo, $gi['product_id'], $gi['qty'], $userId, null);
    }
    // Remove guest cart
    $pdo->prepare("DELETE FROM cart WHERE session_id = ? AND user_id IS NULL")->execute([$sessId]);
    jsonResponse(['success' => true, 'message' => 'Cart merged']);
    break;

  default:
    jsonResponse(['success' => false, 'message' => 'Unknown action'], 400);
}
