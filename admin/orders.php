<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$adminId = (int) ($_SESSION['admin_id'] ?? 0);

$orderStatuses = [
    'Pending',
    'Confirmed',
    'Processing',
    'Shipped',
    'Out For Delivery',
    'Delivered',
    'Cancelled',
    'Returned',
    'Refunded'
];

$stockRestoreStatuses = [
    'Cancelled',
    'Returned',
    'Refunded'
];

if (empty($_SESSION['admin_order_csrf'])) {
$_SESSION['admin_order_csrf'] =
bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($csrfToken) ||
    !hash_equals(
        $_SESSION['admin_order_csrf'],
        $csrfToken
    )
) {
    $_SESSION['order_message'] =
        'Invalid request. Please try again.';

    $_SESSION['order_message_type'] =
        'error';

    header('Location: orders.php');
    exit;
}

$orderId = filter_input(
    INPUT_POST,
    'order_id',
    FILTER_VALIDATE_INT
);

$newStatus = trim(
    $_POST['status'] ?? ''
);

    if (
        !$orderId ||
        !in_array(
            $newStatus,
            $orderStatuses,
            true
        )
    ) {
        $_SESSION['order_message'] =
            'Invalid order information.';

        $_SESSION['order_message_type'] =
            'error';

        header('Location: orders.php');
        exit;
    }

    try {
        $db->beginTransaction();

        $orderStatement = $db->prepare("
            SELECT
                id,
                status,
                stock_restored
            FROM orders
            WHERE id = ?
            LIMIT 1
            FOR UPDATE
        ");

        $orderStatement->execute([
            $orderId
        ]);

        $order = $orderStatement->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$order) {
            throw new RuntimeException(
                'Order not found.'
            );
        }

        $currentStatus =
            (string) $order['status'];

        $stockRestored =
            (int) $order['stock_restored'];

        if ($currentStatus === $newStatus) {
            $db->rollBack();

            $_SESSION['order_message'] =
                'Order status is already ' .
                $newStatus .
                '.';

            $_SESSION['order_message_type'] =
                'success';

            $_SESSION['admin_order_csrf'] =
                bin2hex(random_bytes(32));

            header('Location: orders.php');
            exit;
        }

        $shouldRestoreStock = in_array(
            $newStatus,
            $stockRestoreStatuses,
            true
        );

        if (
            $stockRestored === 1 &&
            !$shouldRestoreStock
        ) {
            throw new RuntimeException(
                'This order cannot return to an active delivery status because its stock has already been restored.'
            );
        }
        if (
    $shouldRestoreStock &&
    $stockRestored === 0
) {
    $itemStatement = $db->prepare("
        SELECT
            product_id,
            quantity
        FROM order_items
        WHERE order_id = ?
    ");

    $itemStatement->execute([
        $orderId
    ]);

    $orderItems = $itemStatement->fetchAll(
        PDO::FETCH_ASSOC
    );

    if (empty($orderItems)) {
        throw new RuntimeException(
            'No products were found in this order.'
        );
    }

    $productStatement = $db->prepare("
        SELECT
            stock_quantity,
            status
        FROM products
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
    ");

    $updateProductStatement = $db->prepare("
        UPDATE products
        SET
            stock_quantity = ?,
            status = ?
        WHERE id = ?
    ");

    $inventoryLogStatement = $db->prepare("
        INSERT INTO inventory_logs
        (
            product_id,
            old_stock,
            new_stock,
            updated_by
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?
        )
    ");

    foreach ($orderItems as $item) {
        $productId =
            (int) $item['product_id'];

        $quantity =
            (int) $item['quantity'];

        if (
            $productId < 1 ||
            $quantity < 1
        ) {
            throw new RuntimeException(
                'Invalid order item information.'
            );
        }

        $productStatement->execute([
            $productId
        ]);

        $product = $productStatement->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$product) {
            throw new RuntimeException(
                'One of the ordered products no longer exists.'
            );
        }

        $oldStock =
            (int) $product['stock_quantity'];

        $newStock =
            $oldStock + $quantity;

        $newProductStatus =
            $product['status'] === 'out_of_stock'
                ? 'active'
                : $product['status'];

        $updateProductStatement->execute([
            $newStock,
            $newProductStatus,
            $productId
        ]);

        if (
            $updateProductStatement->rowCount() !== 1
        ) {
            throw new RuntimeException(
                'Unable to restore product stock.'
            );
        }

        $inventoryLogStatement->execute([
            $productId,
            $oldStock,
            $newStock,
            $adminId
        ]);
    }

    $updateOrderStatement = $db->prepare("
        UPDATE orders
        SET
            status = ?,
            stock_restored = 1,
            stock_restored_at = NOW()
        WHERE id = ?
        AND stock_restored = 0
    ");

    $updateOrderStatement->execute([
        $newStatus,
        $orderId
    ]);

    if (
        $updateOrderStatement->rowCount() !== 1
    ) {
        throw new RuntimeException(
            'Unable to update this order.'
        );
    }

} else {
    $updateOrderStatement = $db->prepare("
        UPDATE orders
        SET status = ?
        WHERE id = ?
    ");

    $updateOrderStatement->execute([
        $newStatus,
        $orderId
    ]);

    if (
        $updateOrderStatement->rowCount() !== 1
    ) {
        throw new RuntimeException(
            'Unable to update this order.'
        );
    }
 }
$db->commit();

$_SESSION['order_message'] =
    'Order status updated successfully.';

if (
    $shouldRestoreStock &&
    $stockRestored === 0
) {
    $_SESSION['order_message'] .=
        ' Product stock was restored.';
}

$_SESSION['order_message_type'] =
    'success';

} catch (RuntimeException $exception) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    $_SESSION['order_message'] =
        $exception->getMessage();

    $_SESSION['order_message_type'] =
        'error';

} catch (PDOException $exception) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    $_SESSION['order_message'] =
        'Unable to update the order status.';

    $_SESSION['order_message_type'] =
        'error';

} catch (Throwable $exception) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    $_SESSION['order_message'] =
        'Something went wrong while updating the order.';

    $_SESSION['order_message_type'] =
        'error';
}

$_SESSION['admin_order_csrf'] =
    bin2hex(random_bytes(32));

header('Location: orders.php');
exit;
}
$message =
    $_SESSION['order_message'] ?? '';

$messageType =
    $_SESSION['order_message_type'] ?? '';

unset(
    $_SESSION['order_message'],
    $_SESSION['order_message_type']
);

$search = trim(
    $_GET['search'] ?? ''
);

$statusFilter = trim(
    $_GET['status'] ?? ''
);

$sql = "
    SELECT
        o.id,
        o.order_number,
        o.total_amount,
        o.payment_method,
        o.status,
        o.stock_restored,
        o.stock_restored_at,
        o.created_at,
        u.name AS customer_name,
        u.email AS customer_email,
        COALESCE(
            order_totals.item_count,
            0
        ) AS item_count
    FROM orders o
    LEFT JOIN users u
        ON u.id = o.user_id
    LEFT JOIN (
        SELECT
            order_id,
            SUM(quantity) AS item_count
        FROM order_items
        GROUP BY order_id
    ) AS order_totals
        ON order_totals.order_id = o.id
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            o.order_number LIKE ?
            OR u.name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $searchValue = '%' . $search . '%';

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
}

