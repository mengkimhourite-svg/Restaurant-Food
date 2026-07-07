<?php
session_start();
require_once "../../config/db.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM reservations WHERE reservation_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Reservation deleted successfully!';
    } else {
        $_SESSION['error'] = 'Error deleting reservation.';
    }
    $stmt->close();
} else {
    $_SESSION['error'] = 'Invalid reservation ID.';
}

header("Location: index.php");
exit();
?>