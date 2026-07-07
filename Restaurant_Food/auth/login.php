<?php

session_start();
require_once "../config/db.php";
error_reporting(E_ALL);
ini_set('display_errors', 1);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CUSTOMER LOGIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap"el="stylesheet" />

    <style>
        * {

            margin: 0;

            padding: 0;

            box-sizing: border-box;

        }



        body {

            font-family: 'Inter', sans-serif;

            min-height: 100vh;

            display: flex;

            justify-content: center;

            align-items: center;



            background: linear-gradient(135deg,

                    #c5ddff 0%,

                    #74a9ff 40%,

                    #0b5ed7 100%);

        }



        /* Container */

        .login-container {

            width: 100%;

            max-width: 750px;

            padding: 20px;

        }



        /* Login Card */

        .login-card {

            width: 100%;

            max-width: 550px;

            margin: auto;

            padding: 70px 60px;

            border-radius: 25px;

            text-align: center;

        }



        /* User Circle Icon */

        .logo-circle {

            width: 100px;

            height: 100px;

            margin: 0 auto 25px;

            border-radius: 50%;

            background: #003c8f;



            display: flex;

            justify-content: center;

            align-items: center;



            color: white;

            font-size: 48px;

        }



        /* Header */

        .login-header {

            margin-bottom: 50px;

        }



        .login-header h2 {

            color: white;

            font-size: 38px;

            font-weight: 300;

            letter-spacing: 5px;

        }



        /* Alert */

        .alert-custom {

            padding: 12px;

            margin-bottom: 20px;

            border-radius: 8px;

        }



        .alert-danger-custom {

            background: #ffd6d6;

            color: #8b0000;

        }



        .alert-success-custom {

            background: #d4ffd4;

            color: #006400;

        }



        /* Form Group */

        .form-group {

            position: relative;

            margin-bottom: 35px;

        }



        .input-group-custom {

            position: relative;

        }



        .input-icon {

            position: absolute;

            left: 0;

            top: 50%;

            transform: translateY(-50%);

            color: white;

            font-size: 22px;

        }



        /* Input */

        .form-group input {

            width: 100%;

            background: transparent;

            border: none;

            border-bottom: 2px solid rgba(255, 255, 255, .8);

            outline: none;



            padding: 10px 10px 10px 50px;



            font-size: 22px;

            color: white;

        }



        .form-group input::placeholder {

            color: white;

        }



        .form-group input:focus {

            border-bottom: 2px solid white;

        }



        /* Options */

        .form-options {

            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-top: 20px;

            color: white;

            font-size: 14px;

        }



        .remember-me {

            display: flex;

            align-items: center;

            gap: 10px;

            color: white;

        }
        .remember-me input {
            accent-color: #003c8f;

        }
        .forgot-link {
            color: white;
            text-decoration: none;
            font-style: italic;

        }

        .forgot-link:hover {
            text-decoration: underline;

        }
        /* Login Button */
        .btn-login {
            width: 100%;
            margin-top: 35px;
            padding: 16px;
            border: none;
            background: #003c8f;
            color: white;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 3px;

            cursor: pointer;

            transition: 0.3s;

        }
        .btn-login:hover {

            background: #002d6d;

        }
        /* Footer */

        .login-footer {

            display: none;

        }
        @media(max-width:768px) {
            .login-card {

                padding: 50px 30px;

            }

            .login-header h2 {

                font-size: 28px;

            }
            .form-group input {

                font-size: 18px;

            }

        }
    </style>

</head>

<body>

    <div class="login-container">
        <div class="login-card">
            <!-- HEADER -->
            <div class="login-header">
                <div class="logo-circle">
                    <i class="bi bi-person"></i>

                </div>

                <h2>LOGIN</h2>
            </div>
            <!-- ERROR MESSAGE -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert-custom alert-danger-custom">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?= $_SESSION['error']; ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            <!-- SUCCESS MESSAGE -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert-custom alert-success-custom">
                    <i class="bi bi-check-circle-fill"></i>
                    <?= $_SESSION['success']; ?>
                </div>

                <?php unset($_SESSION['success']); ?>

            <?php endif; ?>
            <!-- LOGIN FORM -->
            <form action="../controller/authController.php" method="POST">
                <!-- Email -->
                <div class="form-group">
                    <div class="input-group-custom">
                        <i class="bi bi-envelope-fill input-icon"></i>
                        <input type="email" name="email" id="email" placeholder="Email ID" required>
                    </div>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <div class="input-group-custom">
                        <i class="bi bi-lock-fill input-icon"></i>
                        <input type="password" name="pwd" id="pwd" placeholder="Password" required>
                    </div>
                </div>
                <!-- Remember + Forgot -->
                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember">
                        Remember me
                    </label>
                    <a href="forgot-password.php" class="forgot-link">
                        Forgot Password?

                    </a>
                </div>
                <!-- Login Button -->
                <button type="submit" name="login" class="btn-login">
                    LOGIN
                </button>

            </form>

        </div>

    </div>

</body>

</html>