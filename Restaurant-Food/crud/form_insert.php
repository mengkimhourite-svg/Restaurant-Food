<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container">
        <div class="row d-flex justify-content-center mt-5">
            <div class="card col-6 bg-primary">
                <form action="insert.php" method="POST" enctype="multipart/form-data" class="px-3">
                    <h1 class="py-5 text-center text-white">Add Product</h1>

                    <div class="mb-3">
                        <label class="form-label text-white">Title</label>
                        <input type="text" class="form-control" name="title" placeholder="Enter Title" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-white">Price</label>
                        <input type="number" class="form-control" name="price" placeholder="Enter Price" step="0.01"
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-white">Qty</label>
                        <input type="number" class="form-control" name="qty" placeholder="Enter Qty" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label text-white">Image</label>
                        <input type="file" class="form-control" name="image" accept="image/*"
                            onchange="handleChange(this)">
                        <img class="img-thumbnail mt-2" style="display:none;" id="preview" width="200">
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-white">Description</label>
                        <textarea name="des" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="py-2 mb-3 d-flex justify-content-between">
                        <button type="submit" class="btn btn-success">Save</button>
                        <button type="reset" class="btn btn-secondary">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function handleChange(input) {
            let preview = document.getElementById('preview');
            let file = input.files[0];
            if (file) {
                preview.src = URL.createObjectURL(file);
                preview.style.display = 'block';
            }
        }
    </script>
</body>

</html>