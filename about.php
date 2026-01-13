<?php
// about.php - About page for GGAHTT Electronics
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Fetch cart count
$stmt = $conn->prepare("SELECT SUM(quantity) AS total_items FROM cart WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_count_result = $stmt->get_result();
$cart_count = $cart_count_result->fetch_assoc()['total_items'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About | GGAHTT Electronics</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link rel="stylesheet" href="about.css">
<script src="theme_toggle.js" defer></script>
</head>
<body>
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

<div class="container">
    <header class="main-header">
<!--         <div class="header-content">
            <h1>Welcome, <?= htmlspecialchars($_SESSION["username"]) ?>! 🛒</h1>
            <div class="user-info">
                <nav class="user-nav">
                    <button id="theme-toggle" class="theme-toggle" title="Toggle Night Mode">
                        <i class="fas fa-moon"></i>
                    </button>
                    <a href="cart.php" class="cart-badge">
                        <i class="fas fa-shopping-cart"></i> View Cart 
                        <span class="cart-count"><?= $cart_count ?></span>
                    </a>
                    <a href="orders.php"><i class="fas fa-box"></i> My Orders</a>
                    <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>
        </div> -->
    </header>

    <section class="about">
        <h2>About GGAHTT Electronics</h2>
        <div class="about-content">
            <div class="about-text">
                <p>Welcome to GGAHTT Electronics, your one-stop online shop for the latest in cutting-edge technology. Founded in 2020, our mission is to bring high-quality electronics to customers worldwide at competitive prices.</p>
                <p>We specialize in a wide range of products, from smartphones and laptops to home appliances and accessories. Our commitment to customer satisfaction drives us to offer exceptional service, fast shipping, and a hassle-free shopping experience.</p>
                <p>At GGAHTT, we believe in innovation, quality, and affordability. Join us in exploring the future of electronics!</p>
            </div>
            <?php 
                // Static image for about page (optional)
                $base_url = 'http://localhost:8080/electronicShop/productImage/';
                $image_filename = 'company_logo.jpg'; // Replace with actual image name if available
                $image_path = __DIR__ . '/productImage/' . $image_filename;
                $image_url = file_exists($image_path) ? $base_url . $image_filename : "https://via.placeholder.com/300x200/0d6efd/ffffff?text=No+Image";
            ?>
            <img src="<?= $image_url ?>" 
                 alt="GGAHTT Electronics"
                 class="about-image"
                 onerror="this.src='https://via.placeholder.com/300x200/dc3545/ffffff?text=Image+Error'">
        </div>
    </section>

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>GGAHTT Electronics</h3>
                <p>Your one-stop shop for the latest electronics!</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="firstPage.php">Home</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="services.php">Services</a></li>
                    <li><a href="contact.php">Contact</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Follow Us</h3>
                <div class="social-links">
                    <a href="https://facebook.com" target="_blank"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://twitter.com" target="_blank"><i class="fab fa-twitter"></i></a>
                    <a href="https://instagram.com" target="_blank"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> GGAHTT Electronics. All rights reserved.</p>
        </div>
    </footer>
</div>

<script>
const menuBtn = document.getElementById('menuBtn');
const menuDropdown = document.getElementById('menuDropdown');

menuBtn.addEventListener('click', e => {
    e.stopPropagation();
    menuDropdown.style.display = menuDropdown.style.display === 'block' ? 'none' : 'block';
});

document.addEventListener('click', () => {
    menuDropdown.style.display = 'none';
});

menuDropdown.addEventListener('click', e => {
    e.stopPropagation();
});
</script>
</body>
</html>