<?php
require_once __DIR__ . "/../../config/db.php";

$customer_name = $_POST['customer_name'] ?? '';
$customer_phone = $_POST['customer_phone'] ?? '';

$product_ids = $_POST['product_id'] ?? [];
$qtys = $_POST['qty'] ?? [];

if (empty($product_ids)) {
    die("Please select at least one product!");
}

$total = 0;

/* =========================
   1. CALCULATE TOTAL
========================= */
foreach ($product_ids as $pid) {

    $stmt = $conn->prepare("SELECT * FROM products WHERE p_id=?");
    $stmt->bind_param("i", $pid);
    $stmt->execute();
    $result = $stmt->get_result();
    $p = $result->fetch_assoc();

    $qty = $qtys[$pid] ?? 1;

    $total += $p['p_price'] * $qty;
}

/* =========================
   2. INSERT ORDER
========================= */
$stmt = $conn->prepare("
    INSERT INTO orders (customer_name, phone, total)
    VALUES (?, ?, ?)
");

$stmt->bind_param("ssd", $customer_name, $customer_phone, $total);
$stmt->execute();

$order_id = $stmt->insert_id;

/* =========================
   3. INSERT ORDER ITEMS
========================= */
foreach ($product_ids as $pid) {

    $stmt = $conn->prepare("SELECT * FROM products WHERE p_id=?");
    $stmt->bind_param("i", $pid);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();

    $qty = $qtys[$pid] ?? 1;
    $price = $p['p_price'];

    $stmt2 = $conn->prepare("
        INSERT INTO order_items
        (order_id, product_id, product_name, qty, price)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt2->bind_param(
        "iisid",
        $order_id,
        $pid,
        $p['p_title'],
        $qty,
        $price
    );

    $stmt2->execute();
}

header("Location: /Restaurant_Food/Restaurant_Food/admin/orders/index.php?success=1");
exit;
?>