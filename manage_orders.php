<?php
// manage_orders.php - Admin order management
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";

// Handle status update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {
    $order_id = intval($_POST["order_id"]);
    $new_status = trim($_POST["status"]);
    $payment_status = isset($_POST["refund"]) ? "refunded" : null;

    $update_sql = "UPDATE orders SET status = ?, payment_status = COALESCE(?, payment_status) WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ssi", $new_status, $payment_status, $order_id);
    if ($stmt->execute()) {
        $message = "Order updated successfully!";
    } else {
        $message = "Failed to update order.";
    }
}

// Fetch all orders with customer details
$orders_sql = "SELECT o.*, u.username FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC";
$orders_result = $conn->query($orders_sql);

// Fetch order items for each order
$order_items = [];
$orders_result->data_seek(0);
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
    <title>Manage Orders | Admin</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="order_management.js" defer></script>
</head>
<body>
    <div class="container">
        <header>
            <h1>Manage Orders 📦</h1>
            <nav>
                <a href="admin.php">Dashboard</a> | 
                <a href="manage_products.php">Manage Products</a> | 
                <a href="manage_users.php">Manage Users</a> | 
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <?php if ($message): ?>
            <div class="success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <section class="order-management">
            <?php if ($orders_result->num_rows === 0): ?>
                <p class="no-orders">No orders found.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Order Number</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $orders_result->data_seek(0); ?>
                        <?php while ($order = $orders_result->fetch_assoc()): ?>
                            <tr class="order-row" data-order-id="<?= $order['id'] ?>">
                                <td><?= htmlspecialchars($order['order_number']) ?></td>
                                <td><?= htmlspecialchars($order['username'] ?? 'Guest') ?></td>
                                <td>$<?= number_format($order['total_amount'], 2) ?></td>
                                <td class="status-<?= strtolower($order['status']) ?>">
                                    <?= ucfirst($order['status']) ?>
                                </td>
                                <td><?= ucfirst($order['payment_status'] ?? 'Pending') ?></td>
                                <td><?= date('M d, Y H:i', strtotime($order['created_at'])) ?></td>
                                <td>
                                    <button class="toggle-details" data-order-id="<?= $order['id'] ?>">
                                        <i class="fas fa-chevron-down"></i> Details
                                    </button>
                                </td>
                            </tr>
                            <tr class="order-details" id="details-<?= $order['id'] ?>" style="display: none;">
                                <td colspan="7">
                                    <div class="details-content">
                                        <h3>Order Details</h3>
                                        <form method="POST" action="" class="status-form" data-order-id="<?= $order['id'] ?>">
                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                            <label>Update Status:</label>
                                            <select name="status">
                                                <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="confirmed" <?= $order['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                                <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                                <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                                <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                                <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                            <label><input type="checkbox" name="refund"> Mark as Refunded</label>
                                            <button type="submit" name="update_status">Update</button>
                                        </form>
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
            <?php endif; ?>
        </section>
    </div>
</body>
</html>