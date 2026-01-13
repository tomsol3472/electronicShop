<?php
session_start();
require_once "db_connect.php";

header('Content-Type: application/json');

if (!isset($_SESSION["user_id"])) {
    echo json_encode(['total_items' => 0]);
    exit();
}

$user_id = $_SESSION["user_id"];
$cart_count_sql = "SELECT SUM(quantity) as total_items FROM cart WHERE user_id = ?";
$stmt = $conn->prepare($cart_count_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$cart_count = $result->fetch_assoc()['total_items'] ?? 0;

echo json_encode(['total_items' => $cart_count]);
$stmt->close();
$conn->close();
?>