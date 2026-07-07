<?php
require_once "../../config/db.php";

if (!isset($_GET['id']) || !isset($_GET['status'])) {
    header("Location: index.php?error=Invalid request");
    exit();
}

$id = $_GET['id'];
$status = $_GET['status'];

// Validate status
if (!in_array($status, ['active', 'inactive'])) {
    header("Location: index.php?error=Invalid status");
    exit();
}

// Update status using product_id
$stmt = $conn->prepare("UPDATE products SET status = ? WHERE product_id = ?");
$stmt->bind_param("si", $status, $id);

if ($stmt->execute()) {
    header("Location: index.php?success=Product status updated");
} else {
    header("Location: index.php?error=" . urlencode($conn->error));
}
exit();
?>