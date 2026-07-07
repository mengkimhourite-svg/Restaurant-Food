<?php
require_once "../config/db.php";

if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $id = $_POST["id"];
    $title = $_POST["title"];
    $price = $_POST["price"];
    $qty = $_POST["qty"];
    $des = $_POST["des"];

    if (!empty($_FILES["images"]["tmp_name"])) {
        // Get old image and delete it
        $old_image = $conn->query("SELECT * FROM products WHERE p_id = $id")->fetch_assoc();
        if (isset($old_image['p_image']) && file_exists($old_image['p_image'])) {
            unlink($old_image['p_image']);
        }

        $image_name = $_FILES["image"]["name"];
        $tmp_name = $_FILES["image"]["tmp_name"];
        $path = "images/" . time() . "_" . $image_name;
        move_uploaded_file($tmp_name, $path);

        $update = $conn->query("UPDATE products SET 
                                p_title='$title',
                                p_price=$price,
                                p_qty=$qty,
                                p_image='$path',
                                description='$des'
                                WHERE p_id=$id");
    } else {
        $update = $conn->query("UPDATE products SET 
                                p_title='$title',
                                p_price=$price,
                                p_qty=$qty,
                                description='$des'
                                WHERE p_id=$id");
    }

    $conn->close();

    if ($update) {
        header("Location: index.php");
        exit;
    } else {
        header("Location: form_update.php?id=$id");
        exit;
    }
}
?>