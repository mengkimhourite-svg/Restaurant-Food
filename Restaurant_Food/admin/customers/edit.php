<?php
session_start();
require_once "../../config/db.php";

// ===== GET ID =====
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid Customer ID");
}

// ===== FETCH DATA =====
$stmt = $conn->prepare("SELECT * FROM customers WHERE customer_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$c = $stmt->get_result()->fetch_assoc();

if (!$c) {
    die("Customer not found");
}
$stmt->close();

// ===== UPDATE =====
if (isset($_POST['update'])) {

    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    // Validate
    if (empty($name) || empty($phone) || empty($email)) {
        $_SESSION['error'] = "Name, Phone, and Email are required!";
        header("Location: edit.php?id=$id");
        exit();
    }

    $update = $conn->prepare("
        UPDATE customers 
        SET name = ?, phone = ?, email = ?, address = ?
        WHERE customer_id = ?
    ");
    $update->bind_param("ssssi", $name, $phone, $email, $address, $id);

    if ($update->execute()) {
        $_SESSION['success'] = "Customer updated successfully!";
        header("Location: index.php");
        exit();
    } else {
        $_SESSION['error'] = "Update failed: " . $conn->error;
        header("Location: edit.php?id=$id");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer</title>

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
            background: linear-gradient(135deg, #1a1a2e, #16213e);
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
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        .btn-update {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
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

        .badge-id {
            background: #eef2ff;
            color: #6366f1;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .form-label {
            font-weight: 600;
            font-size: 14px;
            color: #1a1a2e;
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
                        <h4><i class="bi bi-pencil-square me-2"></i>Edit Customer</h4>
                        <span class="badge-id">ID: #<?= $c['customer_id'] ?></span>
                    </div>

                    <!-- BODY -->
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
                                <label class="form-label"><i class="bi bi-person me-1"></i>Full Name</label>
                                <input type="text" name="name" class="form-control"
                                    value="<?= htmlspecialchars($c['name']) ?>" placeholder="Enter full name" required>
                            </div>

                            <!-- PHONE -->
                            <div class="mb-3">
                                <label class="form-label"><i class="bi bi-phone me-1"></i>Phone Number</label>
                                <input type="text" name="phone" class="form-control"
                                    value="<?= htmlspecialchars($c['phone']) ?>" placeholder="Enter phone number"
                                    required>
                            </div>

                            <!-- EMAIL -->
                            <div class="mb-3">
                                <label class="form-label"><i class="bi bi-envelope me-1"></i>Email</label>
                                <input type="email" name="email" class="form-control"
                                    value="<?= htmlspecialchars($c['email']) ?>" placeholder="Enter email address"
                                    required>
                            </div>

                            <!-- ADDRESS -->
                            <div class="mb-3">
                                <label class="form-label"><i class="bi bi-geo-alt me-1"></i>Address</label>
                                <textarea name="address" class="form-control" rows="3"
                                    placeholder="Enter address"><?= htmlspecialchars($c['address']) ?></textarea>
                            </div>

                            <!-- BUTTONS -->
                            <div class="d-flex gap-2 mt-4">
                                <button type="submit" name="update" class="btn-update">
                                    <i class="bi bi-check-circle me-2"></i>Update Customer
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