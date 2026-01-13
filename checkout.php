<?php
// checkout.php - Customer checkout form
session_start();
require_once "db_connect.php";
// ... (fetch cart total similar to cart.php)
?>
<!DOCTYPE html>
<html lang="en">
<head>...</head>
<body>
    <div class="container">
        <h1>Checkout 🧾</h1>
        <form method="POST" action="process_order.php">
            <input type="text" name="shipping_address" placeholder="Shipping Address" required>
            <select name="payment_method">
                <option value="telebirr">Telebirr</option>
                <option value="paypal">PayPal</option>
            </select>
            <button type="submit">Place Order</button>
        </form>
    </div>
</body>
</html>