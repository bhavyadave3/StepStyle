<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

$userId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$userId || $userId < 1) {
    header('Location: users.php?error=invalid_user');
    exit;
}

$userStatement = $db->prepare("
    SELECT
        u.id,
        u.name,
        u.email,
        u.phone,
        u.gender,
        u.date_of_birth,
        u.address,
        u.city,
        u.state,
        u.postal_code,
        u.profile_image,
        u.role,
        u.status,
        u.account_status,
        u.created_at,
        u.deleted_at,
        COUNT(DISTINCT o.id) AS total_orders,
        COALESCE(SUM(o.total_amount), 0) AS total_spent
    FROM users u
    LEFT JOIN orders o
        ON o.user_id = u.id
    WHERE u.id = ?
    GROUP BY u.id
    LIMIT 1
");

$userStatement->execute([$userId]);

$user = $userStatement->fetch(
    PDO::FETCH_ASSOC
);

if (!$user) {
    header('Location: users.php?error=invalid_user');
    exit;
}

$orderStatement = $db->prepare("
    SELECT
        id,
        order_number,
        total_amount,
        payment_method,
        status,
        created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 10
");

$orderStatement->execute([$userId]);

$userOrders = $orderStatement->fetchAll(
    PDO::FETCH_ASSOC
);
$pageTitle = 'User Details';
include __DIR__ . '/includes/admin-header.php';
include __DIR__ . '/includes/admin-sidebar.php';

?>

<div class="admin-page">

    <a
        href="users.php"
        class="admin-back-link"
    >
        <i class="fa-solid fa-arrow-left"></i>
        Back to Users
    </a>

    <div class="page-header">

        <div>
            <h1>User Details</h1>

            <p>
                View account information and recent orders.
            </p>
        </div>

        <div>

            <?php if (
                ($user['account_status'] ?? 'active')
                === 'deleted'
            ): ?>

                <span class="user-status-deleted">
                    Deleted Account
                </span>

            <?php elseif (
                ($user['status'] ?? 'active')
                !== 'active'
            ): ?>

                <span class="stock-low">
                    Blocked
                </span>

            <?php else: ?>

                <span class="stock-good">
                    Active
                </span>

            <?php endif; ?>

        </div>

    </div>

    <div class="user-details-overview">

        <div class="admin-user-profile-card">

            <div class="admin-user-avatar">

                <?php if (!empty($user['profile_image'])): ?>

                    <img
                        src="<?= SITE_URL . '/' .
                            htmlspecialchars(
                                $user['profile_image']
                            ) ?>"
                        alt="User profile picture"
                    >

                <?php else: ?>

                    <span>
                        <?= htmlspecialchars(
                            strtoupper(
                                substr($user['name'], 0, 1)
                            )
                        ) ?>
                    </span>

                <?php endif; ?>

            </div>

            <div class="admin-user-primary-info">

                <h2>
                    <?= htmlspecialchars($user['name']) ?>
                </h2>

                <p>
                    <?= htmlspecialchars($user['email']) ?>
                </p>

                <span class="status-badge">
                    <?= $user['role'] === 'admin'
                        ? 'Administrator'
                        : 'Customer' ?>
                </span>

            </div>

        </div>

        <div class="admin-user-stat-card">

            <i class="fa-solid fa-box"></i>

            <div>
                <span>Total Orders</span>

                <strong>
                    <?= (int) $user['total_orders'] ?>
                </strong>
            </div>

        </div>

        <div class="admin-user-stat-card">

            <i class="fa-solid fa-indian-rupee-sign"></i>

            <div>
                <span>Total Spent</span>

                <strong>
                    ₹<?= number_format(
                        (float) $user['total_spent'],
                        2
                    ) ?>
                </strong>
            </div>

        </div>

    </div>
    <div class="user-information-card">

        <div class="user-information-heading">

            <h2>Personal Information</h2>

            <span>
                User ID: #<?= (int) $user['id'] ?>
            </span>

        </div>

        <div class="user-information-grid">

            <div class="user-information-item">

                <span>Phone Number</span>

                <strong>
                    <?= htmlspecialchars(
                        $user['phone'] ?: 'Not provided'
                    ) ?>
                </strong>

            </div>

            <div class="user-information-item">

                <span>Gender</span>

                <strong>
                    <?= htmlspecialchars(
                        $user['gender'] ?: 'Not specified'
                    ) ?>
                </strong>

            </div>

            <div class="user-information-item">

                <span>Date of Birth</span>

                <strong>
                    <?= !empty($user['date_of_birth'])
                        ? date(
                            'd M Y',
                            strtotime($user['date_of_birth'])
                        )
                        : 'Not provided' ?>
                </strong>

            </div>

            <div class="user-information-item">

                <span>Joined On</span>

                <strong>
                    <?= !empty($user['created_at'])
                        ? date(
                            'd M Y',
                            strtotime($user['created_at'])
                        )
                        : '—' ?>
                </strong>

            </div>

            <div class="user-information-item">

                <span>City</span>

                <strong>
                    <?= htmlspecialchars(
                        $user['city'] ?: 'Not provided'
                    ) ?>
                </strong>

            </div>

            <div class="user-information-item">

                <span>State</span>

                <strong>
                    <?= htmlspecialchars(
                        $user['state'] ?: 'Not provided'
                    ) ?>
                </strong>

            </div>

            <div class="user-information-item">

                <span>Postal Code</span>

                <strong>
                    <?= htmlspecialchars(
                        $user['postal_code'] ?: 'Not provided'
                    ) ?>
                </strong>

            </div>

            <div class="user-information-item">

                <span>Deleted On</span>

                <strong>
                    <?= !empty($user['deleted_at'])
                        ? date(
                            'd M Y, h:i A',
                            strtotime($user['deleted_at'])
                        )
                        : 'Not deleted' ?>
                </strong>

            </div>

            <div class="user-information-item user-address-item">

                <span>Address</span>

                <strong>
                    <?= nl2br(
                        htmlspecialchars(
                            $user['address'] ?: 'Not provided'
                        )
                    ) ?>
                </strong>

            </div>

        </div>

    </div>

    <div class="user-orders-card">

        <div class="user-information-heading">

            <h2>Recent Orders</h2>

            <span>
                Last 10 orders
            </span>

        </div>

        <?php if (empty($userOrders)): ?>

            <div class="admin-user-orders-empty">

                <i class="fa-solid fa-box-open"></i>

                <p>
                    This user has not placed any orders.
                </p>

            </div>

        <?php else: ?>

            <div class="table-card user-orders-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>Order Number</th>
                            <th>Date</th>
                            <th>Payment</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($userOrders as $order): ?>

                            <?php
                            $orderStatus =
                                $order['status'] ?? 'Pending';

                            $statusClass = 'status-badge';

                            if ($orderStatus === 'Delivered') {
                                $statusClass = 'stock-good';
                            } elseif (
                                in_array(
                                    $orderStatus,
                                    [
                                        'Cancelled',
                                        'Returned',
                                        'Refunded'
                                    ],
                                    true
                                )
                            ) {
                                $statusClass = 'stock-low';
                            }
                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $order['order_number']
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= date(
                                        'd M Y',
                                        strtotime(
                                            $order['created_at']
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $order['payment_method']
                                    ) ?>
                                </td>

                                <td>
                                    ₹<?= number_format(
                                        (float) $order['total_amount'],
                                        2
                                    ) ?>
                                </td>

                                <td>
                                    <span class="<?= $statusClass ?>">
                                        <?= htmlspecialchars(
                                            $orderStatus
                                        ) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</div>

<?php

include __DIR__ . '/includes/admin-footer.php';

?>