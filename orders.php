<?php
// orders.php - Customer order history
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "customer") {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Handle PDF download
if (isset($_GET['download']) && $_GET['download'] === 'pdf' && isset($_GET['order_id'])) {
    $order_id = intval($_GET['order_id']);
    
    // Verify order belongs to user
    $check_sql = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $order_result = $stmt->get_result();
    
    if ($order_result->num_rows === 0) {
        die("Order not found or access denied.");
    }
    
    $order = $order_result->fetch_assoc();
    
    // Fetch order items
    $items_sql = "SELECT oi.*, p.name, p.image_url 
                  FROM order_items oi 
                  JOIN products p ON oi.product_id = p.id 
                  WHERE oi.order_id = ?";
    $stmt = $conn->prepare($items_sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $items_result = $stmt->get_result();
    
    // Generate PDF content as HTML
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Invoice #<?= htmlspecialchars($order['order_number']) ?></title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .invoice-header { text-align: center; margin-bottom: 20px; }
            .invoice-details { margin-bottom: 20px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background: #f2f2f2; }
            .total { font-weight: bold; }
        </style>
    </head>
    <body>
        <div class="invoice-header">
            <h1>Invoice</h1>
            <p>GGAHTT Electronics</p>
            <p>Order Number: <?= htmlspecialchars($order['order_number']) ?></p>
            <p>Date: <?= date('M d, Y H:i', strtotime($order['created_at'])) ?></p>
        </div>
        
        <div class="invoice-details">
            <p><strong>Customer:</strong> <?= htmlspecialchars($_SESSION['username']) ?></p>
            <p><strong>Shipping Address:</strong> <?= htmlspecialchars($order['shipping_address']) ?></p>
            <p><strong>Payment Method:</strong> <?= ucfirst($order['payment_method']) ?></p>
            <p><strong>Status:</strong> <?= ucfirst($order['status']) ?></p>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $items_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td>$<?= number_format($item['unit_price'], 2) ?></td>
                        <td>$<?= number_format($item['total_price'], 2) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="total">Total Amount</td>
                    <td class="total">$<?= number_format($order['total_amount'], 2) ?></td>
                </tr>
            </tfoot>
        </table>
        
        <p>Reference for purchase: This invoice serves as your official receipt and reference for the purchased products. For any queries, contact support@ggahtt.com</p>
        
        <p>Thank you for shopping with us!</p>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    

    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="invoice_' . $order['order_number'] . '.html"');
    echo $html;
    exit();
}

// Fetch orders
$orders_sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($orders_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

// Fetch order items for each order
$order_items = [];
$all_orders_data = []; // Store all order data for JavaScript

while ($order = $orders_result->fetch_assoc()) {
    $order_id = $order['id'];
    $items_sql = "SELECT oi.*, p.name, p.image_url, p.sku, p.description 
                  FROM order_items oi 
                  JOIN products p ON oi.product_id = p.id 
                  WHERE oi.order_id = ?";
    $stmt = $conn->prepare($items_sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order_items[$order_id] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Store order data for JavaScript
    $all_orders_data[$order_id] = [
        'order' => $order,
        'items' => $order_items[$order_id]
    ];
}

// Fetch cart count for nav
$cart_sql = "SELECT SUM(quantity) AS total FROM cart WHERE user_id = ?";
$stmt = $conn->prepare($cart_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();
$cart_count = $cart_result->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Orders | GGAHTT Electronics</title>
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

/* Styles for Search and Categories */
.search-bar {margin-bottom: 20px; display: flex; justify-content: center;}
.search-bar form {width: 100%; max-width: 600px; display: flex;}
.search-bar input {flex-grow: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px 0 0 4px; font-size: 1em;}
.search-bar button {padding: 10px 20px; background: #0d6efd; color: #fff; border: none; border-radius: 0 4px 4px 0; cursor: pointer;}
.search-bar button:hover {background: #0b5ed7;}
.categories {margin-bottom: 20px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;}
.categories a {padding: 10px 20px; background: #f0f0f0; border-radius: 20px; text-decoration: none; color: #333; font-weight: 500; transition: all 0.3s ease;}
.categories a:hover {background: #0d6efd; color: #fff;}
.categories a.active {background: #0d6efd; color: #fff;}

/* Footer Styles */
footer {background: #0d6efd; color: #fff; padding: 40px 20px; margin-top: 40px;}
.footer-content {max-width: 1600px; margin: 0 auto; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 20px;}
.footer-section {flex: 1; min-width: 200px;}
.footer-section h3 {margin-bottom: 15px; font-size: 1.2em;}
.footer-section ul {list-style: none;}
.footer-section ul li {margin-bottom: 10px;}
.footer-section ul li a {color: #fff; text-decoration: none; transition: color 0.3s;}
.footer-section ul li a:hover {color: #ccc;}
.footer-bottom {text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.2);}

/* Additional styles for interactivity */
.filter-section { margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; }
.filter-section select, .filter-section input { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
.filter-section button { padding: 8px 16px; background: #0d6efd; color: white; border: none; border-radius: 4px; cursor: pointer; }
.filter-section button:hover { background: #0b5ed7; }
.order-row .actions { display: flex; gap: 10px; flex-wrap: wrap; }
.report-btn { background: #17a2b8; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
.report-btn:hover { background: #138496; }
.toggle-details { background: #6c757d; color: white; padding: 6px 12px; border-radius: 4px; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 5px; }
.toggle-details:hover { background: #5a6268; }
.modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
.modal-content { background: white; padding: 20px; border-radius: 8px; max-width: 500px; width: 90%; }
.close-modal { float: right; cursor: pointer; font-size: 1.5em; }

/* Order Report Modal Styles */
.report-modal { display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); overflow: auto; }
.report-content { background: white; margin: 2% auto; padding: 30px; border-radius: 10px; width: 90%; max-width: 1000px; box-shadow: 0 4px 20px rgba(0,0,0,0.2); }
.report-header { border-bottom: 2px solid #0d6efd; padding-bottom: 20px; margin-bottom: 20px; }
.report-header h2 { color: #333; margin-bottom: 10px; }
.report-section { margin-bottom: 25px; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px; }
.report-section h3 { color: #0d6efd; margin-bottom: 15px; border-bottom: 1px solid #e0e0e0; padding-bottom: 10px; }
.info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
.info-item { margin-bottom: 10px; }
.info-label { font-weight: bold; color: #666; font-size: 0.9em; }
.info-value { font-size: 1.em; color: #333; }
.report-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
.report-table th, .report-table td { padding: 12px; text-align: left; border-bottom: 1px solid #e0e0e0; }
.report-table th { background: #f8f9fa; font-weight: 600; }
.product-img { width: 60px; height: 60px; object-fit: cover; border-radius: 5px; border: 1px solid #e0e0e0; }
.close-report { float: right; cursor: pointer; font-size: 1.5em; color: #666; }
.close-report:hover { color: #333; }
.status-badge { padding: 4px 8px; border-radius: 12px; font-size: 0.8em; font-weight: bold; }
.status-pending { background: #fff3cd; color: #856404; }
.status-confirmed { background: #d1edff; color: #0d6efd; }
.status-processing { background: #e2e3e5; color: #383d41; }
.status-shipped { background: #d4edda; color: #155724; }
.status-delivered { background: #d1ecf1; color: #0c5460; }
.status-cancelled { background: #f8d7da; color: #721c24; }

/* Table Styles */
.order-history table { width: 100%; border-collapse: collapse; margin-top: 20px; }
.order-history th, .order-history td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
.order-history th { background: #f8f9fa; font-weight: 600; color: #333; }
.order-history tr:hover { background: #f5f5f5; }
.items-table { width: 100%; margin-top: 10px; }
.items-table th { background: #e9ecef; }
.items-table img { border-radius: 4px; }
</style>
</head>
<body>

<div class="top-header">
    <div class="logo">🛍️ GGAHTT</div>
    <div class="welcome-text"><span>Welcome to GGAHTT Online Electronics Store</span></div>
    <div class="menu-icon" id="menuBtn"><i class="fas fa-bars"></i>
        <div class="menu-dropdown" id="menuDropdown">
            <a href="admin.php">Admin</a>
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

    <h1>My Orders 📦</h1>

    <!-- Filter section for interactivity -->
    <section class="filter-section">
        <select id="status-filter">
            <option value="">All Status</option>
            <option value="pending">Pending</option>
            <option value="confirmed">Confirmed</option>
            <option value="processing">Processing</option>
            <option value="shipped">Shipped</option>
            <option value="delivered">Delivered</option>
            <option value="cancelled">Cancelled</option>
        </select>
        <input type="date" id="date-from" placeholder="From Date">
        <input type="date" id="date-to" placeholder="To Date">
        <button id="apply-filter">Apply Filter</button>
        <button id="reset-filter">Reset</button>
    </section>

    <?php if ($orders_result->num_rows === 0): ?>
        <p class="no-orders">No orders found. Start shopping <a href="home.php">here</a>!</p>
    <?php else: ?>
        <section class="order-history">
            <table id="orders-table">
                <thead>
                    <tr>
                        <th>Order Number</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Payment Method</th>
                        <th>Shipping Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $orders_result->data_seek(0); // Reset pointer ?>
                    <?php while ($order = $orders_result->fetch_assoc()): ?>
                        <tr class="order-row" data-order-id="<?= $order['id'] ?>" data-status="<?= strtolower($order['status']) ?>" data-date="<?= $order['created_at'] ?>">
                            <td><?= htmlspecialchars($order['order_number']) ?></td>
                            <td>$<?= number_format($order['total_amount'], 2) ?></td>
                            <td class="status-<?= strtolower($order['status']) ?>">
                                <?= ucfirst($order['status']) ?>
                            </td>
                            <td><?= date('M d, Y H:i', strtotime($order['created_at'])) ?></td>
                            <td><?= ucfirst($order['payment_method']) ?></td>
                            <td><?= htmlspecialchars($order['shipping_address']) ?></td>
                            <td class="actions">
                                <button class="toggle-details" data-order-id="<?= $order['id'] ?>">
                                    <i class="fas fa-chevron-down"></i> Details
                                </button>
                                <button class="report-btn" data-order-id="<?= $order['id'] ?>">
                                    <i class="fas fa-file-alt"></i> View Report
                                </button>
                            </td>
                        </tr>
                        <tr class="order-details" id="details-<?= $order['id'] ?>" style="display: none;">
                            <td colspan="7">
                                <div class="details-content">
                                    <h3>Order Details</h3>
                                    <table class="items-table">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Quantity</th>
                                                <th>Unit Price</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($order_items[$order['id']] as $item): ?>
                                                <tr>
                                                    <td>
                                                        <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" width="50">
                                                        <?= htmlspecialchars($item['name']) ?>
                                                    </td>
                                                    <td><?= $item['quantity'] ?></td>
                                                    <td>$<?= number_format($item['unit_price'], 2) ?></td>
                                                    <td>$<?= number_format($item['total_price'], 2) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>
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

<!-- Order Report Modal -->
<div id="report-modal" class="report-modal">
    <div class="report-content">
        <span class="close-report">&times;</span>
        <div id="report-content-container">
            <!-- Report content will be loaded here via JavaScript -->
        </div>
    </div>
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

// Pass PHP data to JavaScript
const allOrdersData = <?= json_encode($all_orders_data) ?>;

// Filter functionality
const applyFilterBtn = document.getElementById('apply-filter');
const resetFilterBtn = document.getElementById('reset-filter');
const statusFilter = document.getElementById('status-filter');
const dateFrom = document.getElementById('date-from');
const dateTo = document.getElementById('date-to');
const ordersTable = document.getElementById('orders-table');
const orderRows = ordersTable.querySelectorAll('.order-row');

function filterOrders() {
    const status = statusFilter.value.toLowerCase();
    const fromDate = dateFrom.value ? new Date(dateFrom.value) : null;
    const toDate = dateTo.value ? new Date(dateTo.value) : null;

    orderRows.forEach(row => {
        const rowStatus = row.dataset.status;
        const rowDate = new Date(row.dataset.date);
        let show = true;

        if (status && rowStatus !== status) show = false;
        if (fromDate && rowDate < fromDate) show = false;
        if (toDate && rowDate > toDate) show = false;

        row.style.display = show ? '' : 'none';
        const detailsRow = document.getElementById(`details-${row.dataset.orderId}`);
        if (detailsRow) detailsRow.style.display = show ? '' : 'none';
    });
}

applyFilterBtn.addEventListener('click', filterOrders);
resetFilterBtn.addEventListener('click', () => {
    statusFilter.value = '';
    dateFrom.value = '';
    dateTo.value = '';
    filterOrders();
});

// Toggle order details functionality
document.querySelectorAll('.toggle-details').forEach(button => {
    button.addEventListener('click', function() {
        const orderId = this.getAttribute('data-order-id');
        const detailsRow = document.getElementById(`details-${orderId}`);
        const icon = this.querySelector('i');
        
        if (detailsRow.style.display === 'none') {
            detailsRow.style.display = 'table-row';
            icon.className = 'fas fa-chevron-up';
        } else {
            detailsRow.style.display = 'none';
            icon.className = 'fas fa-chevron-down';
        }
    });
});

// Order Report functionality
const reportModal = document.getElementById('report-modal');
const closeReport = document.querySelector('.close-report');
const reportContentContainer = document.getElementById('report-content-container');

document.querySelectorAll('.report-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const orderId = this.getAttribute('data-order-id');
        loadOrderReport(orderId);
    });
});

closeReport.addEventListener('click', () => reportModal.style.display = 'none');
window.addEventListener('click', (e) => {
    if (e.target === reportModal) reportModal.style.display = 'none';
});

function loadOrderReport(orderId) {
    // Get order data from the pre-loaded PHP data
    const orderData = allOrdersData[orderId];
    
    if (!orderData) {
        reportContentContainer.innerHTML = `<div style="text-align: center; padding: 40px; color: #dc3545;">
            <i class="fas fa-exclamation-triangle fa-2x"></i>
            <p>Error: Order data not found</p>
        </div>`;
        reportModal.style.display = 'block';
        return;
    }

    const order = orderData.order;
    const items = orderData.items;
    
    displayOrderReport(order, items);
}

function displayOrderReport(order, items) {
    const subtotal = items.reduce((sum, item) => sum + parseFloat(item.total_price), 0);
    const tax = subtotal * 0.10; // 10% tax
    const shipping = 0; // You can calculate this based on your logic
    const grandTotal = subtotal + tax + shipping;

    const reportHTML = `
        <div class="report-header">
            <h2><i class="fas fa-file-alt"></i> Order Report: #${order.order_number}</h2>
            <p><strong>Date:</strong> ${new Date(order.created_at).toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            })}</p>
        </div>

        <div class="report-section">
            <h3><i class="fas fa-info-circle"></i> Order Summary</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Order Number</div>
                    <div class="info-value">${order.order_number}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Order Status</div>
                    <div class="info-value">
                        <span class="status-badge status-${order.status}">${order.status.charAt(0).toUpperCase() + order.status.slice(1)}</span>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">Total Amount</div>
                    <div class="info-value">$${parseFloat(order.total_amount).toFixed(2)}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Payment Method</div>
                    <div class="info-value">${order.payment_method.charAt(0).toUpperCase() + order.payment_method.slice(1)}</div>
                </div>
            </div>
        </div>

        <div class="report-section">
            <h3><i class="fas fa-shipping-fast"></i> Shipping Information</h3>
            <div class="info-item">
                <div class="info-label">Shipping Address</div>
                <div class="info-value">${order.shipping_address}</div>
            </div>
        </div>

        <div class="report-section">
            <h3><i class="fas fa-shopping-cart"></i> Order Items</h3>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    ${items.map(item => `
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img src="${item.image_url}" alt="${item.name}" class="product-img" onerror="this.src='https://via.placeholder.com/60x60/e0e0e0/666?text=Image'">
                                    <div>
                                        <strong>${item.name}</strong>
                                        ${item.description ? `<br><small>${item.description.substring(0, 50)}...</small>` : ''}
                                    </div>
                                </div>
                            </td>
                            <td>${item.sku || 'N/A'}</td>
                            <td>${item.quantity}</td>
                            <td>$${parseFloat(item.unit_price).toFixed(2)}</td>
                            <td>$${parseFloat(item.total_price).toFixed(2)}</td>
                        </tr>
                    `).join('')}
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" style="text-align: right; font-weight: bold;">Subtotal:</td>
                        <td style="font-weight: bold;">$${subtotal.toFixed(2)}</td>
                    </tr>
                    <tr>
                        <td colspan="4" style="text-align: right; font-weight: bold;">Tax (10%):</td>
                        <td style="font-weight: bold;">$${tax.toFixed(2)}</td>
                    </tr>
                    <tr>
                        <td colspan="4" style="text-align: right; font-weight: bold;">Shipping:</td>
                        <td style="font-weight: bold;">$${shipping.toFixed(2)}</td>
                    </tr>
                    <tr>
                        <td colspan="4" style="text-align: right; font-weight: bold; font-size: 1.1em;">Grand Total:</td>
                        <td style="font-weight: bold; font-size: 1.1em;">$${grandTotal.toFixed(2)}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #e0e0e0;">
            <p><strong>Thank you for shopping with GGAHTT Electronics!</strong></p>
            <p>For any questions about your order, contact support@ggahtt.com</p>
        </div>
    `;

    reportContentContainer.innerHTML = reportHTML;
    reportModal.style.display = 'block';
}
</script>
</body>
</html>