<?php
session_start();
$cart = $_SESSION['cart'] ?? [];
$total = 0;
?>

<div class="container py-5">

    <h2>💳 Checkout</h2>

    <?php if (empty($cart)): ?>
        <p>No items in cart</p>
    <?php else: ?>

    <form action="order_save.php" method="POST">

        <input type="text" name="customer_name" class="form-control mb-2" placeholder="Your Name" required>
        <input type="text" name="phone" class="form-control mb-2" placeholder="Phone Number" required>
        <input type="text" name="address" class="form-control mb-2" placeholder="Address" required>

        <h4>Order Summary</h4>

        <ul class="list-group mb-3">
            <?php foreach ($cart as $item): 
                $subtotal = $item['price'] * $item['qty'];
                $total += $subtotal;
            ?>
                <li class="list-group-item">
                    <?= $item['title'] ?> × <?= $item['qty'] ?> = $<?= $subtotal ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <h5>Total: $<?= $total ?></h5>

        <button class="btn btn-success mt-3">Place Order</button>

    </form>

    <?php endif; ?>

</div>