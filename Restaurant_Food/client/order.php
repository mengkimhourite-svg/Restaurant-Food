<?php
// client/order.php
// ============================================================
// ORDER CHECKOUT PAGE - SIMPLE VERSION
// ============================================================

session_start();
require_once "../config/db.php";

// ===== CHECK DATABASE CONNECTION =====
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// ===== CHECK USER LOGIN =====
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';
$userPhone = $_SESSION['user_phone'] ?? '';
$userEmail = $_SESSION['user_email'] ?? '';

// ===== GET CART COUNT =====
$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += $item['qty'] ?? 0;
    }
}

// ===== GET CART ITEMS =====
$cartItems = [];
$total = 0;
$itemCount = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $productIds = array_keys($_SESSION['cart']);

    // Clean and validate IDs
    $cleanIds = array_filter($productIds, function ($id) {
        return is_numeric($id) && $id > 0;
    });

    if (!empty($cleanIds)) {
        // Use prepared statement with placeholders
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $sql = "SELECT * FROM products WHERE product_id IN ($placeholders)";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            // Bind parameters dynamically
            $types = str_repeat('i', count($cleanIds));
            $stmt->bind_param($types, ...$cleanIds);

            if ($stmt->execute()) {
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $qty = $_SESSION['cart'][$row['product_id']]['qty'] ?? 1;
                    $row['qty'] = $qty;
                    $row['subtotal'] = $row['price'] * $qty;
                    $cartItems[] = $row;
                    $total += $row['subtotal'];
                    $itemCount += $qty;
                }
            }
            $stmt->close();
        } else {
            // Fallback if prepared statement fails
            $ids = implode(',', $cleanIds);
            $cartQuery = $conn->query("SELECT * FROM products WHERE product_id IN ($ids)");
            if ($cartQuery) {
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
    }
}

// ===== CALCULATE TOTALS =====
$deliveryFee = $total > 30 ? 0 : 2.50;
$tax = $total * 0.05;
$grandTotal = $total + $deliveryFee + $tax;

