<!DOCTYPE html>
<?php session_start(); ?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Form</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body{
            margin: 0;
            background: fixed;
        }
        .container {
            
        }
    </style>
</head>
<body class="bg-success">
    <div class="container">
        <div class="row justify-content-center align-items-center vh-100">
            <div class="col-md-5">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-primary text-white text-center">
                        <h3>Login Here</h3>
                    </div>

                    <div class="card-body">
                        <form action="../controller/authController.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="Enter Email" required>    
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input
                                    type="password"
                                    name="pwd"
                                    class="form-control"
                                    placeholder="Enter Password"
                                    required>
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="login" class="btn btn-primary">
                                    Login
                                </button>
                            </div>

                        </form>

                    </div>

                    <div class="card-footer text-center">
                        Don't have an account?
                        <a href="register.php">Register</a>
                    </div>
                </div>

            </div>
        </div>
    </div>

</body>
</html>