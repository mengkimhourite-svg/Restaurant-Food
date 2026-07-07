<?php
    $conn = new mysqli("localhost", "root", "", "middleware", 3308);

    if ($conn->connect_error){
        die("connection Faild: " . $conn->connect_error);
    }

?>