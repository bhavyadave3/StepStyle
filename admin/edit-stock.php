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

    header("Location: inventory.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $stock = (int)$_POST['stock_quantity'];

    $limit = (int)$_POST['low_stock_limit'];

    $status =
    (
        $stock <= 0
    )
    ?
    'out_of_stock'
    :
    'in_stock';

    $update = $db->prepare("
    UPDATE products
    SET
        stock_quantity = ?,
        low_stock_limit = ?,
        status = ?
    WHERE id = ?
    ");

    $update->execute([
        $stock,
        $limit,
        $status,
        $id
    ]);

    header("Location: inventory.php");
    exit;
}

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';
?>

<div class="admin-page">

    <div class="page-header">

        <h1>Update Inventory</h1>

    </div>

    <div class="form-card">

        <form method="POST">

            <div class="form-group">

                <label>Product</label>

                <input
                type="text"
                value="<?= htmlspecialchars($product['name']) ?>"
                readonly
                >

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

                <label>Low Stock Limit</label>

                <input
                type="number"
                name="low_stock_limit"
                value="<?= $product['low_stock_limit'] ?>"
                required
                >

            </div>

            <button
            type="submit"
            class="save-btn"
            >
                Save Changes
            </button>

        </form>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>