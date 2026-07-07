<?php
session_start();
require_once "../config/db.php";

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';

// Get products
$result = $conn->query("SELECT * FROM products ORDER BY product_id DESC LIMIT 6");

// Get cart count
$cartCount = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += $item['qty'] ?? 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flavoria - Delicious Food</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        /* ========================================
               RESET & BASE
               ======================================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8f7f4;
            overflow-x: hidden;
            scroll-behavior: smooth;
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #1a1a2e;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #c0392b;
        }

        /* ========================================
               NAVBAR
               ======================================== */
        .navbar-custom {
            background: rgba(26, 26, 46, 0.97);
            backdrop-filter: blur(16px);
            padding: 10px 0;
            box-shadow: 0 2px 30px rgba(0, 0, 0, 0.2);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }

        .navbar-custom.scrolled {
            background: rgba(26, 26, 46, 0.99);
            padding: 6px 0;
            box-shadow: 0 4px 40px rgba(0, 0, 0, 0.3);
        }

        .navbar-custom .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            font-size: 26px;
            color: #f5cba7;
            text-decoration: none;
            letter-spacing: 1px;
            transition: all 0.3s;
        }

        .navbar-custom .navbar-brand:hover {
            color: #fff;
        }

        .navbar-custom .navbar-brand i {
            color: #e74c3c;
            margin-right: 10px;
        }

        .navbar-custom .nav-link {
            color: rgba(255, 255, 255, 0.65);
            font-weight: 500;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 8px 18px;
            border-radius: 30px;
            transition: all 0.3s;
            position: relative;
        }

        .navbar-custom .nav-link:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.06);
        }

        .navbar-custom .nav-link.active {
            color: #fff;
            background: rgba(231, 76, 60, 0.15);
        }

        .navbar-custom .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: 4px;
            left: 50%;
            transform: translateX(-50%);
            width: 16px;
            height: 2px;
            background: #e74c3c;
            border-radius: 10px;
        }

        .navbar-custom .cart-badge {
            position: relative;
        }

        .navbar-custom .cart-badge .badge-count {
            position: absolute;
            top: -4px;
            right: 2px;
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
            border: 2px solid rgba(26, 26, 46, 0.95);
            animation: pulse-badge 2s ease-in-out infinite;
        }

        @keyframes pulse-badge {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.15);
            }
        }

        /* ========================================
               BUTTONS
               ======================================== */
        .btn-login {
            background: transparent;
            color: rgba(255, 255, 255, 0.7);
            border: 1.5px solid rgba(255, 255, 255, 0.12);
            padding: 6px 20px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 12px;
            transition: all 0.3s;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-login:hover {
            background: rgba(255, 255, 255, 0.06);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.25);
        }

        .btn-register {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 6px 20px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 12px;
            border: none;
            transition: all 0.3s;
            box-shadow: 0 4px 16px rgba(231, 76, 60, 0.25);
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(231, 76, 60, 0.35);
            color: #fff;
        }

        .btn-user {
            background: rgba(255, 255, 255, 0.06);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 6px 18px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 12px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .btn-user:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
        }

        .btn-user .avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            color: #fff;
        }

        .dropdown-menu-custom {
            background: rgba(26, 26, 46, 0.98);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 16px;
            padding: 8px 0;
            min-width: 200px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            margin-top: 8px;
        }

        .dropdown-menu-custom .dropdown-item {
            color: rgba(255, 255, 255, 0.7);
            font-size: 13px;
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

        .btn-book-table {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 8px 22px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border: none;
            transition: all 0.3s;
            box-shadow: 0 4px 20px rgba(231, 76, 60, 0.3);
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-book-table:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 35px rgba(231, 76, 60, 0.4);
            color: #fff;
        }

        /* ========================================
               HERO SECTION
               ======================================== */
        .hero-section {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 160px 0 100px;
            background:
                linear-gradient(160deg,
                    rgba(26, 26, 46, 0.92) 0%,
                    rgba(22, 33, 62, 0.88) 40%,
                    rgba(15, 52, 96, 0.90) 100%),
                url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=1600&q=80') center/cover no-repeat fixed;
            background-attachment: fixed;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 700px;
            height: 700px;
            background: radial-gradient(circle, rgba(231, 76, 60, 0.08) 0%, transparent 70%);
            border-radius: 50%;
            animation: float-glow 10s ease-in-out infinite;
        }

        .hero-section::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(245, 203, 167, 0.05) 0%, transparent 70%);
            border-radius: 50%;
            animation: float-glow 12s ease-in-out infinite reverse;
        }

        @keyframes float-glow {

            0%,
            100% {
                transform: translate(0, 0) scale(1);
            }

            50% {
                transform: translate(30px, -20px) scale(1.1);
            }
        }

        .hero-section .deco-line {
            position: absolute;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(245, 203, 167, 0.12), transparent);
            width: 50%;
            left: 25%;
        }

        .hero-section .deco-line.top {
            top: 100px;
        }

        .hero-section .deco-line.bottom {
            bottom: 100px;
        }

        .hero-section .deco-dots {
            position: absolute;
            width: 180px;
            height: 180px;
            background-image: radial-gradient(rgba(245, 203, 167, 0.05) 2px, transparent 2px);
            background-size: 24px 24px;
            opacity: 0.5;
        }

        .hero-section .deco-dots.top-right {
            top: 80px;
            right: 80px;
        }

        .hero-section .deco-dots.bottom-left {
            bottom: 80px;
            left: 80px;
        }

        .hero-title {
            font-family: 'Playfair Display', serif;
            font-size: 64px;
            font-weight: 900;
            color: #fff;
            line-height: 1.08;
            position: relative;
            z-index: 2;
        }

        .hero-title .highlight {
            background: linear-gradient(135deg, #f5cba7, #e74c3c);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: inline-block;
            animation: fire-flicker 3s ease-in-out infinite;
        }

        @keyframes fire-flicker {

            0%,
            100% {
                opacity: 1;
                transform: scale(1);
            }

            50% {
                opacity: 0.9;
                transform: scale(1.02);
            }
        }

        .hero-subtitle {
            color: rgba(255, 255, 255, 0.7);
            font-size: 17px;
            line-height: 1.9;
            max-width: 480px;
            position: relative;
            z-index: 2;
        }

        .hero-subtitle strong {
            color: #f5cba7;
        }

        .btn-hero {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            padding: 16px 44px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border: none;
            transition: all 0.3s;
            box-shadow: 0 8px 35px rgba(231, 76, 60, 0.4);
            text-decoration: none;
            display: inline-block;
            position: relative;
            z-index: 2;
            overflow: hidden;
        }

        .btn-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.15), transparent);
            transition: left 0.6s ease;
        }

        .btn-hero:hover::before {
            left: 100%;
        }

        .btn-hero:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 14px 50px rgba(231, 76, 60, 0.55);
            color: #fff;
        }

        .hero-stats {
            display: flex;
            gap: 40px;
            margin-top: 30px;
            position: relative;
            z-index: 2;
        }

        .hero-stats .stat-item {
            text-align: center;
        }

        .hero-stats .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: #fff;
            font-family: 'Playfair Display', serif;
        }

        .hero-stats .stat-number span {
            color: #f5cba7;
        }

        .hero-stats .stat-label {
            color: rgba(255, 255, 255, 0.4);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 2px;
        }

        .hero-image-wrapper {
            position: relative;
            z-index: 2;
        }

        .hero-image {
            border-radius: 28px;
            box-shadow: 0 40px 80px rgba(0, 0, 0, 0.5);
            animation: float-image 5s ease-in-out infinite;
            max-width: 100%;
            border: 2px solid rgba(255, 255, 255, 0.06);
        }

        @keyframes float-image {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-18px);
            }
        }

        .floating-badge {
            position: absolute;
            background: rgba(26, 26, 46, 0.88);
            backdrop-filter: blur(16px);
            padding: 14px 22px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            display: flex;
            align-items: center;
            gap: 14px;
            animation: float-badge 4s ease-in-out infinite;
            z-index: 3;
        }

        .floating-badge.top-right {
            top: -10px;
            right: -10px;
            animation-delay: 0.5s;
        }

        .floating-badge.bottom-left {
            bottom: 10px;
            left: -10px;
            animation-delay: 1.2s;
        }

        @keyframes float-badge {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-12px);
            }
        }

        .floating-badge i {
            font-size: 22px;
            color: #f5cba7;
        }

        .floating-badge .badge-text {
            font-weight: 600;
            font-size: 14px;
            color: #fff;
        }

        .floating-badge .badge-text small {
            display: block;
            font-weight: 400;
            font-size: 11px;
            color: rgba(255, 255, 255, 0.5);
        }

        /* ========================================
               FEATURES
               ======================================== */
        .feature-card {
            text-align: center;
            padding: 40px 28px;
            background: #fff;
            border-radius: 24px;
            border: 1px solid rgba(0, 0, 0, 0.04);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #e74c3c, #f5cba7);
            opacity: 0;
            transition: all 0.4s;
        }

        .feature-card:hover::before {
            opacity: 1;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
        }

        .feature-card .feature-icon {
            width: 72px;
            height: 72px;
            background: rgba(231, 76, 60, 0.08);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            font-size: 30px;
            color: #e74c3c;
            transition: all 0.4s;
        }

        .feature-card:hover .feature-icon {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            transform: scale(1.1) rotate(-8deg);
        }

        .feature-card h5 {
            font-weight: 700;
            font-size: 18px;
            color: #1a1a2e;
        }

        .feature-card p {
            color: #6b7280;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 0;
        }

        /* ========================================
               MENU
               ======================================== */
        .menu-card {
            background: #fff;
            border-radius: 24px;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.04);
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
        }

        .menu-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 24px 70px rgba(0, 0, 0, 0.1);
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
            transition: transform 0.7s cubic-bezier(0.4, 0, 0.2, 1);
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
            font-family: 'Playfair Display', serif;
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
            box-shadow: 0 4px 16px rgba(231, 76, 60, 0.2);
            text-decoration: none;
        }

        .menu-card .menu-body .btn-order:hover {
            transform: scale(1.06);
            box-shadow: 0 8px 28px rgba(231, 76, 60, 0.35);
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
            animation: pulse-badge 2s ease-in-out infinite;
            z-index: 2;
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

        /* ========================================
               GALLERY
               ======================================== */
        .gallery-item {
            border-radius: 20px;
            overflow: hidden;
            position: relative;
            cursor: pointer;
        }

        .gallery-item img {
            width: 100%;
            height: 260px;
            object-fit: cover;
            transition: transform 0.7s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .gallery-item:hover img {
            transform: scale(1.1);
        }

        .gallery-item .gallery-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(26, 26, 46, 0.7);
            backdrop-filter: blur(4px);
            opacity: 0;
            transition: all 0.4s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .gallery-item:hover .gallery-overlay {
            opacity: 1;
        }

        .gallery-item .gallery-overlay i {
            font-size: 44px;
            color: #fff;
            transform: scale(0.6) rotate(-20deg);
            transition: all 0.4s;
        }

        .gallery-item:hover .gallery-overlay i {
            transform: scale(1) rotate(0deg);
        }

        /* ========================================
               TESTIMONIALS
               ======================================== */
        .testimonial-card {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            padding: 34px 30px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.04);
            transition: all 0.4s;
            height: 100%;
        }

        .testimonial-card:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateY(-8px);
            border-color: rgba(255, 255, 255, 0.08);
        }

        .testimonial-card .stars {
            color: #f59e0b;
            margin-bottom: 14px;
            font-size: 15px;
            letter-spacing: 2px;
        }

        .testimonial-card .testimonial-text {
            color: rgba(255, 255, 255, 0.8);
            font-size: 15px;
            line-height: 1.8;
            font-style: italic;
        }

        .testimonial-card .testimonial-name {
            font-weight: 700;
            color: #fff;
            margin-top: 12px;
            font-size: 16px;
        }

        .testimonial-card .testimonial-role {
            color: rgba(255, 255, 255, 0.35);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* ========================================
               SECTION HEADERS
               ======================================== */
        .section-subtitle {
            color: #e74c3c;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 4px;
            background: rgba(231, 76, 60, 0.08);
            display: inline-block;
            padding: 6px 24px;
            border-radius: 50px;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 44px;
            font-weight: 800;
            color: #1a1a2e;
            margin-top: 12px;
        }

        .section-title span {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .section-desc {
            color: #6b7280;
            font-size: 15px;
            max-width: 500px;
            margin: 8px auto 0;
        }

        /* ========================================
               FOOTER
               ======================================== */
        .footer {
            background: #0f0f1a;
            color: #fff;
            padding: 70px 0 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.04);
        }

        .footer .brand {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 800;
            color: #f5cba7;
        }

        .footer .brand i {
            color: #e74c3c;
            margin-right: 10px;
        }

        .footer p {
            color: rgba(255, 255, 255, 0.4);
            line-height: 1.8;
            font-size: 14px;
        }

        .footer h5 {
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.5);
            margin-bottom: 16px;
        }

        .footer .footer-links {
            list-style: none;
            padding: 0;
        }

        .footer .footer-links li {
            margin-bottom: 10px;
        }

        .footer .footer-links a {
            color: rgba(255, 255, 255, 0.35);
            text-decoration: none;
            transition: all 0.3s;
            font-size: 14px;
        }

        .footer .footer-links a:hover {
            color: #f5cba7;
            padding-left: 6px;
        }

        .footer .social-links a {
            display: inline-block;
            width: 42px;
            height: 42px;
            background: rgba(255, 255, 255, 0.04);
            border-radius: 50%;
            text-align: center;
            line-height: 42px;
            color: rgba(255, 255, 255, 0.4);
            transition: all 0.3s;
            margin-right: 8px;
        }

        .footer .social-links a:hover {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: #fff;
            transform: translateY(-4px);
        }

        .footer .contact-info li {
            color: rgba(255, 255, 255, 0.4);
            font-size: 14px;
            margin-bottom: 10px;
            list-style: none;
        }

        .footer .contact-info li i {
            color: #f5cba7;
            margin-right: 10px;
            width: 20px;
        }

        .footer .copyright {
            border-top: 1px solid rgba(255, 255, 255, 0.04);
            padding-top: 24px;
            margin-top: 40px;
            text-align: center;
            color: rgba(255, 255, 255, 0.2);
            font-size: 13px;
        }

        .footer .copyright i {
            color: #e74c3c;
        }

        /* ========================================
               RESPONSIVE
               ======================================== */
        @media (max-width: 992px) {
            .hero-title {
                font-size: 48px;
            }

            .hero-section .deco-dots {
                display: none;
            }

            .floating-badge {
                display: none;
            }

            .navbar-custom .d-flex {
                flex-wrap: wrap;
                justify-content: center;
                gap: 6px;
                margin-top: 8px;
                padding-bottom: 4px;
            }

            .btn-book-table {
                padding: 6px 16px;
                font-size: 11px;
            }

            .btn-login,
            .btn-register,
            .btn-user {
                padding: 4px 14px;
                font-size: 11px;
            }

            .hero-section {
                background-attachment: scroll;
            }

            .section-title {
                font-size: 36px;
            }
        }

        @media (max-width: 768px) {
            .hero-section {
                padding: 130px 0 50px;
                text-align: center;
            }

            .hero-title {
                font-size: 38px;
            }

            .hero-subtitle {
                margin: 0 auto 30px;
                max-width: 100%;
            }

            .hero-stats {
                justify-content: center;
                gap: 24px;
            }

            .hero-stats .stat-number {
                font-size: 22px;
            }

            .section-title {
                font-size: 30px;
            }

            .hero-section .deco-line {
                display: none;
            }

            .menu-card .menu-img-wrapper {
                height: 200px;
            }

            .feature-card {
                padding: 30px 20px;
            }
        }

        @media (max-width: 576px) {
            .hero-title {
                font-size: 30px;
            }

            .btn-book-table {
                display: none;
            }

            .btn-login,
            .btn-register {
                padding: 4px 12px;
                font-size: 10px;
            }

            .hero-stats {
                flex-wrap: wrap;
                gap: 12px;
            }

            .hero-stats .stat-item {
                flex: 1;
                min-width: 70px;
            }

            .hero-stats .stat-number {
                font-size: 18px;
            }

            .hero-stats .stat-label {
                font-size: 10px;
            }

            .btn-hero {
                padding: 14px 32px;
                font-size: 12px;
            }

            .section-title {
                font-size: 26px;
            }

            .section-subtitle {
                font-size: 10px;
                letter-spacing: 2px;
                padding: 4px 16px;
            }

            .menu-card .menu-body {
                padding: 18px 18px 20px;
            }

            .menu-card .menu-body .menu-price {
                font-size: 20px;
            }

            .footer {
                padding: 40px 0 20px;
            }

            .footer .brand {
                font-size: 22px;
            }
        }

        /* ========================================
               UTILITY CLASSES
               ======================================== */
        .bg-soft-red {
            background: rgba(231, 76, 60, 0.04);
        }

        .text-gradient {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .shadow-hover {
            transition: all 0.3s;
        }

        .shadow-hover:hover {
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
        }

        .rounded-4 {
            border-radius: 24px !important;
        }
    </style>
</head>

<body>

    <!-- ========================================
    NAVBAR
    ======================================== -->
    <nav class="navbar navbar-expand-lg navbar-custom" id="mainNav">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-shop"></i>Flavoria
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link active" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#menu">Menu</a></li>
                    <li class="nav-item"><a class="nav-link" href="#gallery">Gallery</a></li>
                    <li class="nav-item"><a class="nav-link" href="#testimonials">Reviews</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                    <li class="nav-item">
                        <a class="nav-link cart-badge" href="cart.php">
                            <i class="bi bi-cart"></i>
                            <?php if ($cartCount > 0): ?>
                                <span class="badge-count"><?= $cartCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if ($isLoggedIn): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="order-history.php">
                                <i class="bi bi-clock-history"></i> Orders
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <?php if ($isLoggedIn): ?>
                        <div class="dropdown">
                            <button class="btn-user dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <span class="avatar"><?= strtoupper(substr($userName, 0, 1)) ?></span>
                                <?= htmlspecialchars($userName) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-custom dropdown-menu-end">
                                <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person"></i> My Profile</a>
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
                        <a href="../auth/login.php" class="btn-login">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Login
                        </a>
                        <a href="../auth/register.php" class="btn-register">
                            <i class="bi bi-person-plus me-1"></i> Register
                        </a>
                    <?php endif; ?>

                    <a href="../client/book-table.php" class="btn-book-table">
                        <i class="bi bi-calendar-check me-2"></i>Book Table
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- ========================================
    HERO SECTION
    ======================================== -->
    <section class="hero-section" id="home">
        <div class="deco-line top"></div>
        <div class="deco-line bottom"></div>
        <div class="deco-dots top-right"></div>
        <div class="deco-dots bottom-left"></div>

        <div class="container position-relative" style="z-index: 2;">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="badge bg-danger bg-opacity-25 text-warning px-4 py-2 rounded-pill mb-3 d-inline-block"
                        style="font-weight: 600; letter-spacing: 0.5px; font-size: 12px;">
                        <i class="bi bi-star-fill me-2"></i> Award Winning Restaurant
                    </span>
                    <h1 class="hero-title">
                        Welcome to<br><span class="highlight">Flavoria</span>
                    </h1>
                    <p class="hero-subtitle">
                        Discover a world of taste with our carefully crafted dishes made from the
                        finest ingredients. <strong>Good food, good mood.</strong>
                    </p>
                    <a href="#menu" class="btn-hero">
                        Explore Menu <i class="bi bi-arrow-right ms-2"></i>
                    </a>

                    <div class="hero-stats">
                        <div class="stat-item">
                            <div class="stat-number">1.2k<span>+</span></div>
                            <div class="stat-label">Happy Customers</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">4.8<span>★</span></div>
                            <div class="stat-label">Average Rating</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">50<span>+</span></div>
                            <div class="stat-label">Dishes</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image-wrapper">
                        <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=800&h=600&fit=crop"
                            alt="Delicious Food" class="hero-image img-fluid">
                        <div class="floating-badge top-right">
                            <i class="bi bi-star-fill"></i>
                            <div class="badge-text">
                                4.8 ★ <small>1,200+ Reviews</small>
                            </div>
                        </div>
                        <div class="floating-badge bottom-left">
                            <i class="bi bi-clock"></i>
                            <div class="badge-text">
                                Fresh Daily <small>Made with love</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================
    FEATURES SECTION
    ======================================== -->
    <section class="py-5" id="about" style="background: #f8f7f4;">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-flower1"></i></div>
                        <h5>Quality Ingredients</h5>
                        <p>We use the freshest, locally-sourced ingredients for every dish we create.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-chef-hat"></i></div>
                        <h5>Expert Chefs</h5>
                        <p>Our world-class chefs bring passion and creativity to every plate.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-house-heart"></i></div>
                        <h5>Cozy Ambience</h5>
                        <p>Enjoy your meal in a warm, welcoming atmosphere perfect for any occasion.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================
    MENU SECTION
    ======================================== -->
    <section class="py-5" id="menu" style="background: #ffffff;">
        <div class="container">
            <div class="text-center mb-5">
                <span class="section-subtitle">Our Specials</span>
                <h2 class="section-title">Delicious <span>Menu</span></h2>
                <p class="section-desc">Explore our carefully crafted dishes made with love and passion</p>
            </div>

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
                                        <?= htmlspecialchars(substr($row['description'] ?? '', 0, 45)) ?>
                                        <?= (strlen($row['description'] ?? '') > 45) ? '...' : '' ?>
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
                        <i class="bi bi-emoji-smile display-1 text-muted d-block mb-3"></i>
                        <p class="text-muted">Our menu is being prepared with love. Check back soon!</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="text-center mt-5">
                <a href="menu.php" class="btn btn-outline-danger rounded-pill px-5 py-3 fw-bold"
                    style="transition: all 0.3s; border-width: 2px;">
                    View Full Menu <i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- ========================================
    GALLERY SECTION
    ======================================== -->
    <section class="py-5" id="gallery" style="background: #f8f7f4;">
        <div class="container">
            <div class="text-center mb-5">
                <span class="section-subtitle">Our Gallery</span>
                <h2 class="section-title">Food <span>Gallery</span></h2>
                <p class="section-desc">A visual journey through our most delicious creations</p>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="gallery-item">
                        <img src="https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=400&h=300&fit=crop"
                            alt="Food">
                        <div class="gallery-overlay"><i class="bi bi-search"></i></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="gallery-item">
                        <img src="https://images.unsplash.com/photo-1540189549336-e6e99c3679fe?w=400&h=300&fit=crop"
                            alt="Food">
                        <div class="gallery-overlay"><i class="bi bi-search"></i></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="gallery-item">
                        <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=400&h=300&fit=crop"
                            alt="Food">
                        <div class="gallery-overlay"><i class="bi bi-search"></i></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="gallery-item">
                        <img src="https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?w=400&h=300&fit=crop"
                            alt="Food">
                        <div class="gallery-overlay"><i class="bi bi-search"></i></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="gallery-item">
                        <img src="https://images.unsplash.com/photo-1565958011703-44f9829ba187?w=400&h=300&fit=crop"
                            alt="Food">
                        <div class="gallery-overlay"><i class="bi bi-search"></i></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="gallery-item">
                        <img src="https://images.unsplash.com/photo-1550547660-d9450f859349?w=800&h=300&fit=crop"
                            alt="Food">
                        <div class="gallery-overlay"><i class="bi bi-search"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================
    TESTIMONIALS SECTION
    ======================================== -->
    <section class="py-5" id="testimonials" style="background: #1a1a2e;">
        <div class="container">
            <div class="text-center mb-5">
                <span class="badge bg-warning bg-opacity-10 text-warning px-4 py-2 rounded-pill"
                    style="font-weight: 600; letter-spacing: 0.5px; font-size: 12px;">
                    <i class="bi bi-chat-quote me-2"></i>Testimonials
                </span>
                <h2 class="text-white"
                    style="font-family: 'Playfair Display', serif; font-size: 40px; font-weight: 800; margin-top: 12px;">
                    What Our <span
                        style="background: linear-gradient(135deg, #f5cba7, #e74c3c); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Customers
                        Say</span>
                </h2>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <div class="stars"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i
                                class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i
                                class="bi bi-star-fill"></i></div>
                        <p class="testimonial-text">"Absolutely amazing! The food is incredible and the service is
                            top-notch. Highly recommended!"</p>
                        <h6 class="testimonial-name">Sophia Martinez</h6>
                        <p class="testimonial-role">Food Enthusiast</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <div class="stars"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i
                                class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i
                                class="bi bi-star-fill"></i></div>
                        <p class="testimonial-text">"The atmosphere is cozy and welcoming. Every dish is a masterpiece
                            of flavors."</p>
                        <h6 class="testimonial-name">James Wilson</h6>
                        <p class="testimonial-role">Regular Customer</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <div class="stars"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i
                                class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i
                                class="bi bi-star-half"></i></div>
                        <p class="testimonial-text">"Flavoria exceeded all my expectations. A must-visit restaurant for
                            food lovers!"</p>
                        <h6 class="testimonial-name">Emma Thompson</h6>
                        <p class="testimonial-role">Food Critic</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================================
    FOOTER
    ======================================== -->
    <footer class="footer" id="contact">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="brand"><i class="bi bi-shop"></i> Flavoria</div>
                    <p class="mt-3">Discover a world of taste with our carefully crafted dishes made from the finest
                        ingredients.</p>
                    <div class="social-links">
                        <a href="#"><i class="bi bi-facebook"></i></a>
                        <a href="#"><i class="bi bi-instagram"></i></a>
                        <a href="#"><i class="bi bi-twitter"></i></a>
                        <a href="#"><i class="bi bi-youtube"></i></a>
                        <a href="#"><i class="bi bi-tiktok"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="footer-links">
                        <li><a href="#home">Home</a></li>
                        <li><a href="#menu">Menu</a></li>
                        <li><a href="#about">About Us</a></li>
                        <li><a href="#gallery">Gallery</a></li>
                        <li><a href="#contact">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4">
                    <h5>Contact Info</h5>
                    <ul class="contact-info">
                        <li><i class="bi bi-geo-alt"></i> 123 Street, Phnom Penh</li>
                        <li><i class="bi bi-envelope"></i> info@flavoria.com</li>
                        <li><i class="bi bi-phone"></i> +855 12 345 678</li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4">
                    <h5>Opening Hours</h5>
                    <ul class="contact-info">
                        <li><i class="bi bi-clock"></i> Mon - Fri: 9:00 AM - 10:00 PM</li>
                        <li><i class="bi bi-clock"></i> Sat - Sun: 10:00 AM - 11:00 PM</li>
                        <li><i class="bi bi-calendar-check"></i> Holidays: 10:00 AM - 9:00 PM</li>
                    </ul>
                </div>
            </div>
            <div class="copyright">
                &copy; 2026 <strong>Flavoria</strong>. All Rights Reserved. Made with <i class="bi bi-heart-fill"></i>
                by Flavoria Team
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // ===== NAVBAR SCROLL EFFECT =====
        window.addEventListener('scroll', function () {
            const navbar = document.getElementById('mainNav');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // ===== SMOOTH SCROLL FOR NAV LINKS =====
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    const offsetTop = target.offsetTop - 80;
                    window.scrollTo({
                        top: offsetTop,
                        behavior: 'smooth'
                    });
                }
            });
        });

        // ===== CLOSE MOBILE MENU ON LINK CLICK =====
        document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {
            link.addEventListener('click', () => {
                const navbarCollapse = document.getElementById('navbarNav');
                const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
                if (bsCollapse) {
                    bsCollapse.hide();
                }
            });
        });
    </script>
</body>
</html>