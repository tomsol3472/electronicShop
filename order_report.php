<?php
// order_report.php - Comprehensive order information report
session_start();
require_once "db_connect.php";

// Check if user is logged in and has appropriate permissions
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Check if user is admin or customer accessing their own orders
$user_id = $_SESSION["user_id"];
$is_admin = ($_SESSION["role"] === "admin");

// Get order ID from URL parameter
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id === 0) {
    header("Location: " . ($is_admin ? "admin.php" : "orders.php"));
    exit();
}

// Verify order access permissions
if (!$is_admin) {
    $check_sql = "SELECT id FROM orders WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        header("Location: orders.php?error=access_denied");
        exit();
    }
}

// Fetch complete order information
$order_sql = "SELECT o.*, u.username, u.email, u.phone, u.address as user_address 
              FROM orders o 
              LEFT JOIN users u ON o.user_id = u.id 
              WHERE o.id = ?";
$stmt = $conn->prepare($order_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_result = $stmt->get_result();

if ($order_result->num_rows === 0) {
    header("Location: " . ($is_admin ? "admin.php" : "orders.php") . "?error=order_not_found");
    exit();
}

$order = $order_result->fetch_assoc();

// Fetch order items
$items_sql = "SELECT oi.*, p.name, p.sku, p.image_url, p.description 
              FROM order_items oi 
              JOIN products p ON oi.product_id = p.id 
              WHERE oi.order_id = ?";
$stmt = $conn->prepare($items_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_result = $stmt->get_result();
$order_items = $items_result->fetch_all(MYSQLI_ASSOC);

// Calculate subtotal, taxes, and other amounts
$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item['total_price'];
}

$tax_rate = 0.10; // 10% tax - adjust as needed
$tax_amount = $subtotal * $tax_rate;
$shipping_cost = 0; // You might want to calculate this based on order details
$grand_total = $subtotal + $tax_amount + $shipping_cost;

// Fetch order status history if available
$status_history_sql = "SELECT * FROM order_status_history WHERE order_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($status_history_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$status_history_result = $stmt->get_result();
$status_history = $status_history_result->fetch_all(MYSQLI_ASSOC);

// Fetch payment information if available
$payment_sql = "SELECT * FROM payments WHERE order_id = ? ORDER BY payment_date DESC LIMIT 1";
$stmt = $conn->prepare($payment_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$payment_result = $stmt->get_result();
$payment_info = $payment_result->fetch_assoc();

// Fetch cart count for navigation
if (!$is_admin) {
    $cart_sql = "SELECT SUM(quantity) AS total FROM cart WHERE user_id = ?";
    $stmt = $conn->prepare($cart_sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cart_result = $stmt->get_result();
    $cart_count = $cart_result->fetch_assoc()['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Report #<?= $order['order_number'] ?> | Electronic Shop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* Order Report Styles */
        body, h1, h2, h3, p, table { margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body { background: #f9f9f9; color: #333; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); overflow: hidden; }
        
        .report-header { background: #0d6efd; color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; }
        .report-header h1 { font-size: 1.5em; }
        .report-actions { display: flex; gap: 10px; }
        .btn { padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; font-weight: 500; }
        .btn-primary { background: #0d6efd; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn:hover { opacity: 0.9; }
        
        .report-content { padding: 20px; }
        .section { margin-bottom: 30px; border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden; }
        .section-header { background: #f8f9fa; padding: 15px 20px; border-bottom: 1px solid #e0e0e0; }
        .section-header h2 { margin: 0; font-size: 1.2em; color: #333; }
        .section-body { padding: 20px; }
        
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .info-item { margin-bottom: 15px; }
        .info-label { font-weight: bold; color: #666; font-size: 0.9em; margin-bottom: 5px; }
        .info-value { font-size: 1em; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f8f9fa; font-weight: 600; }
        tfoot td { font-weight: bold; background: #f8f9fa; }
        
        .status-badge { padding: 5px 10px; border-radius: 20px; font-size: 0.8em; font-weight: bold; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1edff; color: #0d6efd; }
        .status-processing { background: #e2e3e5; color: #383d41; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .product-image { width: 60px; height: 60px; object-fit: cover; border-radius: 5px; border: 1px solid #e0e0e0; }
        
        .timeline { position: relative; padding-left: 30px; }
        .timeline::before { content: ''; position: absolute; left: 10px; top: 0; bottom: 0; width: 2px; background: #e0e0e0; }
        .timeline-item { position: relative; margin-bottom: 20px; }
        .timeline-item::before { content: ''; position: absolute; left: -20px; top: 5px; width: 12px; height: 12px; border-radius: 50%; background: #0d6efd; }
        .timeline-date { font-size: 0.8em; color: #666; }
        .timeline-content { background: #f8f9fa; padding: 10px 15px; border-radius: 5px; }
        
        @media print {
            body { background: white; padding: 0; }
            .container { box-shadow: none; }
            .report-actions { display: none; }
            .btn { display: none; }
        }
        
        @media (max-width: 768px) {
            .info-grid { grid-template-columns: 1fr; }
            table { font-size: 0.9em; }
            th, td { padding: 8px 10px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="report-header">
            <h1>Order Report: #<?= htmlspecialchars($order['order_number']) ?></h1>
            <div class="report-actions">
                <button onclick="window.print()" class="btn btn-secondary">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <a href="?order_id=<?= $order_id ?>&download=pdf" class="btn btn-success">
                    <i class="fas fa-download"></i> Download PDF
                </a>
                <a href="<?= $is_admin ? 'manage_orders.php' : 'orders.php' ?>" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Back to Orders
                </a>
            </div>
        </div>
        
        <div class="report-content">
            <!-- Order Summary Section -->
            <div class="section">
                <div class="section-header">
                    <h2><i class="fas fa-info-circle"></i> Order Summary</h2>
                </div>
                <div class="section-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Order Number</div>
                            <div class="info-value"><?= htmlspecialchars($order['order_number']) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Order Date</div>
                            <div class="info-value"><?= date('F j, Y g:i A', strtotime($order['created_at'])) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Order Status</div>
                            <div class="info-value">
                                <span class="status-badge status-<?= $order['status'] ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Payment Status</div>
                            <div class="info-value"><?= ucfirst($order['payment_status'] ?? 'Pending') ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Customer Information Section -->
            <div class="section">
                <div class="section-header">
                    <h2><i class="fas fa-user"></i> Customer Information</h2>
                </div>
                <div class="section-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Customer Name</div>
                            <div class="info-value"><?= htmlspecialchars($order['username']) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?= htmlspecialchars($order['email']) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Phone</div>
                            <div class="info-value"><?= htmlspecialchars($order['phone'] ?? 'Not provided') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Customer Address</div>
                            <div class="info-value"><?= htmlspecialchars($order['user_address'] ?? 'Not provided') ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Shipping & Payment Information -->
            <div class="section">
                <div class="section-header">
                    <h2><i class="fas fa-shipping-fast"></i> Shipping & Payment Information</h2>
                </div>
                <div class="section-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Shipping Address</div>
                            <div class="info-value"><?= htmlspecialchars($order['shipping_address']) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Payment Method</div>
                            <div class="info-value"><?= ucfirst($order['payment_method']) ?></div>
                        </div>
                        <?php if ($payment_info): ?>
                        <div class="info-item">
                            <div class="info-label">Payment Date</div>
                            <div class="info-value"><?= date('F j, Y g:i A', strtotime($payment_info['payment_date'])) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Transaction ID</div>
                            <div class="info-value"><?= htmlspecialchars($payment_info['transaction_id'] ?? 'N/A') ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Order Items Section -->
            <div class="section">
                <div class="section-header">
                    <h2><i class="fas fa-shopping-cart"></i> Order Items</h2>
                </div>
                <div class="section-body">
                    <table>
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
                            <?php foreach ($order_items as $item): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <img src="<?= htmlspecialchars($item['image_url']) ?>" 
                                             alt="<?= htmlspecialchars($item['name']) ?>" 
                                             class="product-image"
                                             onerror="this.src='https://via.placeholder.com/60x60/e0e0e0/666?text=Image'">
                                        <div>
                                            <strong><?= htmlspecialchars($item['name']) ?></strong>
                                            <?php if (!empty($item['description'])): ?>
                                            <br><small><?= htmlspecialchars(substr($item['description'], 0, 50)) ?>...</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($item['sku'] ?? 'N/A') ?></td>
                                <td><?= $item['quantity'] ?></td>
                                <td>$<?= number_format($item['unit_price'], 2) ?></td>
                                <td>$<?= number_format($item['total_price'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" style="text-align: right;">Subtotal:</td>
                                <td>$<?= number_format($subtotal, 2) ?></td>
                            </tr>
                            <tr>
                                <td colspan="4" style="text-align: right;">Tax (10%):</td>
                                <td>$<?= number_format($tax_amount, 2) ?></td>
                            </tr>
                            <tr>
                                <td colspan="4" style="text-align: right;">Shipping:</td>
                                <td>$<?= number_format($shipping_cost, 2) ?></td>
                            </tr>
                            <tr>
                                <td colspan="4" style="text-align: right; font-size: 1.1em;">Grand Total:</td>
                                <td style="font-size: 1.1em;">$<?= number_format($grand_total, 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            <!-- Order Status History -->
            <?php if (!empty($status_history)): ?>
            <div class="section">
                <div class="section-header">
                    <h2><i class="fas fa-history"></i> Order Status History</h2>
                </div>
                <div class="section-body">
                    <div class="timeline">
                        <?php foreach ($status_history as $history): ?>
                        <div class="timeline-item">
                            <div class="timeline-date">
                                <?= date('M j, Y g:i A', strtotime($history['created_at'])) ?>
                            </div>
                            <div class="timeline-content">
                                <strong>Status changed to: <?= ucfirst($history['status']) ?></strong>
                                <?php if (!empty($history['notes'])): ?>
                                <br><em><?= htmlspecialchars($history['notes']) ?></em>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Additional Notes -->
            <div class="section">
                <div class="section-header">
                    <h2><i class="fas fa-sticky-note"></i> Additional Information</h2>
                </div>
                <div class="section-body">
                    <p><strong>Order Notes:</strong> <?= !empty($order['notes']) ? htmlspecialchars($order['notes']) : 'No additional notes' ?></p>
                    <?php if ($is_admin): ?>
                    <p><strong>Internal Notes:</strong> <?= !empty($order['internal_notes']) ? htmlspecialchars($order['internal_notes']) : 'No internal notes' ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Handle PDF download
        document.addEventListener('DOMContentLoaded', function() {
            const downloadLinks = document.querySelectorAll('a[href*="download=pdf"]');
            downloadLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    alert('PDF download functionality would be implemented here. This would generate a PDF version of this order report.');
                    // In a real implementation, you would redirect to a PDF generation script
                    // window.location.href = 'generate_pdf.php?order_id=<?= $order_id ?>';
                });
            });
        });
    </script>
</body>
</html>