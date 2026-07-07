<?php
session_start();
require_once "../../config/db.php";

// ===== CHECK IF FORM SUBMITTED =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

// ===== GET FORM DATA =====
$product_id = intval($_POST['product_id'] ?? 0);
$product_name = trim($_POST['product_name'] ?? '');
$category_id = intval($_POST['category_id'] ?? 0);
$price = floatval($_POST['price'] ?? 0);
$stock = intval($_POST['stock'] ?? 0);
$description = trim($_POST['description'] ?? '');
$status = $_POST['status'] ?? 'active';

// ===== VALIDATION =====
if ($product_id <= 0) {
    $_SESSION['error'] = "Invalid product ID!";
    header("Location: index.php");
    exit();
}

if (empty($product_name)) {
    $_SESSION['error'] = "Product name is required!";
    header("Location: edit.php?id=" . $product_id);
    exit();
}

if ($price <= 0) {
    $_SESSION['error'] = "Price must be greater than 0!";
    header("Location: edit.php?id=" . $product_id);
    exit();
}

if ($stock < 0) {
    $_SESSION['error'] = "Stock cannot be negative!";
    header("Location: edit.php?id=" . $product_id);
    exit();
}

// ===== CHECK IF PRODUCT EXISTS =====
$check = $conn->prepare("SELECT image FROM products WHERE product_id = ?");
$check->bind_param("i", $product_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error'] = "Product not found!";
    header("Location: index.php");
    exit();
}

$current_product = $result->fetch_assoc();
$check->close();

// ===== IMAGE UPLOAD =====
$image_name = $current_product['image']; // Keep current image by default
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
        header("Location: edit.php?id=" . $product_id);
        exit();
    }

    // Validate file size (max 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        $_SESSION['error'] = "File size must be less than 2MB!";
        header("Location: edit.php?id=" . $product_id);
        exit();
    }

    // Move uploaded file
    $target_path = $upload_dir . $file_name;
    if (move_uploaded_file($file_tmp, $target_path)) {
        // Delete old image if exists
        if (!empty($current_product['image']) && file_exists($upload_dir . $current_product['image'])) {
            unlink($upload_dir . $current_product['image']);
        }
        $image_name = $file_name;
    } else {
        $_SESSION['error'] = "Failed to upload image!";
        header("Location: edit.php?id=" . $product_id);
        exit();
    }
}

// ===== UPDATE PRODUCT =====
// រាប់ចំនួន ? ក្នុង SQL: 7 (product_name, category_id, price, stock, description, image, status)
$stmt = $conn->prepare("
    UPDATE products 
    SET product_name = ?, 
        category_id = ?, 
        price = ?, 
        stock = ?, 
        description = ?, 
        image = ?, 
        status = ?
    WHERE product_id = ?
");

// ចំនួន bind_param: 8 (7 fields + 1 WHERE)
// "s" = string, "i" = integer, "d" = double/float
$stmt->bind_param("sidisssi", 
    $product_name,  // s
    $category_id,   // i
    $price,         // d
    $stock,         // i
    $description,   // s
    $image_name,    // s
    $status,        // s
    $product_id     // i
);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $_SESSION['success'] = "Product updated successfully!";
    } else {
        $_SESSION['success'] = "No changes were made to the product.";
    }
    header("Location: index.php");
    exit();
} else {
    $_SESSION['error'] = "Failed to update product: " . $conn->error;
    header("Location: edit.php?id=" . $product_id);
    exit();
}

$stmt->close();
$conn->close();
?>