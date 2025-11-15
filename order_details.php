<?php
require_once 'config.php';

// Redirect if not logged in
if (!is_logged_in()) {
    exit('Please login to view order details.');
}

// Check if order ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    exit('Invalid order ID.');
}

$order_id = (int)$_GET['id'];

// Get order details
$stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email 
                       FROM orders o 
                       JOIN users u ON o.user_id = u.id 
                       WHERE o.id = ? AND o.user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    exit('Order not found.');
}

// Get order items
$items_stmt = $pdo->prepare("SELECT oi.*, p.name, p.file_path FROM order_items oi 
                             JOIN products p ON oi.product_id = p.id 
                             WHERE oi.order_id = ?");
$items_stmt->execute([$order_id]);
$order_items = $items_stmt->fetchAll();
?>

<div class="order-details">
    <div class="row mb-3">
        <div class="col-md-6">
            <p><strong>Order ID:</strong> #<?php echo $order['id']; ?></p>
            <p><strong>Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
            <p><strong>Status:</strong> 
                <?php if ($order['status'] === 'completed'): ?>
                    <span class="badge bg-success"><?php echo ucfirst($order['status']); ?></span>
                <?php elseif ($order['status'] === 'pending'): ?>
                    <span class="badge bg-warning"><?php echo ucfirst($order['status']); ?></span>
                <?php else: ?>
                    <span class="badge bg-danger"><?php echo ucfirst($order['status']); ?></span>
                <?php endif; ?>
            </p>
        </div>
        <div class="col-md-6">
            <p><strong>Customer:</strong> <?php echo $order['customer_name']; ?></p>
            <p><strong>Email:</strong> <?php echo $order['customer_email']; ?></p>
        </div>
    </div>
    
    <h6>Order Items</h6>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                    <th>Download</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                    <tr>
                        <td><?php echo $item['name']; ?></td>
                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                        <td>
                            <?php if ($order['status'] === 'completed' && $item['file_path']): ?>
                                <a href="<?php echo UPLOAD_PATH . $item['file_path']; ?>" 
                                   class="btn btn-sm btn-success" download>
                                    <i class="fas fa-download"></i>
                                </a>
                            <?php elseif ($order['status'] !== 'completed'): ?>
                                <span class="text-muted small">Order not completed</span>
                            <?php else: ?>
                                <span class="text-muted small">No file</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Total Amount:</th>
                    <th class="text-primary">$<?php echo number_format($order['total_amount'], 2); ?></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
