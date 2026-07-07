<?php
session_start();
require_once "../config/db.php";

// Get orders - match your database structure
$ordersQuery = $conn->query("
    SELECT * FROM orders 
    ORDER BY order_id DESC 
    LIMIT 20
");
$orders = $ordersQuery ? $ordersQuery->fetch_all(MYSQLI_ASSOC) : [];

// Get total orders count
$totalOrdersQuery = $conn->query("SELECT COUNT(*) as total FROM orders");
$totalOrders = $totalOrdersQuery ? $totalOrdersQuery->fetch_assoc()['total'] : 0;

// Get cart count for navbar
$cartCount = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += $item['qty'] ?? 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History - Flavoria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f0f2f5;
            color: #1a1a2e;
        }

        .navbar-custom {
            background: rgba(26, 26, 46, 0.95);
            backdrop-filter: blur(16px);
            padding: 12px 0;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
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

        .history-section {
            padding: 130px 0 60px;
            min-height: 100vh;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #fff;
            border-radius: 16px;
            padding: 20px 24px;
            border: 1px solid #e8ecf1;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
        }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 10px;
        }

        .stat-card .stat-icon.primary {
            background: #eef2ff;
            color: #6366f1;
        }

        .stat-card .stat-icon.success {
            background: #ecfdf5;
            color: #10b981;
        }

        .stat-card .stat-icon.warning {
            background: #fffbeb;
            color: #f59e0b;
        }

        .stat-card .stat-icon.danger {
            background: #fef2f2;
            color: #ef4444;
        }

        .stat-card .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: #1a1a2e;
        }

        .stat-card .stat-label {
            font-size: 14px;
            color: #6b7280;
            font-weight: 500;
        }

        .stat-card .stat-change {
            font-size: 12px;
            font-weight: 600;
            padding: 2px 10px;
            border-radius: 50px;
            display: inline-block;
            margin-top: 6px;
        }

        .stat-change.up {
            background: #d4edda;
            color: #155724;
        }

        .stat-change.down {
            background: #f8d7da;
            color: #721c24;
        }

        .order-card {
            background: #fff;
            border-radius: 20px;
            padding: 20px 24px;
            border: 1px solid #e8ecf1;
            transition: all 0.3s;
            margin-bottom: 16px;
        }

        .order-card:hover {
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
            transform: translateX(5px);
        }

        .order-card .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .order-card .order-id {
            font-weight: 700;
            color: #e74c3c;
            font-size: 16px;
        }

        .order-card .order-date {
            color: #6b7280;
            font-size: 13px;
        }

        .order-card .order-status {
            padding: 4px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
            background: #cce5ff;
            color: #004085;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .order-card .order-total {
            font-weight: 700;
            font-size: 18px;
            color: #e74c3c;
        }

        .btn-view-order {
            background: transparent;
            border: 2px solid #e8ecf1;
            padding: 6px 20px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            color: #1a1a2e;
            transition: all 0.3s;
            display: inline-block;
        }

        .btn-view-order:hover {
            border-color: #e74c3c;
            color: #e74c3c;
            background: rgba(231, 76, 60, 0.05);
        }

        .order-card .order-address {
            font-size: 14px;
            color: #6b7280;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid #f3f4f6;
        }

        .empty-state {
            background: #fff;
            border-radius: 20px;
            padding: 60px 20px;
            text-align: center;
            border: 1px solid #e8ecf1;
        }

        .empty-state i {
            font-size: 64px;
            color: #d1d5db;
        }

        .empty-state h4 {
            margin-top: 16px;
            color: #1a1a2e;
        }

        .empty-state p {
            color: #6b7280;
        }

        @media (max-width: 992px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .history-section {
                padding: 110px 0 40px;
            }

            .order-card .order-header {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-card .stat-number {
                font-size: 22px;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="bi bi-shop"></i> Flavoria</a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="menu.php">Menu</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#gallery">Gallery</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#reviews">Reviews</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#contact">Contact</a></li>
                    <li class="nav-item">
                        <a class="nav-link cart-badge" href="cart.php">
                            <i class="bi bi-cart"></i>
                            <?php if ($cartCount > 0): ?>
                                <span class="badge-count">
                                    <?= $cartCount ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="order-history.php"><i class="bi bi-clock-history"></i>
                            Orders</a>
                    </li>
                </ul>
                <a href="#book" class="btn btn-danger rounded-pill px-4 py-2 text-white text-decoration-none">
                    <i class="bi bi-calendar-check me-2"></i>Book Table
                </a>
            </div>
        </div>
    </nav>

    <section class="history-section">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <h2 style="font-family: 'Playfair Display', serif; font-weight: 800;">
                        <i class="bi bi-clock-history me-2" style="color: #e74c3c;"></i> Order History
                    </h2>
                    <p class="text-muted">View all your past orders</p>
                </div>
                <a href="menu.php" class="btn btn-outline-danger rounded-pill px-4">
                    <i class="bi bi-plus-circle me-2"></i> New Order
                </a>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary"><i class="bi bi-receipt"></i></div>
                    <div class="stat-number">
                        <?= number_format($totalOrders) ?>
                    </div>
                    <div class="stat-label">Total Orders</div>
                    <span class="stat-change up"><i class="bi bi-arrow-up"></i> 12.5%</span>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success"><i class="bi bi-check2-circle"></i></div>
                    <div class="stat-number">
                        <?php
                        $completed = array_filter($orders, function ($o) {
                            return $o['status'] == 'completed'; });
                        echo number_format(count($completed));
                        ?>
                    </div>
                    <div class="stat-label">Completed</div>
                    <span class="stat-change up"><i class="bi bi-arrow-up"></i> 8.3%</span>
                </div>
                <div class="stat-card">
                    <div class="stat-icon warning"><i class="bi bi-clock"></i></div>
                    <div class="stat-number">
                        <?php
                        $pending = array_filter($orders, function ($o) {
                            return $o['status'] == 'pending' || $o['status'] == 'processing'; });
                        echo number_format(count($pending));
                        ?>
                    </div>
                    <div class="stat-label">Pending</div>
                    <span class="stat-change down"><i class="bi bi-arrow-down"></i> 3.2%</span>
                </div>
                <div class="stat-card">
                    <div class="stat-icon danger"><i class="bi bi-currency-dollar"></i></div>
                    <div class="stat-number">
                        <?php
                        $totalSpent = array_sum(array_column($orders, 'total_amount'));
                        echo '$' . number_format($totalSpent, 0);
                        ?>
                    </div>
                    <div class="stat-label">Total Spent</div>
                    <span class="stat-change up"><i class="bi bi-arrow-up"></i> 15.6%</span>
                </div>
            </div>

            <?php if (!empty($orders)): ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <span class="order-id"><i class="bi bi-hash"></i> #
                                    <?= str_pad($order['order_id'], 6, '0', STR_PAD_LEFT) ?>
                                </span>
                                <span class="order-date ms-3"><i class="bi bi-calendar3 me-1"></i>
                                    <?= date('M d, Y h:i A', strtotime($order['created_at'])) ?>
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="order-status status-<?= strtolower($order['status']) ?>">
                                    <?php
                                    $statusIcons = [
                                        'pending' => 'bi bi-clock',
                                        'processing' => 'bi bi-arrow-repeat',
                                        'completed' => 'bi bi-check2-circle',
                                        'cancelled' => 'bi bi-x-circle'
                                    ];
                                    $icon = $statusIcons[strtolower($order['status'])] ?? 'bi bi-circle';
                                    ?>
                                    <i class="<?= $icon ?> me-1"></i>
                                    <?= ucfirst($order['status']) ?>
                                </span>
                                <span class="order-total">$
                                    <?= number_format($order['total_amount'], 2) ?>
                                </span>
                                <a href="order-confirmation.php?id=<?= $order['order_id'] ?>" class="btn-view-order">
                                    <i class="bi bi-eye"></i> View
                                </a>
                            </div>
                        </div>
                        <div class="order-address">
                            <i class="bi bi-person me-1"></i>
                            <?= htmlspecialchars($order['customer_name'] ?? 'N/A') ?>
                            <span class="ms-3"><i class="bi bi-phone me-1"></i>
                                <?= htmlspecialchars($order['phone'] ?? 'N/A') ?>
                            </span>
                            <span class="ms-3"><i class="bi bi-geo-alt me-1"></i>
                                <?= htmlspecialchars(substr($order['address'] ?? 'No address', 0, 30)) ?>
                                <?= (strlen($order['address'] ?? '') > 30) ? '...' : '' ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <h4>No Orders Yet</h4>
                    <p class="text-muted">You haven't placed any orders yet. Start ordering your favorite dishes now!</p>
                    <a href="menu.php" class="btn btn-danger rounded-pill px-5 py-3 mt-3">
                        <i class="bi bi-menu-app me-2"></i> Browse Menu
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="text-center text-secondary">
                &copy; 2026 Flavoria. All Rights Reserved. Made with <i class="bi bi-heart-fill text-danger"></i>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>