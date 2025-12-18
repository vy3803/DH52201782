<?php
require_once 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '0');
    $category = trim($_POST['category'] ?? '');
    $image = trim($_POST['image'] ?? '');

    if (empty($name)) {
        $error = 'Product name is required.';
    } elseif (empty($price) || !is_numeric($price) || $price <= 0) {
        $error = 'Valid price is required.';
    } elseif (!is_numeric($quantity) || $quantity < 0) {
        $error = 'Valid quantity is required.';
    } else {
        try {
            $db = getDB();
            $sql = "INSERT INTO products (name, description, price, quantity, category, image) 
                    VALUES (:name, :description, :price, :quantity, :category, :image)";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':description' => $description,
                ':price' => $price,
                ':quantity' => (int)$quantity,
                ':category' => $category,
                ':image' => $image
            ]);

            $success = 'Product added successfully!';
            $name = $description = $price = $quantity = $category = $image = '';
        } catch (PDOException $e) {
            $error = 'Error adding product: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <link rel="stylesheet" href="css/main.css">
</head>
<body class="crud-form-body">
    <div class="crud-container">
        <h1>Add New Product</h1>

        <?php if ($error): ?>
            <div class="crud-alert crud-alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="crud-alert crud-alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="add.php">
            <div class="crud-form-group">
                <label for="name">Product Name *</label>
                <input type="text" id="name" name="name" required 
                       value="<?php echo htmlspecialchars($name ?? ''); ?>">
            </div>

            <div class="crud-form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description"><?php echo htmlspecialchars($description ?? ''); ?></textarea>
            </div>

            <div class="crud-form-group">
                <label for="category">Category</label>
                <input type="text" id="category" name="category" 
                       value="<?php echo htmlspecialchars($category ?? ''); ?>"
                       placeholder="e.g., Electronics, Furniture, Clothing">
            </div>

            <div class="crud-form-group">
                <label for="price">Price *</label>
                <input type="number" id="price" name="price" step="0.01" min="0" required 
                       value="<?php echo htmlspecialchars($price ?? ''); ?>">
            </div>

            <div class="crud-form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" id="quantity" name="quantity" min="0" required 
                       value="<?php echo htmlspecialchars($quantity ?? '0'); ?>">
            </div>

            <div class="crud-form-group">
                <label for="image">Image Filename</label>
                <input type="text" id="image" name="image" 
                       value="<?php echo htmlspecialchars($image ?? ''); ?>"
                       placeholder="e.g., product1.png">
                <small>Image should be in the images/ folder</small>
            </div>

            <div class="crud-form-group">
                <button type="submit" class="crud-btn crud-btn-primary">Add Product</button>
                <a href="index.php" class="crud-btn crud-btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</body>
</html>

