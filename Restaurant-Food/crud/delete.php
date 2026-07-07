<?php
require_once "db.php";

$id = $_GET["id"];

$product = $conn->query("SELECT * FROM products WHERE p_id = $id")->fetch_assoc();

if (isset($product['p_image']) && file_exists($product['p_image'])) {
    unlink($product['p_image']);
}

$delete = $conn->query("DELETE FROM products WHERE p_id = $id");
$conn->close();

if ($delete) {
    header("Location: index.php");
    exit;
} else {
    header("Location: index.php");
    exit;
}
?>