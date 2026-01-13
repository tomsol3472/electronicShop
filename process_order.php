<?php
// process_order.php - System order processing
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: cart.php");
    exit();
}

// Collect cart items
$cart_items_sql = "SELECT c.product_id, c.quantity, p.price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
$stmt = $conn->prepare($cart_items_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (empty($cart_items)) {
    header("Location: cart.php?error=empty");
    exit();
}

$total_amount = 0;
foreach ($cart_items as $item) {
    $total_amount += $item['quantity'] * $item['price'];
}

// Generate unique order number (system automated)
$order_number = 'ORD-' . date('Ymd') . '-' . uniqid();

// Insert order
$order_sql = "INSERT INTO orders (user_id, order_number, total_amount, payment_method, shipping_address, status) VALUES (?, ?, ?, ?, ?, 'pending')";
$payment_method = trim($_POST["payment_method"] ?? 'telebirr');
$shipping_address = trim($_POST["shipping_address"] ?? '');
$stmt = $conn->prepare($order_sql);
$stmt->bind_param("issds", $user_id, $order_number, $total_amount, $payment_method, $shipping_address);
$stmt->execute();
$order_id = $conn->insert_id;

// Insert order items and update inventory
foreach ($cart_items as $item) {
    $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($item_sql);
    $total_price = $item['quantity'] * $item['price'];
    $stmt->bind_param("iiidi", $order_id, $item['product_id'], $item['quantity'], $item['price'], $total_price);
    $stmt->execute();

    // Update inventory (system automated)
    $update_inventory = "UPDATE products SET quantity = quantity - ? WHERE id = ?";
    $stmt = $conn->prepare($update_inventory);
    $stmt->bind_param("ii", $item['quantity'], $item['product_id']);
    $stmt->execute();
}

// Clear cart
$clear_cart = "DELETE FROM cart WHERE user_id = ?";
$stmt = $conn->prepare($clear_cart);
$stmt->bind_param("i", $user_id);
$stmt->execute();

// TODO: Integrate payment gateway (e.g., Telebirr API call here)
// For now, simulate success
$_SESSION['order_success'] = "Order #$order_number placed successfully! Total: $$total_amount";

header("Location: orders.php");
exit();
?>