if (
    $statusFilter !== '' &&
    in_array(
        $statusFilter,
        $orderStatuses,
        true
    )
) {
    $sql .= "
        AND o.status = ?
    ";

    $params[] = $statusFilter;
}

$sql .= "
    ORDER BY o.created_at DESC
";

$orderListStatement = $db->prepare($sql);

$orderListStatement->execute($params);

$orders = $orderListStatement->fetchAll(
    PDO::FETCH_ASSOC
);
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


include __DIR__ . '/includes/admin-header.php';

?>

<?php include __DIR__ . '/includes/admin-sidebar.php'; ?>

<main class="admin-page">

    <div class="admin-orders-page">

        <div class="admin-orders-header">

            <div>

                <h1>Orders</h1>

                <p>
                    Manage customer orders, delivery status,
                    cancellations, returns and refunds.
                </p>

            </div>

        </div>

        <?php if ($message !== ''): ?>

            <div
                class="order-alert <?= $messageType === 'success'
                    ? 'success'
                    : 'error' ?>"
            >

                <i
                    class="fa-solid <?= $messageType === 'success'
                        ? 'fa-circle-check'
                        : 'fa-circle-exclamation' ?>"
                ></i>

                <span>
                    <?= htmlspecialchars($message) ?>
                </span>

            </div>

        <?php endif; ?>

        <div class="orders-filter-card">

            <form
                method="GET"
                action="orders.php"
                class="orders-filter-form"
            >

                <input
                    type="search"
                    name="search"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Search order, customer or email..."
                >

                <select name="status">

                    <option value="">
                        All Statuses
                    </option>

                    <?php foreach (
                        $orderStatuses
                        as $filterStatus
                    ): ?>

                        <option
                            value="<?= htmlspecialchars($filterStatus) ?>"
                            <?= $statusFilter === $filterStatus
                                ? 'selected'
                                : '' ?>
                        >
                            <?= htmlspecialchars($filterStatus) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button
                    type="submit"
                    class="orders-filter-button"
                >
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Filter
                </button>

                <a
                    href="orders.php"
                    class="orders-clear-button"
                >
                    <i class="fa-solid fa-rotate-left"></i>
                    Reset
                </a>

            </form>

        </div>
        <div class="admin-orders-table-card">

    <?php if (!empty($orders)): ?>

        <div class="admin-orders-table-wrapper">

            <table class="admin-orders-table">

                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Current Status</th>
                        <th>Update Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

