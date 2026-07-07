<?php
session_start();
require_once "../../config/db.php";

// ===== GET REVIEW ID =====
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['error'] = "Invalid Review ID";
    header("Location: index.php");
    exit();
}

// ===== FETCH REVIEW DATA =====
$stmt = $conn->prepare("
    SELECT r.*, o.customer_name as order_customer 
    FROM reviews r
    LEFT JOIN orders o ON r.order_id = o.order_id
    WHERE r.review_id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error'] = "Review not found";
    header("Location: index.php");
    exit();
}

$review = $result->fetch_assoc();
$stmt->close();

// ===== STATUS CONFIGURATION =====
$statusConfig = [
    'pending' => ['badge' => 'status-pending', 'icon' => 'bi-clock-fill', 'label' => 'Pending'],
    'approved' => ['badge' => 'status-approved', 'icon' => 'bi-check-circle-fill', 'label' => 'Approved'],
    'rejected' => ['badge' => 'status-rejected', 'icon' => 'bi-x-circle-fill', 'label' => 'Rejected']
];

$status = $review['status'] ?? 'pending';
$config = $statusConfig[$status] ?? $statusConfig['pending'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foodies · Review Details</title>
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
            padding: 10px 24px;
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

        /* ---- detail card ---- */
        .detail-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #edf0f5;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .detail-card .card-header-custom {
            padding: 18px 24px;
            border-bottom: 1px solid #edf0f5;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            background: #f9fafc;
        }

        .detail-card .card-header-custom h5 {
            font-weight: 600;
            color: #1a1a2e;
            margin: 0;
            font-size: 16px;
        }

        .detail-card .card-body-custom {
            padding: 24px;
        }

        /* ---- status badge ---- */
        .status-badge {
            display: inline-block;
            padding: 6px 18px;
            border-radius: 40px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge i {
            margin-right: 8px;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        /* ---- info grid ---- */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .info-item {
            padding: 12px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-item .info-label {
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .info-item .info-value {
            font-size: 15px;
            font-weight: 600;
            color: #1a1a2e;
        }

        .info-item .info-value i {
            margin-right: 8px;
            color: #e94560;
            width: 20px;
        }

        .stars-display {
            color: #f59e0b;
            font-size: 20px;
            letter-spacing: 2px;
        }

        /* ---- actions ---- */
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .btn-action {
            padding: 10px 24px;
            border-radius: 40px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
        }

        .btn-action.primary {
            background: #e94560;
            color: white;
        }

        .btn-action.primary:hover {
            background: #c73652;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(233, 69, 96, 0.3);
        }

        .btn-action.secondary {
            background: #6c757d;
            color: white;
        }

        .btn-action.secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .btn-action.danger {
            background: #dc2626;
            color: white;
        }

        .btn-action.danger:hover {
            background: #b91c1c;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(220, 38, 38, 0.3);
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

            .info-grid {
                grid-template-columns: 1fr;
            }

            .header-section {
                flex-direction: column;
                align-items: flex-start;
            }

            .action-buttons {
                flex-direction: column;
                width: 100%;
            }

            .action-buttons .btn-action {
                width: 100%;
                justify-content: center;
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
            <h3>🍽️ <span>Restaurant</span></h3>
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

        <a href="/Restaurant-Food/Restaurant_Food/admin/reviews/index.php" class="active">
            <i class="bi bi-star"></i> <span>Reviews</span>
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
                <h2>📋 Review <span>Details</span></h2>
                <p class="mb-0">Review #<strong><?= str_pad($review['review_id'], 4, '0', STR_PAD_LEFT) ?></strong></p>
            </div>
            <a href="index.php" class="btn-back">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>

        <!-- ===== DETAIL CARD ===== -->
        <div class="detail-card">
            <div class="card-header-custom">
                <h5><i class="bi bi-info-circle me-2"></i>Review Information</h5>
                <span class="status-badge <?= $config['badge'] ?>">
                    <i class="bi <?= $config['icon'] ?>"></i>
                    <?= $config['label'] ?>
                </span>
            </div>
            <div class="card-body-custom">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Customer Name</div>
                        <div class="info-value">
                            <i class="bi bi-person"></i>
                            <?= htmlspecialchars($review['customer_name']) ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value">
                            <i class="bi bi-envelope"></i>
                            <?= htmlspecialchars($review['customer_email'] ?? 'N/A') ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Rating</div>
                        <div class="info-value">
                            <span class="stars-display">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?= ($i <= $review['rating']) ? '⭐' : '☆' ?>
                                <?php endfor; ?>
                            </span>
                            <br><small class="text-muted"><?= $review['rating'] ?>/5</small>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Order</div>
                        <div class="info-value">
                            <i class="bi bi-bag"></i>
                            <?= $review['order_id'] ? '#' . htmlspecialchars($review['order_id']) . ' - ' . htmlspecialchars($review['order_customer'] ?? '') : 'Not associated' ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Created At</div>
                        <div class="info-value">
                            <i class="bi bi-calendar-plus"></i>
                            <?= date('F d, Y h:i A', strtotime($review['created_at'])) ?>
                        </div>
                    </div>

                    <?php if (!empty($review['review_text'])): ?>
                        <div class="info-item" style="grid-column: 1 / -1;">
                            <div class="info-label">Review Text</div>
                            <div class="info-value" style="font-weight: 400; color: #6b7280; line-height: 1.6;">
                                <i class="bi bi-chat"></i>
                                <?= nl2br(htmlspecialchars($review['review_text'])) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ===== ACTION BUTTONS ===== -->
        <div class="action-buttons">
            <a href="edit.php?id=<?= $review['review_id'] ?>" class="btn-action primary">
                <i class="bi bi-pencil"></i> Edit Review
            </a>
            <a href="index.php" class="btn-action secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
            <a href="delete.php?id=<?= $review['review_id'] ?>" class="btn-action danger"
                onclick="return confirm('Delete review #<?= $review['review_id'] ?>?')">
                <i class="bi bi-trash"></i> Delete
            </a>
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
    </script>

</body>
</html>