<?php
session_start();
require_once "../../config/db.php";

// ===== GET ORDER ID =====
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['error'] = "Invalid Order ID";
    header("Location: index.php");
    exit();
}

// ===== GET ORDER DATA =====
$stmt = $conn->prepare("SELECT * FROM orders WHERE order_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error'] = "Order not found";
    header("Location: index.php");
    exit();
}

$order = $result->fetch_assoc();
$stmt->close();

// ===== GET ORDER ITEMS =====
$items = $conn->query("
    SELECT oi.*, 
           p.product_name as product_name,
           p.image 
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = $id
");

// ===== GET ALL PRODUCTS FOR DROPDOWN =====
$products = $conn->query("SELECT product_id, product_name, price FROM products ORDER BY product_name");

// ===== STATUS CONFIGURATION =====
$statusConfig = [
    'completed' => ['badge' => 'status-completed', 'icon' => 'bi-check-circle-fill'],
    'pending' => ['badge' => 'status-pending', 'icon' => 'bi-clock-fill'],
    'processing' => ['badge' => 'status-processing', 'icon' => 'bi-arrow-repeat'],
    'cancelled' => ['badge' => 'status-cancelled', 'icon' => 'bi-x-circle-fill'],
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = $_POST['customer_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $status = $_POST['status'] ?? 'pending';
    $total_amount = floatval($_POST['total_amount'] ?? 0);

    $stmt = $conn->prepare("
        UPDATE orders 
        SET customer_name = ?, phone = ?, address = ?, status = ?, total_amount = ?
        WHERE order_id = ?
    ");
    $stmt->bind_param("ssssdi", $customer_name, $phone, $address, $status, $total_amount, $id);

    if ($stmt->execute()) {
        $conn->query("DELETE FROM order_items WHERE order_id = $id");

        if (isset($_POST['products']) && is_array($_POST['products'])) {
            foreach ($_POST['products'] as $product_id => $item) {
                $qty = intval($item['qty'] ?? 0);
                $price = floatval($item['price'] ?? 0);
                if ($qty > 0) {
                    $stmt2 = $conn->prepare("
                        INSERT INTO order_items (order_id, product_id, qty, price) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt2->bind_param("iiid", $id, $product_id, $qty, $price);
                    $stmt2->execute();
                    $stmt2->close();
                }
            }
        }

        $_SESSION['success'] = "Order updated successfully!";
        header("Location: index.php");
        exit();
    } else {
        $_SESSION['error'] = "Failed to update order: " . $conn->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foodies · Edit Order</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap"
        rel="stylesheet" />
    <style>
        /* ---- global reset & base ---- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            display: flex;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
        }

        /* ---- sidebar ---- */
        .sidebar {
            width: 260px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            background: #1a1a2e;
            padding: 28px 20px;
            overflow-y: auto;
            z-index: 1050;
            transition: all 0.25s ease;
        }

        .sidebar .logo {
            text-align: center;
            padding: 15px 0 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            margin: 0 20px 15px;
        }

        .sidebar .logo h3 {
            font-size: 22px;
            font-weight: 800;
            color: #fff;
        }

        .sidebar .logo h3 span {
            color: #e94560;
        }

        .sidebar .logo small {
            color: rgba(255, 255, 255, 0.4);
            font-size: 12px;
            display: block;
            margin-top: 2px;
        }

        .sidebar .nav-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: rgba(255, 255, 255, 0.3);
            padding: 15px 25px 8px;
            font-weight: 600;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            color: #b0b0c8;
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 6px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .sidebar a i {
            font-size: 1.2rem;
            width: 26px;
        }

        .sidebar a:hover {
            background: rgba(99, 102, 241, 0.18);
            color: #fff;
            transform: translateX(6px);
        }

        .sidebar a.active {
            background: rgba(99, 102, 241, 0.18);
            color: #fff;
        }

        .sidebar a .badge {
            background: #e94560;
            color: white;
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 50px;
            margin-left: auto;
        }

        .sidebar hr {
            border: none;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            margin: 15px 20px;
        }

        .sidebar .logout-btn {
            margin-top: 40px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            justify-content: center;
            transition: all 0.25s ease;
            text-align: center;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar .logout-btn:hover {
            background: #b91c1c;
            transform: translateX(6px);
            color: white;
        }

        /* ---- main content ---- */
        .main {
            margin-left: 260px;
            padding: 32px 38px;
            min-height: 100vh;
            flex: 1;
        }

        /* ---- header ---- */
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-section h2 {
            font-weight: 700;
            color: #1a1a2e;
            font-size: 1.9rem;
        }

        .header-section h2 span {
            color: #e94560;
        }

        .header-section p {
            color: #6b7280;
            font-weight: 400;
            margin-bottom: 0;
        }

        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 40px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-back:hover {
            background: #5a6268;
            transform: translateY(-2px);
            color: white;
        }

        /* ---- form ---- */
        .form-container {
            background: white;
            padding: 30px 35px;
            border-radius: 20px;
            border: 1px solid #edf0f5;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: #1a1a2e;
            margin-bottom: 6px;
        }

        .form-group label .required {
            color: #e94560;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #e5e9f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #f9fafc;
            font-family: 'Inter', sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #6366f1;
            background: white;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #9ca3af;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            align-items: end;
        }

        /* ---- status badge ---- */
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .status-badge i {
            margin-right: 5px;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
            background: #cce5ff;
            color: #004085;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        /* ---- items table ---- */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .items-table th {
            background: #f9fafc;
            padding: 10px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 12px;
            color: #4b5563;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #edf0f5;
        }

        .items-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f3f5f9;
            vertical-align: middle;
        }

        .items-table tbody tr:hover {
            background: #fafbfe;
        }

        .items-table .product-name {
            font-weight: 600;
            color: #1a1a2e;
        }

        .items-table .form-control {
            border: 1.5px solid #e5e9f0;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 13px;
            background: #f9fafc;
            font-family: 'Inter', sans-serif;
        }

        .items-table .form-control:focus {
            outline: none;
            border-color: #6366f1;
            background: white;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .item-subtotal {
            font-weight: 600;
            color: #10b981;
        }

        .btn-remove {
            background: #fef2f2;
            color: #991b1b;
            border: none;
            padding: 6px 10px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-remove:hover {
            background: #dc2626;
            color: white;
        }

        .add-item-btn {
            background: #eef2ff;
            color: #6366f1;
            border: 2px dashed #6366f1;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            width: 100%;
        }

        .add-item-btn:hover {
            background: #6366f1;
            color: white;
        }

        /* ---- button ---- */
        .btn-submit {
            background: #6366f1;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-submit:hover {
            background: #4f46e5;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.3);
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }

        .btn-cancel:hover {
            background: #5a6268;
            transform: translateY(-2px);
            color: white;
        }

        /* ---- alert ---- */
        .alert-custom {
            border-radius: 12px;
            border: none;
            padding: 12px 16px;
            font-size: 14px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-danger-custom {
            background: #fef2f2;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-success-custom {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        /* ---- no items ---- */
        .no-items {
            text-align: center;
            padding: 30px;
            color: #9ca3af;
        }

        .no-items i {
            font-size: 30px;
            display: block;
            margin-bottom: 10px;
        }

        /* ---- responsive ---- */
        @media (max-width: 992px) {
            .sidebar {
                width: 220px;
                padding: 20px 14px;
            }

            .main {
                margin-left: 220px;
                padding: 24px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 16px;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }

            .header-section {
                flex-direction: column;
                align-items: flex-start;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-row-3 {
                grid-template-columns: 1fr 1fr;
            }

            .form-container {
                padding: 20px;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                position: fixed;
                width: 280px;
                height: 100vh;
                transform: translateX(-100%);
                padding: 20px;
                z-index: 9999;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main {
                padding: 15px;
                margin-left: 0;
                padding-top: 70px;
            }

            .toggle-btn {
                display: block !important;
            }

            .form-row-3 {
                grid-template-columns: 1fr;
            }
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
            z-index: 10000;
            transition: all 0.3s ease;
        }

        .toggle-btn:hover {
            background: #6366f1;
        }
    </style>
</head>

<body>

    <!-- ===== TOGGLE BUTTON (Mobile) ===== -->
    <button class="toggle-btn" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar" id="sidebar">
        <div class="logo">
            <h3> <span>Restaurant</span></h3>
            <small>Admin Dashboard</small>
        </div>

        <div class="nav-label">Main Menu</div>

        <a href="/Restaurant-Food/Restaurant_Food/admin/dashboard.php">
            <i class="bi bi-grid"></i> <span>Dashboard</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/orders/index.php" class="active">
            <i class="bi bi-bag"></i> <span>Orders</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/payments/index.php">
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

        <div class="nav-label">Management</div>

        <a href="/Restaurant-Food/Restaurant_Food/admin/reservations/index.php">
            <i class="bi bi-calendar-check"></i> <span>Reservations</span>
        </a>

        <hr>

        <div class="nav-label">System</div>

        <a href="/Restaurant-Food/Restaurant_Food/auth/logout.php" class="logout-btn">
            <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
        </a>
    </div>

    <!-- ===== MAIN ===== -->
    <div class="main">

        <!-- ===== HEADER ===== -->
        <div class="header-section">
            <div>
                <h2>Edit <span>Order</span></h2>
                <p class="mb-0">Order #<?= str_pad($order['order_id'], 4, '0', STR_PAD_LEFT) ?></p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="view.php?id=<?= $order['order_id'] ?>" class="btn-back">
                    <i class="bi bi-eye"></i> View
                </a>
                <a href="index.php" class="btn-back">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>
        </div>

        <!-- ===== ALERT MESSAGES ===== -->
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert-custom alert-danger-custom">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= $_SESSION['error'] ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-custom alert-success-custom">
                <i class="bi bi-check-circle-fill"></i>
                <?= $_SESSION['success'] ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <!-- ===== FORM ===== -->
        <div class="form-container">
            <form method="POST" action="" id="orderForm">

                <!-- ===== ORDER INFO ===== -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="customer_name">Customer Name <span class="required">*</span></label>
                        <input type="text" name="customer_name" id="customer_name"
                            value="<?= htmlspecialchars($order['customer_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="text" name="phone" id="phone"
                            value="<?= htmlspecialchars($order['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea name="address" id="address"
                        rows="2"><?= htmlspecialchars($order['address'] ?? '') ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status">
                            <option value="pending" <?= ($order['status'] ?? '') == 'pending' ? 'selected' : '' ?>>Pending
                            </option>
                            <option value="processing" <?= ($order['status'] ?? '') == 'processing' ? 'selected' : '' ?>>
                                Processing</option>
                            <option value="completed" <?= ($order['status'] ?? '') == 'completed' ? 'selected' : '' ?>>
                                Completed</option>
                            <option value="cancelled" <?= ($order['status'] ?? '') == 'cancelled' ? 'selected' : '' ?>>
                                Cancelled</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="total_amount">Total Amount ($) <span class="required">*</span></label>
                        <input type="number" step="0.01" name="total_amount" id="total_amount"
                            value="<?= number_format($order['total_amount'] ?? 0, 2) ?>" required>
                    </div>
                </div>

                <!-- ===== ORDER ITEMS ===== -->
                <h4 style="margin: 25px 0 15px; color: #1a1a2e;">
                    <i class="bi bi-list-ul me-2"></i> Order Items
                </h4>

                <div class="table-responsive">
                    <table class="items-table" id="itemsTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Subtotal</th>
                                <th style="width: 50px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="itemsBody">
                            <?php if ($items && $items->num_rows > 0): ?>
                                <?php $counter = 1; ?>
                                <?php while ($item = $items->fetch_assoc()): ?>
                                    <tr class="item-row">
                                        <td><?= $counter++ ?></td>
                                        <td>
                                            <input type="hidden" name="products[<?= $item['product_id'] ?>][product_id]"
                                                value="<?= $item['product_id'] ?>">
                                            <span
                                                class="product-name"><?= htmlspecialchars($item['product_name'] ?? 'Unknown') ?></span>
                                        </td>
                                        <td>
                                            <input type="number" name="products[<?= $item['product_id'] ?>][qty]"
                                                class="form-control" style="width: 70px; display: inline-block;"
                                                value="<?= $item['qty'] ?>" min="1" required>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="products[<?= $item['product_id'] ?>][price]"
                                                class="form-control" style="width: 100px; display: inline-block;"
                                                value="<?= number_format($item['price'] ?? 0, 2) ?>" min="0" required>
                                        </td>
                                        <td class="item-subtotal">
                                            $<?= number_format(($item['price'] ?? 0) * ($item['qty'] ?? 0), 2) ?>
                                        </td>
                                        <td>
                                            <button type="button" class="btn-remove remove-item">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr id="noItemsRow">
                                    <td colspan="6" class="no-items">
                                        <i class="bi bi-inbox"></i>
                                        No items in this order
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6">
                                    <button type="button" class="add-item-btn" onclick="addItemRow()">
                                        <i class="bi bi-plus-circle me-1"></i> Add Item
                                    </button>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- ===== SUBMIT ===== -->
                <div style="margin-top: 25px; display: flex; gap: 15px; flex-wrap: wrap;">
                    <button type="submit" class="btn-submit">
                        <i class="bi bi-check-circle"></i> Update Order
                    </button>
                    <a href="index.php" class="btn-cancel">
                        <i class="bi bi-x-circle"></i> Cancel
                    </a>
                </div>

            </form>
        </div>

    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
        }

        document.addEventListener('click', function (event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.querySelector('.toggle-btn');
            if (sidebar && toggleBtn) {
                const isClickInsideSidebar = sidebar.contains(event.target);
                const isClickOnToggle = toggleBtn.contains(event.target);
                if (!isClickInsideSidebar && !isClickOnToggle && window.innerWidth <= 480) {
                    sidebar.classList.remove('open');
                }
            }
        });

        // ===== ADD ITEM ROW =====
        let itemCounter = <?= $items ? $items->num_rows : 0 ?>;

        function addItemRow() {
            const products = <?= json_encode($products ? $products->fetch_all(MYSQLI_ASSOC) : []) ?>;
            const tbody = document.getElementById('itemsBody');
            const noItemsRow = document.getElementById('noItemsRow');

            if (noItemsRow) noItemsRow.remove();

            itemCounter++;
            const row = document.createElement('tr');
            row.className = 'item-row';
            row.innerHTML = `
                <td>${itemCounter}</td>
                <td>
                    <select name="products[new_${itemCounter}][product_id]" class="form-control" style="width: 100%;" required>
                        <option value="">Select Product</option>
                        ${products.map(p => `<option value="${p.product_id}" data-price="${p.price}">${p.product_name}</option>`).join('')}
                    </select>
                </td>
                <td>
                    <input type="number" name="products[new_${itemCounter}][qty]" class="form-control" style="width: 70px; display: inline-block;" value="1" min="1" required>
                </td>
                <td>
                    <input type="number" step="0.01" name="products[new_${itemCounter}][price]" class="form-control" style="width: 100px; display: inline-block;" value="0.00" min="0" required>
                </td>
                <td class="item-subtotal">$0.00</td>
                <td>
                    <button type="button" class="btn-remove remove-item">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;

            const select = row.querySelector('select');
            const priceInput = row.querySelector('input[name*="[price]"]');
            select.addEventListener('change', function () {
                const selected = this.options[this.selectedIndex];
                if (selected && selected.dataset.price) {
                    priceInput.value = parseFloat(selected.dataset.price).toFixed(2);
                    updateSubtotal(row);
                }
            });

            const qtyInput = row.querySelector('input[name*="[qty]"]');
            qtyInput.addEventListener('input', function () { updateSubtotal(row); });
            priceInput.addEventListener('input', function () { updateSubtotal(row); });

            tbody.appendChild(row);
            updateTotal();
        }

        // ===== REMOVE ITEM =====
        function removeItem(btn) {
            const row = btn.closest('tr');
            const tbody = document.getElementById('itemsBody');
            if (tbody.children.length <= 1) {
                tbody.innerHTML = `
                    <tr id="noItemsRow">
                        <td colspan="6" class="no-items">
                            <i class="bi bi-inbox"></i>
                            No items in this order
                        </td>
                    </tr>
                `;
                itemCounter = 0;
            } else {
                row.remove();
            }
            updateTotal();
        }

        // ===== UPDATE SUBTOTAL =====
        function updateSubtotal(row) {
            const qty = parseInt(row.querySelector('input[name*="[qty]"]')?.value || 0);
            const price = parseFloat(row.querySelector('input[name*="[price]"]')?.value || 0);
            const subtotal = qty * price;
            const subtotalCell = row.querySelector('.item-subtotal');
            if (subtotalCell) {
                subtotalCell.textContent = '$' + subtotal.toFixed(2);
            }
            updateTotal();
        }

        // ===== UPDATE TOTAL =====
        function updateTotal() {
            const subtotals = document.querySelectorAll('.item-subtotal');
            let total = 0;
            subtotals.forEach(el => {
                const val = parseFloat(el.textContent.replace('$', '')) || 0;
                total += val;
            });
            const totalInput = document.getElementById('total_amount');
            if (totalInput) {
                totalInput.value = total.toFixed(2);
            }
        }

        // ===== INITIALIZE =====
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.item-row').forEach(row => {
                updateSubtotal(row);
            });

            document.querySelectorAll('.remove-item').forEach(btn => {
                btn.addEventListener('click', function () {
                    removeItem(this);
                });
            });
        });
    </script>

</body>
</html>