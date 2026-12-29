<?php

require_once __DIR__ . '/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* =========================================================
   CSRF TOKEN
   ========================================================= */

if (empty($_SESSION['inventory_csrf_token'])) {
    $_SESSION['inventory_csrf_token'] = bin2hex(
        random_bytes(32)
    );
}

$csrfToken = $_SESSION['inventory_csrf_token'];

/* =========================================================
   STOCK UPDATE
   ========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !hash_equals(
            $_SESSION['inventory_csrf_token'],
            $submittedToken
        )
    ) {
        $_SESSION['inventory_message'] =
            'Invalid request. Please try again.';

        $_SESSION['inventory_message_type'] =
            'error';

        header('Location: inventory.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_stock') {

        $productId = isset($_POST['product_id'])
            ? (int) $_POST['product_id']
            : 0;

        $newStock = isset($_POST['new_stock'])
            ? (int) $_POST['new_stock']
            : -1;

        if ($productId <= 0 || $newStock < 0) {

            $_SESSION['inventory_message'] =
                'Please enter a valid stock quantity.';

            $_SESSION['inventory_message_type'] =
                'error';

            header('Location: inventory.php');
            exit;
        }

        try {

            $db->beginTransaction();

            $productStatement = $db->prepare(
                '
                    SELECT
                        id,
                        name,
                        stock_quantity,
                        status
                    FROM products
                    WHERE id = ?
                    FOR UPDATE
                '
            );

            $productStatement->execute([
                $productId
            ]);

            $product = $productStatement->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$product) {
                throw new RuntimeException(
                    'Product not found.'
                );
            }

            $oldStock = (int) $product['stock_quantity'];
            $currentStatus = $product['status'];

            /*
             * If stock becomes zero, mark product out of stock.
             * If stock becomes available again, reactivate only
             * products previously marked out of stock.
             */

            if ($newStock === 0) {
                $newStatus = 'out_of_stock';
            } elseif ($currentStatus === 'out_of_stock') {
                $newStatus = 'active';
            } else {
                $newStatus = $currentStatus;
            }

            $updateStatement = $db->prepare(
                '
                    UPDATE products
                    SET
                        stock_quantity = ?,
                        status = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                '
            );

            $updateStatement->execute([
                $newStock,
                $newStatus,
                $productId
            ]);

            if ($oldStock !== $newStock) {

                $logStatement = $db->prepare(
                    '
                        INSERT INTO inventory_logs (
                            product_id,
                            old_stock,
                            new_stock,
                            updated_by
                        )
                        VALUES (?, ?, ?, ?)
                    '
                );

                $logStatement->execute([
                    $productId,
                    $oldStock,
                    $newStock,
                    (int) $_SESSION['admin_id']
                ]);
            }

            $db->commit();

            $_SESSION['inventory_message'] =
                'Stock updated successfully for ' .
                $product['name'] .
                '.';

            $_SESSION['inventory_message_type'] =
                'success';

        } catch (Throwable $exception) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $_SESSION['inventory_message'] =
                $exception->getMessage();

            $_SESSION['inventory_message_type'] =
                'error';
        }

        header('Location: inventory.php');
        exit;
    }
}

/* =========================================================
   FLASH MESSAGE
   ========================================================= */

$message =
    $_SESSION['inventory_message'] ?? '';

$messageType =
    $_SESSION['inventory_message_type'] ?? '';

unset(
    $_SESSION['inventory_message'],
    $_SESSION['inventory_message_type']
);
/* =========================================================
   SEARCH AND STOCK FILTER
   ========================================================= */

$search = trim($_GET['search'] ?? '');
$stockFilter = $_GET['stock'] ?? 'all';

$allowedStockFilters = [
    'all',
    'in_stock',
    'low_stock',
    'out_of_stock'
];

if (
    !in_array(
        $stockFilter,
        $allowedStockFilters,
        true
    )
) {
    $stockFilter = 'all';
}

/* =========================================================
   INVENTORY STATISTICS
   ========================================================= */

$statisticsStatement = $db->query(
    '
        SELECT
            COUNT(*) AS total_products,

            SUM(
                CASE
                    WHEN stock_quantity > low_stock_limit
                    THEN 1
                    ELSE 0
                END
            ) AS in_stock_products,

            SUM(
                CASE
                    WHEN stock_quantity > 0
                    AND stock_quantity <= low_stock_limit
                    THEN 1
                    ELSE 0
                END
            ) AS low_stock_products,

            SUM(
                CASE
                    WHEN stock_quantity = 0
                    THEN 1
                    ELSE 0
                END
            ) AS out_of_stock_products

        FROM products
    '
);

$statistics = $statisticsStatement->fetch(
    PDO::FETCH_ASSOC
);

$totalProducts = (int) (
    $statistics['total_products'] ?? 0
);

$inStockProducts = (int) (
    $statistics['in_stock_products'] ?? 0
);

$lowStockProducts = (int) (
    $statistics['low_stock_products'] ?? 0
);

