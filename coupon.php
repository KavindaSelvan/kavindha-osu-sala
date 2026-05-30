<?php
// ===================================================
// KAVINDHA OSU SALA – Coupon Validation
// File: php/coupon.php
// ===================================================
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_POST['action'] ?? $_GET['action'] ?? 'validate';

switch ($action) {

  // ─── Validate & Apply Coupon ───
  case 'validate':
    $code       = strtoupper(trim($_POST['code'] ?? $_GET['code'] ?? ''));
    $orderTotal = (float)($_POST['order_total'] ?? $_GET['order_total'] ?? 0);

    if (!$code) jsonResponse(['success' => false, 'message' => 'Coupon code is required'], 400);
    if ($orderTotal <= 0) jsonResponse(['success' => false, 'message' => 'Order total must be greater than 0'], 400);

    $result = validateCoupon($pdo, $code, $orderTotal);

    if (!$result['valid']) {
      jsonResponse(['success' => false, 'message' => $result['message']]);
    }

    jsonResponse([
      'success'      => true,
      'message'      => 'Coupon applied successfully!',
      'code'         => $code,
      'type'         => $result['type'],
      'value'        => $result['value'],
      'discount'     => round($result['discount'], 2),
      'new_total'    => round($orderTotal - $result['discount'], 2),
      'display_text' => $result['type'] === 'percent'
        ? "{$result['value']}% discount applied"
        : "LKR {$result['value']} discount applied",
    ]);
    break;

  // ─── Admin: List All Coupons ───
  case 'list':
    requireAdmin();

    $stmt    = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC");
    $coupons = $stmt->fetchAll();
    jsonResponse(['success' => true, 'coupons' => $coupons]);
    break;

  // ─── Admin: Create Coupon ───
  case 'create':
    requireAdmin();
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $code      = strtoupper(sanitize($_POST['code'] ?? ''));
    $type      = in_array($_POST['type'] ?? '', ['percent','fixed']) ? $_POST['type'] : 'percent';
    $value     = (float)($_POST['value'] ?? 0);
    $minOrder  = (float)($_POST['min_order'] ?? 0);
    $maxUses   = (int)($_POST['max_uses'] ?? 100);
    $expiresAt = !empty($_POST['expires_at']) ? sanitize($_POST['expires_at']) : null;
    $isActive  = isset($_POST['is_active']) ? 1 : 1;

    if (!$code || $value <= 0) jsonResponse(['success' => false, 'message' => 'Code and value are required']);
    if ($type === 'percent' && $value > 100) jsonResponse(['success' => false, 'message' => 'Percent discount cannot exceed 100']);

    // Check duplicate
    $dup = $pdo->prepare("SELECT id FROM coupons WHERE code = ?");
    $dup->execute([$code]);
    if ($dup->fetch()) jsonResponse(['success' => false, 'message' => 'Coupon code already exists']);

    $pdo->prepare("INSERT INTO coupons (code, type, value, min_order, max_uses, expires_at, is_active)
                   VALUES (?,?,?,?,?,?,?)")
        ->execute([$code, $type, $value, $minOrder, $maxUses, $expiresAt, $isActive]);

    jsonResponse(['success' => true, 'message' => 'Coupon created successfully!', 'id' => $pdo->lastInsertId()]);
    break;

  // ─── Admin: Update Coupon ───
  case 'update':
    requireAdmin();
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $id       = (int)($_POST['id'] ?? 0);
    $isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : null;

    if (!$id) jsonResponse(['success' => false, 'message' => 'Coupon ID required'], 400);

    $fields = []; $params = [];
    foreach (['type','value','min_order','max_uses','expires_at'] as $f) {
      if (isset($_POST[$f])) { $fields[] = "$f = ?"; $params[] = sanitize($_POST[$f]); }
    }
    if ($isActive !== null) { $fields[] = 'is_active = ?'; $params[] = $isActive; }
    if (empty($fields)) jsonResponse(['success' => false, 'message' => 'Nothing to update']);

    $params[] = $id;
    $pdo->prepare("UPDATE coupons SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);

    jsonResponse(['success' => true, 'message' => 'Coupon updated']);
    break;

  // ─── Admin: Delete Coupon ───
  case 'delete':
    requireAdmin();
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if (!$id) jsonResponse(['success' => false, 'message' => 'Coupon ID required'], 400);

    $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([$id]);
    jsonResponse(['success' => true, 'message' => 'Coupon deleted']);
    break;

  // ─── Admin: Toggle Active Status ───
  case 'toggle':
    requireAdmin();
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) jsonResponse(['success' => false, 'message' => 'Coupon ID required'], 400);

    $pdo->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
    $stmt = $pdo->prepare("SELECT is_active FROM coupons WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    jsonResponse(['success' => true, 'message' => 'Coupon status toggled', 'is_active' => (bool)$row['is_active']]);
    break;

  default:
    jsonResponse(['success' => false, 'message' => 'Unknown action'], 400);
}
