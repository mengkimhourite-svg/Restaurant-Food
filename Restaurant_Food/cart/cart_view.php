<?php
session_start();
require_once "../config/db.php";

$cart = $_SESSION['cart'] ?? [];
$total = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Cart</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <h2 class="mb-4">🛒 Your Cart</h2>

    <?php if (empty($cart)): ?>
        <div class="alert alert-warning">
            Cart is empty 😢 <a href="../index.php">Go Shopping</a>
        </div>
    <?php else: ?>

        <form method="POST" action="cart_update.php">

            <table class="table table-bordered bg-white shadow-sm">
                <thead class="table-dark">
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th width="120">Qty</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($cart as $id => $item): 
                    $subtotal = $item['price'] * $item['qty'];
                    $total += $subtotal;
                ?>

                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>

                        <td>$<?= number_format($item['price'], 2) ?></td>

                        <td>
                            <input type="number" name="qty[<?= $id ?>]"
                                   value="<?= $item['qty'] ?>"
                                   min="1" class="form-control">
                        </td>

                        <td>$<?= number_format($subtotal, 2) ?></td>

                        <td>
                            <a href="cart_remove.php?id=<?= $id ?>" class="btn btn-danger btn-sm">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

                </tbody>

                <tfoot>
                    <tr>
                        <th colspan="3">Grand Total</th>
                        <th>$<?= number_format($total, 2) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>

            <div class="d-flex justify-content-between">

                <button type="submit" class="btn btn-primary">
                    Update Cart
                </button>

                <a href="checkout.php" class="btn btn-success">
                    Checkout 💳
                </a>

            </div>

        </form>

    <?php endif; ?>

</div>

</body>
</html>