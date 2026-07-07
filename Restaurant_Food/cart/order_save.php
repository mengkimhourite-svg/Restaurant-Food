<?php
session_start();
require_once "../config/db.php";

$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    echo "Cart is empty";
    exit;
}

$name = $_POST['customer_name'] ?? '';
$phone = $_POST['phone'] ?? '';
$address = $_POST['address'] ?? '';

$total = 0;

foreach ($cart as $item) {
    $total += $item['price'] * $item['qty'];
}

/* SAVE ORDER */
$stmt = $conn->prepare("INSERT INTO orders (customer_name, phone, address, total) VALUES (?, ?, ?, ?)");
$stmt->bind_param("sssd", $name, $phone, $address, $total);
$stmt->execute();

$order_id = $stmt->insert_id;

/* SAVE ITEMS */
foreach ($cart as $item) {
    $stmt2 = $conn->prepare("INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("iiid", $order_id, $item['id'], $item['qty'], $item['price']);
    $stmt2->execute();
}

/* CLEAR CART */
unset($_SESSION['cart']);

echo "
<h2>Order Success 🎉</h2>
<p>Your order ID: $order_id</p>
<a href='../menu.php'>Back to Menu</a>
";
?>