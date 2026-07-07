<?php
session_start();
require_once "../../config/db.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$query = $conn->query("SELECT * FROM reservations WHERE reservation_id = $id");
$reservation = $query ? $query->fetch_assoc() : null;

if (!$reservation) {
    $_SESSION['error'] = 'Reservation not found.';
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Reservation - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap"
        rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f4f6f9;
        }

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

        .main {
            margin-left: 260px;
            padding: 32px 38px;
            min-height: 100vh;
        }

        .detail-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #edf0f5;
            padding: 30px;
            max-width: 700px;
        }

        .detail-card .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f3f5f9;
        }

        .detail-card .detail-row:last-child {
            border-bottom: none;
        }

        .detail-card .label {
            font-weight: 600;
            color: #6b7280;
            font-size: 14px;
        }

        .detail-card .value {
            font-weight: 500;
            color: #1a1a2e;
            font-size: 14px;
        }

        .detail-card .value .badge-status {
            padding: 4px 14px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-status.pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-status.confirmed {
            background: #cce5ff;
            color: #004085;
        }

        .badge-status.completed {
            background: #d4edda;
            color: #155724;
        }

        .badge-status.cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .btn-back {
            background: #6c757d;
            color: #fff;
            border: none;
            padding: 10px 25px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-back:hover {
            background: #5a6268;
            color: #fff;
        }

        .btn-edit {
            background: #f59e0b;
            color: #fff;
            border: none;
            padding: 10px 25px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-edit:hover {
            background: #d97706;
            color: #fff;
        }

        .btn-delete {
            background: #dc2626;
            color: #fff;
            border: none;
            padding: 10px 25px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-delete:hover {
            background: #b91c1c;
            color: #fff;
        }

        .reservation-id {
            color: #6366f1;
            font-weight: 700;
            font-size: 20px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 10px;
            }

            .sidebar .logo h3 {
                font-size: 16px;
            }

            .sidebar .logo small {
                display: none;
            }

            .sidebar .nav-label {
                display: none;
            }

            .sidebar a span {
                display: none;
            }

            .sidebar a i {
                font-size: 20px;
                width: 100%;
            }

            .main {
                margin-left: 70px;
                padding: 15px;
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

            .main {
                margin-left: 0;
                padding: 15px;
                padding-top: 70px;
            }

            .toggle-btn {
                display: block !important;
            }

            .detail-card {
                padding: 15px;
            }

            .detail-card .detail-row {
                flex-direction: column;
                gap: 4px;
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
        }

        .toggle-btn:hover {
            background: #6366f1;
        }
    </style>
</head>

<body>

    <button class="toggle-btn" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar" id="sidebar">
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
        <a href="/Restaurant-Food/Restaurant_Food/admin/reservations/index.php" class="active">
            <i class="bi bi-calendar-check"></i> <span>Reservations</span>
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/reviews/index.php">
            <i class="bi bi-star"></i> <span>Reviews</span>
        </a>
        <a href="/Restaurant-Food/Restaurant_Food/admin/reports/index.php">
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
    <div class="main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-eye me-2" style="color: #6366f1;"></i> Reservation Details</h2>
            <a href="index.php" class="btn-back"><i class="bi bi-arrow-left me-2"></i> Back</a>
        </div>

        <div class="detail-card">
            <div class="text-center mb-4">
                <div class="reservation-id">#<?= str_pad($reservation['reservation_id'], 4, '0', STR_PAD_LEFT) ?></div>
                <span class="badge-status <?= $reservation['status'] ?>">
                    <?= ucfirst($reservation['status']) ?>
                </span>
            </div>

            <div class="detail-row">
                <span class="label"><i class="bi bi-person me-2"></i> Customer Name</span>
                <span class="value"><?= htmlspecialchars($reservation['customer_name']) ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><i class="bi bi-telephone me-2"></i> Phone</span>
                <span class="value"><?= htmlspecialchars($reservation['phone']) ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><i class="bi bi-envelope me-2"></i> Email</span>
                <span class="value"><?= htmlspecialchars($reservation['email']) ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><i class="bi bi-calendar-date me-2"></i> Date</span>
                <span class="value"><?= date('F d, Y', strtotime($reservation['reservation_date'])) ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><i class="bi bi-clock me-2"></i> Time</span>
                <span class="value"><?= date('h:i A', strtotime($reservation['reservation_time'])) ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><i class="bi bi-people me-2"></i> Guests</span>
                <span class="value"><?= $reservation['guests'] ?>
                    Guest<?= $reservation['guests'] > 1 ? 's' : '' ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><i class="bi bi-table me-2"></i> Table Number</span>
                <span
                    class="value"><?= $reservation['table_number'] > 0 ? 'Table ' . $reservation['table_number'] : 'Any Table' ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><i class="bi bi-calendar-plus me-2"></i> Created At</span>
                <span class="value"><?= date('F d, Y h:i A', strtotime($reservation['created_at'])) ?></span>
            </div>
            <?php if (!empty($reservation['special_requests'])): ?>
                <div class="detail-row">
                    <span class="label"><i class="bi bi-chat-dots me-2"></i> Special Requests</span>
                    <span class="value"><?= htmlspecialchars($reservation['special_requests']) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-4 d-flex gap-3 flex-wrap">
            <a href="edit.php?id=<?= $reservation['reservation_id'] ?>" class="btn-edit">
                <i class="bi bi-pencil me-2"></i> Edit
            </a>
            <a href="delete.php?id=<?= $reservation['reservation_id'] ?>" class="btn-delete"
                onclick="return confirm('Delete reservation #<?= $reservation['reservation_id'] ?>?')">
                <i class="bi bi-trash me-2"></i> Delete
            </a>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>