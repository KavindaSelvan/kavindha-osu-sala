<?php
// ===================================================
// KAVINDHA OSU SALA – Admin Product Management
// File: php/admin_product.php
// ===================================================
require_once __DIR__ . '/functions.php';
requireAdmin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_POST['action'] ?? $_GET['action'] ?? 'create';

switch ($action) {

  // ─── Create Product ───
  case 'create':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $name        = sanitize($_POST['name'] ?? '');
    $categoryId  = (int)($_POST['category_id'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $ingredients = sanitize($_POST['ingredients'] ?? '');
    $benefits    = sanitize($_POST['benefits'] ?? '');
    $usage       = sanitize($_POST['usage_instructions'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $salePrice   = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
    $stockQty    = (int)($_POST['stock_qty'] ?? 0);
    $minStock    = (int)($_POST['min_stock_alert'] ?? 10);
    $weight      = sanitize($_POST['weight'] ?? '');
    $unit        = sanitize($_POST['unit'] ?? '');
    $sku         = sanitize($_POST['sku'] ?? '');
    $badge       = in_array($_POST['badge'] ?? '', ['new','sale','hot','organic','']) ? ($_POST['badge'] ?? '') : '';
    $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;
    $isBestseller= isset($_POST['is_bestseller']) ? 1 : 0;

    if (!$name || !$categoryId || $price <= 0) {
      jsonResponse(['success' => false, 'message' => 'Name, category and price are required']);
    }

    // Generate slug
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    // Ensure unique slug
    $slugCheck = $pdo->prepare("SELECT id FROM products WHERE slug = ?");
    $slugCheck->execute([$slug]);
    if ($slugCheck->fetch()) $slug .= '-' . time();

    // Handle image upload
    $imagePath = null;
    if (!empty($_FILES['image']['name'])) {
      $imagePath = uploadImage($_FILES['image'], 'products');
    }

    $stmt = $pdo->prepare("INSERT INTO products 
      (category_id, name, slug, description, ingredients, benefits, usage_instructions,
       price, sale_price, image, sku, stock_qty, min_stock_alert, weight, unit,
       is_featured, is_bestseller, badge, is_active)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)");

    $stmt->execute([
      $categoryId, $name, $slug, $description, $ingredients, $benefits, $usage,
      $price, $salePrice, $imagePath, $sku, $stockQty, $minStock, $weight, $unit,
      $isFeatured, $isBestseller, $badge
    ]);

    $productId = $pdo->lastInsertId();

    // Log inventory
    if ($stockQty > 0) {
      $pdo->prepare("INSERT INTO inventory (product_id, qty_change, type, note, created_by) VALUES (?,?,?,?,?)")
          ->execute([$productId, $stockQty, 'purchase', 'Initial stock', $_SESSION['admin_id']]);
    }

    jsonResponse(['success' => true, 'message' => 'Product created successfully!', 'product_id' => $productId]);
    break;

  // ─── Update Product ───
  case 'update':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $id = (int)($_POST['id'] ?? 0);
    if (!$id) jsonResponse(['success' => false, 'message' => 'Product ID required']);

    // Verify product exists
    $existing = getProductById($pdo, $id);
    if (!$existing) jsonResponse(['success' => false, 'message' => 'Product not found'], 404);

    $fields  = [];
    $params  = [];
    $allowed = ['name','description','ingredients','benefits','usage_instructions','price','sale_price',
                'stock_qty','min_stock_alert','weight','unit','sku','badge','category_id','is_featured',
                'is_bestseller','is_active'];

    foreach ($allowed as $field) {
      if (isset($_POST[$field])) {
        $val = in_array($field, ['price','sale_price','stock_qty','min_stock_alert','category_id','is_featured','is_bestseller','is_active'])
          ? (float)$_POST[$field]
          : sanitize($_POST[$field]);
        if ($field === 'sale_price' && $val == '') $val = null;
        $fields[] = "$field = ?";
        $params[] = $val;
      }
    }

    // Handle image update
    if (!empty($_FILES['image']['name'])) {
      $imagePath = uploadImage($_FILES['image'], 'products');
      if ($imagePath) { $fields[] = 'image = ?'; $params[] = $imagePath; }
    }

    // Update slug if name changed
    if (isset($_POST['name'])) {
      $newSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['name'])));
      if ($newSlug !== $existing['slug']) {
        $fields[] = 'slug = ?';
        $params[] = $newSlug . '-' . $id;
      }
    }

    if (empty($fields)) jsonResponse(['success' => false, 'message' => 'Nothing to update']);

    // Log inventory change
    if (isset($_POST['stock_qty'])) {
      $diff = (int)$_POST['stock_qty'] - (int)$existing['stock_qty'];
      if ($diff !== 0) {
        $pdo->prepare("INSERT INTO inventory (product_id, qty_change, type, note, created_by) VALUES (?,?,?,?,?)")
            ->execute([$id, $diff, $diff > 0 ? 'purchase' : 'adjustment', 'Admin update', $_SESSION['admin_id']]);
      }
    }

    $params[] = $id;
    $pdo->prepare("UPDATE products SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);

    jsonResponse(['success' => true, 'message' => 'Product updated successfully!']);
    break;

  // ─── Delete Product ───
  case 'delete':
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if (!$id) jsonResponse(['success' => false, 'message' => 'Product ID required']);

    // Soft delete (set inactive)
    $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ?")->execute([$id]);
    jsonResponse(['success' => true, 'message' => 'Product removed successfully!']);
    break;

  // ─── Get Single Product (for edit form) ───
  case 'get':
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) jsonResponse(['success' => false, 'message' => 'Product ID required']);
    $product = getProductById($pdo, $id);
    if (!$product) jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
    jsonResponse(['success' => true, 'product' => $product]);
    break;

  // ─── Bulk Actions ───
  case 'bulk':
    $ids      = array_map('intval', $_POST['ids'] ?? []);
    $bulkAct  = sanitize($_POST['bulk_action'] ?? '');
    if (empty($ids)) jsonResponse(['success' => false, 'message' => 'No products selected']);

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    switch ($bulkAct) {
      case 'activate':
        $pdo->prepare("UPDATE products SET is_active = 1 WHERE id IN ($placeholders)")->execute($ids);
        break;
      case 'deactivate':
        $pdo->prepare("UPDATE products SET is_active = 0 WHERE id IN ($placeholders)")->execute($ids);
        break;
      case 'delete':
        $pdo->prepare("UPDATE products SET is_active = 0 WHERE id IN ($placeholders)")->execute($ids);
        break;
      case 'feature':
        $pdo->prepare("UPDATE products SET is_featured = 1 WHERE id IN ($placeholders)")->execute($ids);
        break;
      default:
        jsonResponse(['success' => false, 'message' => 'Unknown bulk action']);
    }
    jsonResponse(['success' => true, 'message' => "Bulk action '{$bulkAct}' applied to " . count($ids) . " products."]);
    break;

  // ─── Dashboard Stats (admin) ───
  case 'stats':
    $stats = getDashboardStats($pdo);
    jsonResponse(['success' => true, 'stats' => $stats]);
    break;

  // ─── All Products (admin list) ───
  case 'admin_list':
    $page   = (int)($_GET['page'] ?? 1);
    $limit  = (int)($_GET['limit'] ?? 20);
    $offset = ($page - 1) * $limit;
    $search = $_GET['search'] ?? '';
    $catId  = $_GET['category_id'] ?? null;

    $where  = ['1=1'];
    $params = [];
    if ($search) { $where[] = 'name LIKE ?'; $params[] = "%$search%"; }
    if ($catId)  { $where[] = 'category_id = ?'; $params[] = $catId; }

    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.created_at DESC 
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE " . implode(' AND ', array_slice($where, 0)));
    $countStmt->execute(array_slice($params, 0, -2));
    $total = $countStmt->fetchColumn();

    jsonResponse(['success' => true, 'products' => $products, 'total' => $total, 'page' => $page, 'pages' => ceil($total / $limit)]);
    break;

  default:
    jsonResponse(['success' => false, 'message' => 'Unknown action'], 400);
}
