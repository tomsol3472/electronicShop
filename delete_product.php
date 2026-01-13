// File: delete_product.php (Additional file: For deleting products in admin)
<?php
session_start();
require_once "db_connect.php";

if ($_SESSION["role"] !== 'admin') {
    header("Location: home.php");
    exit();
}

$product_id = intval($_GET['id'] ?? 0);
if ($product_id > 0) {
    $delete_sql = "DELETE FROM products WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
}

header("Location: admin.php");
exit();
?>