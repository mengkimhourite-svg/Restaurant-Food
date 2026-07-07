<?php
session_start();
require_once "../../config/db.php";

// ===== CHECK IF FORM WAS SUBMITTED =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

// ===== GET FORM DATA =====
$category_name = trim($_POST['category_name'] ?? '');

// ===== VALIDATION =====
if (empty($category_name)) {
    $_SESSION['error'] = "Category name is required!";
    header("Location: add.php");
    exit();
}

// ===== IMAGE UPLOAD =====
$image_name = null;
$upload_dir = "../../uploads/categories/";

// Create uploads/categories folder if not exists
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if (isset($_FILES['category_image']) && $_FILES['category_image']['error'] == 0) {
    $file = $_FILES['category_image'];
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

// ===== INSERT INTO DATABASE =====
$stmt = $conn->prepare("INSERT INTO categories (category_name, category_image) VALUES (?, ?)");
$stmt->bind_param("ss", $category_name, $image_name);

if ($stmt->execute()) {
    $_SESSION['success'] = "Category added successfully!";
    header("Location: index.php");
    exit();
} else {
    $_SESSION['error'] = "Database error: " . $conn->error;
    header("Location: add.php");
    exit();
}

$stmt->close();
$conn->close();
?>