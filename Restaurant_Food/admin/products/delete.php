<?php
require_once "../../config/db.php";

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?error=No product ID provided");
    exit();
}

$id = $_GET['id'];

// First, check if product exists using product_id
$stmt = $conn->prepare("SELECT product_id, product_name, price, category_id, description, stock, image, status FROM products WHERE product_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: index.php?error=Product not found");
    exit();
}

$product = $result->fetch_assoc();

// Delete the product
$deleteStmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
$deleteStmt->bind_param("i", $id);

if ($deleteStmt->execute()) {
    // Optional: Delete the product image if it exists
    if (!empty($product['image']) && file_exists("../uploads/" . $product['image'])) {
        unlink("../uploads/" . $product['image']);
    }
    header("Location: index.php?success=Product deleted successfully");
} else {
    header("Location: index.php?error=Failed to delete product: " . $conn->error);
}
exit();
?>