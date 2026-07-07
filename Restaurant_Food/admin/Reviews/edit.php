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
$stmt = $conn->prepare("SELECT * FROM reviews WHERE review_id = ?");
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

// ===== GET ORDERS FOR DROPDOWN =====
$orders = $conn->query("SELECT order_id, customer_name FROM orders ORDER BY order_id DESC");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = trim($_POST['customer_name']);
    $customer_email = trim($_POST['customer_email']);
    $rating = intval($_POST['rating']);
    $review_text = trim($_POST['review_text']);
    $order_id = !empty($_POST['order_id']) ? intval($_POST['order_id']) : null;
    $status = $_POST['status'];

    // Validation
    if (empty($customer_name) || $rating < 1 || $rating > 5) {
        $_SESSION['error'] = "Please fill in all required fields!";
        header("Location: edit.php?id=" . $id);
        exit();
    }

    $stmt = $conn->prepare("
        UPDATE reviews 
        SET customer_name = ?, customer_email = ?, rating = ?, review_text = ?, order_id = ?, status = ?
        WHERE review_id = ?
    ");
    $stmt->bind_param("ssisssi", $customer_name, $customer_email, $rating, $review_text, $order_id, $status, $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Review updated successfully!";
        header("Location: index.php");
        exit();
    } else {
        $_SESSION['error'] = "Failed to update review: " . $conn->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foodies · Edit Review</title>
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

        /* ---- form ---- */
        .form-container {
            background: white;
            padding: 30px 35px;
            border-radius: 20px;
            border: 1px solid #edf0f5;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            max-width: 600px;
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

        /* ---- star rating ---- */
        .star-rating {
            display: flex;
            gap: 8px;
            font-size: 32px;
            cursor: pointer;
            margin-bottom: 4px;
        }

        .star-rating .star {
            color: #d1d5db;
            transition: all 0.3s ease;
            cursor: pointer;
            user-select: none;
        }

        .star-rating .star.active {
            color: #f59e0b;
        }

        .star-rating .star:hover {
            transform: scale(1.2);
        }

        /* ---- button ---- */
        .btn-submit {
            background: #6366f1;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-submit:hover {
            background: #4f46e5;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.3);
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

            .form-row {
                grid-template-columns: 1fr;
            }

            .header-section {
                flex-direction: column;
                align-items: flex-start;
            }

            .form-container {
                padding: 20px;
            }

            .star-rating {
                font-size: 26px;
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
                <h2>Edit <span>Review</span></h2>
                <p class="mb-0">Update review #<?= str_pad($review['review_id'], 4, '0', STR_PAD_LEFT) ?></p>
            </div>
            <a href="index.php" class="btn-back">
                <i class="bi bi-arrow-left"></i> Back
            </a>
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
            <form method="POST" action="">

                <div class="form-row">
                    <div class="form-group">
                        <label for="customer_name">Customer Name <span class="required">*</span></label>
                        <input type="text" name="customer_name" id="customer_name"
                            value="<?= htmlspecialchars($review['customer_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="customer_email">Customer Email</label>
                        <input type="email" name="customer_email" id="customer_email"
                            value="<?= htmlspecialchars($review['customer_email'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="order_id">Order ID (Optional)</label>
                    <select name="order_id" id="order_id">
                        <option value="">— No Order —</option>
                        <?php while ($order = $orders->fetch_assoc()): ?>
                            <option value="<?= $order['order_id'] ?>" <?= ($order['order_id'] == $review['order_id']) ? 'selected' : '' ?>>
                                #<?= $order['order_id'] ?> — <?= htmlspecialchars($order['customer_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Rating <span class="required">*</span></label>
                    <div class="star-rating" id="starRating">
                        <span class="star" data-value="1">⭐</span>
                        <span class="star" data-value="2">⭐</span>
                        <span class="star" data-value="3">⭐</span>
                        <span class="star" data-value="4">⭐</span>
                        <span class="star" data-value="5">⭐</span>
                    </div>
                    <input type="hidden" name="rating" id="rating" value="<?= $review['rating'] ?>">
                </div>

                <div class="form-group">
                    <label for="review_text">Review Text</label>
                    <textarea name="review_text" id="review_text" rows="4"
                        placeholder="Write your review here..."><?= htmlspecialchars($review['review_text'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="pending" <?= $review['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="approved" <?= $review['status'] == 'approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="rejected" <?= $review['status'] == 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="bi bi-check-circle"></i> Update Review
                </button>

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

        // ===== STAR RATING =====
        document.addEventListener('DOMContentLoaded', function () {
            const stars = document.querySelectorAll('.star');
            const ratingInput = document.getElementById('rating');
            const currentRating = parseInt(ratingInput.value);

            // Set initial active stars
            stars.forEach(s => {
                const starValue = parseInt(s.dataset.value);
                if (starValue <= currentRating) {
                    s.classList.add('active');
                }
            });

            stars.forEach(star => {
                star.addEventListener('click', function () {
                    const value = parseInt(this.dataset.value);
                    ratingInput.value = value;

                    stars.forEach(s => {
                        const starValue = parseInt(s.dataset.value);
                        if (starValue <= value) {
                            s.classList.add('active');
                        } else {
                            s.classList.remove('active');
                        }
                    });
                });

                star.addEventListener('mouseenter', function () {
                    const value = parseInt(this.dataset.value);
                    stars.forEach(s => {
                        const starValue = parseInt(s.dataset.value);
                        if (starValue <= value) {
                            s.style.color = '#f59e0b';
                        } else {
                            s.style.color = '#d1d5db';
                        }
                    });
                });

                star.addEventListener('mouseleave', function () {
                    const currentRating = parseInt(ratingInput.value);
                    stars.forEach(s => {
                        const starValue = parseInt(s.dataset.value);
                        if (starValue <= currentRating) {
                            s.style.color = '#f59e0b';
                        } else {
                            s.style.color = '#d1d5db';
                        }
                    });
                });
            });
        });
    </script>

</body>

</html>