<?php
// inventory_analytics.php - Admin inventory analytics dashboard
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

// Category filter (optional)
$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
$category_filter = $category_id ? "WHERE p.category_id = ?" : "";

// Fetch inventory metrics
$metrics_sql = "SELECT 
                    COUNT(*) as total_products,
                    SUM(CASE WHEN quantity <= 5 THEN 1 ELSE 0 END) as low_stock,
                    SUM(quantity * price) as total_stock_value,
                    AVG(price) as avg_price
                FROM products p $category_filter";
$stmt = $conn->prepare($metrics_sql);
if ($category_id) {
    $stmt->bind_param("i", $category_id);
}
$stmt->execute();
$metrics = $stmt->get_result()->fetch_assoc();
$total_products = $metrics['total_products'] ?? 0;
$low_stock = $metrics['low_stock'] ?? 0;
$total_stock_value = $metrics['total_stock_value'] ?? 0;
$avg_price = $metrics['avg_price'] ?? 0;

// Fetch inventory by category
$category_sql = "SELECT c.name, COUNT(p.id) as product_count, SUM(p.quantity * p.price) as stock_value
                 FROM products p 
                 JOIN categories c ON p.category_id = c.id 
                 GROUP BY c.id";
$category_result = $conn->query($category_sql);
$category_data = $category_result->fetch_all(MYSQLI_ASSOC);

// Fetch low stock products (top 5)
$low_stock_sql = "SELECT p.name, p.quantity, p.price 
                  FROM products p 
                  $category_filter 
                  WHERE p.quantity <= 5 
                  ORDER BY p.quantity ASC 
                  LIMIT 5";
$stmt = $conn->prepare($low_stock_sql);
if ($category_id) {
    $stmt->bind_param("i", $category_id);
}
$stmt->execute();
$low_stock_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch all categories for filter dropdown
$categories_sql = "SELECT id, name FROM categories ORDER BY name";
$categories_result = $conn->query($categories_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Analytics | Admin</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="inventory_analytics.js" defer></script>
</head>
<body>
    <div class="container">
        <header>
            <h1>Inventory Analytics 📦</h1>
            <nav>
                <a href="admin.php">Dashboard</a> | 
                <a href="manage_products.php">Manage Products</a> | 
                <a href="manage_orders.php">Manage Orders</a> | 
                <a href="manage_users.php">Manage Users</a> | 
                <a href="sales_analytics.php">Sales Analytics</a> | 
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <section class="analytics-filter">
            <h2>Filter Data</h2>
            <form method="GET" action="">
                <div class="form-group">
                    <label>Category:</label>
                    <select name="category_id">
                        <option value="0">All Categories</option>
                        <?php while ($category = $categories_result->fetch_assoc()): ?>
                            <option value="<?= $category['id'] ?>" <?= $category_id == $category['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit">Apply Filter</button>
            </form>
        </section>

        <section class="inventory-metrics">
            <div class="metric-card">
                <h2>Total Products</h2>
                <p><i class="fas fa-box"></i> <?= $total_products ?></p>
            </div>
            <div class="metric-card">
                <h2>Low Stock Items</h2>
                <p><i class="fas fa-exclamation-triangle"></i> <?= $low_stock ?></p>
            </div>
            <div class="metric-card">
                <h2>Total Stock Value</h2>
                <p><i class="fas fa-dollar-sign"></i> $<?= number_format($total_stock_value, 2) ?></p>
            </div>
            <div class="metric-card">
                <h2>Average Product Price</h2>
                <p><i class="fas fa-calculator"></i> $<?= number_format($avg_price, 2) ?></p>
            </div>
        </section>

        <section class="charts">
            <div class="chart-container">
                <h2>Inventory by Category</h2>
                <canvas id="categoryChart"></canvas>
            </div>
            <div class="chart-container">
                <h2>Low Stock Products</h2>
                <canvas id="lowStockChart"></canvas>
            </div>
            <div class="chart-container">
                <h2>Stock Value by Category</h2>
                <canvas id="stockValueChart"></canvas>
            </div>
        </section>
    </div>

    <script>
        // Pass PHP data to JavaScript
        const categoryData = <?= json_encode($category_data) ?>;
        const lowStockProducts = <?= json_encode($low_stock_products) ?>;
    </script>
</body>
</html>