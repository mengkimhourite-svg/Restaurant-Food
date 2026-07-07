<?php
session_start();
require_once "../../config/db.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== GET DATA =====
$id = intval($_POST['category_id'] ?? 0);
$name = trim($_POST['category_name'] ?? '');

// ===== VALIDATE =====
if ($id <= 0 || $name == '') {
    $_SESSION['error'] = "Invalid data provided";
    header("Location: index.php?error=invalid_data");
    exit;
}

// ===== CHECK IF IMAGE IS UPLOADED =====
$has_new_image = isset($_FILES['category_image']) && $_FILES['category_image']['error'] === UPLOAD_ERR_OK && !empty($_FILES['category_image']['name']);

if ($has_new_image) {

    $image = $_FILES['category_image']['name'];
    $tmp = $_FILES['category_image']['tmp_name'];
    $size = $_FILES['category_image']['size'];
    $type = $_FILES['category_image']['type'];

    // ===== VALIDATE FILE TYPE =====
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($type, $allowed_types)) {
        $_SESSION['error'] = "Invalid file type. Please use JPG, PNG, GIF, or WEBP.";
        header("Location: edit.php?id=$id");
        exit;
    }

    // ===== VALIDATE FILE SIZE (2MB MAX) =====
    if ($size > 2 * 1024 * 1024) {
        $_SESSION['error'] = "File size must be less than 2MB!";
        header("Location: edit.php?id=$id");
        exit;
    }

    // ===== GET OLD IMAGE TO DELETE =====
    $stmt = $conn->prepare("SELECT category_image FROM categories WHERE category_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $old = $result->fetch_assoc();
    $stmt->close();

    // ===== CREATE UPLOAD FOLDER =====
    $upload_dir = "../uploads/categories/";
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // ===== GENERATE UNIQUE FILENAME =====
    $extension = pathinfo($image, PATHINFO_EXTENSION);
    $newName = time() . "_" . uniqid() . "." . $extension;

    // ===== MOVE NEW FILE =====
    if (move_uploaded_file($tmp, $upload_dir . $newName)) {

        // ===== DELETE OLD IMAGE =====
        if (!empty($old['category_image'])) {
            $old_path = $upload_dir . $old['category_image'];
            if (file_exists($old_path)) {
                unlink($old_path);
            }
        }

        // ===== UPDATE WITH NEW IMAGE =====
        $stmt = $conn->prepare("UPDATE categories SET category_name = ?, category_image = ? WHERE category_id = ?");
        $stmt->bind_param("ssi", $name, $newName, $id);

        if ($stmt->execute()) {
            $_SESSION['success'] = "Category updated successfully!";
            header("Location: index.php?success=1");
            exit;
        } else {
            // Delete uploaded file if database fails
            unlink($upload_dir . $newName);
            $_SESSION['error'] = "Database error: " . $conn->error;
            header("Location: edit.php?id=$id");
            exit;
        }

    } else {
        $_SESSION['error'] = "Failed to upload image";
        header("Location: edit.php?id=$id");
        exit;
    }

} else {

    // ===== UPDATE WITHOUT IMAGE =====
    $stmt = $conn->prepare("UPDATE categories SET category_name = ? WHERE category_id = ?");
    $stmt->bind_param("si", $name, $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Category updated successfully!";
        header("Location: index.php?success=1");
        exit;
    } else {
        $_SESSION['error'] = "Database error: " . $conn->error;
        header("Location: edit.php?id=$id");
        exit;
    }
}

$stmt->close();
$conn->close();
exit;
?>