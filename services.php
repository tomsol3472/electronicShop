<?php
// services.php - Services page for GGAHTT Electronics
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Handle AJAX "Add to Cart" requests
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["product_id"])) {
    $product_id = intval($_POST["product_id"]);
    $quantity = intval($_POST["quantity"] ?? 1);

    $stmt = $conn->prepare("SELECT quantity FROM cart WHERE user_id=? AND product_id=?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $new_quantity = $row["quantity"] + $quantity;
        $stmt = $conn->prepare("UPDATE cart SET quantity=? WHERE user_id=? AND product_id=?");
        $stmt->bind_param("iii", $new_quantity, $user_id, $product_id);
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $user_id, $product_id, $quantity);
        $stmt->execute();
    }

    $stmt = $conn->prepare("SELECT SUM(quantity) AS total_items FROM cart WHERE user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cart_count_result = $stmt->get_result();
    $cart_count = $cart_count_result->fetch_assoc()['total_items'] ?? 0;

    header("Content-Type: application/json");
    echo json_encode(["success" => true, "cart_count" => $cart_count]);
    exit();
}

// Fetch cart count
$stmt = $conn->prepare("SELECT SUM(quantity) AS total_items FROM cart WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_count_result = $stmt->get_result();
$cart_count = $cart_count_result->fetch_assoc()['total_items'] ?? 0;

// Fetch products for featured section
$products_result = $conn->query("SELECT * FROM products WHERE is_active=TRUE LIMIT 4");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Services | GGAHTT Electronics</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link rel="stylesheet" href="services.css">
<link rel="stylesheet" type="text/css" href="about.css">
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
        <div class="header-content">
            <h1>Welcome, <?= htmlspecialchars($_SESSION["username"]) ?>! 🛒</h1>
          <!--   <div class="user-info">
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
            </div> -->
        </div>
    </header>

    <section class="services">
        <h2>Our Services</h2>
        <div class="services-grid">
            <div class="service-item">
                <i class="fas fa-shipping-fast"></i>
                <h3>Free Shipping</h3>
                <p>Enjoy free shipping on all orders over $50. Fast and reliable delivery to your doorstep!</p>
            </div>
            <div class="service-item">
                <i class="fas fa-undo"></i>
                <h3>Easy Returns</h3>
                <p>Not satisfied? Return your purchase within 30 days for a full refund or exchange.</p>
            </div>
            <div class="service-item">
                <i class="fas fa-headset"></i>
                <h3>24/7 Support</h3>
                <p>Our customer support team is available around the clock to assist you with any queries.</p>
            </div>
        </div>
    </section>

    <section class="products">
        <h2>Featured Products</h2>
        <div class="product-grid">
            <?php if ($products_result->num_rows === 0): ?>
                <p>No products available.</p>
            <?php else: ?>
                <?php while ($product = $products_result->fetch_assoc()): ?>
                    <div class="product-card">
                        <?php 
                            // Construct image URL with base path
                            $base_url = 'http://localhost:8080/electronicShop/productImage/';
                            $image_filename = !empty($product["image_url"]) ? htmlspecialchars($product["image_url"]) : "product_{$product['id']}.jpg";
                            $image_url = $base_url . $image_filename;
                            $image_path = __DIR__ . '/productImage/' . $image_filename;
                            if (!file_exists($image_path)) {
                                $image_url = "https://via.placeholder.com/300x200/0d6efd/ffffff?text=Image+Not+Found";
                            }
                        ?>
                        <img src="<?= $image_url ?>" 
                             alt="<?= htmlspecialchars($product["name"]) ?>"
                             onerror="this.src='https://via.placeholder.com/300x200/dc3545/ffffff?text=Image+Error'">
                        <h3><?= htmlspecialchars($product["name"]) ?></h3>
                        <p><?= htmlspecialchars($product["description"]) ?></p>
                        <p class="price">$<?= number_format($product["price"], 2) ?></p>
                        <form class="add-to-cart-form" method="POST">
                            <input type="hidden" name="product_id" value="<?= $product["id"] ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" name="add_to_cart">Add to Cart</button>
                        </form>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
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

document.addEventListener('DOMContentLoaded', function() {
    const cartCountElement = document.querySelector('.cart-count');
    let cartCount = parseInt(cartCountElement?.textContent || '0');
    
    document.querySelectorAll('.add-to-cart-form').forEach(form => {
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            const formData = new FormData(this);
            const button = this.querySelector('button');
            const originalText = button.textContent;
            
            // Show loading state
            button.textContent = 'Adding...';
            button.disabled = true;
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    cartCount = data.cart_count;
                    document.querySelectorAll('.cart-count').forEach(el => el.textContent = cartCount);
                    showNotification('Product added to cart!', 'success');
                } else {
                    showNotification('Failed to add product to cart', 'error');
                }
            })
            .catch(err => {
                console.error('Error adding to cart:', err);
                showNotification('Error adding product to cart', 'error');
            })
            .finally(() => {
                // Restore button state
                button.textContent = originalText;
                button.disabled = false;
            });
        });
    });

    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            background: ${type === 'success' ? '#28a745' : '#dc3545'};
            color: white;
            border-radius: 5px;
            z-index: 10000;
            animation: slideIn 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            font-weight: 500;
        `;
        document.body.appendChild(notification);
        setTimeout(() => {
            notification.style.animation = 'slideIn 0.3s ease reverse';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
});
</script>
</body>
</html>