<?php
// client/profile.php
session_start();
require_once "../config/db.php";

// ===== CHECK LOGIN =====
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$message = '';
$messageType = '';

// ===== GET USER DATA =====
$stmt = $conn->prepare("SELECT id, name, email, role, profile_image, created_at FROM users WHERE id = ?");
if (!$stmt) {
    die("Error preparing statement: " . $conn->error);
}
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// ===== PROCESS PROFILE UPDATE =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $errors = [];
    if (empty($name))
        $errors[] = 'Name is required.';
    if (empty($email))
        $errors[] = 'Email is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors[] = 'Invalid email format.';

    // Check if email already exists
    $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $checkEmail->bind_param("si", $email, $userId);
    $checkEmail->execute();
    if ($checkEmail->get_result()->num_rows > 0) {
        $errors[] = 'Email already exists. Please use a different email.';
    }
    $checkEmail->close();

    // Password change validation
    if (!empty($newPassword)) {
        if (empty($currentPassword)) {
            $errors[] = 'Please enter your current password to change password.';
        } elseif (strlen($newPassword) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        } else {
            $passStmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $passStmt->bind_param("i", $userId);
            $passStmt->execute();
            $passResult = $passStmt->get_result();
            $userData = $passResult->fetch_assoc();
            $passStmt->close();

            if (!password_verify($currentPassword, $userData['password'])) {
                $errors[] = 'Current password is incorrect.';
            }
        }
    }

    // ===== PROFILE IMAGE UPLOAD =====
    $profileImage = $user['profile_image'] ?? null;

    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_image'];
        $fileName = $file['name'];
        $fileTmp = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];

        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($fileExt, $allowedExtensions)) {
            $errors[] = 'Only JPG, PNG, GIF, and WEBP images are allowed.';
        } elseif ($fileSize > 5 * 1024 * 1024) {
            $errors[] = 'Image size must be less than 5MB.';
        } else {
            $uploadDir = "../uploads/profiles/";
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $newFileName = "profile_" . $userId . "_" . time() . "." . $fileExt;
            $uploadPath = $uploadDir . $newFileName;

            if (move_uploaded_file($fileTmp, $uploadPath)) {
                if (!empty($user['profile_image']) && $user['profile_image'] !== 'default.png') {
                    $oldImagePath = $uploadDir . $user['profile_image'];
                    if (file_exists($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
                $profileImage = $newFileName;
            } else {
                $errors[] = 'Failed to upload image. Please try again.';
            }
        }
    }

    if (!empty($errors)) {
        $message = implode('<br>', $errors);
        $messageType = 'error';
    } else {
        if (!empty($newPassword)) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, password = ?, profile_image = ? WHERE id = ?");
            $updateStmt->bind_param("ssssssi", $name, $email, $phone, $address, $hashedPassword, $profileImage, $userId);
        } else {
            $updateStmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, profile_image = ? WHERE id = ?");
            $updateStmt->bind_param("sssssi", $name, $email, $phone, $address, $profileImage, $userId);
        }

        if ($updateStmt && $updateStmt->execute()) {
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_phone'] = $phone;
            $_SESSION['profile_image'] = $profileImage;

            $message = 'Profile updated successfully!';
            $messageType = 'success';

            $user['name'] = $name;
            $user['email'] = $email;
            $user['phone'] = $phone;
            $user['address'] = $address;
            $user['profile_image'] = $profileImage;
        } else {
            $message = 'Error updating profile: ' . ($updateStmt ? $updateStmt->error : $conn->error);
            $messageType = 'error';
        }
        if ($updateStmt)
            $updateStmt->close();
    }
}

// ===== GET ORDER STATS =====
$orderCount = 0;
$orderStmt = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE customer_id = ?");
if ($orderStmt) {
    $orderStmt->bind_param("i", $userId);
    $orderStmt->execute();
    $result = $orderStmt->get_result();
    $orderCount = $result->fetch_assoc()['total'] ?? 0;
    $orderStmt->close();
}

$pendingOrders = 0;
$pendingStmt = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE customer_id = ? AND status = 'pending'");
if ($pendingStmt) {
    $pendingStmt->bind_param("i", $userId);
    $pendingStmt->execute();
    $result = $pendingStmt->get_result();
    $pendingOrders = $result->fetch_assoc()['total'] ?? 0;
    $pendingStmt->close();
}

