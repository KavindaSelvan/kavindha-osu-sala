<?php
// ===================================================
// KAVINDHA OSU SALA – Orders API
// File: php/orders_api.php
// ===================================================
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$userId = currentUser();

switch ($action) {

  // ─── List User Orders ───
  case 'list':
    if (!$userId) jsonResponse(['success' => false, 'message' => 'Login required'], 401);

    $status = $_GET['status'] ?? null;
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 10;
    $offset = ($page - 1) * $limit;

    $where  = ['o.user_id = ?'];
    $params = [$userId];

    if ($status) { $where[] = 'o.status = ?'; $params[] = $status; }

    $sql = "SELECT o.*, COUNT(oi.id) as item_count
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY o.id
            ORDER BY o.created_at DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE " . implode(' AND ', $where));
    $countStmt->execute(array_slice($params, 0, -2));
    $total = $countStmt->fetchColumn();

    jsonResponse([
      'success' => true,
      'orders'  => $orders,
      'total'   => $total,
      'page'    => $page,
      'pages'   => ceil($total / $limit),
    ]);
    break;

  // ─── Single Order Detail ───
  case 'detail':
    $orderId     = (int)($_GET['id'] ?? 0);
    $orderNumber = $_GET['order_number'] ?? '';

    if (!$orderId && !$orderNumber) jsonResponse(['success' => false, 'message' => 'Order ID or number required'], 400);

    $field = $orderId ? 'o.id' : 'o.order_number';
    $val   = $orderId ?: $orderNumber;

    $stmt = $pdo->prepare("SELECT * FROM orders o WHERE $field = ?");
    $stmt->execute([$val]);
    $order = $stmt->fetch();

    if (!$order) jsonResponse(['success' => false, 'message' => 'Order not found'], 404);

    // Security: non-admin users can only view their own orders
    if (!isAdmin() && $order['user_id'] != $userId) {
      jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
    }

    // Get order items
    $itemStmt = $pdo->prepare("SELECT oi.*, p.image as product_image_current
                               FROM order_items oi
                               LEFT JOIN products p ON oi.product_id = p.id
                               WHERE oi.order_id = ?");
    $itemStmt->execute([$order['id']]);
    $items = $itemStmt->fetchAll();

    jsonResponse(['success' => true, 'order' => $order, 'items' => $items]);
    break;

  // ─── Cancel Order ───
  case 'cancel':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);
    if (!$userId) jsonResponse(['success' => false, 'message' => 'Login required'], 401);

    $orderId = (int)($_POST['order_id'] ?? 0);
    if (!$orderId) jsonResponse(['success' => false, 'message' => 'Order ID required'], 400);

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();

    if (!$order) jsonResponse(['success' => false, 'message' => 'Order not found'], 404);

    // Can only cancel pending or processing orders
    if (!in_array($order['status'], ['pending', 'processing'])) {
      jsonResponse(['success' => false, 'message' => "Cannot cancel order with status: {$order['status']}"]);
    }

    $pdo->prepare("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?")->execute([$orderId]);

    // Restore stock
    $itemStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $itemStmt->execute([$orderId]);
    foreach ($itemStmt->fetchAll() as $item) {
      if ($item['product_id']) {
        $pdo->prepare("UPDATE products SET stock_qty = stock_qty + ?, total_sold = GREATEST(0, total_sold - ?) WHERE id = ?")
            ->execute([$item['qty'], $item['qty'], $item['product_id']]);
      }
    }

    jsonResponse(['success' => true, 'message' => 'Order cancelled successfully. Refund will be processed within 5-7 days if applicable.']);
    break;

  // ─── Track Order ───
  case 'track':
    $orderNumber = $_GET['order_number'] ?? '';
    $email       = $_GET['email'] ?? '';

    if (!$orderNumber) jsonResponse(['success' => false, 'message' => 'Order number required'], 400);

    $stmt = $pdo->prepare("SELECT id, order_number, status, tracking_number, payment_status, total, created_at, updated_at
                           FROM orders WHERE order_number = ?");
    $stmt->execute([$orderNumber]);
    $order = $stmt->fetch();

    if (!$order) jsonResponse(['success' => false, 'message' => 'Order not found. Please check the order number.'], 404);

    // Build tracking timeline
    $statuses    = ['pending','processing','shipped','delivered'];
    $currentStep = array_search($order['status'], $statuses);
    $timeline    = [];
    $dates       = [
      'pending'    => $order['created_at'],
      'processing' => $currentStep >= 1 ? date('Y-m-d H:i:s', strtotime($order['created_at']) + 3600) : null,
      'shipped'    => $currentStep >= 2 ? date('Y-m-d H:i:s', strtotime($order['created_at']) + 86400) : null,
      'delivered'  => $currentStep >= 3 ? $order['updated_at'] : null,
    ];
    foreach ($statuses as $idx => $s) {
      $timeline[] = [
        'status'    => $s,
        'label'     => ucfirst($s),
        'completed' => $idx <= $currentStep,
        'date'      => $dates[$s],
      ];
    }

    jsonResponse([
      'success'          => true,
      'order'            => $order,
      'timeline'         => $timeline,
      'tracking_number'  => $order['tracking_number'],
      'estimated_delivery' => $order['status'] === 'shipped'
        ? date('Y-m-d', strtotime('+2 days'))
        : ($order['status'] === 'processing' ? date('Y-m-d', strtotime('+4 days')) : null),
    ]);
    break;

  // ─── Invoice Data ───
  case 'invoice':
    $orderId = (int)($_GET['id'] ?? 0);
    if (!$orderId) jsonResponse(['success' => false, 'message' => 'Order ID required'], 400);

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) jsonResponse(['success' => false, 'message' => 'Order not found'], 404);

    if (!isAdmin() && $order['user_id'] != $userId) {
      jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
    }

    $itemStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $itemStmt->execute([$orderId]);
    $items = $itemStmt->fetchAll();

    jsonResponse([
      'success'      => true,
      'order'        => $order,
      'items'        => $items,
      'company_name' => SITE_NAME,
      'company_email'=> SITE_EMAIL,
      'company_phone'=> '+94 77 123 4567',
      'company_addr' => '45/B, Peradeniya Road, Kandy 20000, Sri Lanka',
    ]);
    break;

  // ─── Admin: Update Order Status ───
  case 'update_status':
    requireAdmin();
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $orderId  = (int)($_POST['order_id'] ?? 0);
    $status   = sanitize($_POST['status'] ?? '');
    $tracking = sanitize($_POST['tracking_number'] ?? '');

    $allowed = ['pending','processing','shipped','delivered','cancelled','returned'];
    if (!in_array($status, $allowed)) jsonResponse(['success' => false, 'message' => 'Invalid status']);

    $fields  = ['status = ?', 'updated_at = NOW()'];
    $params  = [$status];

    if ($tracking) { $fields[] = 'tracking_number = ?'; $params[] = $tracking; }
    if ($status === 'delivered') { $fields[] = "payment_status = 'paid'"; }

    $params[] = $orderId;
    $pdo->prepare("UPDATE orders SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);

    jsonResponse(['success' => true, 'message' => "Order status updated to: $status"]);
    break;

  // ─── Admin: List All Orders ───
  case 'admin_list':
    requireAdmin();

    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = (int)($_GET['limit'] ?? 20);
    $offset = ($page - 1) * $limit;
    $status = $_GET['status'] ?? null;
    $search = $_GET['search'] ?? '';

    $where  = ['1=1'];
    $params = [];

    if ($status) { $where[] = 'o.status = ?'; $params[] = $status; }
    if ($search) {
      $where[] = '(o.order_number LIKE ? OR o.billing_name LIKE ? OR o.billing_email LIKE ?)';
      $params  = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
    }

    $sql = "SELECT o.*, COUNT(oi.id) as item_count
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY o.id
            ORDER BY o.created_at DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    $countParams = array_slice($params, 0, -2);
    $countStmt   = $pdo->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o LEFT JOIN order_items oi ON o.id = oi.order_id WHERE " . implode(' AND ', $where));
    $countStmt->execute($countParams);
    $total = $countStmt->fetchColumn();

    jsonResponse([
      'success' => true,
      'orders'  => $orders,
      'total'   => $total,
      'page'    => $page,
      'pages'   => ceil($total / $limit),
    ]);
    break;

  default:
    jsonResponse(['success' => false, 'message' => 'Unknown action'], 400);
}
