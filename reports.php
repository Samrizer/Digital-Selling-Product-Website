<?php
require_once '../config.php';

// Check if admin is logged in
if (!is_admin()) {
    redirect('login.php');
}

// Get date range filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Sales report
$sales_stmt = $pdo->prepare("SELECT DATE(created_at) as date, COUNT(*) as orders, SUM(total_amount) as revenue 
                             FROM orders 
                             WHERE status = 'completed' AND created_at BETWEEN ? AND ? 
                             GROUP BY DATE(created_at) 
                             ORDER BY date DESC");
$sales_stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$sales_data = $sales_stmt->fetchAll();

// Top products
$top_products_stmt = $pdo->prepare("SELECT p.name, SUM(oi.quantity) as total_sold, SUM(oi.price * oi.quantity) as revenue
                                    FROM products p
                                    JOIN order_items oi ON p.id = oi.product_id
                                    JOIN orders o ON oi.order_id = o.id
                                    WHERE o.status = 'completed' AND o.created_at BETWEEN ? AND ?
                                    GROUP BY p.id, p.name
                                    ORDER BY total_sold DESC
                                    LIMIT 10");
$top_products_stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$top_products = $top_products_stmt->fetchAll();

// Top customers
$top_customers_stmt = $pdo->prepare("SELECT u.name, u.email, COUNT(o.id) as orders, SUM(o.total_amount) as spent
                                     FROM users u
                                     JOIN orders o ON u.id = o.user_id
                                     WHERE o.status = 'completed' AND o.created_at BETWEEN ? AND ?
                                     GROUP BY u.id, u.name, u.email
                                     ORDER BY spent DESC
                                     LIMIT 10");
$top_customers_stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$top_customers = $top_customers_stmt->fetchAll();

// Summary stats
$total_revenue = 0;
$total_orders = 0;
foreach ($sales_data as $sale) {
    $total_revenue += $sale['revenue'];
    $total_orders += $sale['orders'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Admin Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-cog"></i> Admin Panel
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
                            <i class="fas fa-box"></i> Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">
                            <i class="fas fa-tags"></i> Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="orders.php">
                            <i class="fas fa-shopping-cart"></i> Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users"></i> Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="reports.php">
                            <i class="fas fa-chart-bar"></i> Reports
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">
                            <i class="fas fa-home"></i> Visit Site
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Sales Reports</h2>
            <form method="GET" class="d-flex">
                <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="form-control me-2" required>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="form-control me-2" required>
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4>$<?php echo number_format($total_revenue, 2); ?></h4>
                                <p class="mb-0">Total Revenue</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-dollar-sign fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4><?php echo $total_orders; ?></h4>
                                <p class="mb-0">Total Orders</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-shopping-cart fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Sales Chart -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-line"></i> Daily Sales</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($sales_data)): ?>
                            <p class="text-muted">No sales data for the selected period.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Orders</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sales_data as $sale): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($sale['date'])); ?></td>
                                                <td><?php echo $sale['orders']; ?></td>
                                                <td class="text-primary">$<?php echo number_format($sale['revenue'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle"></i> Quick Stats</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong>Average Order Value:</strong><br>
                            <span class="text-primary h5">
                                $<?php echo $total_orders > 0 ? number_format($total_revenue / $total_orders, 2) : '0.00'; ?>
                            </span>
                        </div>
                        <div class="mb-3">
                            <strong>Period:</strong><br>
                            <?php echo date('M j, Y', strtotime($start_date)); ?> - 
                            <?php echo date('M j, Y', strtotime($end_date)); ?>
                        </div>
                        <div>
                            <strong>Days in Period:</strong><br>
                            <?php echo (strtotime($end_date) - strtotime($start_date)) / 86400 + 1; ?> days
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <!-- Top Products -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-star"></i> Top Products</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($top_products)): ?>
                            <p class="text-muted">No product sales data.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Sold</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_products as $product): ?>
                                            <tr>
                                                <td><?php echo $product['name']; ?></td>
                                                <td><?php echo $product['total_sold']; ?></td>
                                                <td class="text-primary">$<?php echo number_format($product['revenue'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Top Customers -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-user-tie"></i> Top Customers</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($top_customers)): ?>
                            <p class="text-muted">No customer data.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Customer</th>
                                            <th>Orders</th>
                                            <th>Spent</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_customers as $customer): ?>
                                            <tr>
                                                <td>
                                                    <div><?php echo $customer['name']; ?></div>
                                                    <small class="text-muted"><?php echo $customer['email']; ?></small>
                                                </td>
                                                <td><?php echo $customer['orders']; ?></td>
                                                <td class="text-primary">$<?php echo number_format($customer['spent'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
