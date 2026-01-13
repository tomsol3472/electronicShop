<?php
require_once "db_connect.php";

// Fetch active products
$products_sql = "SELECT * FROM products WHERE quantity > 0 AND is_active = 1 ORDER BY created_at DESC";
$products_result = $conn->query($products_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User View | Electronic Shop</title>
<link rel="stylesheet" href="admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
/* Custom styles for product cards */
.container { max-width: 1200px; margin: 20px auto; padding: 10px; display: flex; flex-wrap: wrap; justify-content: center; }
.product-card { background: white; border-radius: 5px; padding: 15px; margin: 10px; width: 220px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); text-align: center;}
.product-card h3 { margin: 10px 0; font-size: 18px; }
.product-card p { margin: 5px 0; }
.product-card span { font-weight: bold; color: #007bff; }
header { background: #007bff; color: white; padding: 20px; text-align: center; }
nav a { color: white; margin: 0 10px; text-decoration: none; font-weight: bold; }
</style>
</head>
<body>

<header>
    <h1>Welcome to User View</h1>
    <nav>
        <a href="admin.php">Back to Admin Dashboard</a>
    </nav>
</header>

<div class="container">
    <?php if ($products_result->num_rows === 0): ?>
        <p>No products available.</p>
    <?php else: ?>
        <?php while ($product = $products_result->fetch_assoc()): ?>
            <div class="product-card">
                <h3><?= htmlspecialchars($product['name']) ?></h3>
                <p><?= htmlspecialchars($product['description'] ?? '') ?></p>
                <p>Price: <span>$<?= number_format($product['price'], 2) ?></span></p>
                <p>Stock: <?= $product['quantity'] ?></p>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

</body>
</html>
