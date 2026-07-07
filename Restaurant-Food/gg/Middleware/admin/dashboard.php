<?php
require_once "../middleware/auth.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <style>
        body{
            background: #f4f6f9;
        }

        .sidebar{
            width: 250px;
            min-height: 100vh;
            background: linear-gradient(180deg,#4e73df,#224abe);
        }

        .sidebar .nav-link{
            color: white;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 8px;
            transition: .3s;
        }

        .sidebar .nav-link:hover{
            background: rgba(255,255,255,.2);
        }

        .card-dashboard{
            border: none;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,.08);
        }

        .icon-box{
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 25px;
            color: white;
        }
    </style>
</head>

<body>

<div class="d-flex">

    <!-- Sidebar -->
    <div class="sidebar text-white p-4">

        <h3 class="text-center mb-5">
            <i class="bi bi-speedometer2"></i> Dashboard
        </h3>

        <ul class="nav flex-column">

            <li class="nav-item">
                <a href="#" class="nav-link">
                    <i class="bi bi-house-door-fill"></i>
                    Dashboard
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link">
                    <i class="bi bi-bar-chart-fill"></i>
                    Analytics
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link">
                    <i class="bi bi-people-fill"></i>
                    Users
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link">
                    <i class="bi bi-box-seam"></i>
                    Products
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link">
                    <i class="bi bi-gear-fill"></i>
                    Settings
                </a>
            </li>

            <li class="nav-item mt-4">
                <a href="../auth/logout.php" class="btn btn-danger w-100">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </li>

        </ul>

    </div>

    <!-- Main Content -->
    <div class="flex-grow-1 p-4">

        <!-- Top Navbar -->
        <div class="card-dashboard bg-white p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center">

                <div>
                    <h2 class="mb-0">
                        Welcome Back,
                        <span class="text-primary">
                            <?= $_SESSION['username'] ?? 'Admin'; ?>
                        </span>
                    </h2>

                    <small class="text-muted">
                        Here's what's happening with your system today.
                    </small>
                </div>

                <div>
                    <button class="btn btn-light position-relative">
                        <i class="bi bi-bell"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            3
                        </span>
                    </button>
                </div>

            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row">

            <div class="col-lg-3 col-md-6 mb-4">
                <div class="card card-dashboard p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>Total Users</h6>
                            <h2>1,250</h2>
                        </div>

                        <div class="icon-box bg-primary">
                            <i class="bi bi-people-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <div class="card card-dashboard p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>Total Products</h6>
                            <h2>540</h2>
                        </div>

                        <div class="icon-box bg-success">
                            <i class="bi bi-box-seam"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <div class="card card-dashboard p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>Total Orders</h6>
                            <h2>320</h2>
                        </div>

                        <div class="icon-box bg-warning">
                            <i class="bi bi-cart-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <div class="card card-dashboard p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>Total Revenue</h6>
                            <h2>$25,000</h2>
                        </div>

                        <div class="icon-box bg-danger">
                            <i class="bi bi-currency-dollar"></i>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Recent Orders -->
        <div class="card card-dashboard mt-3">

            <div class="card-header bg-white">
                <h4 class="mb-0">Recent Orders</h4>
            </div>

            <div class="card-body">

                <table class="table table-hover">

                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Status</th>
                        <th>Amount</th>
                    </tr>
                    </thead>

                    <tbody>

                    <tr>
                        <td>#1001</td>
                        <td>John Doe</td>
                        <td>
                            <span class="badge bg-success">
                                Completed
                            </span>
                        </td>
                        <td>$120</td>
                    </tr>

                    <tr>
                        <td>#1002</td>
                        <td>David</td>
                        <td>
                            <span class="badge bg-warning">
                                Pending
                            </span>
                        </td>
                        <td>$220</td>
                    </tr>

                    <tr>
                        <td>#1003</td>
                        <td>Alex</td>
                        <td>
                            <span class="badge bg-danger">
                                Cancelled
                            </span>
                        </td>
                        <td>$75</td>
                    </tr>

                    </tbody>

                </table>

            </div>
        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>