// ===== PROCESS ORDER =====
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize input
    $customer_name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? 'cash');
    $notes = trim($_POST['notes'] ?? '');

    // Validate
    $errors = [];
    if (empty($customer_name)) {
        $errors[] = 'Please enter your full name.';
    }
    if (empty($phone)) {
        $errors[] = 'Please enter your phone number.';
    }
    if (empty($address)) {
        $errors[] = 'Please enter your delivery address.';
    }
    if (empty($cartItems)) {
        $errors[] = 'Your cart is empty. Please add some items first.';
    }

    if (!empty($errors)) {
        $message = implode('<br>', $errors);
        $messageType = 'error';
    } else {
        // Begin transaction
        $conn->begin_transaction();

        try {
            // Insert order with prepared statement
            $stmt = $conn->prepare("INSERT INTO orders (customer_name, phone, email, address, total_amount, payment_method, notes, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");

            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }

            $stmt->bind_param("ssssdss", $customer_name, $phone, $email, $address, $grandTotal, $payment_method, $notes);

            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }

            $orderId = $stmt->insert_id;
            $stmt->close();

            // Insert order items
            foreach ($cartItems as $item) {
                $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
                if (!$itemStmt) {
                    throw new Exception("Prepare item failed: " . $conn->error);
                }

                $itemStmt->bind_param("iiid", $orderId, $item['product_id'], $item['qty'], $item['price']);

                if (!$itemStmt->execute()) {
                    throw new Exception("Execute item failed: " . $itemStmt->error);
                }
                $itemStmt->close();

                // Update stock
                $updateStock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?");
                $stockQty = $item['qty'];
                $productId = $item['product_id'];
                $updateStock->bind_param("iii", $stockQty, $productId, $stockQty);

                if (!$updateStock->execute()) {
                    throw new Exception("Stock update failed: " . $updateStock->error);
                }
                $updateStock->close();
            }

            // Commit transaction
            $conn->commit();

            // Clear cart
            unset($_SESSION['cart']);

            // Redirect to order confirmation
            header("Location: order-confirmation.php?id=$orderId");
            exit();

        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $message = 'Error placing order: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Flavoria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        /* ===== RESET & BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
            color: #1a1a2e;
        }

        /* ===== NAVBAR ===== */
        .navbar-custom {
            background: rgba(26, 26, 46, 0.95);
            backdrop-filter: blur(16px);
            padding: 12px 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }

        .navbar-custom .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            font-size: 28px;
            color: #f5cba7;
            text-decoration: none;
        }

        .navbar-custom .navbar-brand i {
            color: #e74c3c;
            margin-right: 10px;
        }

        .navbar-custom .nav-link {
            color: rgba(255, 255, 255, 0.75);
            font-weight: 500;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 16px;
            border-radius: 30px;
            transition: all 0.3s;
        }

        .navbar-custom .nav-link:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.08);
        }

        .navbar-custom .nav-link.active {
            color: #fff;
            background: rgba(231, 76, 60, 0.2);
        }

        .navbar-custom .cart-badge {
            position: relative;
        }

        .navbar-custom .cart-badge .badge-count {
            position: absolute;
            top: -6px;
            right: -4px;
            background: #e74c3c;
            color: #fff;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 10px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-book-table-nav {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 8px 24px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
            transition: all 0.3s;
            box-shadow: 0 4px 20px rgba(231, 76, 60, 0.3);
            text-decoration: none;
        }

        .btn-book-table-nav:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(231, 76, 60, 0.4);
            color: #fff;
        }

        .btn-login {
            background: transparent;
            color: rgba(255, 255, 255, 0.75);
            border: 2px solid rgba(255, 255, 255, 0.15);
            padding: 6px 20px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 13px;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-login:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .btn-register {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 6px 20px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 13px;
            border: none;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            color: #fff;
        }

        .btn-user {
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 6px 18px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 13px;
            transition: all 0.3s;
        }

        .btn-user:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
        }

        .dropdown-menu-custom {
            background: rgba(26, 26, 46, 0.98);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 16px;
            padding: 8px 0;
            min-width: 200px;
        }

        .dropdown-menu-custom .dropdown-item {
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
            padding: 10px 20px;
            transition: all 0.3s;
        }

        .dropdown-menu-custom .dropdown-item:hover {
            background: rgba(231, 76, 60, 0.15);
            color: #fff;
        }

        .dropdown-menu-custom .dropdown-item i {
            width: 20px;
            text-align: center;
            margin-right: 10px;
        }

        .dropdown-menu-custom .dropdown-divider {
            border-color: rgba(255, 255, 255, 0.06);
        }

        /* ===== CHECKOUT ===== */
        .checkout-section {
            padding: 130px 0 60px;
        }

        .checkout-card {
            background: #fff;
            border-radius: 24px;
            padding: 30px;
            border: 1px solid #e8ecf1;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.05);
        }

        .checkout-card h4 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .checkout-card .form-control {
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid #e8ecf1;
            transition: all 0.3s;
        }

        .checkout-card .form-control:focus {
            border-color: #e74c3c;
            box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
        }

        .checkout-card label {
            font-weight: 600;
            font-size: 13px;
            color: #1a1a2e;
        }

        .cart-item {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 12px;
            margin-right: 15px;
        }

        .cart-item .item-info {
            flex: 1;
        }

        .cart-item .item-info h6 {
            font-weight: 600;
            margin-bottom: 2px;
        }

        .cart-item .item-info small {
            color: #6b7280;
        }

        .cart-item .item-total {
            font-weight: 700;
            color: #e74c3c;
        }

        .order-summary {
            background: #f9fafb;
            border-radius: 16px;
            padding: 20px;
        }

        .order-summary .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
        }

        .order-summary .summary-row.total {
            border-top: 2px solid #e8ecf1;
            padding-top: 12px;
            margin-top: 8px;
            font-weight: 700;
            font-size: 18px;
        }

        .order-summary .summary-row.total .amount {
            color: #e74c3c;
        }

        .btn-place-order {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 14px 0;
            border-radius: 50px;
            font-weight: 600;
            font-size: 16px;
            border: none;
            width: 100%;
            transition: all 0.3s;
            box-shadow: 0 4px 20px rgba(231, 76, 60, 0.3);
        }

        .btn-place-order:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(231, 76, 60, 0.4);
            color: #fff;
        }

        .btn-place-order:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .alert-custom {
            border-radius: 16px;
            padding: 15px 20px;
        }

        .alert-custom.error {
            background: #f8d7da;
            color: #721c24;
        }

        .alert-custom.success {
            background: #d4edda;
            color: #155724;
        }

        .payment-method-select {
            cursor: pointer;
            padding: 10px 16px;
            border: 2px solid #e8ecf1;
            border-radius: 12px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .payment-method-select:hover {
            border-color: #e74c3c;
        }

        .payment-method-select.active {
            border-color: #e74c3c;
            background: rgba(231, 76, 60, 0.05);
        }

        .payment-method-select input[type="radio"] {
            margin-right: 10px;
        }

        .payment-method-select .method-icon {
            font-size: 24px;
        }

        .payment-method-select .method-name {
            font-weight: 600;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .checkout-section {
                padding: 110px 0 40px;
            }

            .checkout-card {
                padding: 20px;
            }
        }

        @media (max-width: 576px) {
            .payment-method-select {
                padding: 8px 12px;
                font-size: 13px;
            }

            .payment-method-select .method-icon {
                font-size: 18px;
            }
        }
    </style>
</head>

<body>

    <!-- ===== NAVBAR ===== -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="bi bi-shop"></i>Restaurant_Food</a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#menu">Menu</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#gallery">Gallery</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#testimonials">Reviews</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#contact">Contact</a></li>
                    <li class="nav-item">
                        <a class="nav-link cart-badge" href="cart.php">
                            <i class="bi bi-cart"></i>
                            <?php if ($cartCount > 0): ?>
                                <span class="badge-count"><?= $cartCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if ($isLoggedIn): ?>
                        <li class="nav-item"><a class="nav-link" href="order-history.php"><i
                                    class="bi bi-clock-history"></i> Orders</a></li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($isLoggedIn): ?>
                        <div class="dropdown">
                            <button class="btn-user dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($userName) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-custom dropdown-menu-end">
                                <li><a class="dropdown-item" href="#"><i class="bi bi-person"></i> Profile</a></li>
                                <li><a class="dropdown-item" href="order-history.php"><i class="bi bi-clock-history"></i> My
                                        Orders</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i
                                            class="bi bi-box-arrow-right"></i> Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="../auth/login.php" class="btn-login"><i class="bi bi-box-arrow-in-right me-1"></i>
                            Login</a>
                        <a href="../auth/register.php" class="btn-register"><i class="bi bi-person-plus me-1"></i>
                            Register</a>
                    <?php endif; ?>
                    <a href="book-table.php" class="btn-book-table-nav">
                        <i class="bi bi-calendar-check me-2"></i>Book Table
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- ===== CHECKOUT SECTION ===== -->
    <section class="checkout-section">
        <div class="container">
            <div class="row g-4">
                <!-- ===== LEFT: ORDER FORM ===== -->
                <div class="col-lg-7">
                    <div class="checkout-card">
                        <h4><i class="bi bi-pencil-square me-2" style="color: #e74c3c;"></i> Order Details</h4>

                        <?php if ($message && $messageType === 'error'): ?>
                            <div class="alert-custom error mb-3">
                                <i class="bi bi-exclamation-circle me-2"></i> <?= $message ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($message && $messageType === 'success'): ?>
                            <div class="alert-custom success mb-3">
                                <i class="bi bi-check-circle me-2"></i> <?= $message ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="order.php">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" name="customer_name" class="form-control"
                                        value="<?= htmlspecialchars($userName) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone <span class="text-danger">*</span></label>
                                    <input type="tel" name="phone" class="form-control"
                                        value="<?= htmlspecialchars($userPhone) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control"
                                        value="<?= htmlspecialchars($userEmail) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Delivery Address <span
                                            class="text-danger">*</span></label>
                                    <textarea name="address" class="form-control" rows="3" required></textarea>
                                </div>

                                <!-- ===== PAYMENT METHOD ===== -->
                                <div class="col-12">
                                    <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <label class="payment-method-select w-100">
                                                <input type="radio" name="payment_method" value="cash" checked>
                                                <span class="method-icon"></span>
                                                <span class="method-name">Cash</span>
                                            </label>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="payment-method-select w-100">
                                                <input type="radio" name="payment_method" value="aba">
                                                <span class="method-icon"></span>
                                                <span class="method-name">ABA Pay</span>
                                            </label>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="payment-method-select w-100">
                                                <input type="radio" name="payment_method" value="wing">
                                                <span class="method-icon"></span>
                                                <span class="method-name">Wing Money</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- ===== ORDER NOTES ===== -->
                                <div class="col-12">
                                    <label class="form-label">Order Notes or Optional</label>
                                    <textarea name="notes" class="form-control" rows="2"
                                        placeholder="Special requests, delivery instructions..."></textarea>
                                </div>
                            </div>

                            <button type="submit" class="btn-place-order mt-4" <?= empty($cartItems) ? 'disabled' : '' ?>>
                                <i class="bi bi-check2-circle me-2"></i> Place Order
                            </button>
                        </form>
                    </div>
                </div>

                <!-- ===== RIGHT: ORDER SUMMARY ===== -->
                <div class="col-lg-5">
                    <div class="checkout-card">
                        <h4><i class="bi bi-cart-check me-2" style="color: #e74c3c;"></i> Order Summary</h4>

                        <div style="max-height: 300px; overflow-y: auto;">
                            <?php if (!empty($cartItems)): ?>
                                <?php foreach ($cartItems as $item): ?>
                                    <div class="cart-item">
                                        <?php if (!empty($item['image']) && file_exists("../uploads/" . $item['image'])): ?>
                                            <img src="../uploads/<?= htmlspecialchars($item['image']) ?>"
                                                alt="<?= htmlspecialchars($item['product_name']) ?>">
                                        <?php else: ?>
                                            <img src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=60&h=60&fit=crop"
                                                alt="Food">
                                        <?php endif; ?>
                                        <div class="item-info">
                                            <h6><?= htmlspecialchars($item['product_name']) ?></h6>
                                            <small><?= $item['qty'] ?> × $<?= number_format($item['price'], 2) ?></small>
                                        </div>
                                        <div class="item-total">$<?= number_format($item['subtotal'], 2) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="bi bi-cart-x" style="font-size: 48px; color: #d1d5db;"></i>
                                    <p class="text-muted mt-2">Your cart is empty</p>
                                    <a href="menu.php" class="btn btn-outline-danger rounded-pill">Browse Menu</a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="order-summary mt-3">
                            <div class="summary-row">
                                <span>Subtotal (<?= $itemCount ?> items)</span>
                                <span>$<?= number_format($total, 2) ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Delivery Fee</span>
                                <span>$<?= number_format($deliveryFee, 2) ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Tax (5%)</span>
                                <span>$<?= number_format($tax, 2) ?></span>
                            </div>
                            <div class="summary-row total">
                                <span>Total</span>
                                <span class="amount">$<?= number_format($grandTotal, 2) ?></span>
                            </div>
                        </div>

                        <div class="mt-3" style="font-size: 13px; color: #6b7280;">
                            <i class="bi bi-truck me-1"></i>
                            <?php if ($total > 30): ?>
                                <span class="text-success">✓ Free delivery</span>
                            <?php else: ?>
                                Add $<?= number_format(30 - $total, 2) ?> more for free delivery
                            <?php endif; ?>
                        </div>

                        <div class="mt-3 text-center">
                            <small class="text-muted d-block mb-2">We Accept</small>
                            <div class="d-flex justify-content-center gap-3">
                                <span style="font-size: 24px;"></span>
                                <span style="font-size: 24px;"></span>
                                <span style="font-size: 24px;"></span>
                                <span style="font-size: 24px;"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== SCRIPTS ===== -->
    <script>
        // ===== PAYMENT METHOD SELECT STYLING =====
        document.querySelectorAll('.payment-method-select').forEach(label => {
            label.addEventListener('click', function () {
                document.querySelectorAll('.payment-method-select').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });

            const radio = label.querySelector('input[type="radio"]');
            if (radio && radio.checked) {
                label.classList.add('active');
            }
        });

        // ===== AUTO-CLOSE ALERTS =====
        document.querySelectorAll('.alert-custom').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        });

        // ===== KEYBOARD SHORTCUT: ESC to close alerts =====
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.alert-custom').forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => alert.remove(), 500);
                });
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>