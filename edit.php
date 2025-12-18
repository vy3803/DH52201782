<?php
require_once 'db.php';

$error = '';
$success = '';
$product = null;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

try {
    $db = getDB();
    $sql = "SELECT * FROM products WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();

    if (!$product) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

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
            $sql = "UPDATE products SET name = :name, description = :description, price = :price, 
                    quantity = :quantity, category = :category, image = :image 
                    WHERE id = :id";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':description' => $description,
                ':price' => $price,
                ':quantity' => (int)$quantity,
                ':category' => $category,
                ':image' => $image,
                ':id' => $id
            ]);

            $success = 'Product updated successfully!';
            $sql = "SELECT * FROM products WHERE id = :id";
            $stmt = $db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $product = $stmt->fetch();
        } catch (PDOException $e) {
            $error = 'Error updating product: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product</title>
    <link rel="stylesheet" href="css/main.css">
</head>
<body class="crud-form-body">
    <div class="crud-container">
        <h1>Edit Product</h1>

        <?php if ($error): ?>
            <div class="crud-alert crud-alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="crud-alert crud-alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="edit.php?id=<?php echo $id; ?>">
            <div class="crud-form-group">
                <label for="name">Product Name *</label>
                <input type="text" id="name" name="name" required 
                       value="<?php echo htmlspecialchars($product['name']); ?>">
            </div>

            <div class="crud-form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description"><?php echo htmlspecialchars($product['description']); ?></textarea>
            </div>

            <div class="crud-form-group">
                <label for="category">Category</label>
                <input type="text" id="category" name="category" 
                       value="<?php echo htmlspecialchars($product['category']); ?>"
                       placeholder="e.g., Electronics, Furniture, Clothing">
            </div>

            <div class="crud-form-group">
                <label for="price">Price *</label>
                <input type="number" id="price" name="price" step="0.01" min="0" required 
                       value="<?php echo htmlspecialchars($product['price']); ?>">
            </div>

            <div class="crud-form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" id="quantity" name="quantity" min="0" required 
                       value="<?php echo htmlspecialchars($product['quantity']); ?>">
            </div>

            <div class="crud-form-group">
                <label for="image">Image Filename</label>
                <input type="text" id="image" name="image" 
                       value="<?php echo htmlspecialchars($product['image']); ?>"
                       placeholder="e.g., product1.png">
                <small>Image should be in the images/ folder</small>
            </div>

            <div class="crud-form-group">
                <button type="submit" class="crud-btn crud-btn-primary">Update Product</button>
                <a href="index.php" class="crud-btn crud-btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</body>
</html>

