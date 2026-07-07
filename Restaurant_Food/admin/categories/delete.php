<?php
require_once "../../config/db.php";

// Get and validate ID
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid Category ID");
}

// ===== DELETE CATEGORY =====
$stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    // Check if any rows were affected
    if ($stmt->affected_rows > 0) {
        header("Location: index.php?success=deleted");
        exit();
    } else {
        header("Location: index.php?error=not_found");
        exit();
    }
} else {
    header("Location: index.php?error=delete_failed");
    exit();
}

$stmt->close();
$conn->close();
exit;
?>