$outOfStockProducts = (int) (
    $statistics['out_of_stock_products'] ?? 0
);

/* =========================================================
   PRODUCTS QUERY
   ========================================================= */

$sql = '
    SELECT
        p.id,
        p.name,
        p.sku,
        p.main_image,
        p.stock_quantity,
        p.low_stock_limit,
        p.status,
        p.updated_at,
        c.name AS category_name,
        b.name AS brand_name

    FROM products p

    LEFT JOIN categories c
        ON c.id = p.category_id

    LEFT JOIN brands b
        ON b.id = p.brand_id

    WHERE 1 = 1
';

$queryParameters = [];

if ($search !== '') {

    $sql .= '
        AND (
            p.name LIKE ?
            OR p.sku LIKE ?
            OR c.name LIKE ?
            OR b.name LIKE ?
        )
    ';

    $searchValue = '%' . $search . '%';

    $queryParameters[] = $searchValue;
    $queryParameters[] = $searchValue;
    $queryParameters[] = $searchValue;
    $queryParameters[] = $searchValue;
}

if ($stockFilter === 'in_stock') {

    $sql .= '
        AND p.stock_quantity > p.low_stock_limit
    ';

} elseif ($stockFilter === 'low_stock') {

    $sql .= '
        AND p.stock_quantity > 0
        AND p.stock_quantity <= p.low_stock_limit
    ';

} elseif ($stockFilter === 'out_of_stock') {

    $sql .= '
        AND p.stock_quantity = 0
    ';
}

$sql .= '
    ORDER BY
        p.stock_quantity ASC,
        p.updated_at DESC,
        p.id DESC
';

$productsStatement = $db->prepare($sql);

$productsStatement->execute(
    $queryParameters
);

$products = $productsStatement->fetchAll(
    PDO::FETCH_ASSOC
);

/* =========================================================
   LOAD ADMIN LAYOUT
   ========================================================= */

$pageTitle = 'Inventory Management';

require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/includes/admin-sidebar.php';

