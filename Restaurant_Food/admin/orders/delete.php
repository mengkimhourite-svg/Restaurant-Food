<?php
session_start();
require_once __DIR__ . "/../../config/db.php";

// ===== GET AND VALIDATE ID =====
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['error'] = "Invalid Order ID";
    header("Location: index.php");
    exit();
}

// ===== CHECK IF ORDER EXISTS =====
$check = $conn->prepare("SELECT order_id FROM orders WHERE order_id = ?");
$check->bind_param("i", $id);
$check->execute();
$check->store_result();

if ($check->num_rows == 0) {
    $_SESSION['error'] = "Order not found";
    header("Location: index.php");
    exit();
}
$check->close();

// ===== DELETE ORDER ITEMS FIRST (Foreign Key Constraint) =====
$deleteItems = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
$deleteItems->bind_param("i", $id);
$deleteItems->execute();
$deleteItems->close();

// ===== DELETE ORDER =====
$stmt = $conn->prepare("DELETE FROM orders WHERE order_id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $_SESSION['success'] = "Order #$id deleted successfully!";
    } else {
        $_SESSION['error'] = "Order not found or already deleted";
    }
} else {
    $_SESSION['error'] = "Delete failed: " . $conn->error;
}

$stmt->close();
$conn->close();

header("Location: index.php");
exit();
?>