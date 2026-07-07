<?php
session_start();
require_once "../../config/db.php";

// ===== DATE FILTER =====
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$report_type = isset($_GET['type']) ? $_GET['type'] : 'sales';

// ===== SUMMARY STATS =====
// Total Orders
$totalOrdersQuery = $conn->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'");
$totalOrders = $totalOrdersQuery ? $totalOrdersQuery->fetch_assoc()['total'] : 0;

// Total Revenue
$revenueQuery = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date' AND status = 'completed'");
$totalRevenue = $revenueQuery ? $revenueQuery->fetch_assoc()['total'] ?? 0 : 0;

// Total Customers
$customersQuery = $conn->query("SELECT COUNT(DISTINCT customer_id) as total FROM orders WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'");
$totalCustomers = $customersQuery ? $customersQuery->fetch_assoc()['total'] : 0;

// Total Payments
$paymentsQuery = $conn->query("SELECT COUNT(*) as total FROM payments WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'");
$totalPayments = $paymentsQuery ? $paymentsQuery->fetch_assoc()['total'] : 0;

// ===== REPORTS DATA =====
$reports = [];

// Sales Report
if ($report_type == 'sales' || $report_type == 'all') {
    $salesQuery = $conn->query("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as orders,
            SUM(total_amount) as revenue,
            AVG(total_amount) as avg_order
        FROM orders 
        WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
        GROUP BY DATE(created_at)
        ORDER BY date DESC
    ");
    $salesReport = $salesQuery ? $salesQuery->fetch_all(MYSQLI_ASSOC) : [];
}

// Order Status Report
$statusQuery = $conn->query("
    SELECT 
        status,
        COUNT(*) as count,
        SUM(total_amount) as total
    FROM orders 
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY status
");
$statusReport = $statusQuery ? $statusQuery->fetch_all(MYSQLI_ASSOC) : [];

// Payment Method Report
$paymentMethodQuery = $conn->query("
    SELECT 
        method,
        COUNT(*) as count,
        SUM(amount) as total
    FROM payments 
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY method
");
$paymentMethodReport = $paymentMethodQuery ? $paymentMethodQuery->fetch_all(MYSQLI_ASSOC) : [];

// Top Products
$topProductsQuery = $conn->query("
    SELECT 
        p.product_name,
        SUM(oi.qty) as total_sold,
        SUM(oi.qty * oi.price) as revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    JOIN orders o ON oi.order_id = o.order_id
    WHERE DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY oi.product_id
    ORDER BY total_sold DESC
    LIMIT 10
");
$topProducts = $topProductsQuery ? $topProductsQuery->fetch_all(MYSQLI_ASSOC) : [];

// Daily Revenue Trend
$trendQuery = $conn->query("
    SELECT 
        DATE(created_at) as date,
        SUM(total_amount) as revenue,
        COUNT(*) as orders
    FROM orders 
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");
$trendData = $trendQuery ? $trendQuery->fetch_all(MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Restaurant Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        /* ===== RESET & BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            display: flex;
            font-family: 'Inter', sans-serif;
            background: #f5f7fb;
            min-height: 100vh;
        }

        /* ===== SIDEBAR ===== */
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
            gap: 12px;
            padding: 10px 22px;
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 14px;
            border-left: 3px solid transparent;
            margin: 2px 10px;
            border-radius: 8px;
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

        .sidebar a i {
            font-size: 18px;
            width: 22px;
            text-align: center;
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
            color: #e94560;
            margin-top: 10px;
        }

        .sidebar .logout-btn:hover {
            background: rgba(233, 69, 96, 0.15);
            border-left-color: #e94560;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: 260px;
            padding: 30px 35px;
            flex: 1;
            min-height: 100vh;
            width: calc(100% - 260px);
        }

        /* ===== HEADER ===== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 800;
            color: #1a1a2e;
        }

        .page-header h1 span {
            color: #e94560;
        }

        .page-header p {
            color: #6b7280;
            font-size: 14px;
            margin-top: 4px;
        }

        /* ===== FILTERS ===== */
        .filter-bar {
            background: white;
            padding: 20px 24px;
            border-radius: 16px;
            border: 1px solid #e8ecf1;
            margin-bottom: 25px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filter-group label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-group input,
        .filter-group select {
            padding: 8px 14px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-size: 14px;
            background: #f9fafb;
            transition: all 0.3s ease;
            min-width: 150px;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #e94560;
            box-shadow: 0 0 0 3px rgba(233, 69, 96, 0.1);
            background: white;
        }

        .btn-filter {
            background: #e94560;
            color: white;
            border: none;
            padding: 8px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            height: 42px;
        }

        .btn-filter:hover {
            background: #c73652;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(233, 69, 96, 0.3);
        }

        .btn-reset {
            background: #6c757d;
            color: white;
            border: none;
            padding: 8px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            height: 42px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .btn-reset:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        /* ===== STATS CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px 24px;
            border-radius: 16px;
            border: 1px solid #e8ecf1;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
        }

        .stat-card .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .stat-card .stat-icon.blue {
            background: #eef2ff;
            color: #6366f1;
        }

        .stat-card .stat-icon.green {
            background: #ecfdf5;
            color: #10b981;
        }

        .stat-card .stat-icon.yellow {
            background: #fffbeb;
            color: #f59e0b;
        }

        .stat-card .stat-icon.pink {
            background: #fef2f2;
            color: #ef4444;
        }

        .stat-card .stat-info {
            flex: 1;
        }

        .stat-card .stat-number {
            font-size: 24px;
            font-weight: 700;
            color: #1a1a2e;
            line-height: 1.2;
        }

        .stat-card .stat-label {
            font-size: 13px;
            color: #6b7280;
            font-weight: 500;
        }

        .stat-card .stat-change {
            font-size: 12px;
            font-weight: 600;
            padding: 2px 10px;
            border-radius: 50px;
            margin-top: 4px;
            display: inline-block;
        }

        .stat-change.up {
            background: #d1fae5;
            color: #065f46;
        }

        .stat-change.down {
            background: #fee2e2;
            color: #991b1b;
        }

        /* ===== REPORT CARDS ===== */
        .report-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        @media (max-width: 992px) {
            .report-grid {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e8ecf1;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.06);
        }

        .card-header {
            padding: 18px 24px;
            border-bottom: 1px solid #e8ecf1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .card-header h5 {
            font-size: 16px;
            font-weight: 700;
            color: #1a1a2e;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-header h5 i {
            color: #e94560;
        }

        .card-header .badge-count {
            background: #eef2ff;
            color: #6366f1;
            padding: 4px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }

        .card-body {
            padding: 20px 24px;
        }

        /* ===== TABLE ===== */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        table thead th {
            background: #f8fafc;
            color: #6b7280;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 14px;
            border-bottom: 2px solid #e8ecf1;
            text-align: left;
        }

        table tbody td {
            padding: 10px 14px;
            border-bottom: 1px solid #f1f3f5;
            vertical-align: middle;
            color: #1a1a2e;
        }

        table tbody tr:hover {
            background: #f8fafc;
        }

        table tbody tr:last-child td {
            border-bottom: none;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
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

        .payment-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
            background: #e8ecf1;
            color: #4b5563;
        }

        .rank-badge {
            display: inline-block;
            width: 24px;
            height: 24px;
            line-height: 24px;
            text-align: center;
            border-radius: 50%;
            font-size: 12px;
            font-weight: 700;
        }

        .rank-1 {
            background: #fef3c7;
            color: #d97706;
        }

        .rank-2 {
            background: #e5e7eb;
            color: #6b7280;
        }

        .rank-3 {
            background: #fed7aa;
            color: #b45309;
        }

        .rank-other {
            background: #f3f4f6;
            color: #6b7280;
        }

        /* ===== TOGGLE BUTTON ===== */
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
            transition: all 0.3s ease;
        }

        .toggle-btn:hover {
            background: #e94560;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 10px 0;
            }

            .sidebar .logo h3 {
                font-size: 14px;
            }

            .sidebar .logo small {
                display: none;
            }

            .sidebar .nav-label {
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
                font-size: 20px;
                margin: 0;
            }

            .sidebar a .badge {
                display: none;
            }

            .sidebar hr {
                margin: 10px 5px;
            }

            .main-content {
                margin-left: 70px;
                padding: 15px;
                width: calc(100% - 70px);
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }

            .filter-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-group input,
            .filter-group select {
                min-width: 100%;
            }

            .report-grid {
                grid-template-columns: 1fr;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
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

            .sidebar .logo h3 {
                font-size: 20px;
            }

            .sidebar .logo small {
                display: block;
            }

            .sidebar .nav-label {
                display: block;
            }

            .sidebar a .badge {
                display: inline;
            }

            .main-content {
                margin-left: 0;
                padding-top: 70px;
                padding: 70px 15px 15px;
                width: 100%;
            }

            .toggle-btn {
                display: block !important;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <!-- ===== TOGGLE BUTTON ===== -->
    <button class="toggle-btn" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar">
        <div class="logo">
            <h3><span>Restaurant</span></h3>
            <small>Admin Dashboard</small>
        </div>

        <div class="nav-label">Main Menu</div>

        <a href="/Restaurant-Food/Restaurant_Food/admin/dashboard.php">
            <i class="bi bi-grid"></i> <span>Dashboard</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/orders/index.php">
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

        <a href="/Restaurant-Food/Restaurant_Food/admin/reviews/index.php">
            <i class="bi bi-star"></i> <span>Reviews</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/Report/index.php" class="active">
            <i class="bi bi-file-earmark-text"></i> <span>Reports</span>
        </a>

        <hr>

        <div class="nav-label">System</div>

        <a href="/Restaurant-Food/Restaurant_Food/admin/settings/index.php">
            <i class="bi bi-gear"></i> <span>Settings</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/auth/logout.php" class="logout-btn">
            <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
        </a>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- ===== HEADER ===== -->
        <div class="page-header">
            <div>
                <h1><span>Reports</span> & Analytics</h1>
                <p>View detailed reports and analytics for your restaurant</p>
            </div>
        </div>

        <!-- ===== FILTERS ===== -->
        <div class="filter-bar">
            <form method="GET" action=""
                style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; width: 100%;">
                <div class="filter-group">
                    <label><i class="bi bi-calendar me-1"></i>Start Date</label>
                    <input type="date" name="start_date" value="<?= $start_date ?>">
                </div>
                <div class="filter-group">
                    <label><i class="bi bi-calendar me-1"></i>End Date</label>
                    <input type="date" name="end_date" value="<?= $end_date ?>">
                </div>
                <div class="filter-group">
                    <label><i class="bi bi-file-earmark me-1"></i>Report Type</label>
                    <select name="type">
                        <option value="sales" <?= $report_type == 'sales' ? 'selected' : '' ?>>Sales Report</option>
                        <option value="orders" <?= $report_type == 'orders' ? 'selected' : '' ?>>Orders Report</option>
                        <option value="payments" <?= $report_type == 'payments' ? 'selected' : '' ?>>Payments Report
                        </option>
                        <option value="products" <?= $report_type == 'products' ? 'selected' : '' ?>>Products Report
                        </option>
                    </select>
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn-filter">
                        <i class="bi bi-funnel me-1"></i> Apply Filter
                    </button>
                </div>
                <div class="filter-group">
                    <a href="?start_date=<?= date('Y-m-01') ?>&end_date=<?= date('Y-m-d') ?>&type=sales"
                        class="btn-reset">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- ===== STATS ===== -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="bi bi-receipt"></i></div>
                <div class="stat-info">
                    <div class="stat-number"><?= number_format($totalOrders) ?></div>
                    <div class="stat-label">Total Orders</div>
                    <span class="stat-change up"><i class="bi bi-arrow-up"></i> 12%</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="bi bi-currency-dollar"></i></div>
                <div class="stat-info">
                    <div class="stat-number">$<?= number_format($totalRevenue, 2) ?></div>
                    <div class="stat-label">Total Revenue</div>
                    <span class="stat-change up"><i class="bi bi-arrow-up"></i> 8%</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon yellow"><i class="bi bi-people"></i></div>
                <div class="stat-info">
                    <div class="stat-number"><?= number_format($totalCustomers) ?></div>
                    <div class="stat-label">Customers</div>
                    <span class="stat-change up"><i class="bi bi-arrow-up"></i> 5%</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon pink"><i class="bi bi-credit-card"></i></div>
                <div class="stat-info">
                    <div class="stat-number"><?= number_format($totalPayments) ?></div>
                    <div class="stat-label">Payments</div>
                    <span class="stat-change down"><i class="bi bi-arrow-down"></i> 2%</span>
                </div>
            </div>
        </div>

        <!-- ===== REPORT GRID ===== -->
        <div class="report-grid">

            <!-- ===== ORDER STATUS REPORT ===== -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-pie-chart"></i>Order Status</h5>
                    <span class="badge-count">
                        <?= count($statusReport) ?> statuses
                    </span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Count</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($statusReport)): ?>
                                    <?php foreach ($statusReport as $row): ?>
                                        <tr>
                                            <td>
                                                <span class="status-badge status-<?= strtolower($row['status']) ?>">
                                                    <?= ucfirst($row['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= number_format($row['count']) ?>
                                            </td>
                                            <td>$<?= number_format($row['total'] ?? 0, 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" style="text-align:center; padding:20px; color:#999;">No data
                                            available</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ===== PAYMENT METHOD REPORT ===== -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-credit-card"></i>Payment Methods</h5>
                    <span class="badge-count">
                        <?= count($paymentMethodReport) ?> methods
                    </span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Method</th>
                                    <th>Count</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($paymentMethodReport)): ?>
                                    <?php foreach ($paymentMethodReport as $row): ?>
                                        <tr>
                                            <td>
                                                <span class="payment-badge">
                                                    <i class="bi bi-credit-card me-1"></i>
                                                    <?= htmlspecialchars($row['method'] ?? 'N/A') ?>
                                                </span>
                                            </td>
                                            <td><?= number_format($row['count']) ?></td>
                                            <td>$<?= number_format($row['total'] ?? 0, 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" style="text-align:center; padding:20px; color:#999;">No data
                                            available</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <!-- ===== TOP PRODUCTS ===== -->
        <div class="card" style="margin-bottom:25px;">
            <div class="card-header">
                <h5><i class="bi bi-trophy"></i>Top Selling Products</h5>
                <span class="badge-count">Top 10</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:50px;">Rank</th>
                                <th>Product</th>
                                <th style="text-align:center;">Sold</th>
                                <th style="text-align:right;">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($topProducts)): ?>
                                <?php $i = 1; ?>
                                <?php foreach ($topProducts as $row): ?>
                                    <tr>
                                        <td>
                                            <span class="rank-badge <?= $i <= 3 ? 'rank-' . $i : 'rank-other' ?>">
                                                <?= $i ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($row['product_name']) ?></td>
                                        <td style="text-align:center;"><?= number_format($row['total_sold']) ?></td>
                                        <td style="text-align:right; font-weight:600;">
                                            $<?= number_format($row['revenue'] ?? 0, 2) ?>
                                        </td>
                                    </tr>
                                    <?php $i++; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; padding:20px; color:#999;">No data available
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ===== DAILY TREND ===== -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-graph-up"></i>Daily Revenue Trend</h5>
                <span class="badge-count">
                    <?= count($trendData) ?> days
                </span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th style="text-align:center;">Orders</th>
                                <th style="text-align:right;">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($trendData)): ?>
                                <?php foreach ($trendData as $row): ?>
                                    <tr>
                                        <td><?= date('M d, Y', strtotime($row['date'])) ?></td>
                                        <td style="text-align:center;"><?= number_format($row['orders']) ?></td>
                                        <td style="text-align:right; font-weight:600;">
                                            $<?= number_format($row['revenue'] ?? 0, 2) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align:center; padding:20px; color:#999;">No data available
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }

        document.addEventListener('click', function (event) {
            const sidebar = document.querySelector('.sidebar');
            const toggleBtn = document.querySelector('.toggle-btn');
            if (sidebar && toggleBtn) {
                const isClickInsideSidebar = sidebar.contains(event.target);
                const isClickOnToggle = toggleBtn.contains(event.target);
                if (!isClickInsideSidebar && !isClickOnToggle && window.innerWidth <= 480) {
                    sidebar.classList.remove('open');
                }
            }
        });
    </script>

</body>
</html>