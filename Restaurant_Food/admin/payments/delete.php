<?php
session_start();
require_once "../../config/db.php";

// ===== GET AND VALIDATE ID =====
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['error'] = "Invalid Payment ID";
    header("Location: /Restaurant-Food/Restaurant_Food/admin/payments/index.php");
    exit();
}

try {
    // ===== CHECK IF PAYMENT EXISTS =====
    $check = $conn->prepare("SELECT payment_id FROM restaurant_food_payments WHERE payment_id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows == 0) {
        $_SESSION['error'] = "Payment not found";
        header("Location: /Restaurant-Food/Restaurant_Food/admin/payments/index.php");
        exit();
    }
    $check->close();

    // ===== DELETE PAYMENT =====
    $stmt = $conn->prepare("DELETE FROM restaurant_food_payments WHERE payment_id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $_SESSION['success'] = "Payment deleted successfully!";
        } else {
            $_SESSION['error'] = "Payment not found";
        }
    } else {
        $_SESSION['error'] = "Delete failed: " . $conn->error;
    }

    $stmt->close();
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
}

$conn->close();
header("Location: /Restaurant-Food/Restaurant_Food/admin/payments/index.php");
exit();
?>