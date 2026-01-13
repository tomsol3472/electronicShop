<?php
// profile.php - User profile page
session_start();
require_once "db_connect.php";

// Allow any logged-in user
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

// Fetch cart count
$stmt = $conn->prepare("SELECT SUM(quantity) AS total_items FROM cart WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_count_result = $stmt->get_result();
$cart_count = $cart_count_result->fetch_assoc()['total_items'] ?? 0;

// Fetch order history
$stmt = $conn->prepare("
    SELECT o.*, COUNT(oi.id) as item_count, SUM(oi.quantity * oi.unit_price) as total_amount 
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

// Check if user_activities table exists
$activities_result = false;
$table_check = $conn->query("SHOW TABLES LIKE 'user_activities'");
if ($table_check->num_rows > 0) {
    $stmt = $conn->prepare("
        SELECT * FROM user_activities 
        WHERE user_id = ? 
        ORDER BY activity_date DESC 
        LIMIT 10
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $activities_result = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile | GGAHTT Electronics</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
/* ====== Profile Page CSS ====== */
body,h1,h2,h3,p,a,button,table{margin:0;padding:0;font-family:'Poppins',sans-serif}body{background:#f9f9f9;color:#333}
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
.user-nav a:hover {color: #fff;background: rgba(255,255,255,0.2);padding: 5px 10px;border-radius:5px;}
.cart-badge {position: relative;}
.cart-badge .cart-count {position: absolute;top: -8px;right: -8px;font-size: 0.7em;background:#dc3545;color:#fff;padding:2px 5px;border-radius:50%;}

.profile-container {display: grid;grid-template-columns: 300px 1fr;gap: 30px;margin-top: 20px;}
.profile-sidebar {background: #fff;padding: 25px;border-radius: 10px;box-shadow: 0 2px 10px rgba(0,0,0,0.1);height: fit-content;}
.profile-main {background: #fff;padding: 25px;border-radius: 10px;box-shadow: 0 2px 10px rgba(0,0,0,0.1);}

.profile-header {display: flex;align-items: center;gap: 20px;margin-bottom: 25px;padding-bottom: 20px;border-bottom: 2px solid #f0f0f0;}
.profile-avatar {width: 80px;height: 80px;background: #0d6efd;border-radius: 50%;display: flex;align-items: center;justify-content: center;font-size: 2em;color: white;}
.profile-info h2 {color: #333;margin-bottom: 5px;}
.profile-info p {color: #666;}

.profile-stats {display: grid;grid-template-columns: 1fr 1fr;gap: 15px;margin-bottom: 25px;}
.stat-card {background: #f8f9fa;padding: 15px;border-radius: 8px;text-align: center;}
.stat-number {font-size: 1.5em;font-weight: bold;color: #0d6efd;display: block;}
.stat-label {font-size: 0.9em;color: #666;}

.profile-menu {list-style: none;}
.profile-menu li {margin-bottom: 5px;}
.profile-menu a {display: flex;align-items: center;gap: 10px;padding: 12px 15px;text-decoration: none;color: #333;border-radius: 6px;transition: all 0.3s ease;}
.profile-menu a:hover, .profile-menu a.active {background: #0d6efd;color: white;}

.section-title {color: #333;margin-bottom: 20px;padding-bottom: 10px;border-bottom: 2px solid #0d6efd;}

.order-card, .activity-card {background: #f8f9fa;padding: 20px;border-radius: 8px;margin-bottom: 15px;border-left: 4px solid #0d6efd;}
.order-header {display: flex;justify-content: space-between;align-items: center;margin-bottom: 10px;}
.order-id {font-weight: bold;color: #333;}
.order-date {color: #666;font-size: 0.9em;}
.order-status {padding: 4px 12px;border-radius: 20px;font-size: 0.8em;font-weight: bold;}
.status-pending {background: #fff3cd;color: #856404;}
.status-completed {background: #d1edff;color: #0d6efd;}
.status-shipped {background: #d4edda;color: #155724;}
.status-cancelled {background: #f8d7da;color: #721c24;}
.order-details {display: grid;grid-template-columns: 1fr 1fr;gap: 10px;margin-top: 10px;}
.order-detail {font-size: 0.9em;}
.order-detail strong {color: #333;}

.activity-card {display: flex;align-items: center;gap: 15px;}
.activity-icon {width: 40px;height: 40px;background: #e9ecef;border-radius: 50%;display: flex;align-items: center;justify-content: center;color: #0d6efd;}
.activity-content {flex: 1;}
.activity-title {font-weight: bold;color: #333;margin-bottom: 5px;}
.activity-description {color: #666;font-size: 0.9em;}
.activity-time {color: #999;font-size: 0.8em;}

.empty-state {text-align: center;padding: 40px;color: #666;}
.empty-state i {font-size: 3em;color: #ddd;margin-bottom: 15px;}

@media (max-width: 968px) {
    .profile-container {grid-template-columns: 1fr;}
    .profile-stats {grid-template-columns: 1fr;}
    .order-details {grid-template-columns: 1fr;}
    .header-content {flex-direction: column;gap: 15px;}
    .user-info {flex-direction: column;gap: 10px;}
    .user-nav {justify-content: center;}
}

@media (max-width: 768px) {
    .top-header {flex-wrap: wrap;text-align:center}
    .top-header .welcome-text {order:3;width:100%;margin:5px 0}
    .order-header {flex-direction: column;align-items: start;gap: 10px;}
}
</style>
</head>
<body>

<div class="top-header">
    <div class="logo">🛍️ GGAHTT</div>
    <div class="welcome-text"><span>Welcome to GGAHTT Online Electronics Store</span></div>
    <div class="menu-icon" id="menuBtn"><i class="fas fa-bars"></i>
        <div class="menu-dropdown" id="menuDropdown">
            <a href="firstPage.php">Home</a>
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
            <h1>My Profile <i class="fas fa-user-circle"></i></h1>
            <div class="user-info">
                <nav class="user-nav">
                    <a href="firstPage.php">
                        <i class="fas fa-home"></i> Home
                    </a>
                    <a href="cart.php" class="cart-badge">
                        <i class="fas fa-shopping-cart"></i> Cart 
                        <span class="cart-count"><?= $cart_count ?></span>
                    </a>
                    <a href="orders.php">
                        <i class="fas fa-box"></i> My Orders
                    </a>
                    <a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <div class="profile-container">
        <!-- Sidebar -->
        <div class="profile-sidebar">
            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="profile-info">
                    <h2><?= htmlspecialchars($user['username']) ?></h2>
                    <p><?= htmlspecialchars($user['email']) ?></p>
                    <p>Member since: <?= date('M Y', strtotime($user['created_at'])) ?></p>
                </div>
            </div>

            <div class="profile-stats">
                <div class="stat-card">
                    <span class="stat-number"><?= $orders_result->num_rows ?></span>
                    <span class="stat-label">Total Orders</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?= $cart_count ?></span>
                    <span class="stat-label">Cart Items</span>
                </div>
            </div>

            <ul class="profile-menu">
                <li><a href="#personal-info" class="active"><i class="fas fa-user"></i> Personal Information</a></li>
                <li><a href="#order-history"><i class="fas fa-shopping-bag"></i> Order History</a></li>
                <li><a href="#recent-activities"><i class="fas fa-history"></i> Recent Activities</a></li>
                <li><a href="#settings"><i class="fas fa-cog"></i> Account Settings</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="profile-main">

            <!-- Personal Information Section -->
            <section id="personal-info">
                <h2 class="section-title"><i class="fas fa-user"></i> Personal Information</h2>
                <div class="order-card">
                    <div class="order-details">
                        <div class="order-detail">
                            <strong>Full Name:</strong><br>
                            <?= htmlspecialchars($user['username']) ?>
                        </div>
                        <div class="order-detail">
                            <strong>Email Address:</strong><br>
                            <?= htmlspecialchars($user['email']) ?>
                        </div>
                        <div class="order-detail">
                            <strong>Phone Number:</strong><br>
                            <?= htmlspecialchars($user['phone'] ?? 'Not provided') ?>
                        </div>
                        <div class="order-detail">
                            <strong>Account Type:</strong><br>
                            <?= ucfirst(htmlspecialchars($user['role'])) ?>
                        </div>
                        <div class="order-detail">
                            <strong>Member Since:</strong><br>
                            <?= date('F j, Y', strtotime($user['created_at'])) ?>
                        </div>
                        <div class="order-detail">
                            <strong>Last Login:</strong><br>
                            <?= date('F j, Y g:i A', strtotime($user['last_login'] ?? $user['created_at'])) ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Order History Section -->
            <section id="order-history" style="margin-top: 40px;">
                <h2 class="section-title"><i class="fas fa-shopping-bag"></i> Order History</h2>
                <?php if ($orders_result->num_rows > 0): ?>
                    <?php while ($order = $orders_result->fetch_assoc()): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div>
                                    <span class="order-id">Order #<?= $order['id'] ?></span>
                                    <span class="order-date">Placed on <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></span>
                                </div>
                                <span class="order-status status-<?= $order['status'] ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </div>
                            <div class="order-details">
                                <div class="order-detail">
                                    <strong>Items:</strong> <?= $order['item_count'] ?>
                                </div>
                                <div class="order-detail">
                                    <strong>Total Amount:</strong> $<?= number_format($order['total_amount'] ?? 0, 2) ?>
                                </div>
                                <div class="order-detail">
                                    <strong>Shipping Address:</strong><br>
                                    <?= htmlspecialchars($order['shipping_address'] ?? 'Not specified') ?>
                                </div>
                                <div class="order-detail">
                                    <strong>Payment Method:</strong><br>
                                    <?= ucfirst($order['payment_method'] ?? 'Not specified') ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-bag"></i>
                        <h3>No Orders Yet</h3>
                        <p>You haven't placed any orders. Start shopping now!</p>
                        <a href="firstPage.php" style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: #0d6efd; color: white; text-decoration: none; border-radius: 5px;">
                            Start Shopping
                        </a>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Recent Activities Section -->
            <section id="recent-activities" style="margin-top: 40px;">
                <h2 class="section-title"><i class="fas fa-history"></i> Recent Activities</h2>
                <?php if ($activities_result && $activities_result->num_rows > 0): ?>
                    <?php while ($activity = $activities_result->fetch_assoc()): ?>
                        <div class="activity-card">
                            <div class="activity-icon">
                                <i class="fas fa-<?= $activity['activity_type'] === 'login' ? 'sign-in-alt' : 'user-edit' ?>"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title"><?= ucfirst(str_replace('_',' ', $activity['activity_type'])) ?></div>
                                <div class="activity-description"><?= htmlspecialchars($activity['description']) ?></div>
                                <div class="activity-time"><?= date('M j, Y g:i A', strtotime($activity['activity_date'])) ?></div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-history"></i>
                        <h3>No Recent Activities</h3>
                        <p>Your recent activities will appear here.</p>
                    </div>
                <?php endif; ?>
            </section>

        </div> <!-- End profile-main -->
    </div> <!-- End profile-container -->
</div> <!-- End container -->

<script>
const menuBtn = document.getElementById('menuBtn');
const menuDropdown = document.getElementById('menuDropdown');
menuBtn.addEventListener('click', ()=>{menuDropdown.style.display = menuDropdown.style.display === 'block' ? 'none' : 'block';});
window.addEventListener('click', e=>{if(!menuBtn.contains(e.target)){menuDropdown.style.display='none';}});
</script>
</body>
</html>
