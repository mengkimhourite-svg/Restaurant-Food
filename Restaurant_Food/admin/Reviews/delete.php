<?php
session_start();
require_once "../../config/db.php";

// ===== GET REVIEW ID =====
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['error'] = "Invalid Review ID";
    header("Location: index.php");
    exit();
}

try {
    // ===== CHECK IF REVIEW EXISTS =====
    $check = $conn->prepare("SELECT review_id FROM reviews WHERE review_id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows == 0) {
        $_SESSION['error'] = "Review not found";
        header("Location: index.php");
        exit();
    }
    $check->close();

    // ===== DELETE REVIEW =====
    $stmt = $conn->prepare("DELETE FROM reviews WHERE review_id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Review deleted successfully!";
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