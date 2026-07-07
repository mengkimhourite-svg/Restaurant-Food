<?php
session_start();
require_once "../../config/db.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get reservation data
$query = $conn->query("SELECT * FROM reservations WHERE reservation_id = $id");
$reservation = $query ? $query->fetch_assoc() : null;

if (!$reservation) {
    $_SESSION['error'] = 'Reservation not found.';
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = $_POST['customer_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $reservation_date = $_POST['reservation_date'] ?? '';
    $reservation_time = $_POST['reservation_time'] ?? '';
    $guests = $_POST['guests'] ?? 1;
    $table_number = $_POST['table_number'] ?? 0;
    $special_requests = $_POST['special_requests'] ?? '';
    $status = $_POST['status'] ?? 'pending';

    if (empty($customer_name) || empty($phone) || empty($email) || empty($reservation_date) || empty($reservation_time)) {
        $_SESSION['error'] = 'Please fill in all required fields.';
    } else {
        $stmt = $conn->prepare("UPDATE reservations SET customer_name = ?, phone = ?, email = ?, reservation_date = ?, reservation_time = ?, guests = ?, table_number = ?, special_requests = ?, status = ? WHERE reservation_id = ?");
        $stmt->bind_param("sssssissi", $customer_name, $phone, $email, $reservation_date, $reservation_time, $guests, $table_number, $special_requests, $status, $id);

        if ($stmt->execute()) {
            $_SESSION['success'] = 'Reservation updated successfully!';
            header("Location: index.php");
            exit();
        } else {
            $_SESSION['error'] = 'Error updating reservation. Please try again.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Reservation - Admin</title>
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

        .form-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #edf0f5;
            padding: 30px;
            max-width: 800px;
        }

        .form-card .form-control {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #e5e9f0;
            transition: all 0.3s;
        }

        .form-card .form-control:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .form-card label {
            font-weight: 600;
            font-size: 13px;
            color: #1a1a2e;
        }

        .btn-submit {
            background: #f59e0b;
            color: #fff;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-submit:hover {
            background: #d97706;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
            color: #fff;
        }

        .btn-back {
            background: #6c757d;
            color: #fff;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-back:hover {
            background: #5a6268;
            color: #fff;
        }

        .alert-custom {
            border-radius: 12px;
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

            .form-card {
                padding: 20px;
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

        .reservation-id {
            color: #6366f1;
            font-weight: 700;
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
            <h2><i class="bi bi-pencil-square me-2" style="color: #f59e0b;"></i> Edit Reservation</h2>
            <a href="index.php" class="btn-back"><i class="bi bi-arrow-left me-2"></i> Back</a>
        </div>

        <div class="text-muted mb-3">
            Editing Reservation: <span
                class="reservation-id">#<?= str_pad($reservation['reservation_id'], 4, '0', STR_PAD_LEFT) ?></span>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-custom alert-danger-custom alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle me-2"></i> <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST" action="">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                        <input type="text" name="customer_name" class="form-control"
                            value="<?= htmlspecialchars($reservation['customer_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" class="form-control"
                            value="<?= htmlspecialchars($reservation['phone']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control"
                            value="<?= htmlspecialchars($reservation['email']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Number of Guests <span class="text-danger">*</span></label>
                        <select name="guests" class="form-control" required>
                            <?php for ($i = 1; $i <= 10; $i++): ?>
                                <option value="<?= $i ?>" <?= $reservation['guests'] == $i ? 'selected' : '' ?>>
                                    <?= $i ?> Guest<?= $i > 1 ? 's' : '' ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="reservation_date" class="form-control"
                            value="<?= $reservation['reservation_date'] ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Time <span class="text-danger">*</span></label>
                        <select name="reservation_time" class="form-control" required>
                            <?php
                            $times = ['11:00', '11:30', '12:00', '12:30', '13:00', '13:30', '17:00', '17:30', '18:00', '18:30', '19:00', '19:30', '20:00', '20:30', '21:00'];
                            foreach ($times as $t): ?>
                                <option value="<?= $t ?>" <?= $reservation['reservation_time'] == $t ? 'selected' : '' ?>>
                                    <?= date('h:i A', strtotime($t)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Table Number</label>
                        <select name="table_number" class="form-control">
                            <option value="0" <?= $reservation['table_number'] == 0 ? 'selected' : '' ?>>Any Table</option>
                            <?php for ($t = 1; $t <= 10; $t++): ?>
                                <option value="<?= $t ?>" <?= $reservation['table_number'] == $t ? 'selected' : '' ?>>Table
                                    <?= $t ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            <option value="pending" <?= $reservation['status'] == 'pending' ? 'selected' : '' ?>>Pending
                            </option>
                            <option value="confirmed" <?= $reservation['status'] == 'confirmed' ? 'selected' : '' ?>>
                                Confirmed</option>
                            <option value="completed" <?= $reservation['status'] == 'completed' ? 'selected' : '' ?>>
                                Completed</option>
                            <option value="cancelled" <?= $reservation['status'] == 'cancelled' ? 'selected' : '' ?>>
                                Cancelled</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Special Requests</label>
                        <textarea name="special_requests" class="form-control" rows="3"
                            placeholder="Any special requests?"><?= htmlspecialchars($reservation['special_requests']) ?></textarea>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-3">
                    <button type="submit" class="btn-submit">
                        <i class="bi bi-save me-2"></i> Update Reservation
                    </button>
                    <a href="index.php" class="btn-back">
                        <i class="bi bi-x-circle me-2"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>