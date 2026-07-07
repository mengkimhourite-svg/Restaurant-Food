<?php

session_start();
require_once "../config/connect.php";

if(isset($_POST['register'])){

    $name = $_POST['name'];
    $email = $_POST['email'];
    $pwd = password_hash($_POST['pwd'],PASSWORD_DEFAULT);

    $insert = $conn->query("INSERT INTO users(username,email,pwd)
            VALUES('$name','$email','$pwd')
    ");

    if($insert){
        header("Location: ../auth/login.php");
        exit();
    }else{
        echo "Register Failed : " . $conn->error;
    }
}

if(isset($_POST['login'])){

    $email = $_POST['email'];
    $password = $_POST['pwd'];

    $select = $conn->query("
        SELECT * FROM users
        WHERE email='$email'
    ");

    if($select->num_rows > 0){

        $user = $select->fetch_assoc();

        if(password_verify($password, $user['pwd'])){

            $_SESSION['id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['roles'];

            if($user['roles'] == 'admin'){
                header("Location: ../admin/dashboard.php");
                exit();
            }else{
                header("Location: ../client/index.php");
                exit();
            }

        }else{

            $_SESSION['error'] = "Password Not Match";
            header("Location: ../auth/login.php");
            exit();

        }

    }else{

        $_SESSION['error'] = "Email Not Found";
        header("Location: ../auth/login.php");
        exit();

    }
}