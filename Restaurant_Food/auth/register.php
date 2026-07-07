<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Register</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;

            background: linear-gradient(135deg,
                    #c5ddff 0%,
                    #74a9ff 40%,
                    #0b5ed7 100%);
        }

        .register-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
        }

        .register-card {
            padding: 50px;
            border-radius: 25px;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(15px);
            box-shadow: 0 10px 40px rgba(0, 0, 0, .2);
        }

        .register-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo-circle {
            width: 90px;
            height: 90px;
            margin: auto;
            border-radius: 50%;
            background: #003c8f;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 40px;
            margin-bottom: 20px;
        }

        .register-header h2 {
            color: white;
            font-weight: 300;
            letter-spacing: 4px;
        }

        .form-group {
            position: relative;
            margin-bottom: 30px;
        }

        .input-icon {
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            color: white;
            font-size: 20px;
        }

        .form-control-custom {
            width: 100%;
            padding: 12px 10px 12px 45px;
            background: transparent;
            border: none;
            border-bottom: 2px solid rgba(255, 255, 255, .7);
            color: white;
            font-size: 18px;
            outline: none;
        }

        .form-control-custom::placeholder {
            color: white;
        }

        .btn-register {
            width: 100%;
            padding: 15px;
            border: none;
            background: #003c8f;
            color: white;
            font-size: 18px;
            letter-spacing: 2px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
        }

        .btn-register:hover {
            background: #002f6d;
        }

        .footer {
            margin-top: 20px;
            text-align: center;
            color: white;
        }

        .footer a {
            color: white;
            text-decoration: none;
            font-weight: 600;
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .alert-danger {
            background: #ffd6d6;
            color: #8b0000;
        }

        .alert-success {
            background: #d4ffd4;
            color: #006400;
        }
    </style>

</head>

<body>

    <div class="register-container">

        <div class="register-card">

            <div class="register-header">

                <div class="logo-circle">
                    <i class="bi bi-person-plus"></i>
                </div>

                <h2>REGISTER</h2>

            </div>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?= $_SESSION['error']; ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?= $_SESSION['success']; ?>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <form action="../controller/authController.php" method="POST">

                <div class="form-group">
                    <i class="bi bi-person-fill input-icon"></i>
                    <input type="text" name="name" class="form-control-custom" placeholder="Username" required>
                </div>

                <div class="form-group">
                    <i class="bi bi-envelope-fill input-icon"></i>
                    <input type="email" name="email" class="form-control-custom" placeholder="Email Address" required>
                </div>

                <div class="form-group">
                    <i class="bi bi-lock-fill input-icon"></i>
                    <input type="password" name="pwd" class="form-control-custom" placeholder="Password" required>
                </div>

                <button type="submit" name="register" class="btn-register">
                    REGISTER
                </button>

            </form>

            <div class="footer">
                Already have an account?
                <a href="login.php">Login</a>
            </div>

        </div>

    </div>

</body>
</html>