<?php
session_start();

require_once __DIR__ . "/../config/db.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ================= REGISTER ================= */
if (isset($_POST['register'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['pwd'], PASSWORD_DEFAULT);
    $role = 'user';

    // check email
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $_SESSION['error'] = "Email already exists!";
        header("Location: ../auth/register.php");
        exit();
    }

    // insert
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $password, $role);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Registration successful!";
        header("Location: ../auth/login.php");
    } else {
        $_SESSION['error'] = "Registration failed!";
        header("Location: ../auth/register.php");
    }
    exit();
}

/* ================= LOGIN ================= */
if (isset($_POST['login'])) {

    $email = trim($_POST['email']);
    $password = $_POST['pwd'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../client/index.php");
            }
            exit();

        } else {
            $_SESSION['error'] = "Wrong password!";
            header("Location: ../auth/login.php");
            exit();
        }

    } else {
        $_SESSION['error'] = "Email not found!";
        header("Location: ../auth/login.php");
        exit();
    }
}
?>