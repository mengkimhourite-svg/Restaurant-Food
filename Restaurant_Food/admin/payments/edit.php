<?php
session_start();
require_once "../../config/db.php";

// ===== GET AND VALIDATE ID =====
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['error'] = "Invalid Payment ID";
    header("Location: /Restaurant-Food/Restaurant_Food/admin/payments/index.php");
    exit();
}

// ===== GET PAYMENT DATA =====
$stmt = $conn->prepare("SELECT * FROM restaurant_food_payments WHERE payment_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error'] = "Payment not found";
    header("Location: /Restaurant-Food/Restaurant_Food/admin/payments/index.php");
    exit();
}

$payment = $result->fetch_assoc();
$stmt->close();

// ===== GET ORDERS FOR DROPDOWN =====
$orders = $conn->query("SELECT order_id, customer_name, total_amount FROM orders ORDER BY order_id DESC");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = intval($_POST['order_id']);
    $amount = floatval($_POST['amount']);
    $method = $_POST['method'];
    $status = $_POST['status'];
    $transaction_code = $_POST['transaction_code'] ?? null;
    $paid_at = !empty($_POST['paid_at']) ? $_POST['paid_at'] : null;

    $stmt = $conn->prepare("
        UPDATE restaurant_food_payments 
        SET order_id = ?, amount = ?, method = ?, status = ?, transaction_code = ?, paid_at = ?
        WHERE payment_id = ?
    ");
    $stmt->bind_param("idssssi", $order_id, $amount, $method, $status, $transaction_code, $paid_at, $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Payment updated successfully!";
        header("Location: /Restaurant-Food/Restaurant_Food/admin/payments/index.php");
        exit();
    } else {
        $_SESSION['error'] = "Failed to update payment: " . $conn->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Payment - Restaurant Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            display: flex;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
        }

        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1a1a2e, #16213e, #0f3460);
            color: white;
            padding: 20px 0;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .sidebar h4 {
            text-align: center;
            padding: 15px 0 20px;
            font-size: 22px;
            font-weight: 700;
            color: #fff;
            border-bottom: 2px solid rgba(233, 69, 96, 0.3);
            margin: 0 20px 15px;
        }

        .sidebar h4 span {
            color: #e94560;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 25px;
            color: #a8b2d1;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 15px;
            border-left: 3px solid transparent;
            margin: 2px 10px;
            border-radius: 8px;
        }

        .sidebar a i {
            font-size: 20px;
            width: 24px;
            text-align: center;
        }

        .sidebar a:hover {
            background: rgba(233, 69, 96, 0.1);
            color: #ffffff;
            border-left-color: #e94560;
            transform: translateX(5px);
        }

        .sidebar a.active {
            background: rgba(233, 69, 96, 0.15);
            color: #e94560;
            border-left-color: #e94560;
            font-weight: 600;
        }

        .sidebar hr {
            border: none;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin: 15px 20px;
        }

        .sidebar .logout-btn {
            color: #e94560;
        }

        .sidebar .logout-btn:hover {
            background: rgba(233, 69, 96, 0.15);
            border-left-color: #e94560;
        }

        .main-content {
            margin-left: 260px;
            padding: 30px;
            flex: 1;
            min-height: 100vh;
            width: calc(100% - 260px);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 3px solid #e94560;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-left h2 {
            color: #333;
            font-size: 28px;
        }

        .header-left h2 span {
            color: #e94560;
        }

        .btn {
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            max-width: 600px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #e94560;
            outline: none;
            box-shadow: 0 0 0 3px rgba(233, 69, 96, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn-submit {
            background: #e94560;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-submit:hover {
            background: #c73652;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(233, 69, 96, 0.4);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .toggle-btn {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            background: #1a1a2e;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            font-size: 20px;
            cursor: pointer;
            z-index: 1001;
        }

        .toggle-btn:hover {
            background: #e94560;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 10px 0;
            }

            .sidebar h4 {
                font-size: 12px;
                padding: 10px 0;
                margin: 0 5px 10px;
            }

            .sidebar h4 span {
                display: none;
            }

            .sidebar a {
                padding: 10px 12px;
                font-size: 12px;
                margin: 2px 5px;
                justify-content: center;
            }

            .sidebar a span {
                display: none;
            }

            .sidebar a i {
                font-size: 22px;
            }

            .sidebar hr {
                margin: 10px 5px;
            }

            .main-content {
                margin-left: 70px;
                padding: 15px;
                width: calc(100% - 70px);
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .sidebar a span {
                display: inline;
            }

            .sidebar h4 span {
                display: inline;
            }

            .main-content {
                margin-left: 0;
                padding-top: 70px;
                width: 100%;
            }

            .toggle-btn {
                display: block !important;
            }
        }
    </style>
</head>

<body>

    <button class="toggle-btn" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>

    <div class="sidebar">
        <h4>🍽️ <span>Restaurant</span></h4>

        <a href="/Restaurant-Food/Restaurant_Food/admin/dashboard.php">
            <i class="bi bi-grid"></i> <span>Dashboard</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/orders/index.php">
            <i class="bi bi-bag"></i> <span>Orders</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/payments/index.php" class="active">
            <i class="bi bi-credit-card"></i> <span>Payments</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/categories/index.php">
            <i class="bi bi-tags"></i> <span>Categories</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/products/index.php">
            <i class="bi bi-box"></i> <span>Products</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/customers/index.php">
            <i class="bi bi-people"></i> <span>Customers</span>
        </a>

        <hr>

        <a href="/Restaurant-Food/Restaurant_Food/auth/logout.php" class="logout-btn"
            onclick="return confirm('⚠️ Are you sure you want to logout?')">
            <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
        </a>
    </div>

    <div class="main-content">
        <div class="header">
            <div class="header-left">
                <h2>✏️ Edit <span>Payment</span></h2>
            </div>
            <a href="/Restaurant-Food/Restaurant_Food/admin/payments/index.php" class="btn btn-secondary">⬅ Back to
                Payments</a>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">❌
                <?= $_SESSION['error'] ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">✅
                <?= $_SESSION['success'] ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="order_id">Order ID</label>
                    <select name="order_id" id="order_id" required>
                        <option value="">— Select Order —</option>
                        <?php
                        if ($orders && $orders->num_rows > 0):
                            while ($order = $orders->fetch_assoc()):
                                $selected = ($order['order_id'] == $payment['order_id']) ? 'selected' : '';
                                ?>
                                <option value="<?= $order['order_id'] ?>" <?= $selected ?>>
                                    #<?= $order['order_id'] ?> —
                                    <?= htmlspecialchars($order['customer_name'] ?? 'Unknown') ?> ($
                                    <?= number_format($order['total_amount'] ?? 0, 2) ?>)
                                </option>
                                <?php
                            endwhile;
                        else:
                            ?>
                            <option value="">— No Orders Available —</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="amount">Amount ($)</label>
                        <input type="number" step="0.01" name="amount" id="amount" required
                            value="<?= htmlspecialchars($payment['amount']) ?>" placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label for="method">Payment Method</label>
                        <select name="method" id="method" required>
                            <option value="Cash" <?= $payment['method'] == 'Cash' ? 'selected' : '' ?>>💵 Cash</option>
                            <option value="Card" <?= $payment['method'] == 'Card' ? 'selected' : '' ?>>💳 Card</option>
                            <option value="Bank Transfer" <?= $payment['method'] == 'Bank Transfer' ? 'selected' : '' ?>>🏦
                                Bank Transfer</option>
                            <option value="Mobile Money" <?= $payment['method'] == 'Mobile Money' ? 'selected' : '' ?>>📱
                                Mobile Money</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" required>
                            <option value="Pending" <?= $payment['status'] == 'Pending' ? 'selected' : '' ?>>⏳ Pending
                            </option>
                            <option value="Processing" <?= $payment['status'] == 'Processing' ? 'selected' : '' ?>>🔄
                                Processing</option>
                            <option value="Completed" <?= $payment['status'] == 'Completed' ? 'selected' : '' ?>>✅
                                Completed</option>
                            <option value="Cancelled" <?= $payment['status'] == 'Cancelled' ? 'selected' : '' ?>>❌
                                Cancelled</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="paid_at">Paid At</label>
                        <input type="datetime-local" name="paid_at" id="paid_at"
                            value="<?= $payment['paid_at'] ? date('Y-m-d\TH:i', strtotime($payment['paid_at'])) : '' ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="transaction_code">Transaction Code</label>
                    <input type="text" name="transaction_code" id="transaction_code"
                        value="<?= htmlspecialchars($payment['transaction_code'] ?? '') ?>"
                        placeholder="e.g. TXN-2024001">
                </div>

                <button type="submit" class="btn-submit">💾 Update Payment</button>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }
    </script>

</body>
</html>