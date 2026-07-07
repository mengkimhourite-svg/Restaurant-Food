<?php
session_start();
require_once "../config/db.php";

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';
$userEmail = $_SESSION['user_email'] ?? '';
$userPhone = $_SESSION['user_phone'] ?? '';

// Get cart count
$cartCount = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += $item['qty'] ?? 0;
    }
}

// Process booking
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = $_POST['customer_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $reservation_date = $_POST['reservation_date'] ?? '';
    $reservation_time = $_POST['reservation_time'] ?? '';
    $guests = $_POST['guests'] ?? 1;
    $table_number = $_POST['table_number'] ?? 0;
    $special_requests = $_POST['special_requests'] ?? '';

    if (empty($customer_name) || empty($phone) || empty($email) || empty($reservation_date) || empty($reservation_time)) {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } else {
        // ===== FIXED: Match your database structure =====
        $stmt = $conn->prepare("INSERT INTO reservations (customer_name, phone, email, reservation_date, reservation_time, guests, table_number, special_requests, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("sssssiss", $customer_name, $phone, $email, $reservation_date, $reservation_time, $guests, $table_number, $special_requests);

        if ($stmt->execute()) {
            $message = 'Table booked successfully! We will confirm your reservation shortly.';
            $messageType = 'success';
        } else {
            $message = 'Error booking table. Please try again.';
            $messageType = 'error';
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
    <title>Book a Table - Flavoria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
        }

        .navbar-custom {
            background: rgba(26, 26, 46, 0.95);
            backdrop-filter: blur(16px);
            padding: 12px 0;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .navbar-custom .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            font-size: 28px;
            color: #f5cba7;
            text-decoration: none;
        }

        .navbar-custom .navbar-brand i {
            color: #e74c3c;
            margin-right: 10px;
        }

        .navbar-custom .nav-link {
            color: rgba(255, 255, 255, 0.75);
            font-weight: 500;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 16px;
            border-radius: 30px;
            transition: all 0.3s;
        }

        .navbar-custom .nav-link:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.08);
        }

        .navbar-custom .nav-link.active {
            color: #fff;
            background: rgba(231, 76, 60, 0.2);
        }

        .navbar-custom .cart-badge {
            position: relative;
        }

        .navbar-custom .cart-badge .badge-count {
            position: absolute;
            top: -6px;
            right: -4px;
            background: #e74c3c;
            color: #fff;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 10px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-book-table-nav {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 8px 24px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
            transition: all 0.3s;
            box-shadow: 0 4px 20px rgba(231, 76, 60, 0.3);
            text-decoration: none;
        }

        .btn-book-table-nav:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(231, 76, 60, 0.4);
            color: #fff;
        }

        .btn-login {
            background: transparent;
            color: rgba(255, 255, 255, 0.75);
            border: 2px solid rgba(255, 255, 255, 0.15);
            padding: 6px 20px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 13px;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-login:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.3);
        }

        .btn-register {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 6px 20px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 13px;
            border: none;
            transition: all 0.3s;
            box-shadow: 0 4px 16px rgba(231, 76, 60, 0.25);
            text-decoration: none;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(231, 76, 60, 0.35);
            color: #fff;
        }

        .btn-user {
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 6px 18px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 13px;
            transition: all 0.3s;
        }

        .btn-user:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
        }

        .dropdown-menu-custom {
            background: rgba(26, 26, 46, 0.98);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 16px;
            padding: 8px 0;
            min-width: 200px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
        }

        .dropdown-menu-custom .dropdown-item {
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
            padding: 10px 20px;
            transition: all 0.3s;
        }

        .dropdown-menu-custom .dropdown-item:hover {
            background: rgba(231, 76, 60, 0.15);
            color: #fff;
        }

        .dropdown-menu-custom .dropdown-item i {
            width: 20px;
            text-align: center;
            margin-right: 10px;
        }

        .dropdown-menu-custom .dropdown-divider {
            border-color: rgba(255, 255, 255, 0.06);
            margin: 4px 0;
        }

        .dropdown-menu-custom .dropdown-item.text-danger:hover {
            background: rgba(220, 53, 69, 0.15);
            color: #dc3545;
        }

        .booking-section {
            padding: 140px 0 60px;
            min-height: 100vh;
        }

        .booking-card {
            background: #fff;
            border-radius: 24px;
            padding: 40px;
            border: 1px solid #e8ecf1;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.05);
            max-width: 700px;
            margin: 0 auto;
        }

        .booking-card .brand {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 800;
            color: #1a1a2e;
            text-align: center;
        }

        .booking-card .brand i {
            color: #e74c3c;
        }

        .booking-card .subtitle {
            text-align: center;
            color: #6b7280;
            font-size: 15px;
            margin-bottom: 30px;
        }

        .booking-card .form-control {
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid #e8ecf1;
            transition: all 0.3s;
        }

        .booking-card .form-control:focus {
            border-color: #e74c3c;
            box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
        }

        .booking-card label {
            font-weight: 600;
            font-size: 13px;
            color: #1a1a2e;
        }

        .btn-book {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 14px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 16px;
            border: none;
            width: 100%;
            transition: all 0.3s;
            box-shadow: 0 4px 20px rgba(231, 76, 60, 0.3);
        }

        .btn-book:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(231, 76, 60, 0.4);
            color: #fff;
        }

        .alert-custom {
            border-radius: 16px;
            padding: 15px 20px;
        }

        .alert-custom.success {
            background: #d4edda;
            color: #155724;
        }

        .alert-custom.error {
            background: #f8d7da;
            color: #721c24;
        }

        .booking-info {
            background: #f9fafb;
            border-radius: 16px;
            padding: 20px;
            margin-top: 20px;
        }

        .booking-info .info-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .booking-info .info-item:last-child {
            border-bottom: none;
        }

        .booking-info .info-item i {
            color: #e74c3c;
            font-size: 18px;
            width: 24px;
        }

        .booking-info .info-item span {
            color: #6b7280;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .booking-section {
                padding: 120px 0 40px;
            }

            .booking-card {
                padding: 24px;
            }
        }

        @media (max-width: 576px) {
            .booking-card {
                padding: 16px;
            }

            .booking-card .brand {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

    <!-- ===== NAVBAR ===== -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="bi bi-shop"></i> Flavoria</a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#menu">Menu</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#gallery">Gallery</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#testimonials">Reviews</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#contact">Contact</a></li>
                    <li class="nav-item">
                        <a class="nav-link cart-badge" href="cart.php">
                            <i class="bi bi-cart"></i>
                            <?php if ($cartCount > 0): ?>
                                <span class="badge-count">
                                    <?= $cartCount ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if ($isLoggedIn): ?>
                        <li class="nav-item"><a class="nav-link" href="order-history.php"><i
                                    class="bi bi-clock-history"></i> Orders</a></li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($isLoggedIn): ?>
                        <div class="dropdown">
                            <button class="btn-user dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i>
                                <?= htmlspecialchars($userName) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-custom dropdown-menu-end">
                                <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person"></i> Profile</a>
                                </li>
                                <li><a class="dropdown-item" href="order-history.php"><i class="bi bi-clock-history"></i> My
                                        Orders</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i
                                            class="bi bi-box-arrow-right"></i> Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="../auth/login.php" class="btn-login"><i class="bi bi-box-arrow-in-right me-1"></i>
                            Login</a>
                        <a href="../auth/register.php" class="btn-register"><i class="bi bi-person-plus me-1"></i>
                            Register</a>
                    <?php endif; ?>
                    <a href="book-table.php" class="btn-book-table-nav">
                        <i class="bi bi-calendar-check me-2"></i>Book Table
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- ===== BOOKING SECTION ===== -->
    <section class="booking-section">
        <div class="container">
            <div class="booking-card">
                <div class="brand">
                    <i class="bi bi-shop"></i> Flavoria
                </div>
                <p class="subtitle">Book your table and enjoy a wonderful dining experience</p>

                <?php if ($message && $messageType === 'success'): ?>
                    <div class="alert-custom success mb-3">
                        <i class="bi bi-check-circle me-2"></i>
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <?php if ($message && $messageType === 'error'): ?>
                    <div class="alert-custom error mb-3">
                        <i class="bi bi-exclamation-circle me-2"></i>
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="book-table.php">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" class="form-control"
                                value="<?= htmlspecialchars($userName) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="tel" name="phone" class="form-control"
                                value="<?= htmlspecialchars($userPhone) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control"
                                value="<?= htmlspecialchars($userEmail) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Number of Guests <span class="text-danger">*</span></label>
                            <select name="guests" class="form-control" required>
                                <option value="1">1 Guest</option>
                                <option value="2">2 Guests</option>
                                <option value="3">3 Guests</option>
                                <option value="4" selected>4 Guests</option>
                                <option value="5">5 Guests</option>
                                <option value="6">6 Guests</option>
                                <option value="7">7 Guests</option>
                                <option value="8">8 Guests</option>
                                <option value="9">9 Guests</option>
                                <option value="10">10 Guests</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" name="reservation_date" class="form-control" min="<?= date('Y-m-d') ?>"
                                required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Time <span class="text-danger">*</span></label>
                            <select name="reservation_time" class="form-control" required>
                                <option value="11:00">11:00 AM</option>
                                <option value="11:30">11:30 AM</option>
                                <option value="12:00">12:00 PM</option>
                                <option value="12:30">12:30 PM</option>
                                <option value="13:00">1:00 PM</option>
                                <option value="13:30">1:30 PM</option>
                                <option value="17:00">5:00 PM</option>
                                <option value="17:30">5:30 PM</option>
                                <option value="18:00">6:00 PM</option>
                                <option value="18:30">6:30 PM</option>
                                <option value="19:00">7:00 PM</option>
                                <option value="19:30">7:30 PM</option>
                                <option value="20:00">8:00 PM</option>
                                <option value="20:30">8:30 PM</option>
                                <option value="21:00">9:00 PM</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Table Number (Optional)</label>
                            <select name="table_number" class="form-control">
                                <option value="0">Any Table</option>
                                <option value="1">Table 1</option>
                                <option value="2">Table 2</option>
                                <option value="3">Table 3</option>
                                <option value="4">Table 4</option>
                                <option value="5">Table 5</option>
                                <option value="6">Table 6</option>
                                <option value="7">Table 7</option>
                                <option value="8">Table 8</option>
                                <option value="9">Table 9</option>
                                <option value="10">Table 10</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Special Requests</label>
                            <textarea name="special_requests" class="form-control" rows="3"
                                placeholder="Any special requests? (e.g., birthday, anniversary, dietary preferences...)"></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn-book mt-4">
                        <i class="bi bi-calendar-check me-2"></i> Book Table Now
                    </button>
                </form>

                <!-- ===== BOOKING INFO ===== -->
                <div class="booking-info">
                    <h6 class="mb-3"><i class="bi bi-info-circle me-2" style="color: #e74c3c;"></i> Booking Information
                    </h6>
                    <div class="info-item">
                        <i class="bi bi-clock"></i>
                        <span>We will confirm your reservation within 24 hours</span>
                    </div>
                    <div class="info-item">
                        <i class="bi bi-person"></i>
                        <span>For groups larger than 10, please call us directly</span>
                    </div>
                    <div class="info-item">
                        <i class="bi bi-telephone"></i>
                        <span>Call us: <strong>+855 12 345 678</strong></span>
                    </div>
                    <div class="info-item">
                        <i class="bi bi-envelope"></i>
                        <span>Email: <strong>info@flavoria.com</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>                       