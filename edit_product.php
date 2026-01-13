// File: edit_product.php (Additional file: For editing products in admin)
<?php
session_start();
require_once "db_connect.php";

if ($_SESSION["role"] !== 'admin') {
    header("Location: home.php");
    exit();
}

$product_id = intval($_GET['id'] ?? 0);
if ($product_id === 0) {
    header("Location: admin.php");
    exit();
}

// Fetch product
$sql = "SELECT * FROM products WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

// Fetch categories
$categories_sql = "SELECT * FROM categories";
$categories_result = $conn->query($categories_sql);

// Handle update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_product'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $sku = trim($_POST['sku']);
    $quantity = intval($_POST['quantity']);
    $image_url = trim($_POST['image_url']);

    $update_sql = "UPDATE products SET name=?, description=?, price=?, category_id=?, sku=?, quantity=?, image_url=? WHERE id=?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ssdisisi", $name, $description, $price, $category_id, $sku, $quantity, $image_url, $product_id);
    $stmt->execute();
    header("Location: admin.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product | Electronic Shop</title>
    <!-- Reuse admin.css or inline styles -->
    <style>
        body { font-family: Poppins-Regular, sans-serif; background: #f8f9fa; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        .btn { background: #e8519e; color: #fff; padding: 10px 20px; border: none; border-radius: 25px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Edit Product</h1>
        <form method="POST">
            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" required><?= htmlspecialchars($product['description']) ?></textarea>
            </div>
            <div class="form-group">
                <label>Price</label>
                <input type="number" step="0.01" name="price" value="<?= $product['price'] ?>" required>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category_id" required>
                    <?php while ($cat = $categories_result->fetch_assoc()): ?>
                        <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $product['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>SKU</label>
                <input type="text" name="sku" value="<?= htmlspecialchars($product['sku']) ?>" required>
            </div>
            <div class="form-group">
                <label>Quantity</label>
                <input type="number" name="quantity" value="<?= $product['quantity'] ?>" required>
            </div>
            <div class="form-group">
                <label>Image URL</label>
                <input type="text" name="image_url" value="<?= htmlspecialchars($product['image_url']) ?>" required>
            </div>
            <button type="submit" name="update_product" class="btn">Update Product</button>
        </form>
    </div>
</body>
</html>