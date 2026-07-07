<?php
require_once "db.php";

// Get ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Check if ID is valid
if ($id <= 0) {
    die("Invalid Product ID");
    
}

// Fetch product data from database
$stmt = $conn->prepare("SELECT * FROM products WHERE p_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

// Check if product exists
if ($result->num_rows == 0) {
    die("Product not found");
}

// Store data in $product variable
$product = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
</head>
<body>
    <div class="container">
        <div class="row d-flex justify-content-center mt-5">
            <div class="card col-6 bg-success">
                <form action="update.php" method="POST" enctype="multipart/form-data" class="p-3">
                    <h1 class="py-5 text-center text-white">Update Product</h1>
                    
                    <div>
                        <input type="hidden" name="id" value="<?= htmlspecialchars($product['p_id']) ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="" class="form-label text-white">Title</label>
                        <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($product['p_title']) ?>" placeholder="Enter Title">
                    </div>
                    
                    <div class="mb-3">
                        <label for="" class="form-label text-white">Price</label>
                        <input type="number" step="0.01" class="form-control" name="price" value="<?= htmlspecialchars($product['p_price']) ?>" placeholder="Enter Price">
                    </div>
                    
                    <div class="mb-3">
                        <label for="" class="form-label text-white">Qty</label>
                        <input type="number" class="form-control" name="qty" value="<?= htmlspecialchars($product['p_qty']) ?>" placeholder="Enter Qty">
                    </div>
                    
                    <div class="mb-2">
                        <label for="" class="form-label text-white">Image</label>
                        <input type="file" class="form-control" name="image" accept="image/*" onchange="handleChange(this)">
                        
                        <?php if(!empty($product['p_image']) && file_exists($product['p_image'])): ?>
                            <img class="img-thumbnail mt-2" src="<?= htmlspecialchars($product['p_image']) ?>" id="preview" width="200">
                        <?php else: ?>
                            <img class="img-thumbnail mt-2" src="images/default.png" id="preview" width="200">
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="" class="form-label text-white">Description</label>
                        <textarea name="des" class="form-control"><?= htmlspecialchars($product['description']) ?></textarea>
                    </div>
                    
                    <div class="py-2 mb-3 d-flex justify-content-between">
                        <button type="submit" class="btn btn-primary">Update</button>
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function handleChange(input){
            let preview = document.getElementById('preview');
            let file = input.files[0];
            
            if(file){
                preview.src = URL.createObjectURL(file);
            }
        }
    </script>
</body>
</html>