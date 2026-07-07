<?php
session_start();
require_once "../../config/db.php";

// ===== INSERT =====
if (isset($_POST['submit'])) {

    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    // ===== VALIDATE =====
    if (empty($name) || empty($phone)) {
        $_SESSION['error'] = "Name and Phone are required!";
        header("Location: add.php");
        exit();
    }

    // ===== CHECK IF EMAIL EXISTS =====
    if (!empty($email)) {
        $check = $conn->prepare("SELECT customer_id FROM customers WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $_SESSION['error'] = "Email already exists!";
            header("Location: add.php");
            exit();
        }
        $check->close();
    }

    // ===== INSERT =====
    $stmt = $conn->prepare("INSERT INTO customers (name, phone, email, address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $phone, $email, $address);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Customer added successfully!";
        header("Location: index.php");
        exit();
    } else {
        $_SESSION['error'] = "Insert failed: " . $conn->error;
        header("Location: add.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Customer</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background: #f0f2f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .card {
            border-radius: 16px;
            border: none;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 20px 25px;
        }

        .card-header h4 {
            margin: 0;
            font-weight: 700;
        }

        .card-body {
            padding: 30px;
        }

        .form-control:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
        }

        .btn-save {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
            color: white;
        }

        .btn-cancel {
            background: #6b7280;
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-cancel:hover {
            background: #4b5563;
            color: white;
        }

        .form-label {
            font-weight: 600;
            font-size: 14px;
            color: #1a1a2e;
        }

        .required-star {
            color: #ef4444;
        }
    </style>
</head>

<body>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">

                <div class="card">
                    <!-- HEADER -->
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4><i class="bi bi-person-plus me-2"></i>Add New Customer</h4>
                        <span class="badge bg-light text-dark">New</span>
                    </div>

                    <!-- body -->
                    <div class="card-body">

                        <!-- ERROR MESSAGE -->
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle me-2"></i> <?= $_SESSION['error'] ?>
                                <?php unset($_SESSION['error']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST">

                            <!-- NAME -->
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="bi bi-person me-1"></i>Full Name
                                    <span class="required-star">*</span>
                                </label>
                                <input type="text" name="name" class="form-control" placeholder="Enter full name"
                                    required>
                            </div>

                            <!-- PHONE -->
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="bi bi-phone me-1"></i>Phone Number
                                    <span class="required-star">*</span>
                                </label>
                                <input type="text" name="phone" class="form-control" placeholder="Enter phone number"
                                    required>
                            </div>

                            <!-- Email -->
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="bi bi-envelope me-1"></i>Email
                                </label>
                                <input type="email" name="email" class="form-control"
                                    placeholder="Enter email address (optional)">
                                <small class="text-muted">Email is optional but must be unique if provided</small>
                            </div>

                            <!-- Address -->
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="bi bi-geo-alt me-1"></i>Address
                                </label>
                                <textarea name="address" class="form-control" rows="3"
                                    placeholder="Enter address (optional)"></textarea>
                            </div>

                            <!-- Button -->
                            <div class="d-flex gap-2 mt-4">
                                <button type="submit" name="submit" class="btn-save">
                                    <i class="bi bi-check-circle me-2"></i>Save Customer
                                </button>
                                <a href="index.php" class="btn-cancel">
                                    <i class="bi bi-x-circle me-2"></i>Cancel
                                </a>
                            </div>

                        </form>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Auto dismiss alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function () {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function (alert) {
                setTimeout(function () {
                    alert.classList.remove('show');
                    setTimeout(function () {
                        alert.remove();
                    }, 300);
                }, 5000);
            });
        });
    </script>

</body>
</html>