$completedOrders = 0;
$completedStmt = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE customer_id = ? AND status = 'completed'");
if ($completedStmt) {
    $completedStmt->bind_param("i", $userId);
    $completedStmt->execute();
    $result = $completedStmt->get_result();
    $completedOrders = $result->fetch_assoc()['total'] ?? 0;
    $completedStmt->close();
}

// Get profile image path
$profileImagePath = !empty($user['profile_image']) && file_exists("../uploads/profiles/" . $user['profile_image'])
    ? "../uploads/profiles/" . $user['profile_image']
    : "../uploads/profiles/default.png";

// Get user phone and address if exists in session or database
$userPhone = $_SESSION['user_phone'] ?? $user['phone'] ?? '';
$userAddress = $user['address'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Flavoria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        /* ===== RESET & BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
            color: #1a1a2e;
        }

        /* ===== NAVBAR ===== */
        .navbar-custom {
            background: rgba(26, 26, 46, 0.95);
            backdrop-filter: blur(16px);
            padding: 12px 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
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
            text-decoration: none;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            color: #fff;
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
        }

        .dropdown-menu-custom .dropdown-item.text-danger:hover {
            background: rgba(220, 53, 69, 0.15);
            color: #dc3545;
        }

        /* ===== PROFILE SECTION ===== */
        .profile-section {
            padding: 130px 0 60px;
        }

        .profile-card {
            background: #fff;
            border-radius: 24px;
            padding: 30px;
            border: 1px solid #e8ecf1;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.05);
        }

        .profile-card h4 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .profile-card .form-control {
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid #e8ecf1;
            transition: all 0.3s;
        }

        .profile-card .form-control:focus {
            border-color: #e74c3c;
            box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
        }

        .profile-card label {
            font-weight: 600;
            font-size: 13px;
            color: #1a1a2e;
        }

        .btn-save {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 12px 40px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 14px;
            border: none;
            transition: all 0.3s;
        }

        .btn-save:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(231, 76, 60, 0.4);
            color: #fff;
        }

        .stat-box {
            background: #f9fafb;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
        }

        .stat-box .number {
            font-size: 32px;
            font-weight: 800;
            color: #e74c3c;
        }

        .stat-box .label {
            font-size: 13px;
            color: #6b7280;
        }

        .alert-custom {
            border-radius: 16px;
            padding: 15px 20px;
        }

        .alert-custom.error {
            background: #f8d7da;
            color: #721c24;
        }

        .alert-custom.success {
            background: #d4edda;
            color: #155724;
        }

        /* ===== PROFILE IMAGE ===== */
        .profile-avatar {
            position: relative;
            width: 120px;
            height: 120px;
            margin: 0 auto 15px;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #e8ecf1;
            transition: all 0.3s ease;
        }

        .profile-avatar img:hover {
            border-color: #e74c3c;
        }

        .profile-avatar .upload-overlay {
            position: absolute;
            bottom: 0;
            right: 0;
            background: #e74c3c;
            color: #fff;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 3px solid #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .profile-avatar .upload-overlay:hover {
            background: #c0392b;
            transform: scale(1.1);
        }

        .profile-avatar .upload-overlay input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .role-badge {
            display: inline-block;
            padding: 4px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }

        .role-badge.admin {
            background: #fef3c7;
            color: #92400e;
        }

        .role-badge.user {
            background: #dbeafe;
            color: #1e40af;
        }

        .role-badge.staff {
            background: #e0e7ff;
            color: #3730a3;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .profile-section {
                padding: 110px 0 40px;
            }

            .profile-card {
                padding: 20px;
            }

            .profile-avatar {
                width: 100px;
                height: 100px;
            }
        }

        @media (max-width: 576px) {
            .profile-avatar {
                width: 80px;
                height: 80px;
            }

            .profile-avatar .upload-overlay {
                width: 28px;
                height: 28px;
                font-size: 12px;
            }

            .stat-box .number {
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
                            <?php
                            $cartCount = 0;
                            if (isset($_SESSION['cart'])) {
                                foreach ($_SESSION['cart'] as $item) {
                                    $cartCount += $item['qty'] ?? 0;
                                }
                            }
                            if ($cartCount > 0): ?>
                                <span class="badge-count"><?= $cartCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="order-history.php"><i
                                class="bi bi-clock-history"></i> Orders</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <div class="dropdown">
                        <button class="btn-user dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($user['name'] ?? 'User') ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-custom dropdown-menu-end">
                            <li><a class="dropdown-item active" href="profile.php"><i class="bi bi-person"></i>
                                    Profile</a></li>
                            <li><a class="dropdown-item" href="order-history.php"><i class="bi bi-clock-history"></i> My
                                    Orders</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i
                                        class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </div>
                    <a href="book-table.php" class="btn-book-table-nav">
                        <i class="bi bi-calendar-check me-2"></i>Book Table
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- ===== PROFILE SECTION ===== -->
    <section class="profile-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="profile-card">
                        <div class="text-center">
                            <!-- ===== PROFILE IMAGE ===== -->
                            <div class="profile-avatar">
                                <img src="<?= $profileImagePath ?>" alt="Profile Photo" id="profilePreview">
                                <div class="upload-overlay">
                                    <i class="bi bi-camera"></i>
                                    <input type="file" id="profileImageInput" name="profile_image" accept="image/*">
                                </div>
                            </div>

                            <h4><?= htmlspecialchars($user['name'] ?? 'User') ?></h4>
                            <span class="role-badge <?= $user['role'] ?? 'user' ?>">
                                <i class="bi bi-shield-check me-1"></i>
                                <?= ucfirst($user['role'] ?? 'User') ?>
                            </span>
                            <p class="text-muted mt-2" style="font-size: 13px;">
                                <i class="bi bi-calendar3 me-1"></i>
                                Member since <?= date('F d, Y', strtotime($user['created_at'] ?? 'now')) ?>
                            </p>
                        </div>

                        <?php if ($message): ?>
                            <div class="alert-custom <?= $messageType ?> mb-3">
                                <i
                                    class="bi bi-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
                                <?= $message ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="profile.php" enctype="multipart/form-data">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control"
                                        value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control"
                                        value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" name="phone" class="form-control"
                                        value="<?= htmlspecialchars($userPhone) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Address</label>
                                    <textarea name="address" class="form-control"
                                        rows="3"><?= htmlspecialchars($userAddress) ?></textarea>
                                </div>
                            </div>

                            <hr class="my-4">

                            <h6 class="fw-bold">Change Password</h6>
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label">Current Password</label>
                                    <input type="password" name="current_password" class="form-control"
                                        placeholder="Enter current password">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">New Password</label>
                                    <input type="password" name="new_password" class="form-control"
                                        placeholder="Enter new password (min 6 chars)">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Confirm Password</label>
                                    <input type="password" name="confirm_password" class="form-control"
                                        placeholder="Confirm new password">
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <button type="submit" class="btn-save">
                                    <i class="bi bi-check2-circle me-2"></i> Save Changes
                                </button>
                                <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4">
                                    <i class="bi bi-arrow-left me-2"></i> Back
                                </a>
                            </div>
                        </form>

                        <hr class="my-4">

                        <!-- ===== STATS ===== -->
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="stat-box">
                                    <div class="number"><?= $orderCount ?></div>
                                    <div class="label">Total Orders</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-box">
                                    <div class="number"><?= $pendingOrders ?></div>
                                    <div class="label">Pending Orders</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-box">
                                    <div class="number"><?= $completedOrders ?></div>
                                    <div class="label">Completed Orders</div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 text-center">
                            <small class="text-muted">
                                <i class="bi bi-shield-check me-1"></i>
                                Your information is secure and private
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== SCRIPTS ===== -->
    <script>
        // ===== IMAGE PREVIEW =====
        document.getElementById('profileImageInput').addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    document.getElementById('profilePreview').src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        // ===== AUTO-HIDE ALERTS =====
        document.querySelectorAll('.alert-custom').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        });

        // ===== KEYBOARD SHORTCUT: ESC to close alerts =====
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.alert-custom').forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => alert.remove(), 500);
                });
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>