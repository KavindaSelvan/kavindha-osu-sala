<?php
// ===================================================
// KAVINDHA OSU SALA – Reviews
// File: php/review.php
// ===================================================
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$userId = currentUser();

switch ($action) {

  // ─── Get Reviews for a Product ───
  case 'list':
    $productId = (int)($_GET['product_id'] ?? 0);
    if (!$productId) jsonResponse(['success' => false, 'message' => 'Product ID required'], 400);

    $reviews = getProductReviews($pdo, $productId);

    // Rating summary
    $stmt = $pdo->prepare("SELECT rating, COUNT(*) as cnt FROM reviews WHERE product_id = ? AND is_approved = 1 GROUP BY rating ORDER BY rating DESC");
    $stmt->execute([$productId]);
    $breakdown = $stmt->fetchAll();

    $total   = array_sum(array_column($breakdown, 'cnt'));
    $summary = array_fill(1, 5, 0);
    foreach ($breakdown as $b) $summary[(int)$b['rating']] = (int)$b['cnt'];

    $avgStmt = $pdo->prepare("SELECT AVG(rating) FROM reviews WHERE product_id = ? AND is_approved = 1");
    $avgStmt->execute([$productId]);
    $avg = round((float)$avgStmt->fetchColumn(), 1);

    jsonResponse([
      'success'   => true,
      'reviews'   => $reviews,
      'total'     => $total,
      'avg'       => $avg,
      'breakdown' => $summary,
    ]);
    break;

  // ─── Submit a Review ───
  case 'submit':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $productId = (int)($_POST['product_id'] ?? 0);
    $rating    = min(5, max(1, (int)($_POST['rating'] ?? 0)));
    $title     = sanitize($_POST['title'] ?? '');
    $body      = sanitize($_POST['body'] ?? '');
    $name      = $userId ? null : sanitize($_POST['reviewer_name'] ?? '');
    $email     = $userId ? null : sanitize($_POST['reviewer_email'] ?? '');

    if (!$productId) jsonResponse(['success' => false, 'message' => 'Product ID required'], 400);
    if (!$rating)    jsonResponse(['success' => false, 'message' => 'Rating is required']);
    if (!$body)      jsonResponse(['success' => false, 'message' => 'Review text is required']);

    // For guests, name + email required
    if (!$userId && (!$name || !$email)) {
      jsonResponse(['success' => false, 'message' => 'Name and email are required for guest reviews']);
    }
    if (!$userId && $email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      jsonResponse(['success' => false, 'message' => 'Invalid email address']);
    }

    // Check product exists
    $product = getProductById($pdo, $productId);
    if (!$product) jsonResponse(['success' => false, 'message' => 'Product not found'], 404);

    // Check if logged-in user already reviewed this product
    if ($userId) {
      $dup = $pdo->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
      $dup->execute([$productId, $userId]);
      if ($dup->fetch()) jsonResponse(['success' => false, 'message' => 'You have already reviewed this product']);

      // Get reviewer info from session
      $userInfo = getUserById($pdo, $userId);
      $name     = $userInfo['name'] ?? '';
      $email    = $userInfo['email'] ?? '';
    }

    // Check if user has purchased this product (verified purchase badge)
    $isVerified = 0;
    if ($userId) {
      $purchaseCheck = $pdo->prepare("SELECT oi.id FROM order_items oi
                                      JOIN orders o ON oi.order_id = o.id
                                      WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'delivered'");
      $purchaseCheck->execute([$userId, $productId]);
      $isVerified = $purchaseCheck->fetch() ? 1 : 0;
    }

    $data = [
      'product_id' => $productId,
      'user_id'    => $userId,
      'name'       => $name,
      'email'      => $email,
      'rating'     => $rating,
      'title'      => $title,
      'body'       => $body,
    ];

    $stmt = $pdo->prepare("INSERT INTO reviews
      (product_id, user_id, reviewer_name, reviewer_email, rating, title, body, is_verified, is_approved)
      VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
      $productId, $userId, $name, $email, $rating, $title, $body,
      $isVerified,
      $isVerified ? 1 : 0  // Auto-approve verified purchases
    ]);

    // Update product avg_rating
    $pdo->prepare("UPDATE products
                   SET avg_rating = (SELECT AVG(rating) FROM reviews WHERE product_id = ? AND is_approved = 1),
                       total_reviews = (SELECT COUNT(*) FROM reviews WHERE product_id = ? AND is_approved = 1)
                   WHERE id = ?")
        ->execute([$productId, $productId, $productId]);

    $message = $isVerified
      ? 'Review published successfully! Thank you for your feedback.'
      : 'Review submitted! It will appear after our team reviews it.';

    jsonResponse(['success' => true, 'message' => $message, 'verified' => (bool)$isVerified]);
    break;

  // ─── Helpful Vote ───
  case 'helpful':
    if ($method !== 'POST') jsonResponse(['success' => false, 'message' => 'POST required'], 405);

    $reviewId = (int)($_POST['review_id'] ?? 0);
    if (!$reviewId) jsonResponse(['success' => false, 'message' => 'Review ID required'], 400);

    // Simple toggle using session
    $key = 'helpful_' . $reviewId;
    if (isset($_SESSION[$key])) {
      unset($_SESSION[$key]);
      $pdo->prepare("UPDATE reviews SET helpful_count = GREATEST(0, helpful_count - 1) WHERE id = ?")->execute([$reviewId]);
      jsonResponse(['success' => true, 'marked' => false]);
    } else {
      $_SESSION[$key] = true;
      $pdo->prepare("UPDATE reviews SET helpful_count = COALESCE(helpful_count, 0) + 1 WHERE id = ?")->execute([$reviewId]);
      jsonResponse(['success' => true, 'marked' => true]);
    }
    break;

  // ─── Admin: List Pending Reviews ───
  case 'admin_list':
    requireAdmin();

    $status = $_GET['status'] ?? 'all'; // all, pending, approved
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 20;
    $offset = ($page - 1) * $limit;

    $where  = ['1=1'];
    $params = [];
    if ($status === 'pending')  { $where[] = 'r.is_approved = 0'; }
    if ($status === 'approved') { $where[] = 'r.is_approved = 1'; }

    $sql = "SELECT r.*, p.name as product_name, u.name as user_name
            FROM reviews r
            LEFT JOIN products p ON r.product_id = p.id
            LEFT JOIN users u ON r.user_id = u.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY r.created_at DESC
            LIMIT ? OFFSET ?";
    $params[] = $limit; $params[] = $offset;

    $stmt    = $pdo->prepare($sql);
    $stmt->execute($params);
    $reviews = $stmt->fetchAll();

    jsonResponse(['success' => true, 'reviews' => $reviews]);
    break;

  // ─── Admin: Approve Review ───
  case 'approve':
    requireAdmin();
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) jsonResponse(['success' => false, 'message' => 'Review ID required'], 400);

    $pdo->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?")->execute([$id]);

    // Recalculate product rating
    $r = $pdo->prepare("SELECT product_id FROM reviews WHERE id = ?");
    $r->execute([$id]);
    $row = $r->fetch();
    if ($row) {
      $pdo->prepare("UPDATE products
                     SET avg_rating = (SELECT AVG(rating) FROM reviews WHERE product_id = ? AND is_approved = 1),
                         total_reviews = (SELECT COUNT(*) FROM reviews WHERE product_id = ? AND is_approved = 1)
                     WHERE id = ?")
          ->execute([$row['product_id'], $row['product_id'], $row['product_id']]);
    }

    jsonResponse(['success' => true, 'message' => 'Review approved and published!']);
    break;

  // ─── Admin: Reject / Delete Review ───
  case 'delete':
    requireAdmin();
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) jsonResponse(['success' => false, 'message' => 'Review ID required'], 400);

    // Get product_id before delete
    $r = $pdo->prepare("SELECT product_id FROM reviews WHERE id = ?");
    $r->execute([$id]);
    $row = $r->fetch();

    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$id]);

    // Recalculate
    if ($row) {
      $pdo->prepare("UPDATE products
                     SET avg_rating = COALESCE((SELECT AVG(rating) FROM reviews WHERE product_id = ? AND is_approved = 1), 0),
                         total_reviews = (SELECT COUNT(*) FROM reviews WHERE product_id = ? AND is_approved = 1)
                     WHERE id = ?")
          ->execute([$row['product_id'], $row['product_id'], $row['product_id']]);
    }

    jsonResponse(['success' => true, 'message' => 'Review deleted']);
    break;

  default:
    jsonResponse(['success' => false, 'message' => 'Unknown action'], 400);
}
