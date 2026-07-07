<?php
require_once "../config/db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $price = $_POST['price'];
    $qty = $_POST['qty'];
    $des = trim($_POST['des']);

    // print_r($_FILES['image']);

    if (!empty($_FILES['image']['name'])) {
        $image_name = $_FILES['image']['name'];
        $image_tmp = $_FILES['image']['tmp_name'];

        $path = "images/" . time() . "_" . $image_name;

        move_uploaded_file($image_tmp, $path);

        $insert = $conn->query("INSERT INTO products (p_title, p_price, p_qty, p_image, description) 
                                VALUES ('$title', $price, $qty, '$path', '$des')");
        $conn->close();
    } else {
        $insert = $conn->query("INSERT INTO products (p_title, p_price, p_qty, description) 
                                VALUES ('$title', $price, $qty, '$des')");
        $conn->close();
    }

    if ($insert) {
        header("Location: index.php");
        exit;
    } else {
        header("Location: form_insert.php");
        exit;
    }
}
?>