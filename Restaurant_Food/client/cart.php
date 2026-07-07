<?php
session_start();
require_once "../config/db.php";

// ===== INITIALIZE CART =====
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ===== ADD TO CART =====
if (isset($_GET['action']) && $_GET['action'] === 'add' && isset($_GET['id'])) {
    $productId = intval($_GET['id']);
    $checkStmt = $conn->prepare("SELECT * FROM products WHERE product_id = ? AND stock > 0");
    $checkStmt->bind_param("i", $productId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows > 0) {
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId]['qty'] += 1;
        } else {
            $_SESSION['cart'][$productId] = ['qty' => 1];
        }
        $_SESSION['success'] = "Product added to cart!";
    } else {
        $_SESSION['error'] = "Product not available!";
    }
    $checkStmt->close();
    header("Location: cart.php");
    exit();
}

// ===== REMOVE FROM CART =====
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['id'])) {
    $productId = intval($_GET['id']);
    if (isset($_SESSION['cart'][$productId])) {
        unset($_SESSION['cart'][$productId]);
        $_SESSION['success'] = "Product removed from cart!";
    }
    header("Location: cart.php");
    exit();
}

// ===== UPDATE QUANTITY =====
if (isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] as $productId => $qty) {
        $qty = intval($qty);
        if ($qty <= 0) {
            unset($_SESSION['cart'][$productId]);
        } else {
            $_SESSION['cart'][$productId]['qty'] = $qty;
        }
    }
    $_SESSION['success'] = "Cart updated!";
    header("Location: cart.php");
    exit();
}

// ===== GET CART ITEMS =====
$cartItems = [];
$total = 0;
$itemCount = 0;

if (!empty($_SESSION['cart'])) {
    $productIds = array_keys($_SESSION['cart']);
    $ids = implode(',', array_map('intval', $productIds));

    if (!empty($ids)) {
        $cartQuery = $conn->query("SELECT * FROM products WHERE product_id IN ($ids)");
        while ($row = $cartQuery->fetch_assoc()) {
            $qty = $_SESSION['cart'][$row['product_id']]['qty'] ?? 1;
            $row['qty'] = $qty;
            $row['subtotal'] = $row['price'] * $qty;
            $cartItems[] = $row;
            $total += $row['subtotal'];
            $itemCount += $qty;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart - Flavoria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
        }

        .navbar-custom {
            background: rgba(26, 26, 46, 0.95);
            backdrop-filter: blur(16px);
            padding: 12px 0;
        }

        .navbar-custom .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            font-size: 28px;
            color: #f5cba7;
        }

        .navbar-custom .navbar-brand i {
            color: #e74c3c;
        }

        .cart-section {
            padding: 130px 0 60px;
        }

        .cart-item {
            display: flex;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 12px;
            margin-right: 20px;
        }

        .cart-item .item-info {
            flex: 1;
        }

        .cart-item .item-info h5 {
            font-weight: 600;
            margin-bottom: 2px;
        }

        .cart-item .item-info small {
            color: #6b7280;
        }

        .cart-item .item-price {
            font-weight: 700;
            color: #e74c3c;
            font-size: 18px;
        }

        .cart-item .qty-control input {
            width: 60px;
            text-align: center;
            padding: 6px;
            border-radius: 8px;
            border: 1px solid #e8ecf1;
        }

        .btn-checkout {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 14px 50px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 16px;
            border: none;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-checkout:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(231, 76, 60, 0.4);
            color: #fff;
        }

        .btn-continue {
            background: transparent;
            border: 2px solid #e8ecf1;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            color: #1a1a2e;
            transition: all 0.3s;
        }

        .btn-continue:hover {
            border-color: #e74c3c;
            color: #e74c3c;
        }

        .btn-remove {
            background: transparent;
            border: none;
            color: #dc3545;
            transition: all 0.3s;
        }

        .btn-remove:hover {
            transform: scale(1.2);
        }

        @media (max-width: 768px) {
            .cart-item {
                flex-direction: column;
                text-align: center;
            }

            .cart-item img {
                margin-right: 0;
                margin-bottom: 10px;
            }

            .qty-control {
                margin: 10px 0;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-custom fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="bi bi-shop"></i> Flavoria</a>
            <a href="index.php#menu" class="text-white text-decoration-none">
                <i class="bi bi-arrow-left"></i> Continue Shopping
            </a>
        </div>
    </nav>

    <section class="cart-section">
        <div class="container">
            <h2 class="mb-4" style="font-family: 'Playfair Display', serif; font-weight: 800;">
                <i class="bi bi-cart me-2" style="color: #e74c3c;"></i> Your Cart
            </h2>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <?php if (!empty($cartItems)): ?>
                <form method="POST">
                    <div class="card">
                        <div class="card-body">
                            <?php foreach ($cartItems as $item): ?>
                                <div class="cart-item">
                                    <?php if (!empty($item['image']) && file_exists("../uploads/" . $item['image'])): ?>
                                        <img src="../uploads/<?= htmlspecialchars($item['image']) ?>"
                                            alt="<?= htmlspecialchars($item['product_name']) ?>">
                                    <?php else: ?>
                                        <img src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=80&h=80&fit=crop"
                                            alt="Food">
                                    <?php endif; ?>
                                    <div class="item-info">
                                        <h5><?= htmlspecialchars($item['product_name']) ?></h5>
                                        <small><?= htmlspecialchars(substr($item['description'] ?? '', 0, 50)) ?></small>
                                    </div>
                                    <div class="qty-control">
                                        <input type="number" name="qty[<?= $item['product_id'] ?>]" value="<?= $item['qty'] ?>"
                                            min="1">
                                    </div>
                                    <div class="item-price ms-3">$<?= number_format($item['subtotal'], 2) ?></div>
                                    <a href="cart.php?action=remove&id=<?= $item['product_id'] ?>" class="btn-remove ms-2">
                                        <i class="bi bi-trash3"></i>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-3">
                        <div>
                            <a href="index.php#menu" class="btn-continue"><i class="bi bi-arrow-left me-2"></i> Continue
                                Shopping</a>
                            <button type="submit" name="update_cart" class="btn btn-secondary rounded-pill px-4">
                                <i class="bi bi-arrow-repeat me-2"></i> Update Cart
                            </button>
                        </div>
                        <div class="text-end">
                            <h4>Total: <span style="color: #e74c3c;">$<?= number_format($total, 2) ?></span></h4>
                            <p class="text-muted"><?= $itemCount ?> items</p>
                            <!-- ===== FIXED: Checkout button ===== -->
                            <a href="order.php" class="btn-checkout">
                                <i class="bi bi-credit-card me-2"></i> Proceed to Checkout
                            </a>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-cart-x" style="font-size: 64px; color: #d1d5db;"></i>
                    <h4 class="mt-3">Your cart is empty</h4>
                    <p class="text-muted">Start adding some delicious items!</p>
                    <a href="index.php#menu" class="btn btn-danger rounded-pill px-4 py-2">
                        <i class="bi bi-menu-app me-2"></i> Browse Menu
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>