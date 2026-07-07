<?php
session_start();
require_once "../config/db.php";

$id = $_GET['id'] ?? 0;

// get product
$result = $conn->query("SELECT * FROM products WHERE p_id = $id");
$product = $result->fetch_assoc();

if (!$product) {
    header("Location: menu.php");
    exit;
}

// init cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// if already exists → increase qty
if (isset($_SESSION['cart'][$id])) {
    $_SESSION['cart'][$id]['qty'] += 1;
} else {
    $_SESSION['cart'][$id] = [
        "id" => $product['p_id'],
        "title" => $product['p_title'],
        "price" => $product['p_price'],
        "image" => $product['p_image'],
        "qty" => 1
    ];
}

header("Location: cart.php");
exit;
?>