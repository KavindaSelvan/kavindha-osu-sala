<?php
// ===================================================
// KAVINDHA OSU SALA – Products API
// File: php/products_api.php
// ===================================================
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';

switch ($action) {

  // ─── List / Search / Filter ───
  case 'list':
    $opts = [
      'category_id' => $_GET['category_id'] ?? null,
      'featured'    => $_GET['featured'] ?? null,
      'bestseller'  => $_GET['bestseller'] ?? null,
      'search'      => $_GET['search'] ?? null,
      'min_price'   => $_GET['min_price'] ?? null,
      'max_price'   => $_GET['max_price'] ?? null,
      'sort'        => $_GET['sort'] ?? 'default',
      'limit'       => (int)($_GET['limit'] ?? 12),
      'offset'      => (int)($_GET['offset'] ?? 0),
    ];
    $products = getProducts($pdo, $opts);
    // Count total
    $countWhere = ['p.is_active = 1'];
    $countParams = [];
    if ($opts['category_id']) { $countWhere[] = 'p.category_id = ?'; $countParams[] = $opts['category_id']; }
    if ($opts['search'])      { $countWhere[] = 'p.name LIKE ?';     $countParams[] = '%'.$opts['search'].'%'; }
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE " . implode(' AND ', $countWhere));
    $countStmt->execute($countParams);
    $total = $countStmt->fetchColumn();
    jsonResponse(['success' => true, 'products' => $products, 'total' => $total, 'page' => (int)($_GET['page'] ?? 1)]);
    break;

  // ─── Single Product ───
  case 'single':
    $id   = $_GET['id']   ?? null;
    $slug = $_GET['slug'] ?? null;
    if ($id) {
      $product = getProductById($pdo, $id);
    } elseif ($slug) {
      $product = getProductBySlug($pdo, $slug);
    } else {
      jsonResponse(['success' => false, 'message' => 'Product ID or slug required'], 400);
    }
    if (!$product) jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
    $reviews = getProductReviews($pdo, $product['id']);
    $related = getRelatedProducts($pdo, $product['category_id'], $product['id']);
    jsonResponse(['success' => true, 'product' => $product, 'reviews' => $reviews, 'related' => $related]);
    break;

  // ─── Categories ───
  case 'categories':
    $categories = getCategories($pdo);
    jsonResponse(['success' => true, 'categories' => $categories]);
    break;

  // ─── Add Review ───
  case 'review':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);
    $data = [
      'product_id' => (int)($_POST['product_id'] ?? 0),
      'user_id'    => currentUser(),
      'name'       => sanitize($_POST['name'] ?? ''),
      'email'      => sanitize($_POST['email'] ?? ''),
      'rating'     => min(5, max(1, (int)($_POST['rating'] ?? 5))),
      'title'      => sanitize($_POST['title'] ?? ''),
      'body'       => sanitize($_POST['body'] ?? ''),
    ];
    if (!$data['product_id'] || !$data['body']) {
      jsonResponse(['success' => false, 'message' => 'Product ID and review body required'], 400);
    }
    addReview($pdo, $data);
    jsonResponse(['success' => true, 'message' => 'Review submitted! It will appear after moderation.']);
    break;

  // ─── Featured / Bestsellers ───
  case 'featured':
    $products = getProducts($pdo, ['featured' => 1, 'limit' => 8]);
    jsonResponse(['success' => true, 'products' => $products]);
    break;

  case 'bestsellers':
    $products = getProducts($pdo, ['bestseller' => 1, 'limit' => 8]);
    jsonResponse(['success' => true, 'products' => $products]);
    break;

  default:
    jsonResponse(['success' => false, 'message' => 'Unknown action'], 400);
}
