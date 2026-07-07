<?php
session_start();
require_once "../../config/db.php";

$orderId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get order details
$orderQuery = $conn->query("SELECT * FROM orders WHERE order_id = $orderId");
$order = $orderQuery ? $orderQuery->fetch_assoc() : null;

// Get order items
$itemsQuery = $conn->query("
    SELECT oi.*, p.product_name, p.image 
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = $orderId
");
$orderItems = $itemsQuery ? $itemsQuery->fetch_all(MYSQLI_ASSOC) : [];

if (!$order) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f0f2f5;
        }

        .sidebar {
            width: 260px;
            background: #1a1a2e;
            position: fixed;
            height: 100vh;
            padding: 20px;
        }

        .sidebar .brand {
            color: #f5cba7;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 30px;
        }

        .sidebar a {
            display: block;
            color: rgba(255, 255, 255, 0.6);
            padding: 10px 15px;
            border-radius: 10px;
            text-decoration: none;
            margin-bottom: 5px;
        }

        .sidebar a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .main-content {
            margin-left: 260px;
            padding: 30px;
        }

        .status-badge {
            padding: 6px 18px;
            border-radius: 50px;
            font-size: 14px;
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

        .detail-row {
            padding: 8px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .detail-row .label {
            color: #6b7280;
            font-weight: 500;
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <div class="brand"><i class="bi bi-shop"></i> Flavoria</div>
        <a href="../dashboard.php"><i class="bi bi-grid"></i> Dashboard</a>
        <a href="index.php" class="active"><i class="bi bi-bag"></i> Orders</a>
        <a href="../products/index.php"><i class="bi bi-box"></i> Products</a>
        <a href="../../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-bag me-2" style="color: #e74c3c;"></i> Order Details</h2>
            <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-person"></i> Customer Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="detail-row">
                            <span class="label">Order ID:</span>
                            <span>#<?= str_pad($order['order_id'], 6, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Customer Name:</span>
                            <span><?= htmlspecialchars($order['customer_name'] ?? 'N/A') ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Phone:</span>
                            <span><?= htmlspecialchars($order['phone'] ?? 'N/A') ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Email:</span>
                            <span><?= htmlspecialchars($order['email'] ?? 'N/A') ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Address:</span>
                            <span><?= htmlspecialchars($order['address'] ?? 'N/A') ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Status:</span>
                            <span class="status-badge status-<?= strtolower($order['status']) ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Date:</span>
                            <span><?= date('M d, Y h:i A', strtotime($order['created_at'])) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-cart"></i> Order Items</h5>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Price</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $total = 0; ?>
                                <?php foreach ($orderItems as $item): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                                        <td><?= $item['qty'] ?></td>
                                        <td>$<?= number_format($item['price'], 2) ?></td>
                                        <td>$<?= number_format($item['price'] * $item['qty'], 2) ?></td>
                                    </tr>
                                    <?php $total += $item['price'] * $item['qty']; ?>
                                <?php endforeach; ?>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                    <td><strong>$<?= number_format($order['total_amount'], 2) ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>