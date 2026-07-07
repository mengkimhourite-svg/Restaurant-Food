<?php
session_start();
require_once "../../config/db.php";

// ===== GET AND VALIDATE ID =====
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['error'] = "Invalid Customer ID";
    header("Location: index.php");
    exit();
}

try {
    // ===== CHECK IF CUSTOMER EXISTS =====
    $check = $conn->prepare("SELECT customer_id, name FROM customers WHERE customer_id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows == 0) {
        $_SESSION['error'] = "Customer not found";
        header("Location: index.php");
        exit();
    }

    $customer = $result->fetch_assoc();
    $check->close();

    // ===== COUNT ORDERS =====
    $orderCheck = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE customer_id = ?");
    $orderCheck->bind_param("i", $id);
    $orderCheck->execute();
    $orderResult = $orderCheck->get_result();
    $orderData = $orderResult->fetch_assoc();
    $orderCheck->close();

    $totalOrders = $orderData['total'];

    // ===== DELETE CUSTOMER =====
    // (Orders will be kept with customer_id = NULL because of ON DELETE SET NULL)
    $stmt = $conn->prepare("DELETE FROM customers WHERE customer_id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $message = "Customer '{$customer['name']}' deleted successfully!";
            if ($totalOrders > 0) {
                $message .= " Their {$totalOrders} order(s) have been kept (Customer removed from orders).";
            }
            $_SESSION['success'] = $message;
        } else {
            $_SESSION['error'] = "Customer not found";
        }
    } else {
        $_SESSION['error'] = "Delete failed: " . $conn->error;
    }

    $stmt->close();
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
}

$conn->close();
header("Location: index.php");
exit();
?>