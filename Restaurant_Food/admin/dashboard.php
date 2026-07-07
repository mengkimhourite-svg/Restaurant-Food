<?php
session_start();
require_once "../config/db.php";

// ===== PRODUCTS =====
$stmt = $conn->prepare("SELECT * FROM products ORDER BY product_id DESC LIMIT 5");
$stmt->execute();
$result = $stmt->get_result();

// Count products
$countResult = $conn->query("SELECT COUNT(*) as total FROM products");
$totalProducts = $countResult ? $countResult->fetch_assoc()['total'] ?? 0 : 0;
$stmt->close();

// ===== ORDERS =====
$ordersResult = $conn->query("SELECT COUNT(*) as total FROM orders");
$totalOrders = $ordersResult ? $ordersResult->fetch_assoc()['total'] ?? 0 : 0;

// ===== REVENUE =====
$revenueResult = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'completed'");
$totalRevenue = $revenueResult ? $revenueResult->fetch_assoc()['total'] ?? 0 : 0;

// ===== CUSTOMERS =====
$customersResult = $conn->query("SELECT COUNT(*) as total FROM customers");
$totalCustomers = $customersResult ? $customersResult->fetch_assoc()['total'] ?? 0 : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Foodies · Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap"
        rel="stylesheet" />
    <style>
        /* ===== RESET & BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f4f6f9;
            color: #1a1a2e;
        }

        /* ===== SIDEBAR ===== */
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
            transition: transform 0.3s ease;
        }

        .sidebar-brand {
            color: #818cf8;
            font-weight: 700;
            font-size: 1.3rem;
            margin-bottom: 32px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-brand i {
            color: #818cf8;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            color: #b0b0c8;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .sidebar-nav a i {
            font-size: 1.2rem;
            width: 26px;
        }

        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: rgba(99, 102, 241, 0.18);
            color: #fff;
            transform: translateX(6px);
        }

        .sidebar-nav .logout-btn {
            margin-top: 40px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            justify-content: center;
            transition: all 0.25s ease;
        }

        .sidebar-nav .logout-btn:hover {
            background: #b91c1c;
            transform: translateX(6px);
            color: white;
        }

        /* ===== MAIN CONTENT - FULL WIDTH ===== */
        .main-content {
            margin-left: 260px;
            padding: 24px 30px;
            min-height: 100vh;
            max-width: 100%;
        }

        /* ===== HEADER ===== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .page-header h2 {
            font-weight: 700;
            font-size: 1.9rem;
            color: #1a1a2e;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: #fff;
            border: none;
            padding: 15px 40px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
        }

        .btn-primary-custom:hover {
            background: linear-gradient(135deg, #4f46e5, #4338ca);
            transform: translateY(-3px) scale(1.03);
            box-shadow: 0 10px 24px rgba(99, 102, 241, 0.35);
            color: white;
        }

        .btn-primary-custom:active {
            transform: translateY(-1px) scale(0.98);
        }

        /* ===== STAT CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 18px;
            padding: 22px 24px;
            border: 1px solid #edf0f5;
            transition: all 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.06);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 14px;
        }

        .stat-icon.primary {
            background: #eef2ff;
            color: #6366f1;
        }

        .stat-icon.success {
            background: #ecfdf5;
            color: #10b981;
        }

        .stat-icon.warning {
            background: #fffbeb;
            color: #f59e0b;
        }

        .stat-icon.danger {
            background: #fef2f2;
            color: #ef4444;
        }

        .stat-number {
            font-size: 30px;
            font-weight: 700;
            color: #111827;
            line-height: 1.2;
        }

        .stat-label {
            font-size: 14px;
            color: #6b7280;
            font-weight: 500;
        }

        .stat-label .growth {
            color: #10b981;
            font-weight: 600;
        }

        /* ===== TABLE CARD - FULL WIDTH ===== */
        .table-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #edf0f5;
            overflow: hidden;
            width: 100%;
        }

        .table-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 24px;
            border-bottom: 1px solid #edf0f5;
            flex-wrap: wrap;
            gap: 12px;
            background: white;
        }

        .table-card-header .left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .table-card-header h5 {
            font-weight: 600;
            margin: 0;
            font-size: 1.1rem;
        }

        .badge-total {
            background: #eef2ff;
            color: #6366f1;
            padding: 4px 16px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 600;
        }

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

        /* ===== TABLE - FULL WIDTH ===== */
        .table-responsive {
            overflow-x: auto;
            width: 100%;
        }

        .table {
            font-size: 0.9rem;
            margin: 0;
            width: 100%;
            border-collapse: collapse;
        }

        .table thead th {
            background: #f9fafc;
            color: #4b5563;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 16px;
            border-bottom: 1px solid #edf0f5;
            text-align: left;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 12px 16px;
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

        .product-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid #f0f2f6;
            display: block;
        }

        .price {
            color: #10b981;
            font-weight: 700;
        }

        .badge-qty {
            background: #f3f5f9;
            color: #1f2937;
            padding: 4px 14px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.8rem;
            display: inline-block;
        }

        .badge-qty.low {
            background: #fef2f2;
            color: #dc2626;
        }

        .btn-action {
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.2s ease;
            display: inline-block;
            text-decoration: none;
            margin: 0 2px;
        }

        .btn-action.edit {
            background: #eef2ff;
            color: #6366f1;
        }

        .btn-action.edit:hover {
            background: #6366f1;
            color: white;
        }

        .btn-action.delete {
            background: #fef2f2;
            color: #ef4444;
        }

        .btn-action.delete:hover {
            background: #ef4444;
            color: white;
        }

        .table-footer {
            padding: 12px 24px;
            display: flex;
            justify-content: flex-end;
            border-top: 1px solid #edf0f5;
            background: #fafbfc;
            border-radius: 0 0 20px 20px;
        }

        .view-all-link {
            color: #6366f1;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .view-all-link:hover {
            color: #4f46e5;
            text-decoration: underline;
        }

        /* ===== ALERTS ===== */
        .alert-custom {
            border-radius: 16px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 20px;
        }

        .alert-custom.success {
            background: #d4edda;
            color: #155724;
        }

        .alert-custom.error {
            background: #f8d7da;
            color: #721c24;
        }

        /* ===== MOBILE TOGGLE ===== */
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

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .main-content {
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .toggle-btn {
                display: block;
            }

            .main-content {
                margin-left: 0;
                padding: 16px;
                padding-top: 70px;
            }

            .search-box {
                width: 100%;
            }

            .table-card-header {
                flex-direction: column;
                align-items: stretch;
            }

            .page-header {
                flex-direction: column;
                align-items: stretch;
            }

            .page-header .btn-primary-custom {
                justify-content: center;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-number {
                font-size: 24px;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .table thead th,
            .table tbody td {
                padding: 8px 10px;
                font-size: 0.8rem;
            }

            .product-img {
                width: 40px;
                height: 40px;
            }

            .main-content {
                padding: 12px;
                padding-top: 65px;
            }

            .table-card-header {
                padding: 12px 16px;
            }

            .table-footer {
                padding: 10px 16px;
            }
        }
    </style>
</head>

<body>
    <!-- ===== TOGGLE BUTTON (Mobile) ===== -->
    <button class="toggle-btn" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>

    <!-- ===== SIDEBAR ===== -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-egg-fried"></i> Foodies
        </div>
        <nav class="sidebar-nav">
            <a href="/Restaurant-Food/Restaurant_Food/admin/dashboard.php" class="active">
                <i class="bi bi-grid"></i> Dashboard
            </a>
            <a href="/Restaurant-Food/Restaurant_Food/admin/categories/index.php">
                <i class="bi bi-tags"></i> Categories
            </a>
            <a href="/Restaurant-Food/Restaurant_Food/admin/orders/index.php">
                <i class="bi bi-bag"></i> Orders
            </a>
            <a href="/Restaurant-Food/Restaurant_Food/admin/customers/index.php">
                <i class="bi bi-people"></i> Customers
            </a>
            <a href="/Restaurant-Food/Restaurant_Food/admin/products/index.php">
                <i class="bi bi-box"></i> Products
            </a>
            <a href="/Restaurant-Food/Restaurant_Food/admin/payments/index.php">
                <i class="bi bi-credit-card"></i> Payments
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
        </nav>
    </aside>

    <!-- ===== MAIN CONTENT ===== -->
    <main class="main-content">
        <!-- Header -->
        <div class="page-header">
            <h2>Dashboard</h2>
            <a href="/Restaurant-Food/Restaurant_Food/admin/products/add.php" class="btn-primary-custom">
                <i class="bi bi-plus-circle"></i> Add Food
            </a>
        </div>

        <!-- Alerts -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-custom success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert-custom error alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle me-2"></i>
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon primary"><i class="bi bi-box-seam"></i></div>
                <div class="stat-number">
                    <?= number_format($totalOrders) ?>
                </div>
                <div class="stat-label">Total Orders <span class="growth">+15.6%</span></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon success"><i class="bi bi-people"></i></div>
                <div class="stat-number">
                    <?= number_format($totalCustomers) ?>
                </div>
                <div class="stat-label">Total Customers <span class="growth">+12.4%</span></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon warning"><i class="bi bi-currency-dollar"></i></div>
                <div class="stat-number">$
                    <?= number_format($totalRevenue, 2) ?>
                </div>
                <div class="stat-label">Revenue</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon danger"><i class="bi bi-star-fill"></i></div>
                <div class="stat-number">4.8</div>
                <div class="stat-label">Rating</div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="table-card">
            <div class="table-card-header">
                <div class="left">
                    <h5>Top Dishes</h5>
                    <span class="badge-total">Total:
                        <?= $result->num_rows ?>
                    </span>
                </div>
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" placeholder="Search products..." id="searchInput">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Title</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th>Description</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="productTableBody">
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($row['product_id']) ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($row['image']) && file_exists("../uploads/" . $row['image'])): ?>
                                            <img src="../uploads/<?= htmlspecialchars($row['image']) ?>" class="product-img"
                                                alt="<?= htmlspecialchars($row['product_name']) ?>">
                                        <?php else: ?>
                                            <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='50' height='50' viewBox='0 0 50 50'%3E%3Crect width='50' height='50' fill='%23f3f4f6'/%3E%3Ctext x='6' y='32' font-family='Inter' font-size='11' fill='%236b7280'%3ENoImg%3C/text%3E%3C/svg%3E"
                                                class="product-img" alt="No Image">
                                        <?php endif; ?>
                                    </td>
                                    <td><strong>
                                            <?= htmlspecialchars($row['product_name']) ?>
                                        </strong></td>
                                    <td class="price">$
                                        <?= number_format($row['price'], 2) ?>
                                    </td>
                                    <td>
                                        <span class="badge-qty <?= ($row['stock'] <= 5) ? 'low' : '' ?>">
                                            <?= htmlspecialchars($row['stock']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(substr($row['description'] ?? '', 0, 35)) ?>
                                        <?= (strlen($row['description'] ?? '') > 35) ? '...' : '' ?>
                                    </td>
                                    <td>
                                        <a href="/Restaurant-Food/Restaurant_Food/admin/products/edit.php?id=<?= $row['product_id'] ?>"
                                            class="btn-action edit"><i class="bi bi-pencil"></i></a>
                                        <a href="/Restaurant-Food/Restaurant_Food/admin/products/delete.php?id=<?= $row['product_id'] ?>"
                                            class="btn-action delete" onclick="return confirm('Delete this product?')"><i
                                                class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="py-5 text-center text-muted">
                                    <i class="bi bi-inbox" style="font-size:30px; display:block; margin-bottom:10px;"></i>
                                    No Products Found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                <a href="/Restaurant-Food/Restaurant_Food/admin/products/index.php" class="view-all-link">
                    View All <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>

    </main>

    <!-- ===== SCRIPTS ===== -->
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }

        // Close sidebar when clicking outside (mobile)
        document.addEventListener('click', function (event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.querySelector('.toggle-btn');
            if (sidebar && toggleBtn) {
                const isClickInsideSidebar = sidebar.contains(event.target);
                const isClickOnToggle = toggleBtn.contains(event.target);
                if (!isClickInsideSidebar && !isClickOnToggle && window.innerWidth <= 768) {
                    sidebar.classList.remove('open');
                }
            }
        });

        // Search filter
        document.getElementById('searchInput').addEventListener('keyup', function () {
            const val = this.value.toLowerCase();
            const rows = document.querySelectorAll('#productTableBody tr');
            rows.forEach(row => {
                const txt = row.textContent.toLowerCase();
                row.style.display = txt.includes(val) ? '' : 'none';
            });
        });

        // Auto-close alerts
        document.querySelectorAll('.alert-dismissible').forEach(alert => {
            setTimeout(() => {
                const closeBtn = alert.querySelector('.btn-close');
                if (closeBtn) closeBtn.click();
            }, 5000);
        });
    </script>

</body>

</html>