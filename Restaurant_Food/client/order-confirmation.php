<?php
session_start();
require_once "../config/db.php";

$orderId = isset($_GET['id']) ? intval($_GET['id']) : 0;

$orderQuery = $conn->query("SELECT * FROM orders WHERE order_id = $orderId");
$order = $orderQuery ? $orderQuery->fetch_assoc() : null;

$itemsQuery = $conn->query("
    SELECT oi.*, p.product_name, p.image 
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = $orderId
");
$orderItems = $itemsQuery ? $itemsQuery->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Flavoria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .confirmation-card {
            background: #fff;
            border-radius: 30px;
            padding: 50px 40px;
            max-width: 600px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
            border: 1px solid #e8ecf1;
            margin: 20px;
        }

        .confirmation-card .success-icon {
            width: 80px;
            height: 80px;
            background: #d4edda;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 40px;
            color: #155724;
        }

        .confirmation-card h2 {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            color: #1a1a2e;
        }

        .confirmation-card .order-number {
            color: #e74c3c;
            font-weight: 700;
            font-size: 20px;
            margin: 10px 0;
        }

        .confirmation-card .order-detail {
            text-align: left;
            background: #f9fafb;
            border-radius: 16px;
            padding: 16px 20px;
            margin: 15px 0;
        }

        .confirmation-card .order-detail .row-detail {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            font-size: 14px;
        }

        .confirmation-card .order-detail .row-detail.label {
            color: #6b7280;
        }

        .btn-home {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 12px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            transition: all 0.3s;
            margin-top: 10px;
        }

        .btn-home:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(231, 76, 60, 0.3);
            color: #fff;
        }

        .btn-track {
            background: transparent;
            color: #1a1a2e;
            padding: 12px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            border: 2px solid #e8ecf1;
            transition: all 0.3s;
            margin-top: 10px;
            margin-left: 10px;
        }

        .btn-track:hover {
            border-color: #e74c3c;
            color: #e74c3c;
        }

        .order-items {
            text-align: left;
            margin: 15px 0;
        }

        .order-items .item {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 14px;
            border-bottom: 1px solid #f3f4f6;
        }

        .order-items .item:last-child {
            border-bottom: none;
        }

        @media (max-width: 576px) {
            .confirmation-card {
                padding: 30px 20px;
            }

            .btn-home,
            .btn-track {
                display: block;
                margin: 8px 0;
            }

            .btn-track {
                margin-left: 0;
            }
        }
    </style>
</head>

<body>
    <div class="confirmation-card">
        <div class="success-icon"><i class="bi bi-check-lg"></i></div>
        <h2>Thank You!</h2>
        <p class="text-muted">Your order has been placed successfully</p>
        <div class="order-number">#<?= str_pad($orderId, 6, '0', STR_PAD_LEFT) ?></div>
        <div class="order-detail">
            <div class="row-detail label">
                <span>Order Date</span>
                <span><?= date('M d, Y h:i A', strtotime($order['created_at'] ?? 'now')) ?></span>
            </div>
            <div class="row-detail label">
                <span>Customer</span>
                <span><?= htmlspecialchars($order['customer_name'] ?? 'N/A') ?></span>
            </div>
            <div class="row-detail label">
                <span>Phone</span>
                <span><?= htmlspecialchars($order['phone'] ?? 'N/A') ?></span>
            </div>
            <div class="row-detail label">
                <span>Status</span>
                <span><span
                        class="badge bg-warning text-dark"><?= ucfirst($order['status'] ?? 'Pending') ?></span></span>
            </div>
            <div class="row-detail label">
                <span>Total</span>
                <span
                    style="font-weight:700; color:#e74c3c;">$<?= number_format($order['total_amount'] ?? 0, 2) ?></span>
            </div>
        </div>
        <?php if (!empty($orderItems)): ?>
            <div class="order-items">
                <?php foreach ($orderItems as $item): ?>
                    <div class="item">
                        <span><?= htmlspecialchars($item['product_name']) ?> × <?= $item['qty'] ?></span>
                        <span>$<?= number_format($item['price'] * $item['qty'], 2) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p style="font-size: 13px; color: #6b7280; margin-top: 15px;">
            <i class="bi bi-envelope me-1"></i> A confirmation has been sent to your email.
        </p>
        <div>
            <a href="index.php" class="btn-home"><i class="bi bi-house me-2"></i> Back to Home</a>
            <a href="order-history.php" class="btn-track"><i class="bi bi-clock-history me-2"></i> Order History</a>
        </div>
    </div>
</body>

</html>