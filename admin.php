<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

// Fetch system metrics
$metrics = [
    'total_users' => $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0],
    'total_products' => $conn->query("SELECT COUNT(*) FROM products")->fetch_row()[0],
    'total_orders' => $conn->query("SELECT COUNT(*) FROM orders")->fetch_row()[0],
    'pending_orders' => $conn->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetch_row()[0],
    'total_sales' => $conn->query("SELECT SUM(total_amount) FROM orders WHERE status != 'cancelled'")->fetch_row()[0] ?? 0,
    'low_stock' => $conn->query("SELECT COUNT(*) FROM products WHERE quantity <= 5")->fetch_row()[0],
];

// Fetch recent orders (last 5)
$recent_orders_sql = "SELECT o.*, u.username FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5";
$recent_orders_result = $conn->query($recent_orders_sql);

// Fetch recent users (last 5)
$recent_users_sql = "SELECT * FROM users ORDER BY created_at DESC LIMIT 5";
$recent_users_result = $conn->query($recent_users_sql);

// Fetch low stock products (top 5)
$low_stock_sql = "SELECT name, quantity FROM products WHERE quantity <= 5 ORDER BY quantity ASC LIMIT 5";
$low_stock_result = $conn->query($low_stock_sql);

// Fetch sales data for chart (last 30 days)
$start_date = date('Y-m-d', strtotime('-30 days'));
$end_date = date('Y-m-d');
$daily_sales_sql = "SELECT DATE(created_at) as sale_date, SUM(total_amount) as total 
                    FROM orders 
                    WHERE created_at BETWEEN ? AND ? + INTERVAL 1 DAY AND status != 'cancelled' 
                    GROUP BY DATE(created_at)";
$stmt = $conn->prepare($daily_sales_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$daily_sales = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | Electronic Shop</title>
<link rel="stylesheet" href="admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const dailySales = <?= json_encode($daily_sales) ?>;
</script>
</head>
<body>
<div class="container">
    <header>
        <h1>System Dashboard ⚙️</h1>
        <nav>
            <a href="manage_products.php">Manage Products</a> | 
            <a href="manage_orders.php">Manage Orders</a> | 
            <a href="manage_users.php">Manage Users</a> | 
            <a href="adminuserview.php">User View</a> | 
            <a href="sales_analytics.php">Sales Statics</a> |
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <section class="system-metrics">
        <div class="metric-card">
            <h2>Total Users</h2>
            <p><i class="fas fa-users"></i> <?= $metrics['total_users'] ?></p>
        </div>
        <div class="metric-card">
            <h2>Total Products</h2>
            <p><i class="fas fa-box"></i> <?= $metrics['total_products'] ?></p>
        </div>
        <div class="metric-card">
            <h2>Total Orders</h2>
            <p><i class="fas fa-shopping-cart"></i> <?= $metrics['total_orders'] ?></p>
            <small>Pending: <?= $metrics['pending_orders'] ?></small>
        </div>
        <div class="metric-card">
            <h2>Total Sales</h2>
            <p><i class="fas fa-dollar-sign"></i> $<?= number_format($metrics['total_sales'], 2) ?></p>
        </div>
        <div class="metric-card">
            <h2>Low Stock Items</h2>
            <p><i class="fas fa-exclamation-triangle"></i> <?= $metrics['low_stock'] ?></p>
            <a href="manage_products.php" class="action-link">Restock</a>
        </div>
    </section>

    <section class="recent-activity">
        <h2>Recent Orders</h2>
        <table>
            <thead>
                <tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php while ($order = $recent_orders_result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($order['order_number']) ?></td>
                    <td><?= htmlspecialchars($order['username'] ?? 'Guest') ?></td>
                    <td>$<?= number_format($order['total_amount'],2) ?></td>
                    <td><?= ucfirst($order['status']) ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>

        <h2>New Users</h2>
        <table>
            <thead>
                <tr><th>Username</th><th>Email</th><th>Role</th></tr>
            </thead>
            <tbody>
            <?php while ($user = $recent_users_result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($user['username']) ?></td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td><?= ucfirst($user['role']) ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</div>
</body>
</html>
