<?php
session_start();
require_once "../config/db.php";

// Get all products
$result = $conn->query("SELECT * FROM products ORDER BY product_id DESC");

// Get categories for filter
$categories = $conn->query("SELECT * FROM categories LIMIT 10");

// Get cart count
$cartCount = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += $item['qty'] ?? 0;
    }
}

// Filter by category
$categoryFilter = isset($_GET['category']) ? intval($_GET['category']) : 0;
if ($categoryFilter > 0) {
    $result = $conn->query("SELECT * FROM products WHERE category_id = $categoryFilter ORDER BY product_id DESC");
}

// Search
$search = isset($_GET['search']) ? $_GET['search'] : '';
if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $result = $conn->query("SELECT * FROM products WHERE product_name LIKE '%$search%' OR description LIKE '%$search%' ORDER BY product_id DESC");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Flavoria</title>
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
        }

        .navbar-custom .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            font-size: 28px;
            color: #f5cba7;
        }

        .navbar-custom .navbar-brand i {
            color: #e74c3c;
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

        .menu-section {
            padding: 130px 0 60px;
        }

        .menu-card {
            background: #fff;
            border-radius: 24px;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.04);
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.05);
            transition: all 0.4s;
            height: 100%;
        }

        .menu-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
        }

        .menu-card .menu-img-wrapper {
            height: 220px;
            overflow: hidden;
            position: relative;
        }

        .menu-card .menu-img-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s;
        }

        .menu-card:hover .menu-img-wrapper img {
            transform: scale(1.08);
        }

        .menu-card .menu-body {
            padding: 24px 26px 26px;
        }

        .menu-card .menu-body .menu-title {
            font-weight: 700;
            font-size: 18px;
            color: #1a1a2e;
            transition: color 0.3s;
        }

        .menu-card:hover .menu-body .menu-title {
            color: #e74c3c;
        }

        .menu-card .menu-body .menu-desc {
            color: #6b7280;
            font-size: 14px;
            line-height: 1.6;
            min-height: 40px;
        }

        .menu-card .menu-body .menu-price {
            color: #e74c3c;
            font-weight: 800;
            font-size: 24px;
        }

        .menu-card .menu-body .btn-order {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 8px 24px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 13px;
            border: none;
            transition: all 0.3s;
            box-shadow: 0 4px 16px rgba(231, 76, 60, 0.25);
            text-decoration: none;
        }

        .menu-card .menu-body .btn-order:hover {
            transform: scale(1.06);
            box-shadow: 0 8px 28px rgba(231, 76, 60, 0.4);
            color: #fff;
        }

        .badge-popular {
            position: absolute;
            top: 16px;
            right: 16px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 4px 18px;
            border-radius: 50px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            box-shadow: 0 4px 16px rgba(231, 76, 60, 0.3);
            animation: pulse 2s ease-in-out infinite;
            z-index: 2;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }
        }

        .badge-sold-out {
            position: absolute;
            top: 16px;
            right: 16px;
            background: #6c757d;
            color: #fff;
            padding: 4px 18px;
            border-radius: 50px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            z-index: 2;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 44px;
            font-weight: 800;
            color: #1a1a2e;
        }

        .section-title span {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .search-box input {
            padding: 10px 20px;
            border-radius: 50px;
            border: 2px solid #e8ecf1;
            width: 300px;
            transition: all 0.3s;
        }

        .search-box input:focus {
            border-color: #e74c3c;
            box-shadow: 0 0 0 4px rgba(231, 76, 60, 0.1);
            outline: none;
        }

        .filter-btn {
            padding: 8px 20px;
            border-radius: 50px;
            border: 2px solid #e8ecf1;
            background: transparent;
            transition: all 0.3s;
            text-decoration: none;
            color: #1a1a2e;
        }

        .filter-btn:hover,
        .filter-btn.active {
            border-color: #e74c3c;
            background: #e74c3c;
            color: #fff;
        }

        @media (max-width: 768px) {
            .menu-section {
                padding: 110px 0 40px;
            }

            .section-title {
                font-size: 30px;
            }

            .search-box input {
                width: 100%;
            }
        }

        @media (max-width: 576px) {
            .menu-card .menu-img-wrapper {
                height: 180px;
            }
        }
    </style>
</head>

<body>

    <!-- ===== NAVBAR ===== -->
    <nav class="navbar navbar-expand-lg navbar-custom fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="bi bi-shop"></i> Flavoria</a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link active" href="menu.php">Menu</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#gallery">Gallery</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#testimonials">Reviews</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#contact">Contact</a></li>
                    <li class="nav-item">
                        <a class="nav-link cart-badge" href="cart.php">
                            <i class="bi bi-cart"></i>
                            <?php if ($cartCount > 0): ?>
                                <span class="badge-count"><?= $cartCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="order-history.php"><i class="bi bi-clock-history"></i> Orders</a>
                    </li>
                </ul>
                <a href="#book" class="btn btn-danger rounded-pill px-4 py-2 text-white text-decoration-none">
                    <i class="bi bi-calendar-check me-2"></i>Book Table
                </a>
            </div>
        </div>
    </nav>

    <!-- ===== MENU SECTION ===== -->
    <section class="menu-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Our <span>Menu</span></h2>
                <p class="text-muted">Explore our carefully crafted dishes made with love</p>
            </div>

            <!-- Search & Filter -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <form method="GET" class="search-box">
                        <input type="text" name="search" class="form-control" placeholder="Search menu..."
                            value="<?= htmlspecialchars($search) ?>">
                    </form>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="menu.php" class="filter-btn <?= $categoryFilter == 0 ? 'active' : '' ?>">All</a>
                    <?php if ($categories && $categories->num_rows > 0): ?>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <a href="menu.php?category=<?= $cat['category_id'] ?>"
                                class="filter-btn <?= $categoryFilter == $cat['category_id'] ? 'active' : '' ?>">
                                <?= htmlspecialchars($cat['name'] ?? $cat['category_name']) ?>
                            </a>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Menu Grid -->
            <div class="row g-4">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <div class="col-md-4 col-lg-4">
                            <div class="menu-card position-relative">
                                <?php if ($row['stock'] <= 10 && $row['stock'] > 0): ?>
                                    <span class="badge-popular">🔥 Popular</span>
                                <?php endif; ?>
                                <?php if ($row['stock'] <= 0): ?>
                                    <span class="badge-sold-out">Sold Out</span>
                                <?php endif; ?>
                                <div class="menu-img-wrapper">
                                    <?php if (!empty($row['image']) && file_exists("../uploads/" . $row['image'])): ?>
                                        <img src="../uploads/<?= htmlspecialchars($row['image']) ?>"
                                            alt="<?= htmlspecialchars($row['product_name']) ?>">
                                    <?php else: ?>
                                        <img src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&h=300&fit=crop"
                                            alt="Food">
                                    <?php endif; ?>
                                </div>
                                <div class="menu-body">
                                    <h5 class="menu-title"><?= htmlspecialchars($row['product_name']) ?></h5>
                                    <p class="menu-desc">
                                        <?= htmlspecialchars(substr($row['description'] ?? '', 0, 45)) ?>        <?= (strlen($row['description'] ?? '') > 45) ? '...' : '' ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                        <span class="menu-price">$<?= number_format($row['price'], 2) ?></span>
                                        <?php if ($row['stock'] > 0): ?>
                                            <a href="cart.php?action=add&id=<?= $row['product_id'] ?>" class="btn-order">
                                                <i class="bi bi-cart-plus me-1"></i> Order
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size: 13px; font-weight: 500;">Out of Stock</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-emoji-frown" style="font-size: 48px; color: #d1d5db;"></i>
                        <h4 class="mt-3">No products found</h4>
                        <p class="text-muted">Try adjusting your search or filter</p>
                        <a href="menu.php" class="btn btn-outline-danger rounded-pill">View All Menu</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ===== FOOTER ===== -->
    <footer class="bg-dark text-white py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <h5 class="text-warning"><i class="bi bi-shop"></i> Flavoria</h5>
                    <p class="text-secondary">Discover a world of taste with our carefully crafted dishes.</p>
                </div>
                <div class="col-md-2">
                    <h5 class="text-warning">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php#home" class="text-secondary text-decoration-none">Home</a></li>
                        <li><a href="menu.php" class="text-secondary text-decoration-none">Menu</a></li>
                        <li><a href="order-history.php" class="text-secondary text-decoration-none">Orders</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5 class="text-warning">Contact</h5>
                    <ul class="list-unstyled text-secondary">
                        <li><i class="bi bi-geo-alt me-2"></i> 123 Street, Phnom Penh</li>
                        <li><i class="bi bi-envelope me-2"></i> info@flavoria.com</li>
                        <li><i class="bi bi-phone me-2"></i> +855 12 345 678</li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5 class="text-warning">Opening Hours</h5>
                    <ul class="list-unstyled text-secondary">
                        <li>Mon - Fri: 9AM - 10PM</li>
                        <li>Sat - Sun: 10AM - 11PM</li>
                    </ul>
                </div>
            </div>
            <hr class="border-secondary">
            <div class="text-center text-secondary">
                &copy; 2026 Flavoria. All Rights Reserved.
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>