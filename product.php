<?php
require_once 'config.php';

// Check if product ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('index.php');
}

$product_id = (int)$_GET['id'];

// Get product details
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       WHERE p.id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('index.php');
}

// Check if user has purchased this product
$has_purchased = false;
if (is_logged_in()) {
    $purchase_stmt = $pdo->prepare("SELECT oi.id FROM order_items oi 
                                   JOIN orders o ON oi.order_id = o.id 
                                   WHERE oi.product_id = ? AND o.user_id = ? AND o.status = 'completed'");
    $purchase_stmt->execute([$product_id, $_SESSION['user_id']]);
    $has_purchased = $purchase_stmt->rowCount() > 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><?php echo SITE_NAME; ?></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="cart.php">
                                <i class="fas fa-shopping-cart"></i> Cart
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">My Orders</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Product Details -->
    <div class="container mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <?php if ($product['category_name']): ?>
                    <li class="breadcrumb-item"><?php echo $product['category_name']; ?></li>
                <?php endif; ?>
                <li class="breadcrumb-item active"><?php echo $product['name']; ?></li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-md-6">
                <?php if ($product['thumbnail']): ?>
                    <img src="<?php echo UPLOAD_PATH . $product['thumbnail']; ?>" class="img-fluid rounded" alt="<?php echo $product['name']; ?>">
                <?php else: ?>
                    <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 400px;">
                        <i class="fas fa-file fa-5x text-muted"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <h1><?php echo $product['name']; ?></h1>
                <?php if ($product['category_name']): ?>
                    <span class="badge bg-secondary mb-3"><?php echo $product['category_name']; ?></span>
                <?php endif; ?>
                
                <div class="mb-4">
                    <h3 class="text-primary">$<?php echo number_format($product['price'], 2); ?></h3>
                </div>

                <div class="mb-4">
                    <h4>Description</h4>
                    <p><?php echo nl2br($product['description']); ?></p>
                </div>

                <div class="mb-4">
                    <p><i class="fas fa-clock"></i> Added on: <?php echo date('F j, Y', strtotime($product['created_at'])); ?></p>
                </div>

                <?php if ($has_purchased): ?>
                    <div class="alert alert-success">
                        <h5>You have purchased this product!</h5>
                        <?php if ($product['file_path']): ?>
                            <a href="<?php echo UPLOAD_PATH . $product['file_path']; ?>" class="btn btn-success" download>
                                <i class="fas fa-download"></i> Download Now
                            </a>
                        <?php else: ?>
                            <p>Download file will be available soon.</p>
                        <?php endif; ?>
                    </div>
                <?php elseif (is_logged_in()): ?>
                    <form method="POST" action="cart.php">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <input type="hidden" name="action" value="add">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-shopping-cart"></i> Add to Cart
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        <p>Please <a href="login.php">login</a> or <a href="register.php">register</a> to purchase this product.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><?php echo SITE_NAME; ?></h5>
                    <p>Your trusted source for digital products</p>
                </div>
                <div class="col-md-6 text-end">
                    <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
