<?php
// cart.php - Editable shopping cart
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"] ?? "Customer";

// Handle quantity update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_cart"])) {
    foreach ($_POST["quantities"] as $product_id => $quantity) {
        $quantity = max(1, intval($quantity)); // ensure at least 1
        $update_sql = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("iii", $quantity, $user_id, $product_id);
        $stmt->execute();
    }
    header("Location: cart.php");
    exit();
}

// Handle delete item
if (isset($_GET["remove"])) {
    $product_id = intval($_GET["remove"]);
    $delete_sql = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    header("Location: cart.php");
    exit();
}

// Fetch cart items
$cart_sql = "SELECT c.*, p.name, p.price, p.image_url 
             FROM cart c 
             JOIN products p ON c.product_id = p.id 
             WHERE c.user_id = ?";
$stmt = $conn->prepare($cart_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();

// Fetch cart count
$stmt2 = $conn->prepare("SELECT SUM(quantity) AS total_items FROM cart WHERE user_id=?");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$cart_count_result = $stmt2->get_result();
$cart_count = $cart_count_result->fetch_assoc()['total_items'] ?? 0;

$total = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your Shopping Cart | GGAHTT Electronics</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
body,h1,h2,h3,p,a,button{margin:0;padding:0;font-family:'Poppins',sans-serif}
body{background:#f9f9f9;color:#333}
.top-header{display:flex;justify-content:space-between;align-items:center;background:#0d6efd;color:#fff;padding:10px 20px;position:relative;z-index:1000}
.top-header .logo{font-weight:bold;font-size:1.4em}
.top-header .welcome-text{flex-grow:1;text-align:center;white-space:nowrap;overflow:hidden;font-size:1.3em}
.top-header .welcome-text span{display:inline-block;animation:moveText 10s linear infinite}
@keyframes moveText{0%{transform:translateX(100%)}100%{transform:translateX(-100%)}}
.menu-icon{font-size:1.7em;cursor:pointer;position:relative}
.menu-dropdown{display:none;position:absolute;top:45px;right:0;background:#fff;color:#333;box-shadow:0 4px 12px rgba(0,0,0,.3);border-radius:8px;overflow:hidden;min-width:160px;z-index:9999}
.menu-dropdown a{display:block;padding:12px 20px;color:#333;text-decoration:none;font-weight:500;transition:all .3s ease}
.menu-dropdown a:hover{background:#0d6efd;color:#fff;padding-left:25px}
.container{max-width:1200px;margin:20px auto;padding:20px}
.main-header {background: #fff;box-shadow: 0 2px 10px rgba(0,0,0,0.1);padding: 15px 0;margin-bottom: 20px;}
.header-content {max-width: 1200px;margin: 0 auto;padding: 0 20px;display: flex;justify-content: space-between;align-items: center;flex-wrap: wrap;}
.user-info {display: flex;align-items: center;gap: 20px;flex-wrap: wrap;}
.user-nav {display: flex;gap: 15px;align-items: center;}
.user-nav a {display: flex;align-items: center;gap: 5px;text-decoration: none;color: #333;font-weight: 500;transition: color 0.3s ease;}
.user-nav a:hover {color: #0d6efd;}
.cart-badge {position: relative;}
.cart-badge .cart-count {position: absolute;top: -8px;right: -8px;font-size: 0.7em;background:#dc3545;color:#fff;padding:3px 7px;border-radius:50%}

/* Cart Table Styles */
.cart-container {max-width:900px;margin:auto;background:#fff;padding:25px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.1);}
.cart-container h1 {text-align:center;color:#333;margin-bottom:25px;}
table {width:100%;border-collapse:collapse;text-align:center;}
th,td {border-bottom:1px solid #ddd;padding:12px;}
th {background-color:#f1f1f1;}
img {width:60px;border-radius:5px;}
.quantity-box {display:flex;justify-content:center;align-items:center;gap:5px;}
.quantity-box input {width:50px;text-align:center;padding:5px;}
.quantity-btn {background:#007bff;border:none;color:white;padding:5px 10px;border-radius:4px;cursor:pointer;}
.quantity-btn:hover {background:#0056b3;}
.btn {display:inline-block;text-decoration:none;background:#28a745;color:white;padding:10px 18px;border-radius:5px;margin:10px 5px;}
.btn:hover {background:#218838;}
.remove-btn {color:#dc3545;text-decoration:none;}
.remove-btn:hover {text-decoration:underline;}
tfoot td {font-weight:bold;font-size:1.1em;}
.actions {text-align:right;margin-top:20px;}
.back-btn {background-color:#6c757d;}
.back-btn:hover {background-color:#5a6268;}

/* Footer Styles */
footer {background: #0d6efd; color: #fff; padding: 40px 20px; margin-top: 40px;}
.footer-content {max-width: 1200px; margin: 0 auto; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 20px;}
.footer-section {flex: 1; min-width: 200px;}
.footer-section h3 {margin-bottom: 15px; font-size: 1.2em;}
.footer-section ul {list-style: none;}
.footer-section ul li {margin-bottom: 10px;}
.footer-section ul li a {color: #fff; text-decoration: none; transition: color 0.3s;}
.footer-section ul li a:hover {color: #ccc;}
.footer-bottom {text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.2);}
</style>
</head>
<body>

<!-- HEADER -->
<div class="top-header">
    <div class="logo">🛍️ GGAHTT</div>
    <div class="welcome-text"><span>Welcome to GGAHTT Online Electronics Store</span></div>
    <div class="menu-icon" id="menuBtn"><i class="fas fa-bars"></i>
        <div class="menu-dropdown" id="menuDropdown">
            <a href="admin.php">Admin</a>
            <a href="home.php">Home</a>
            <a href="services.php">Service</a>
            <a href="contact.php">Contact</a>
            <a href="about.php">About</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
</div>

<header class="main-header">
    <div class="header-content">
        <h1>Welcome, <?= htmlspecialchars($username) ?> 🛒</h1>
        <div class="user-info">
            <nav class="user-nav">
                <a href="cart.php" class="cart-badge">
                    <i class="fas fa-shopping-cart"></i> View Cart 
                    <span class="cart-count"><?= $cart_count ?></span>
                </a>
                <a href="orders.php"><i class="fas fa-box"></i> My Orders</a>
                <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
    </div>
</header>

<!-- CART CONTENT -->
<div class="cart-container">
    <h1>Your Cart 🛒</h1>

    <form method="POST" action="">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Total</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $cart_result->fetch_assoc()):
                    $item_total = $item["quantity"] * $item["price"];
                    $total += $item_total;
                ?>
                <tr>
                    <td>
                        <img src="<?= htmlspecialchars($item["image_url"]) ?>" alt="<?= htmlspecialchars($item["name"]) ?>"><br>
                        <?= htmlspecialchars($item["name"]) ?>
                    </td>
                    <td>
                        <div class="quantity-box">
                            <button type="button" class="quantity-btn" onclick="changeQuantity(this, -1)">−</button>
                            <input type="number" name="quantities[<?= $item['product_id'] ?>]" value="<?= $item['quantity'] ?>" min="1">
                            <button type="button" class="quantity-btn" onclick="changeQuantity(this, 1)">+</button>
                        </div>
                    </td>
                    <td>$<?= number_format($item["price"], 2) ?></td>
                    <td>$<?= number_format($item_total, 2) ?></td>
                    <td><a href="cart.php?remove=<?= $item['product_id'] ?>" class="remove-btn">Remove</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3">Grand Total</td>
                    <td colspan="2">$<?= number_format($total, 2) ?></td>
                </tr>
            </tfoot>
        </table>

        <div class="actions">
            <button type="submit" name="update_cart" class="btn">Update Cart</button>
            <a href="checkout.php" class="btn">Proceed to Checkout</a>
            <a href="home.php" class="btn" style="background:#17a2b8;">Continue Shopping</a>
            <a href="firstPage.php" class="btn back-btn">Back to First Page</a>
        </div>
    </form>
</div>

<!-- FOOTER -->
<footer>
    <div class="footer-content">
        <div class="footer-section about">
            <h3>About GGAHTT</h3>
            <p>Your one-stop shop for the latest electronics and gadgets. Quality products at affordable prices.</p>
        </div>
        <div class="footer-section links">
            <h3>Quick Links</h3>
            <ul>
                <li><a href="home.php">Home</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="privacy.php">Privacy Policy</a></li>
            </ul>
        </div>
        <div class="footer-section contact">
            <h3>Contact Us</h3>
            <ul>
                <li><i class="fas fa-phone"></i> +1 234 567 890</li>
                <li><i class="fas fa-envelope"></i> support@ggahtt.com</li>
                <li><i class="fas fa-map-marker-alt"></i> 123 Electronics Street, Tech City</li>
            </ul>
        </div>
        <div class="footer-section social">
            <h3>Follow Us</h3>
            <ul>
                <li><a href="#"><i class="fab fa-facebook"></i> Facebook</a></li>
                <li><a href="#"><i class="fab fa-twitter"></i> Twitter</a></li>
                <li><a href="#"><i class="fab fa-instagram"></i> Instagram</a></li>
                <li><a href="#"><i class="fab fa-linkedin"></i> LinkedIn</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; <?= date('Y') ?> GGAHTT Electronics. All rights reserved.
    </div>
</footer>

<script>
function changeQuantity(button, delta) {
    const input = button.parentElement.querySelector('input[type="number"]');
    let value = parseInt(input.value) || 1;
    value = Math.max(1, value + delta);
    input.value = value;
}

const menuBtn = document.getElementById('menuBtn');
const menuDropdown = document.getElementById('menuDropdown');

menuBtn.addEventListener('click', e => {
    e.stopPropagation();
    menuDropdown.style.display = menuDropdown.style.display === 'block' ? 'none' : 'block';
});

document.addEventListener('click', () => {
    menuDropdown.style.display = 'none';
});

menuDropdown.addEventListener('click', e => e.stopPropagation());
</script>

</body>
</html>
