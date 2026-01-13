<?php
// sales_analytics.php - Admin sales analytics dashboard
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

// Default date range: last 30 days
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Validate dates
$start_date = date('Y-m-d', strtotime($start_date));
$end_date = date('Y-m-d', strtotime($end_date));

// Fetch sales metrics
$total_sales_sql = "SELECT SUM(total_amount) as total, COUNT(*) as count 
                    FROM orders 
                    WHERE created_at BETWEEN ? AND ? + INTERVAL 1 DAY AND status != 'cancelled'";
$stmt = $conn->prepare($total_sales_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$sales_metrics = $stmt->get_result()->fetch_assoc();
$total_sales = $sales_metrics['total'] ?? 0;
$order_count = $sales_metrics['count'] ?? 0;
$avg_order_value = $order_count ? $total_sales / $order_count : 0;

// Fetch sales by category
$category_sales_sql = "SELECT c.name, SUM(oi.total_price) as total 
                       FROM order_items oi 
                       JOIN products p ON oi.product_id = p.id 
                       JOIN categories c ON p.category_id = c.id 
                       JOIN orders o ON oi.order_id = o.id 
                       WHERE o.created_at BETWEEN ? AND ? + INTERVAL 1 DAY AND o.status != 'cancelled' 
                       GROUP BY c.id";
$stmt = $conn->prepare($category_sales_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$category_sales = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch top products
$top_products_sql = "SELECT p.name, SUM(oi.quantity) as total_quantity, SUM(oi.total_price) as total 
                     FROM order_items oi 
                     JOIN products p ON oi.product_id = p.id 
                     JOIN orders o ON oi.order_id = o.id 
                     WHERE o.created_at BETWEEN ? AND ? + INTERVAL 1 DAY AND o.status != 'cancelled' 
                     GROUP BY p.id 
                     ORDER BY total_quantity DESC LIMIT 5";
$stmt = $conn->prepare($top_products_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$top_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch daily sales (last 30 days)
$daily_sales_sql = "SELECT DATE(o.created_at) as sale_date, SUM(o.total_amount) as total 
                    FROM orders o 
                    WHERE o.created_at BETWEEN ? AND ? + INTERVAL 1 DAY AND o.status != 'cancelled' 
                    GROUP BY DATE(o.created_at)";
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
    <title>Sales Analytics | Admin</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="sales_analytics.js" defer></script>
</head>
<body>
    <div class="container">
        <header>
            <h1>Sales Analytics 📈</h1>
            <nav>
                <a href="admin.php">Dashboard</a> | 
                <a href="manage_products.php">Manage Products</a> | 
                <a href="manage_orders.php">Manage Orders</a> | 
                <a href="manage_users.php">Manage Users</a> | 
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <section class="analytics-filter">
            <h2>Filter Data</h2>
            <form method="GET" action="">
                <div class="form-group">
                    <label>Start Date:</label>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
                </div>
                <div class="form-group">
                    <label>End Date:</label>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
                </div>
                <button type="submit">Apply Filter</button>
            </form>
        </section>

        <section class="sales-metrics">
            <div class="metric-card">
                <h2>Total Sales</h2>
                <p><i class="fas fa-dollar-sign"></i> $<?= number_format($total_sales, 2) ?></p>
            </div>
            <div class="metric-card">
                <h2>Total Orders</h2>
                <p><i class="fas fa-shopping-cart"></i> <?= $order_count ?></p>
            </div>
            <div class="metric-card">
                <h2>Average Order Value</h2>
                <p><i class="fas fa-calculator"></i> $<?= number_format($avg_order_value, 2) ?></p>
            </div>
        </section>

        <section class="charts">
            <div class="chart-container">
                <h2>Sales by Category</h2>
                <canvas id="categoryChart"></canvas>
            </div>
            <div class="chart-container">
                <h2>Top 5 Products</h2>
                <canvas id="productChart"></canvas>
            </div>
            <div class="chart-container">
                <h2>Sales Over Time</h2>
                <canvas id="salesChart"></canvas>
            </div>
        </section>
    </div>

    <script>
        // Pass PHP data to JavaScript
        const categorySales = <?= json_encode($category_sales) ?>;
        const topProducts = <?= json_encode($top_products) ?>;
        const dailySales = <?= json_encode($daily_sales) ?>;
    </script>
</body>
</html>