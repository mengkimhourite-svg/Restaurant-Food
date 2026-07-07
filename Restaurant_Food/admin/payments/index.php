<?php
session_start();
require_once "../../config/db.php";

// ===== QUERY PAYMENTS FROM VIEW =====
$payments = $conn->query("SELECT * FROM payments_view ORDER BY payment_id DESC");

if (!$payments) {
    die("❌ Query Error: " . $conn->error);
}

$totalPayments = $payments->num_rows;

// ===== COUNT BY STATUS =====
$statusCounts = [];
$statusQuery = $conn->query("SELECT payment_status, COUNT(*) as count FROM payments_view GROUP BY payment_status");
if ($statusQuery) {
    while ($row = $statusQuery->fetch_assoc()) {
        $statusCounts[$row['payment_status']] = $row['count'];
    }
}

$completed = $statusCounts['Completed'] ?? 0;
$pending = $statusCounts['Pending'] ?? 0;
$cancelled = $statusCounts['Cancelled'] ?? 0;
$processing = $statusCounts['Processing'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foodies · Payments</title>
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
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f4f6f9;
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

        .sidebar h4 {
            color: #818cf8;
            font-weight: 700;
            letter-spacing: -0.3px;
            margin-bottom: 32px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 1.3rem;
        }

        .sidebar h4 i {
            color: #818cf8;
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

        .header-section p {
            color: #6b7280;
            font-weight: 400;
            margin-bottom: 0;
        }

        .btn-add {
            background: #6366f1;
            color: #fff;
            border: none;
            padding: 15px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.25);
            text-decoration: none;
        }

        .btn-add:hover {
            background: #4f46e5;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.35);
            color: white;
        }

        /* ---- stat cards ---- */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px 24px;
            border: 1px solid #edf0f5;
            transition: all 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.06);
        }

        .stat-card .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: #111827;
        }

        .stat-card .stat-label {
            font-size: 14px;
            color: #6b7280;
            font-weight: 500;
        }

        .stat-card .stat-icon {
            font-size: 22px;
            margin-bottom: 8px;
            display: inline-block;
        }

        .stat-card .stat-icon.blue {
            color: #6366f1;
        }

        .stat-card .stat-icon.green {
            color: #10b981;
        }

        .stat-card .stat-icon.yellow {
            color: #f59e0b;
        }

        .stat-card .stat-icon.red {
            color: #ef4444;
        }

        /* ---- table card ---- */
        .table-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #edf0f5;
            overflow: hidden;
        }

        .table-card .card-header {
            background: white;
            border-bottom: 1px solid #edf0f5;
            padding: 18px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .table-card .card-header .left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .table-card .card-header h5 {
            font-weight: 600;
            color: #1a1a2e;
            margin: 0;
        }

        .badge-total {
            background: #eef2ff;
            color: #6366f1;
            padding: 4px 16px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 600;
        }

        /* ---- search box ---- */
        .search-box {
            position: relative;
            width: 240px;
        }

        .search-box input {
            width: 100%;
            padding: 8px 16px 8px 40px;
            border: 1px solid #e5e9f0;
            border-radius: 40px;
            font-size: 0.85rem;
            background: #f9fafc;
            transition: all 0.2s;
        }

        .search-box input:focus {
            outline: none;
            border-color: #6366f1;
            background: white;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
        }

        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        /* ---- table ---- */
        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
            margin: 0;
        }

        .table thead th {
            background: #f9fafc;
            color: #4b5563;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 14px 16px;
            border-bottom: 1px solid #edf0f5;
            text-align: left;
        }

        .table tbody td {
            padding: 14px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f3f5f9;
            text-align: left;
        }

        .table tbody tr:hover {
            background: #fafbfe;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        /* ---- badges ---- */
        .badge-status {
            padding: 4px 14px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-status.completed {
            background: #d4edda;
            color: #155724;
        }

        .badge-status.pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-status.processing {
            background: #cce5ff;
            color: #004085;
        }

        .badge-status.cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-method {
            padding: 4px 14px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.75rem;
            display: inline-block;
            background: #f3f5f9;
            color: #4b5563;
        }

        .badge-method.cash {
            background: #d4edda;
            color: #155724;
        }

        .badge-method.card {
            background: #cce5ff;
            color: #004085;
        }

        .badge-method.bank {
            background: #fff3cd;
            color: #856404;
        }

        .badge-method.mobile {
            background: #f8d7da;
            color: #721c24;
        }

        /* ---- actions ---- */
        .btn-action {
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
            border: none;
            cursor: pointer;
        }

        .btn-action.edit {
            background: #fef3c7;
            color: #92400e;
        }

        .btn-action.edit:hover {
            background: #f59e0b;
            color: white;
        }

        .btn-action.delete {
            background: #fef2f2;
            color: #991b1b;
        }

        .btn-action.delete:hover {
            background: #dc2626;
            color: white;
        }

        .action-links {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        /* ---- order id ---- */
        .order-id {
            font-weight: 700;
            color: #e94560;
        }

        .payment-amount {
            font-weight: 700;
            color: #10b981;
        }

        .customer-info .name {
            font-weight: 600;
            color: #1a1a2e;
        }

        .customer-info .phone {
            color: #6b7280;
            font-size: 0.8rem;
            display: block;
        }

        /* ---- no data ---- */
        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #6b7280;
        }

        .no-data .icon {
            font-size: 48px;
            display: block;
            margin-bottom: 10px;
            color: #d1d5db;
        }

        /* ---- alert ---- */
        .alert-custom {
            border-radius: 16px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 20px;
        }

        .alert-success-custom {
            background: #d4edda;
            color: #155724;
        }

        .alert-danger-custom {
            background: #f8d7da;
            color: #721c24;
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

            .stats-row {
                grid-template-columns: repeat(2, 1fr);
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

            .search-box {
                width: 100%;
            }

            .header-section {
                flex-direction: column;
                align-items: flex-start;
            }

            .table-card .card-header {
                flex-direction: column;
                align-items: stretch;
            }

            .stats-row {
                grid-template-columns: repeat(2, 1fr);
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
            }

            .toggle-btn {
                display: block !important;
            }

            .stats-row {
                grid-template-columns: 1fr;
            }

            .table thead th,
            .table tbody td {
                padding: 10px 12px;
                font-size: 0.8rem;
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
        <h4><i class="bi bi-egg-fried me-2"></i>Foodies</h4>
        <a href="/Restaurant-Food/Restaurant_Food/admin/dashboard.php">
            <i class="bi bi-grid"></i> Dashboard
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/orders/index.php">
            <i class="bi bi-bag"></i> Orders
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/payments/index.php" class="active">
            <i class="bi bi-credit-card"></i> Payments
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/categories/index.php">
            <i class="bi bi-tags"></i> Categories
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/products/index.php">
            <i class="bi bi-box"></i> Products
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/customers/index.php">
            <i class="bi bi-people"></i> Customers
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/reservations/index.php">
            <i class="bi bi-calendar-check"></i> Reservations
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/reviews/index.php">
            <i class="bi bi-star"></i> Reviews
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/reports/index.php">
            <i class="bi bi-bar-chart"></i> Reports
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/settings/index.php">
            <i class="bi bi-gear"></i> Settings
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/auth/logout.php" class="logout-btn">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>

    <!-- ===== MAIN ===== -->
    <div class="main">

        <!-- ===== HEADER ===== -->
        <div class="header-section">
            <div>
                <h2>Payments</h2>
                <p class="mb-0">Manage all payment transactions</p>
            </div>
            <a href="add.php" class="btn-add">
                <i class="bi bi-plus-circle"></i> Add Payment
            </a>
        </div>

        <!-- ===== ALERT MESSAGES ===== -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-custom alert-success-custom alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i> <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-custom alert-danger-custom alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle me-2"></i> <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- ===== STATS CARDS ===== -->
        <div class="stats-row">
            <div class="stat-card">
                <span class="stat-icon blue"><i class="bi bi-credit-card"></i></span>
                <div class="stat-number"><?= $totalPayments ?></div>
                <div class="stat-label">Total Payments</div>
            </div>
            <div class="stat-card">
                <span class="stat-icon green"><i class="bi bi-check-circle"></i></span>
                <div class="stat-number"><?= $completed ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <span class="stat-icon yellow"><i class="bi bi-clock-history"></i></span>
                <div class="stat-number"><?= $pending ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <span class="stat-icon red"><i class="bi bi-x-circle"></i></span>
                <div class="stat-number"><?= $cancelled ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>

        <!--table -->
        <div class="table-card">
            <div class="card-header">
                <div class="left">
                    <h5><i class="bi bi-list-ul me-2"></i>Payment List</h5>
                    <span class="badge-total">Total: <?= $totalPayments ?></span>
                </div>
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" placeholder="Search payments..." id="searchInput">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table" id="paymentTable">
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Paid At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($payments && $payments->num_rows > 0): ?>
                            <?php while ($p = $payments->fetch_assoc()):
                                $method_class = 'cash';
                                if ($p['method'] == 'Card')
                                    $method_class = 'card';
                                elseif ($p['method'] == 'Bank Transfer')
                                    $method_class = 'bank';
                                elseif ($p['method'] == 'Mobile Money')
                                    $method_class = 'mobile';

                                $status = $p['payment_status'] ?? $p['status'] ?? 'Pending';
                                $customer_name = $p['customer_name'] ?? $p['customer_full_name'] ?? 'N/A';
                                ?>
                                <tr>
                                    <td class="order-id">#<?= htmlspecialchars($p['payment_id']) ?></td>
                                    <td class="order-id">#<?= htmlspecialchars($p['order_id']) ?></td>
                                    <td class="customer-info">
                                        <span class="name"><?= htmlspecialchars($customer_name) ?></span>
                                        <?php if (!empty($p['customer_phone'])): ?>
                                            <span class="phone">📱 <?= htmlspecialchars($p['customer_phone']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="payment-amount">$<?= number_format($p['amount'], 2) ?></td>
                                    <td>
                                        <span class="badge-method <?= $method_class ?>">
                                            <?= htmlspecialchars($p['method'] ?? 'Cash') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-status <?= strtolower($status) ?>">
                                            <?= htmlspecialchars($status) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= $p['paid_at'] ? date('M d, Y', strtotime($p['paid_at'])) : '—' ?>
                                    </td>
                                    <td>
                                        <div class="action-links">
                                            <a href="edit.php?id=<?= $p['payment_id'] ?>" class="btn-action edit">
                                                <i class="bi bi-pencil"></i> Edit
                                            </a>
                                            <a href="delete.php?id=<?= $p['payment_id'] ?>" class="btn-action delete"
                                                onclick="return confirm('Delete payment #<?= $p['payment_id'] ?>?')">
                                                <i class="bi bi-trash"></i> Delete
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="no-data">
                                    <span class="icon">💳</span>
                                    No Payments Found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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

        // Search filter
        const search = document.getElementById('searchInput');
        if (search) {
            search.addEventListener('keyup', function () {
                const val = this.value.toLowerCase();
                const rows = document.querySelectorAll('#paymentTable tbody tr');
                rows.forEach(row => {
                    const txt = row.textContent.toLowerCase();
                    row.style.display = txt.includes(val) ? '' : 'none';
                });
            });
        }
    </script>

</body>

</html>