<?php foreach ($orders as $order): ?>

    <?php

    $currentStatus = (string) $order['status'];
    $stockRestored = (int) $order['stock_restored'];

    $statusStyle = $statusStyles[$currentStatus] ?? [
        'background' => '#f3f4f6',
        'color' => '#374151',
        'icon' => 'fa-circle-info'
    ];

    ?>

    <tr>

        <td>
            <span class="order-number">
                <?= htmlspecialchars(
                    (string) $order['order_number']
                ) ?>
            </span>

            <span class="order-id">
                ID: #<?= (int) $order['id'] ?>
            </span>
        </td>

        <td>
            <span class="customer-name">
                <?= htmlspecialchars(
                    (string) (
                        $order['customer_name']
                        ?? 'Unknown Customer'
                    )
                ) ?>
            </span>

            <span class="customer-email">
                <?= htmlspecialchars(
                    (string) (
                        $order['customer_email']
                        ?? 'No email'
                    )
                ) ?>
            </span>
        </td>

        <td>
            <span class="order-date">
                <?= date(
                    'd M Y',
                    strtotime($order['created_at'])
                ) ?>
            </span>

            <span class="order-time">
                <?= date(
                    'h:i A',
                    strtotime($order['created_at'])
                ) ?>
            </span>
        </td>

        <td>
            <?= (int) $order['item_count'] ?>
        </td>

        <td>
            <strong class="order-total">
                ₹<?= number_format(
                    (float) $order['total_amount'],
                    2
                ) ?>
            </strong>
        </td>

        <td>
            <span class="payment-method">
                <?= htmlspecialchars(
                    strtoupper(
                        (string) $order['payment_method']
                    )
                ) ?>
            </span>
        </td>

        <td>
            <span
                class="order-status-badge"
                style="
                    --status-background: <?= htmlspecialchars(
                        $statusStyle['background']
                    ) ?>;
                    --status-color: <?= htmlspecialchars(
                        $statusStyle['color']
                    ) ?>;
                "
            >
                <i class="fa-solid <?= htmlspecialchars(
                    $statusStyle['icon']
                ) ?>"></i>

                <?= htmlspecialchars($currentStatus) ?>
            </span>

            <?php if ($stockRestored === 1): ?>

                <span class="stock-restored-label">
                    <i class="fa-solid fa-rotate-left"></i>
                    Stock Restored
                </span>

            <?php endif; ?>
        </td>
                <td>

            <form
                method="POST"
                action="orders.php"
                class="order-status-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['admin_order_csrf']
                    ) ?>"
                >

                <input
                    type="hidden"
                    name="order_id"
                    value="<?= (int) $order['id'] ?>"
                >

                <select
                    name="status"
                    aria-label="Order status"
                >

                    <?php foreach (
                        $orderStatuses
                        as $statusOption
                    ): ?>

                        <?php

                        $disableStatus =
                            $stockRestored === 1 &&
                            !in_array(
                                $statusOption,
                                $stockRestoreStatuses,
                                true
                            );

                        ?>

                        <option
                            value="<?= htmlspecialchars(
                                $statusOption
                            ) ?>"
                            <?= $currentStatus === $statusOption
                                ? 'selected'
                                : '' ?>
                            <?= $disableStatus
                                ? 'disabled'
                                : '' ?>
                        >
                            <?= htmlspecialchars(
                                $statusOption
                            ) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button
                    type="submit"
                    class="order-update-button"
                    title="Update order status"
                >
                    <i class="fa-solid fa-check"></i>
                </button>

            </form>

        </td>

        <td class="order-actions-cell">

            <a
                href="order-details.php?id=<?= (int) $order['id'] ?>"
                class="order-view-button"
            >
                <i class="fa-solid fa-eye"></i>
                View Details
            </a>

        </td>

    </tr>

<?php endforeach; ?>

</tbody>
            </table>

        </div>

    <?php else: ?>

        <div class="orders-empty">

            <i class="fa-solid fa-box-open"></i>

            <h3>No Orders Found</h3>

            <p>
                No customer orders match the selected filters.
            </p>

        </div>

    <?php endif; ?>

</div>

    </div>

</main>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>