<?php
require_once __DIR__ . '/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$cartJson = $_POST['cart'] ?? '[]';
$items = json_decode($cartJson, true);
if (empty($items)) { jsonResponse(['success' => false, 'message' => 'Cart is empty']); }

$subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['qty'], $items));
$shipping = $subtotal >= FREE_SHIPPING_MIN ? 0 : SHIPPING_FEE;
$couponCode = sanitize($_POST['coupon'] ?? '');
$discount = 0;

if ($couponCode) {
    $result = validateCoupon($pdo, $couponCode, $subtotal);
    if ($result['valid']) { $discount = $result['discount']; }
}

$total = $subtotal + $shipping - $discount;

$data = [
    'user_id'        => currentUser(),
    'name'           => sanitize($_POST['billing_name'] ?? ''),
    'email'          => sanitize($_POST['billing_email'] ?? ''),
    'phone'          => sanitize($_POST['billing_phone'] ?? ''),
    'address'        => sanitize($_POST['billing_address'] ?? ''),
    'city'           => sanitize($_POST['billing_city'] ?? ''),
    'postal'         => sanitize($_POST['billing_postal'] ?? ''),
    'country'        => 'Sri Lanka',
    'subtotal'       => $subtotal,
    'shipping'       => $shipping,
    'discount'       => $discount,
    'total'          => $total,
    'coupon'         => $couponCode ?: null,
    'payment_method' => sanitize($_POST['payment_method'] ?? 'cod'),
];

try {
    $result = createOrder($pdo, $data, $items);
    // Clear DB cart
    if (currentUser()) {
        $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([currentUser()]);
    }
    jsonResponse(['success' => true, 'order_id' => $result['order_number'], 'total' => $total]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Order could not be placed. Please try again.']);
}
