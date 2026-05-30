<?php
// ===================================================
// KAVINDHA OSU SALA – Functions
// ===================================================
require_once __DIR__ . '/config.php';

// ─── Products ───
function getProducts($pdo, $opts = []) {
    $where = ['p.is_active = 1'];
    $params = [];
    if (!empty($opts['category_id'])) { $where[] = 'p.category_id = ?'; $params[] = $opts['category_id']; }
    if (!empty($opts['featured']))    { $where[] = 'p.is_featured = 1'; }
    if (!empty($opts['bestseller']))  { $where[] = 'p.is_bestseller = 1'; }
    if (!empty($opts['search']))      { $where[] = 'p.name LIKE ?'; $params[] = '%' . $opts['search'] . '%'; }
    if (!empty($opts['min_price']))   { $where[] = 'p.price >= ?'; $params[] = $opts['min_price']; }
    if (!empty($opts['max_price']))   { $where[] = 'p.price <= ?'; $params[] = $opts['max_price']; }

    $orderBy = 'p.created_at DESC';
    if (!empty($opts['sort'])) {
        match($opts['sort']) {
            'price-asc'  => $orderBy = 'p.price ASC',
            'price-desc' => $orderBy = 'p.price DESC',
            'name-asc'   => $orderBy = 'p.name ASC',
            'rating'     => $orderBy = 'p.avg_rating DESC',
            'popular'    => $orderBy = 'p.total_sold DESC',
            default      => null,
        };
    }

    $limit  = $opts['limit']  ?? 12;
    $offset = $opts['offset'] ?? 0;

    $sql = "SELECT p.*, c.name as category_name FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY $orderBy LIMIT ? OFFSET ?";
    $params[] = (int)$limit;
    $params[] = (int)$offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getProductBySlug($pdo, $slug) {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p
                            LEFT JOIN categories c ON p.category_id = c.id
                            WHERE p.slug = ? AND p.is_active = 1");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

function getProductById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getRelatedProducts($pdo, $categoryId, $excludeId, $limit = 4) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? AND is_active = 1 ORDER BY RAND() LIMIT ?");
    $stmt->execute([$categoryId, $excludeId, (int)$limit]);
    return $stmt->fetchAll();
}

// ─── Categories ───
function getCategories($pdo) {
    $stmt = $pdo->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c
                          LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1
                          WHERE c.is_active = 1 GROUP BY c.id ORDER BY c.sort_order");
    return $stmt->fetchAll();
}

// ─── Cart ───
function getCartItems($pdo, $userId = null, $sessionId = null) {
    if ($userId) {
        $stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.sale_price, p.image, p.stock_qty
                                FROM cart c JOIN products p ON c.product_id = p.id
                                WHERE c.user_id = ?");
        $stmt->execute([$userId]);
    } else {
        $stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.sale_price, p.image, p.stock_qty
                                FROM cart c JOIN products p ON c.product_id = p.id
                                WHERE c.session_id = ?");
        $stmt->execute([$sessionId]);
    }
    return $stmt->fetchAll();
}

function addToCartDB($pdo, $productId, $qty, $userId = null, $sessionId = null) {
    $field = $userId ? 'user_id' : 'session_id';
    $value = $userId ?: $sessionId;
    $stmt = $pdo->prepare("SELECT id, qty FROM cart WHERE product_id = ? AND $field = ?");
    $stmt->execute([$productId, $value]);
    $existing = $stmt->fetch();
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE cart SET qty = qty + ? WHERE id = ?");
        $stmt->execute([$qty, $existing['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart (product_id, qty, user_id, session_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$productId, $qty, $userId, $sessionId]);
    }
    return true;
}

// ─── Orders ───
function createOrder($pdo, $data, $items) {
    $orderNum = generateOrderNumber();
    $stmt = $pdo->prepare("INSERT INTO orders (order_number, user_id, billing_name, billing_email, billing_phone,
        billing_address, billing_city, billing_postal, billing_country, subtotal, shipping_fee, discount, total,
        coupon_code, payment_method, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $orderNum, $data['user_id'] ?? null, $data['name'], $data['email'], $data['phone'],
        $data['address'], $data['city'], $data['postal'], $data['country'] ?? 'Sri Lanka',
        $data['subtotal'], $data['shipping'], $data['discount'] ?? 0, $data['total'],
        $data['coupon'] ?? null, $data['payment_method'], 'pending'
    ]);
    $orderId = $pdo->lastInsertId();

    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, product_image, qty, unit_price, total_price) VALUES (?,?,?,?,?,?,?)");
    foreach ($items as $item) {
        $itemStmt->execute([$orderId, $item['id'] ?? null, $item['name'], $item['image'] ?? '', $item['qty'], $item['price'], $item['price'] * $item['qty']]);
        // Decrease stock
        if (!empty($item['id'])) {
            $pdo->prepare("UPDATE products SET stock_qty = stock_qty - ?, total_sold = total_sold + ? WHERE id = ?")->execute([$item['qty'], $item['qty'], $item['id']]);
        }
    }
    return ['order_id' => $orderId, 'order_number' => $orderNum];
}

function getUserOrders($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT o.*, COUNT(oi.id) as item_count FROM orders o
                            LEFT JOIN order_items oi ON o.id = oi.order_id
                            WHERE o.user_id = ? GROUP BY o.id ORDER BY o.created_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// ─── Reviews ───
function getProductReviews($pdo, $productId) {
    $stmt = $pdo->prepare("SELECT r.*, u.name as user_name FROM reviews r
                            LEFT JOIN users u ON r.user_id = u.id
                            WHERE r.product_id = ? AND r.is_approved = 1 ORDER BY r.created_at DESC");
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

function addReview($pdo, $data) {
    $stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, reviewer_name, reviewer_email, rating, title, body)
                            VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$data['product_id'], $data['user_id'] ?? null, $data['name'], $data['email'],
                    $data['rating'], $data['title'] ?? '', $data['body']]);
    $pdo->prepare("UPDATE products SET avg_rating = (SELECT AVG(rating) FROM reviews WHERE product_id = ? AND is_approved = 1),
                   total_reviews = (SELECT COUNT(*) FROM reviews WHERE product_id = ? AND is_approved = 1) WHERE id = ?")
        ->execute([$data['product_id'], $data['product_id'], $data['product_id']]);
    return true;
}

// ─── User ───
function getUserById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT id, name, email, phone, profile_image, created_at FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function updateUser($pdo, $id, $data) {
    $fields = [];
    $params = [];
    foreach (['name','phone'] as $field) {
        if (isset($data[$field])) { $fields[] = "$field = ?"; $params[] = sanitize($data[$field]); }
    }
    if (!empty($data['password'])) { $fields[] = "password = ?"; $params[] = hashPassword($data['password']); }
    if (empty($fields)) return false;
    $params[] = $id;
    $pdo->prepare("UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
    return true;
}

// ─── Wishlist ───
function getUserWishlist($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT p.* FROM wishlist w JOIN products p ON w.product_id = p.id WHERE w.user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// ─── Admin Stats ───
function getDashboardStats($pdo) {
    return [
        'total_orders'    => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
        'total_revenue'   => $pdo->query("SELECT SUM(total) FROM orders WHERE payment_status='paid'")->fetchColumn() ?? 0,
        'total_users'     => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'total_products'  => $pdo->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn(),
        'pending_orders'  => $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn(),
        'low_stock'       => $pdo->query("SELECT COUNT(*) FROM products WHERE stock_qty <= min_stock_alert AND is_active=1")->fetchColumn(),
        'today_orders'    => $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
        'month_revenue'   => $pdo->query("SELECT SUM(total) FROM orders WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn() ?? 0,
    ];
}

// ─── Coupon Validation ───
function validateCoupon($pdo, $code, $orderTotal) {
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE()) AND used_count < max_uses");
    $stmt->execute([strtoupper($code)]);
    $coupon = $stmt->fetch();
    if (!$coupon) return ['valid' => false, 'message' => 'Invalid or expired coupon'];
    if ($orderTotal < $coupon['min_order']) return ['valid' => false, 'message' => "Minimum order LKR {$coupon['min_order']} required"];
    $discount = $coupon['type'] === 'percent' ? $orderTotal * ($coupon['value'] / 100) : $coupon['value'];
    return ['valid' => true, 'discount' => $discount, 'type' => $coupon['type'], 'value' => $coupon['value']];
}
