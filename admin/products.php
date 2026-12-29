<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$search = trim($_GET['search'] ?? '');

if ($search) {

    $stmt = $db->prepare("
        SELECT
            p.*,
            c.name AS category_name,
            b.name AS brand_name
        FROM products p
        LEFT JOIN categories c
        ON p.category_id = c.id
        LEFT JOIN brands b
        ON p.brand_id = b.id
        WHERE p.name LIKE ?
        ORDER BY p.id DESC
    ");

    $stmt->execute([
        "%{$search}%"
    ]);

} else {

    $stmt = $db->query("
        SELECT
            p.*,
            c.name AS category_name,
            b.name AS brand_name
        FROM products p
        LEFT JOIN categories c
        ON p.category_id = c.id
        LEFT JOIN brands b
        ON p.brand_id = b.id
        ORDER BY p.id DESC
    ");
}

$products = $stmt->fetchAll();

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <div>

            <h1>Products</h1>

            <p>
                Manage inventory and products
            </p>

        </div>

        <a
        href="add-product.php"
        class="save-btn"
        >

            <i class="fa-solid fa-plus"></i>

            Add Product

        </a>

    </div>

    <div class="form-card">

        <form method="GET">

            <input
            type="text"
            name="search"
            placeholder="Search products..."
            value="<?= htmlspecialchars($search) ?>"
            >

        </form>

    </div>

    <br>

    <div class="table-card">

        <table class="admin-table">

            <thead>

                <tr>

                    <th>Image</th>
                    <th>Name</th>
                    <th>Brand</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

            <?php foreach ($products as $product): ?>

                <?php

                $imagePath = trim(
                    (string) ($product['main_image'] ?? '')
                );

                if ($imagePath === '') {
                    $productImage =
                        SITE_URL . '/assets/images/about-shoes.jpg';
                } elseif (
                    filter_var($imagePath, FILTER_VALIDATE_URL)
                ) {
                    $productImage = $imagePath;
                } else {
                    $productImage =
                        rtrim(SITE_URL, '/') .
                        '/' .
                        ltrim($imagePath, '/');
                }

                ?>

                <tr>

                    <td>

                        <img
                            src="<?= htmlspecialchars($productImage) ?>"
                            alt="<?= htmlspecialchars(
                                (string) $product['name']
                            ) ?>"
                            class="product-thumb"
                            loading="lazy"
                        >

                    </td>

                    <td>

                        <?= htmlspecialchars($product['name']) ?>

                    </td>

                    <td>

                        <?= htmlspecialchars($product['brand_name']) ?>

                    </td>

                    <td>

                        ₹<?= number_format($product['sale_price']) ?>

                    </td>

                    <td>

                        <?php if ($product['stock_quantity'] <= 0): ?>

                            <span class="stock-low">

                                <?= $product['stock_quantity'] ?>

                            </span>

                        <?php elseif ($product['stock_quantity'] <= 5): ?>

                            <span class="stock-low">

                                <?= $product['stock_quantity'] ?>

                            </span>

                        <?php else: ?>

                            <span class="stock-good">

                                <?= $product['stock_quantity'] ?>

                            </span>

                        <?php endif; ?>

                    </td>

                    <td>

                        <?php if ($product['stock_quantity'] <= 0): ?>

                            <span
                            style="
                            color:#dc2626;
                            font-weight:600;
                            "
                            >
                                Out Of Stock
                            </span>

                        <?php else: ?>

                            <span
                            style="
                            color:#16a34a;
                            font-weight:600;
                            "
                            >
                                In Stock
                            </span>

                        <?php endif; ?>

                    </td>

                    <td>

                        <a
                        href="edit-product.php?id=<?= $product['id'] ?>"
                        class="btn-edit"
                        >
                            Edit
                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>