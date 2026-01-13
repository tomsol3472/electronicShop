<?php
// manage_products.php - Admin product management
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";

// Handle add product
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_product"])) {
    $name = trim($_POST["name"]);
    $description = trim($_POST["description"]);
    $price = floatval($_POST["price"]);
    $category_id = intval($_POST["category_id"]);
    $quantity = intval($_POST["quantity"]);
    $image_url = trim($_POST["image_url"]);

    $insert_sql = "INSERT INTO products (name, description, price, category_id, quantity, image_url, is_active) VALUES (?, ?, ?, ?, ?, ?, TRUE)";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("ssddis", $name, $description, $price, $category_id, $quantity, $image_url);
    if ($stmt->execute()) $message = "Product added!";
}

// Handle delete (example for one product)
if (isset($_GET["delete"])) {
    $id = intval($_GET["delete"]);
    $delete_sql = "DELETE FROM products WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $message = "Product deleted!";
}

// Fetch all products
$products_result = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products | Admin</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>Manage Products ⚙️</h1>
            <nav>
                <a href="admin.php">Dashboard</a> | 
                <a href="add_product.php">Add New Product</a> | 
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <?php if ($message): ?><div class="success"><?= htmlspecialchars($message) ?></div><?php endif; ?>



        <!-- Products List -->
        <section>
            <h2>Products List</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($product = $products_result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $product['id'] ?></td>
                            <td><?= htmlspecialchars($product['name']) ?></td>
                            <td>$<?= number_format($product['price'], 2) ?></td>
                            <td><?= htmlspecialchars($product['category_name'] ?? 'N/A') ?></td>
                            <td><?= $product['quantity'] ?></td>
                            <td>
                                <a href="?delete=<?= $product['id'] ?>" onclick="return confirm('Delete this product?')">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </section>
    </div>
</body>
</html>