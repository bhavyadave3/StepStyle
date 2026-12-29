<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
SELECT *
FROM products
WHERE id = ?
");

$stmt->execute([$id]);

$product = $stmt->fetch();

if(!$product){
    die("Product not found");
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $name = trim($_POST['name']);
    $price = (float)$_POST['price'];
    $salePrice = (float)$_POST['sale_price'];
    $stock = (int)$_POST['stock_quantity'];
    $description = trim($_POST['description']);

    $update = $db->prepare("
    UPDATE products
    SET
        name=?,
        price=?,
        sale_price=?,
        stock_quantity=?,
        description=?
    WHERE id=?
    ");

    $update->execute([
        $name,
        $price,
        $salePrice,
        $stock,
        $description,
        $id
    ]);

    header("Location: products.php");
    exit;
}

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <h1>Edit Product</h1>

        <a href="products.php" class="back-btn">
            Back
        </a>

    </div>

    <div class="form-card">

        <form method="POST">

            <div class="form-group">

                <label>Name</label>

                <input
                type="text"
                name="name"
                value="<?= htmlspecialchars($product['name']) ?>"
                required
                >

            </div>

            <div class="form-grid">

                <div class="form-group">

                    <label>Price</label>

                    <input
                    type="number"
                    step="0.01"
                    name="price"
                    value="<?= $product['price'] ?>"
                    required
                    >

                </div>

                <div class="form-group">

                    <label>Sale Price</label>

                    <input
                    type="number"
                    step="0.01"
                    name="sale_price"
                    value="<?= $product['sale_price'] ?>"
                    required
                    >

                </div>

            </div>

            <div class="form-group">

                <label>Stock Quantity</label>

                <input
                type="number"
                name="stock_quantity"
                value="<?= $product['stock_quantity'] ?>"
                required
                >

            </div>

            <div class="form-group">

                <label>Description</label>

                <textarea
                name="description"
                rows="6"
                required
                ><?= htmlspecialchars($product['description']) ?></textarea>

            </div>

            <button
            type="submit"
            class="save-btn"
            >

                Update Product

            </button>

        </form>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>