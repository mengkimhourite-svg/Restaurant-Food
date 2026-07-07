<?php
require_once "db.php";

$products = $conn->query("SELECT * FROM products ORDER BY p_id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <main class="container">
        <div class="row d-flex justify-content-center mt-5">
            <div class="card col-12">
                <div class="row p-4 d-flex justify-content-end">
                    <a class="col-2 btn btn-success" href="form_insert.php">Add Product</a>
                </div>
                <table class="table table-striped table-hover text-center align-middle">
                    <thead>
                        <tr>
                            <th class="bg-primary">#</th>
                            <th class="bg-primary">TITLE</th>
                            <th class="bg-primary">PRICE</th>
                            <th class="bg-primary">QTY</th>
                            <th class="bg-primary">IMAGE</th>
                            <th class="bg-primary">DESCRIPTION</th>
                            <th class="bg-primary">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $products->fetch_assoc()): ?>
                            <tr>
                                <td><?= $row['p_id'] ?></td>
                                <td><?= $row['p_title'] ?></td>
                                <td>$<?= number_format($row['p_price'], 2) ?></td>
                                <td><?= $row['p_qty'] ?></td>
                                <td>
                                    <img src="<?= $row['p_image'] ?>" alt="<?= $row['p_title'] ?>" width="50" height="50">
                                </td>
                                <td><?= $row['description'] ?></td>
                                <td>
                                    <a class="btn btn-warning btn-sm" href="form_update.php?id=<?= $row['p_id'] ?>">Edit</a>
                                    <a class="btn btn-danger btn-sm" href="delete.php?id=<?= $row['p_id'] ?>" onclick="return confirm('Are you sure?')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>