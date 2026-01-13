<?php
// home.php - Customer home page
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

// Fetch categories
$categories_result = $conn->query("SELECT * FROM categories WHERE is_active=TRUE");

// Prepare product query with filters
$where = "WHERE is_active=TRUE";
$params = [];
$types = "";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = "%" . $conn->real_escape_string($_GET['search']) . "%";
    $where .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = $search;
    $params[] = $search;
    $types .= "ss";
}

if (isset($_GET['category']) && is_numeric($_GET['category'])) {
    $category_id = intval($_GET['category']);
    $where .= " AND category_id = ?";
    $params[] = $category_id;
    $types .= "i";
}

$sql = "SELECT * FROM products $where";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Home | GGAHTT Electronics</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
/* Your existing CSS styles remain the same */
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
header h1{color:#222;margin-bottom:10px}
nav a{margin-right:15px;text-decoration:none;font-weight:600;color:#0d6efd}
nav a:hover{color:#0b5ed7}
.cart-count{background:#dc3545;color:#fff;padding:3px 7px;border-radius:50%;font-size:.9em}
.product-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:20px;margin-top:20px}
.product-card{background:#fff;border:1px solid #ddd;border-radius:10px;padding:15px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.1);transition:all .3s ease}
.product-card:hover{transform:translateY(-5px);box-shadow:0 4px 12px rgba(0,0,0,.2)}
.product-card img{width:100%;height:180px;object-fit:cover;border-radius:8px;display:block;margin-bottom:10px;border:1px solid #eee;transition:transform .3s ease}
.product-card img:hover{transform:scale(1.05)}
.product-card h3{margin:10px 0 5px;color:#333}
.product-card p{font-size:.95em;color:#555}
.price{color:#0d6efd;font-weight:bold;font-size:1.1em}
.stock{color:#28a745;font-size:0.9em;margin:5px 0;}
.product-card button{background:#0d6efd;color:#fff;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;margin-top:10px;transition:background .3s ease}
.product-card button:hover{background:#0b5ed7}
@media(max-width:768px){.top-header{flex-wrap:wrap;text-align:center}.top-header .welcome-text{order:3;width:100%;margin:5px 0}nav a{display:block;margin:5px 0}.product-grid{grid-template-columns:repeat(auto-fill,minmax(200px,1fr))}}
.main-header {background: #fff;box-shadow: 0 2px 10px rgba(0,0,0,0.1);padding: 15px 0;margin-bottom: 20px;}
.header-content {max-width: 1200px;margin: 0 auto;padding: 0 20px;display: flex;justify-content: space-between;align-items: center;flex-wrap: wrap;}
.user-info {display: flex;align-items: center;gap: 20px;flex-wrap: wrap;}
.user-nav {display: flex;gap: 15px;align-items: center;}
.user-nav a {display: flex;align-items: center;gap: 5px;text-decoration: none;color: #333;font-weight: 500;transition: color 0.3s ease;}
.user-nav a:hover {color: #0d6efd;}
.cart-badge {position: relative;}
.cart-badge .cart-count {position: absolute;top: -8px;right: -8px;font-size: 0.7em;}
@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

.search-bar {margin-bottom: 20px; display: flex; justify-content: center;}
.search-bar form {width: 100%; max-width: 600px; display: flex;}
.search-bar input {flex-grow: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px 0 0 4px; font-size: 1em;}
.search-bar button {padding: 10px 20px; background: #0d6efd; color: #fff; border: none; border-radius: 0 4px 4px 0; cursor: pointer;}
.search-bar button:hover {background: #0b5ed7;}
.categories {margin-bottom: 20px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;}
.categories a {padding: 10px 20px; background: #f0f0f0; border-radius: 20px; text-decoration: none; color: #333; font-weight: 500; transition: all 0.3s ease;}
.categories a:hover {background: #0d6efd; color: #fff;}
.categories a.active {background: #0d6efd; color: #fff;}

footer {background: #0d6efd; color: #fff; padding: 40px 20px; margin-top: 40px;}
.footer-content {max-width: 1200px; margin: 0 auto; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 20px;}
.footer-section {flex: 1; min-width: 200px;}
.footer-section h3 {margin-bottom: 15px; font-size: 1.2em;}
.footer-section ul {list-style: none;}
.footer-section ul li {margin-bottom: 10px;}
.footer-section ul li a {color: #fff; text-decoration: none; transition: color 0.3s;}
.footer-section ul li a:hover {color: #ccc;}
.footer-bottom {text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.2);}

.product-image {background: #f8f9fa; display: flex; align-items: center; justify-content: center; border-radius: 8px; overflow: hidden;}
.image-placeholder {width: 100%; height: 180px; background: #e9ecef; display: flex; align-items: center; justify-content: center; color: #6c757d; font-size: 14px;}
</style>
</head>
<body>

<div class="top-header">
    <div class="logo">🛍️ GGAHTT</div>
    <div class="welcome-text"><span>Welcome to GGAHTT Online Electronics Store</span></div>
    <div class="menu-icon" id="menuBtn"><i class="fas fa-bars"></i>
        <div class="menu-dropdown" id="menuDropdown">
            <a href="admin.php">Admin</a>
            <a href="#">Home</a>
            <a href="services.php">Service</a>
            <a href="about.php">About</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
</div>

<div class="container">
    <header class="main-header">
        <div class="header-content">
            <h1>Welcome, <?= htmlspecialchars($_SESSION["username"]) ?>! 🛒</h1>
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

    <!-- Search Bar -->
    <div class="search-bar">
        <form method="GET" action="">
            <input type="text" name="search" placeholder="Search products..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <?php if (isset($_GET['category'])): ?>
                <input type="hidden" name="category" value="<?= htmlspecialchars($_GET['category']) ?>">
            <?php endif; ?>
            <button type="submit"><i class="fas fa-search"></i> Search</button>
        </form>
    </div>

    <!-- Categories -->
    <div class="categories">
        <a href="?<?= isset($_GET['search']) ? 'search=' . urlencode($_GET['search']) . '&' : '' ?>" class="<?= !isset($_GET['category']) ? 'active' : '' ?>">All Categories</a>
        <?php 
        // Reset categories result pointer
        $categories_result->data_seek(0);
        while ($category = $categories_result->fetch_assoc()): ?>
            <a href="?category=<?= $category['id'] ?><?= isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : '' ?>" class="<?= (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'active' : '' ?>"><?= htmlspecialchars($category['name']) ?></a>
        <?php endwhile; ?>
    </div>

    <section class="products">
        <h2>Featured Products</h2>
        <?php if ($products_result->num_rows === 0): ?>
            <p>No products found matching your search.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php while ($product = $products_result->fetch_assoc()): ?>
                    <div class="product-card">
                        <?php 
                            $image_url = $product["image_url"];
                            
                            // Simple image URL handling - use exactly what's in database
                            if (!empty($image_url)) {
                                $final_image_url = $image_url;
                            } else {
                                $final_image_url = "https://via.placeholder.com/300x200/0d6efd/ffffff?text=" . urlencode($product["name"]);
                            }
                        ?>
                        <div class="product-image">
                            <img src="<?= htmlspecialchars($final_image_url) ?>" 
                                 alt="<?= htmlspecialchars($product["name"]) ?>"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='https://via.placeholder.com/300x200/dc3545/ffffff?text=Image+Not+Found';"
                                 title="<?= htmlspecialchars($product["name"]) ?>">
                        </div>
                        <h3><?= htmlspecialchars($product["name"]) ?></h3>
                        <p class="description"><?= htmlspecialchars(mb_strimwidth($product["description"], 0, 100, "...")) ?></p>
                        <p class="price"><?= number_format($product["price"], 2) ?> birr</p>
                        <p class="stock">In Stock: <?= $product["quantity"] ?></p>
                        <form class="add-to-cart-form" method="POST">
                            <input type="hidden" name="product_id" value="<?= $product["id"] ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" name="add_to_cart" <?= $product["quantity"] <= 0 ? 'disabled' : '' ?>>
                                <?= $product["quantity"] <= 0 ? 'Out of Stock' : 'Add to Cart' ?>
                            </button>
                        </form>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<!-- Footer Section -->
<footer>
    <div class="footer-content">
        <div class="footer-section about">
            <h3>About GGAHTT</h3>
            <p>Your one-stop shop for the latest electronics and gadgets. Quality products at affordable prices.</p>
        </div>
        <div class="footer-section links">
            <h3>Quick Links</h3>
            <ul>
                <li><a href="firstPage.php">Home</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="privacy.php">Privacy Policy</a></li>
            </ul>
        </div>
        <div class="footer-section contact">
            <h3>Contact Us</h3>
            <ul>
                <li><i class="fas fa-phone"></i> +251 938424259</li>
                <li><i class="fas fa-envelope"></i> tnigussie96@gmail.com</li>
                <li><i class="fas fa-map-marker-alt"></i> Gondar , Atse Tewodros campass</li>
            </ul>
        </div>
        <div class="footer-section social">
            <h3>Follow Us</h3>
            <ul>
                <li><a href="https://www.facebook.com/temesgen.niguse.1460"><i class="fab fa-facebook"></i> Facebook</a></li>
                <li><a href="https://x.com/tomsol3438?t=VSrXFC46xqfKZHZlpHb5nA&s=09"><i class="fab fa-twitter"></i> Twitter</a></li>
                <li><a href="@Tom3834"><i class="fab fa-telegram"></i> Telegram</a></li>
                <li><a href="#"><i class="fab fa-linkedin"></i> LinkedIn</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; <?= date('Y') ?> GGAHTT Electronics. All rights reserved.
    </div>
</footer>

<script>
// Your existing JavaScript remains the same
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