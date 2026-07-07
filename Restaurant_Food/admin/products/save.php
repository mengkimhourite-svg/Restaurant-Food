<?php
session_start();
require_once "../../config/db.php";

// ===== CHECK IF FORM SUBMITTED =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

// ===== GET FORM DATA =====
$product_name = trim($_POST['product_name'] ?? '');
$category_id = intval($_POST['category_id'] ?? 0);
$price = floatval($_POST['price'] ?? 0);
$stock = intval($_POST['stock'] ?? 0);
$description = trim($_POST['description'] ?? '');
$status = $_POST['status'] ?? 'active';

// ===== VALIDATION =====
if (empty($product_name)) {
    $_SESSION['error'] = "Product name is required!";
    header("Location: add.php");
    exit();
}

if ($category_id <= 0) {
    $_SESSION['error'] = "Please select a category!";
    header("Location: add.php");
    exit();
}

if ($price <= 0) {
    $_SESSION['error'] = "Price must be greater than 0!";
    header("Location: add.php");
    exit();
}

// ===== IMAGE UPLOAD =====
$image_name = null;
$upload_dir = "../../uploads/";

// Create uploads directory if not exists
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
    $file = $_FILES['image'];
    $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
    $file_tmp = $file['tmp_name'];
    $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    // Validate file type
    if (!in_array($file_type, $allowed_types)) {
        $_SESSION['error'] = "Invalid file type. Allowed: JPG, PNG, GIF, WEBP";
        header("Location: add.php");
        exit();
    }

    // Validate file size (max 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        $_SESSION['error'] = "File size must be less than 2MB!";
        header("Location: add.php");
        exit();
    }

    // Move uploaded file
    $target_path = $upload_dir . $file_name;
    if (move_uploaded_file($file_tmp, $target_path)) {
        $image_name = $file_name;
    } else {
        $_SESSION['error'] = "Failed to upload image!";
        header("Location: add.php");
        exit();
    }
}

// ===== INSERT PRODUCT =====
$stmt = $conn->prepare("
    INSERT INTO products (product_name, category_id, price, stock, description, image, status) 
    VALUES (?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param("sidssss", $product_name, $category_id, $price, $stock, $description, $image_name, $status);

if ($stmt->execute()) {
    $_SESSION['success'] = "Product added successfully!";
    header("Location: index.php");
    exit();
} else {
    $_SESSION['error'] = "Failed to add product: " . $conn->error;
    header("Location: add.php");
    exit();
}

$stmt->close();
$conn->close();
?>