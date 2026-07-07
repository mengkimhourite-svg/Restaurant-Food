<?php
// config/db.php
$conn = new mysqli("localhost", "root", "", "restaurant_food", 3308);

if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
//echo "✅ Connection successful!";
?>