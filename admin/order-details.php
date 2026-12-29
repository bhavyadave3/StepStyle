<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$orderId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$orderId || $orderId < 1) {
    header('Location: orders.php');
    exit;
}

$orderStatement = $db->prepare("
    SELECT
        o.id,
        o.user_id,
        o.order_number,
        o.total_amount,
        o.payment_method,
        o.status,
        o.stock_restored,
        o.stock_restored_at,
        o.created_at,

        u.name AS customer_name,
        u.email AS customer_email,
        u.phone AS customer_phone,
        u.address AS customer_address,
        u.city AS customer_city,
        u.state AS customer_state,
        u.postal_code AS customer_postal_code,
        u.status AS customer_status,
        u.account_status AS customer_account_status

    FROM orders o

    LEFT JOIN users u
        ON u.id = o.user_id

    WHERE o.id = ?

    LIMIT 1
");

$orderStatement->execute([
    $orderId
]);

$order = $orderStatement->fetch(
    PDO::FETCH_ASSOC
);

if (!$order) {
    header('Location: orders.php');
    exit;
}

$itemStatement = $db->prepare("
    SELECT
        oi.id,
        oi.product_id,
        oi.quantity,
        oi.price,

        p.name AS product_name,
        p.sku,
        p.main_image,
        p.stock_quantity,
        p.status AS product_status

    FROM order_items oi

    LEFT JOIN products p
        ON p.id = oi.product_id

    WHERE oi.order_id = ?

    ORDER BY oi.id ASC
");

$itemStatement->execute([
    $orderId
]);

$orderItems = $itemStatement->fetchAll(
    PDO::FETCH_ASSOC
);

$calculatedTotal = 0.00;
$totalQuantity = 0;

foreach ($orderItems as $item) {
    $itemPrice = (float) $item['price'];
    $itemQuantity = (int) $item['quantity'];

    $calculatedTotal +=
        $itemPrice * $itemQuantity;

    $totalQuantity += $itemQuantity;
}

$calculatedTotal = round(
    $calculatedTotal,
    2
);

$currentStatus =
    (string) $order['status'];

$stockRestored =
    (int) $order['stock_restored'];

$statusStyles = [
    'Pending' => [
        'background' => '#fff7ed',
        'color' => '#ea580c',
        'icon' => 'fa-clock'
    ],

    'Confirmed' => [
        'background' => '#eff6ff',
        'color' => '#2563eb',
        'icon' => 'fa-circle-check'
    ],

    'Processing' => [
        'background' => '#f5f3ff',
        'color' => '#7c3aed',
        'icon' => 'fa-box'
    ],

    'Shipped' => [
        'background' => '#ecfeff',
        'color' => '#0891b2',
        'icon' => 'fa-truck-fast'
    ],

    'Out For Delivery' => [
        'background' => '#f0fdf4',
        'color' => '#16a34a',
        'icon' => 'fa-truck'
    ],

    'Delivered' => [
        'background' => '#dcfce7',
        'color' => '#15803d',
        'icon' => 'fa-house-circle-check'
    ],

    'Cancelled' => [
        'background' => '#fef2f2',
        'color' => '#dc2626',
        'icon' => 'fa-circle-xmark'
    ],

    'Returned' => [
        'background' => '#fff7ed',
        'color' => '#c2410c',
        'icon' => 'fa-rotate-left'
    ],

    'Refunded' => [
        'background' => '#f3f4f6',
        'color' => '#4b5563',
        'icon' => 'fa-money-bill-transfer'
    ]
];

$statusStyle =
    $statusStyles[$currentStatus] ?? [
        'background' => '#f3f4f6',
        'color' => '#374151',
        'icon' => 'fa-circle-info'
    ];

$cssPath =
    __DIR__ . '/../assets/css/admin-order-details.css';

$cssVersion =
    file_exists($cssPath)
        ? filemtime($cssPath)
        : time();

include __DIR__ . '/includes/admin-header.php';

?>
<link
    rel="stylesheet"
    href="<?= SITE_URL ?>/assets/css/admin-order-details.css?v=<?= $cssVersion ?>"
>

<?php include __DIR__ . '/includes/admin-sidebar.php'; ?>

<?php

$customerAddressParts = array_filter(
    [
        $order['customer_address'] ?? '',
        $order['customer_city'] ?? '',
        $order['customer_state'] ?? '',
        $order['customer_postal_code'] ?? ''
    ],
    static function ($value) {
        return trim((string) $value) !== '';
    }
);

$customerAddress = !empty($customerAddressParts)
    ? implode(', ', $customerAddressParts)
    : 'No address available';

$customerAccountStatus =
    (string) (
        $order['customer_account_status']
        ?? 'deleted'
    );

$customerLoginStatus =
    (string) (
        $order['customer_status']
        ?? 'blocked'
    );

?>

<main class="admin-page">

    <div class="admin-order-details-page">

        <div class="admin-order-details-header">

            <div>

                <h1>Order Details</h1>

                <p>
                    <?= htmlspecialchars(
                        (string) $order['order_number']
                    ) ?>
                </p>

            </div>

            <a
                href="orders.php"
                class="admin-order-back-button"
            >
                <i class="fa-solid fa-arrow-left"></i>
                Back To Orders
            </a>

        </div>

        <div class="admin-order-summary-grid">

            <div class="admin-order-summary-card">

                <span>Order Number</span>

                <strong>
                    <?= htmlspecialchars(
                        (string) $order['order_number']
                    ) ?>
                </strong>

            </div>

            <div class="admin-order-summary-card">

                <span>Order Date</span>

                <strong>
                    <?= date(
                        'd M Y, h:i A',
                        strtotime(
                            (string) $order['created_at']
                        )
                    ) ?>
                </strong>

            </div>

            <div class="admin-order-summary-card">

                <span>Payment Method</span>

                <strong>
                    <?= htmlspecialchars(
                        strtoupper(
                            (string) $order['payment_method']
                        )
                    ) ?>
                </strong>

            </div>

            <div class="admin-order-summary-card">

                <span>Total Quantity</span>

                <strong>
                    <?= $totalQuantity ?>
                </strong>

            </div>

            <div class="admin-order-summary-card">

                <span>Current Status</span>

                <div>

                    <span
                        class="admin-order-status-badge"
                        style="
                            --status-background:
                            <?= htmlspecialchars(
                                $statusStyle['background']
                            ) ?>;

                            --status-color:
                            <?= htmlspecialchars(
                                $statusStyle['color']
                            ) ?>;
                        "
                    >

                        <i
                            class="fa-solid
                            <?= htmlspecialchars(
                                $statusStyle['icon']
                            ) ?>"
                        ></i>

                        <?= htmlspecialchars($currentStatus) ?>

                    </span>

                </div>

            </div>

            <div class="admin-order-summary-card">

                <span>Inventory</span>

                <?php if ($stockRestored === 1): ?>

                    <strong class="order-stock-restored">

                        <i class="fa-solid fa-rotate-left"></i>

                        Stock Restored

                    </strong>

                <?php else: ?>

                    <strong class="order-stock-deducted">

                        <i class="fa-solid fa-box"></i>

                        Stock Deducted

                    </strong>

                <?php endif; ?>

            </div>

        </div>

        <div class="admin-order-content-grid">

            <section class="admin-order-card">

                <div class="admin-order-card-heading">

                    <h2>Customer Details</h2>

                    <?php if (!empty($order['user_id'])): ?>

                        <a
                            href="user-details.php?id=<?= (int) $order['user_id'] ?>"
                            class="admin-order-user-link"
                        >
                            View User
                        </a>

                    <?php endif; ?>

                </div>

                <div class="customer-detail-row">

                    <span>Customer ID</span>

                    <strong>
                        #<?= (int) $order['user_id'] ?>
                    </strong>

                </div>

                <div class="customer-detail-row">

                    <span>Name</span>

                    <strong>
                        <?= htmlspecialchars(
                            (string) (
                                $order['customer_name']
                                ?? 'Unknown Customer'
                            )
                        ) ?>
                    </strong>

                </div>

                <div class="customer-detail-row">

                    <span>Email</span>

                    <strong>
                        <?= htmlspecialchars(
                            (string) (
                                $order['customer_email']
                                ?? 'No email available'
                            )
                        ) ?>
                    </strong>

                </div>

                <div class="customer-detail-row">

                    <span>Phone</span>

                    <strong>
                        <?= htmlspecialchars(
                            (string) (
                                $order['customer_phone']
                                ?: 'No phone available'
                            )
                        ) ?>
                    </strong>

                </div>

                <div class="customer-detail-row">

                    <span>Address</span>

                    <strong>
                        <?= htmlspecialchars($customerAddress) ?>
                    </strong>

                </div>

                <div class="customer-detail-row">

                    <span>Login Status</span>

                    <strong>
                        <?= htmlspecialchars(
                            ucfirst($customerLoginStatus)
                        ) ?>
                    </strong>

                </div>

                <div class="customer-detail-row">

                    <span>Account Status</span>

                    <strong>
                        <?= htmlspecialchars(
                            ucfirst($customerAccountStatus)
                        ) ?>
                    </strong>

                </div>

            </section>

            <section class="admin-order-card">

                <h2>Payment Summary</h2>

                <div class="customer-detail-row">

                    <span>Products Total</span>

                    <strong>
                        ₹<?= number_format(
                            $calculatedTotal,
                            2
                        ) ?>
                    </strong>

                </div>

                <div class="customer-detail-row">

                    <span>Delivery</span>

                    <strong>Free</strong>

                </div>

                <div class="customer-detail-row">

                    <span>Payment Method</span>

                    <strong>
                        <?= htmlspecialchars(
                            strtoupper(
                                (string) $order['payment_method']
                            )
                        ) ?>
                    </strong>

                </div>

                <div class="customer-detail-row">

                    <span>Inventory Restored</span>

                    <strong>
                        <?= $stockRestored === 1
                            ? 'Yes'
                            : 'No' ?>
                    </strong>

                </div>

                <?php if (
                    $stockRestored === 1 &&
                    !empty($order['stock_restored_at'])
                ): ?>

                    <div class="customer-detail-row">

                        <span>Restored At</span>

                        <strong>
                            <?= date(
                                'd M Y, h:i A',
                                strtotime(
                                    (string) $order['stock_restored_at']
                                )
                            ) ?>
                        </strong>

                    </div>

                <?php endif; ?>

                <div class="customer-detail-row total-row">

                    <span>Grand Total</span>

                    <strong>
                        ₹<?= number_format(
                            (float) $order['total_amount'],
                            2
                        ) ?>
                    </strong>

                </div>

            </section>

        </div>
                <section class="admin-order-products-card">

            <div class="admin-order-products-header">

                <div>
                    <h2>Ordered Products</h2>

                    <p>
                        Products purchased in this order.
                    </p>
                </div>

                <span>
                    <?= count($orderItems) ?>
                    <?= count($orderItems) === 1
                        ? 'Product'
                        : 'Products' ?>
                </span>

            </div>

            <?php if (!empty($orderItems)): ?>

                <div class="admin-order-table-wrapper">

                    <table class="admin-order-products-table">

                        <thead>

                            <tr>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th>Current Stock</th>
                                <th>Product Status</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($orderItems as $item): ?>

                                <?php

                                $itemPrice =
                                    (float) $item['price'];

                                $quantity =
                                    (int) $item['quantity'];

                                $subtotal =
                                    $itemPrice * $quantity;

                                $productId =
                                    (int) ($item['product_id'] ?? 0);

                                $productName =
                                    !empty($item['product_name'])
                                        ? (string) $item['product_name']
                                        : 'Deleted Product';

                                $productSku =
                                    !empty($item['sku'])
                                        ? (string) $item['sku']
                                        : 'N/A';

                                $productStatus =
                                    !empty($item['product_status'])
                                        ? (string) $item['product_status']
                                        : 'deleted';

                                $imagePath = trim(
                                    (string) (
                                        $item['main_image']
                                        ?? ''
                                    )
                                );

                                $productImage = '';

                                if ($imagePath !== '') {
                                    if (
                                        filter_var(
                                            $imagePath,
                                            FILTER_VALIDATE_URL
                                        )
                                    ) {
                                        $productImage = $imagePath;
                                    } elseif (
                                        str_starts_with(
                                            $imagePath,
                                            '/'
                                        )
                                    ) {
                                        $productImage = $imagePath;
                                    } else {
                                        $productImage =
                                            rtrim(SITE_URL, '/') .
                                            '/' .
                                            ltrim($imagePath, '/');
                                    }
                                }

                                ?>

                                <tr>

                                    <td>

                                        <div class="admin-order-product">

                                            <?php if ($productImage !== ''): ?>

                                                <img
                                                    src="<?= htmlspecialchars(
                                                        $productImage
                                                    ) ?>"
                                                    alt="<?= htmlspecialchars(
                                                        $productName
                                                    ) ?>"
                                                    loading="lazy"
                                                >

                                            <?php else: ?>

                                                <div class="product-placeholder">

                                                    <i class="fa-solid fa-shoe-prints"></i>

                                                </div>

                                            <?php endif; ?>

                                            <div>

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $productName
                                                    ) ?>
                                                </strong>

                                                <?php if ($productId > 0): ?>

                                                    <a
                                                        href="<?= SITE_URL ?>/product.php?id=<?= $productId ?>"
                                                        target="_blank"
                                                        rel="noopener"
                                                    >
                                                        View Product
                                                    </a>

                                                <?php else: ?>

                                                    <span class="deleted-product-label">
                                                        Product removed
                                                    </span>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($productSku) ?>
                                    </td>

                                    <td>
                                        ₹<?= number_format(
                                            $itemPrice,
                                            2
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= $quantity ?>
                                    </td>

                                    <td>

                                        <strong>
                                            ₹<?= number_format(
                                                $subtotal,
                                                2
                                            ) ?>
                                        </strong>

                                    </td>

                                    <td>

                                        <?php if (
                                            isset($item['stock_quantity'])
                                        ): ?>

                                            <?= (int) $item['stock_quantity'] ?>

                                        <?php else: ?>

                                            N/A

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <span
                                            class="product-status-label product-status-<?= htmlspecialchars(
                                                str_replace(
                                                    '_',
                                                    '-',
                                                    strtolower(
                                                        $productStatus
                                                    )
                                                )
                                            ) ?>"
                                        >
                                            <?= htmlspecialchars(
                                                ucwords(
                                                    str_replace(
                                                        '_',
                                                        ' ',
                                                        $productStatus
                                                    )
                                                )
                                            ) ?>
                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="admin-order-empty">

                    <i class="fa-solid fa-box-open"></i>

                    <h3>No Products Found</h3>

                    <p>
                        No products were found for this order.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>