




<?php
// orders.php - Customer order history
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Fetch orders
$orders_sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($orders_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

// Fetch order items for each order
$order_items = [];
while ($order = $orders_result->fetch_assoc()) {
    $order_id = $order['id'];
    $items_sql = "SELECT oi.*, p.name, p.image_url 
                  FROM order_items oi 
                  JOIN products p ON oi.product_id = p.id 
                  WHERE oi.order_id = ?";
    $stmt = $conn->prepare($items_sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order_items[$order_id] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | Electronic Shop</title>
    <link rel="stylesheet" href="orders.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="order_details.js" defer></script>
</head>
<body>
    <div class="container">
        <header>
            <h1>My Orders 📦</h1>
            <nav>
                <a href="firstPage.php">Back to Home</a> | 
                <a href="cart.php" class="cart-link">
                    <i class="fas fa-shopping-cart"></i> View Cart 
                    <span class="cart-count">0</span>
                </a> | 
                <a href="profile.php">Profile</a> | 
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <?php if ($orders_result->num_rows === 0): ?>
            <p class="no-orders">No orders found. Start shopping <a href="home.php">here</a>!</p>
        <?php else: ?>
            <section class="order-history">
                <table>
                    <thead>
                        <tr>
                            <th>Order Number</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $orders_result->data_seek(0); // Reset pointer ?>
                        <?php while ($order = $orders_result->fetch_assoc()): ?>
                            <tr class="order-row" data-order-id="<?= $order['id'] ?>">
                                <td><?= htmlspecialchars($order['order_number']) ?></td>
                                <td>$<?= number_format($order['total_amount'], 2) ?></td>
                                <td class="status-<?= strtolower($order['status']) ?>">
                                    <?= ucfirst($order['status']) ?>
                                </td>
                                <td><?= date('M d, Y H:i', strtotime($order['created_at'])) ?></td>
                                <td>
                                    <button class="toggle-details" data-order-id="<?= $order['id'] ?>">
                                        <i class="fas fa-chevron-down"></i> Details
                                    </button>
                                </td>
                            </tr>
                            <tr class="order-details" id="details-<?= $order['id'] ?>" style="display: none;">
                                <td colspan="5">
                                    <div class="details-content">
                                        <h3>Order Details</h3>
                                        <table class="items-table">
                                            <thead>
                                                <tr>
                                                    <th>Product</th>
                                                    <th>Quantity</th>
                                                    <th>Unit Price</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($order_items[$order['id']] as $item): ?>
                                                    <tr>
                                                        <td>
                                                            <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" width="50">
                                                            <?= htmlspecialchars($item['name']) ?>
                                                        </td>
                                                        <td><?= $item['quantity'] ?></td>
                                                        <td>$<?= number_format($item['unit_price'], 2) ?></td>
                                                        <td>$<?= number_format($item['total_price'], 2) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                        <p><strong>Shipping Address:</strong> <?= htmlspecialchars($order['shipping_address']) ?></p>
                                        <p><strong>Payment Method:</strong> <?= ucfirst($order['payment_method']) ?></p>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>
    </div>
</body>
</html>