?>
<main class="admin-page inventory-page">

    <div class="admin-page-header">

        <div>
            <span class="admin-page-label">
                Stock Management
            </span>

            <h1>Inventory Management</h1>

            <p>
                Monitor stock levels and update product quantities.
            </p>
        </div>

        <a
            href="add-product.php"
            class="admin-primary-button"
        >
            <i class="fa-solid fa-plus"></i>
            Add Product
        </a>

    </div>

    <?php if ($message !== ''): ?>

        <div class="admin-alert <?= $messageType === 'success'
            ? 'admin-alert-success'
            : 'admin-alert-error' ?>">

            <i class="fa-solid <?= $messageType === 'success'
                ? 'fa-circle-check'
                : 'fa-circle-exclamation' ?>">
            </i>

            <span>
                <?= htmlspecialchars($message) ?>
            </span>

        </div>

    <?php endif; ?>

    <section class="inventory-stat-grid">

        <a
            href="inventory.php"
            class="inventory-stat-card <?= $stockFilter === 'all'
                ? 'active'
                : '' ?>"
        >
            <div class="inventory-stat-icon inventory-stat-total">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>

            <div>
                <span>Total Products</span>
                <strong><?= $totalProducts ?></strong>
            </div>
        </a>

        <a
            href="inventory.php?stock=in_stock"
            class="inventory-stat-card <?= $stockFilter === 'in_stock'
                ? 'active'
                : '' ?>"
        >
            <div class="inventory-stat-icon inventory-stat-in-stock">
                <i class="fa-solid fa-circle-check"></i>
            </div>

            <div>
                <span>In Stock</span>
                <strong><?= $inStockProducts ?></strong>
            </div>
        </a>

        <a
            href="inventory.php?stock=low_stock"
            class="inventory-stat-card <?= $stockFilter === 'low_stock'
                ? 'active'
                : '' ?>"
        >
            <div class="inventory-stat-icon inventory-stat-low-stock">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>

            <div>
                <span>Low Stock</span>
                <strong><?= $lowStockProducts ?></strong>
            </div>
        </a>

        <a
            href="inventory.php?stock=out_of_stock"
            class="inventory-stat-card <?= $stockFilter === 'out_of_stock'
                ? 'active'
                : '' ?>"
        >
            <div class="inventory-stat-icon inventory-stat-out-stock">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>

            <div>
                <span>Out of Stock</span>
                <strong><?= $outOfStockProducts ?></strong>
            </div>
        </a>

    </section>

    <section class="inventory-content-card">

        <div class="inventory-content-header">

            <div>
                <h2>Product Inventory</h2>

                <p>
                    Search products and update their available stock.
                </p>
            </div>

            <span class="inventory-result-count">
                <?= count($products) ?> products
            </span>

        </div>

        <form
            method="GET"
            action="inventory.php"
            class="inventory-filter-form"
        >

            <div class="inventory-search-box">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    name="search"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Search product, SKU, category or brand"
                >

            </div>

            <select name="stock">

                <option
                    value="all"
                    <?= $stockFilter === 'all' ? 'selected' : '' ?>
                >
                    All Stock
                </option>

                <option
                    value="in_stock"
                    <?= $stockFilter === 'in_stock' ? 'selected' : '' ?>
                >
                    In Stock
                </option>

                <option
                    value="low_stock"
                    <?= $stockFilter === 'low_stock' ? 'selected' : '' ?>
                >
                    Low Stock
                </option>

                <option
                    value="out_of_stock"
                    <?= $stockFilter === 'out_of_stock' ? 'selected' : '' ?>
                >
                    Out of Stock
                </option>

            </select>

            <button
                type="submit"
                class="inventory-filter-button"
            >
                <i class="fa-solid fa-filter"></i>
                Filter
            </button>

            <?php if (
                $search !== '' ||
                $stockFilter !== 'all'
            ): ?>

                <a
                    href="inventory.php"
                    class="inventory-reset-button"
                >
                    Reset
                </a>

            <?php endif; ?>

        </form>

        <div class="inventory-table-wrapper">

            <table class="admin-table inventory-table">

                <thead>

                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Category / Brand</th>
                        <th>Current Stock</th>
                        <th>Low Stock Limit</th>
                        <th>Status</th>
                        <th>Update Stock</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (empty($products)): ?>

                    <tr>
                        <td
                            colspan="7"
                            class="inventory-empty-state"
                        >
                            <i class="fa-solid fa-box-open"></i>

                            <strong>No products found</strong>

                            <span>
                                Try changing the search or stock filter.
                            </span>
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($products as $product): ?>

                        <?php

                        $stockQuantity =
                            (int) $product['stock_quantity'];

                        $lowStockLimit =
                            (int) $product['low_stock_limit'];

                        if ($stockQuantity === 0) {
                            $stockClass = 'inventory-stock-out';
                            $stockText = 'Out of stock';
                        } elseif ($stockQuantity <= $lowStockLimit) {
                            $stockClass = 'inventory-stock-low';
                            $stockText = 'Low stock';
                        } else {
                            $stockClass = 'inventory-stock-good';
                            $stockText = 'In stock';
                        }

                        $statusClass =
                            'inventory-status-' .
                            str_replace(
                                '_',
                                '-',
                                $product['status']
                            );

                        ?>

                        <tr>

                            <td>

                                <div class="inventory-product-cell">

                                    <?php if (
                                        !empty($product['main_image'])
                                    ): ?>

                                        <?php

                                        $mainImage =
                                            trim(
                                                $product['main_image']
                                            );

                                        if (
                                            preg_match(
                                                '/^https?:\/\//i',
                                                $mainImage
                                            )
                                        ) {
                                            $productImage = $mainImage;
                                        } else {
                                            $productImage =
                                                SITE_URL .
                                                '/' .
                                                ltrim(
                                                    $mainImage,
                                                    '/'
                                                );
                                        }

                                        ?>

                                        <img
                                            src="<?= htmlspecialchars($productImage) ?>"
                                            alt="<?= htmlspecialchars($product['name']) ?>"
                                        >

                                    <?php else: ?>

                                        <div class="inventory-product-placeholder">
                                            <i class="fa-solid fa-shoe-prints"></i>
                                        </div>

                                    <?php endif; ?>

                                    <div>
                                        <strong>
                                            <?= htmlspecialchars($product['name']) ?>
                                        </strong>

                                        <small>
                                            Product ID:
                                            <?= (int) $product['id'] ?>
                                        </small>
                                    </div>

                                </div>

                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $product['sku'] ?? 'N/A'
                                ) ?>
                            </td>

                            <td>

                                <strong class="inventory-category-name">
                                    <?= htmlspecialchars(
                                        $product['category_name'] ??
                                        'Uncategorized'
                                    ) ?>
                                </strong>

                                <small>
                                    <?= htmlspecialchars(
                                        $product['brand_name'] ??
                                        'No brand'
                                    ) ?>
                                </small>

                            </td>

                            <td>

                                <span class="inventory-stock-badge <?= $stockClass ?>">
                                    <?= $stockQuantity ?>
                                </span>

                                <small class="inventory-stock-text">
                                    <?= $stockText ?>
                                </small>

                            </td>

                            <td>
                                <?= $lowStockLimit ?>
                            </td>

                            <td>

                                <span class="inventory-status-badge <?= htmlspecialchars($statusClass) ?>">
                                    <?= htmlspecialchars(
                                        ucwords(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $product['status']
                                            )
                                        )
                                    ) ?>
                                </span>

                            </td>

                            <td>

                                <form
                                    method="POST"
                                    action="inventory.php"
                                    class="inventory-stock-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($csrfToken) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="update_stock"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= (int) $product['id'] ?>"
                                    >

                                    <input
                                        type="number"
                                        name="new_stock"
                                        min="0"
                                        value="<?= $stockQuantity ?>"
                                        required
                                    >

                                    <button type="submit">
                                        Update
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>
            </section>

</main>

<?php
require_once __DIR__ . '/includes/admin-footer.php';
?>