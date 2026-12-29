<?php

require_once __DIR__ . '/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

$totalProducts = (int) $db->query("
    SELECT COUNT(*)
    FROM products
")->fetchColumn();

$totalOrders = (int) $db->query("
    SELECT COUNT(*)
    FROM orders
")->fetchColumn();

$pendingOrders = (int) $db->query("
    SELECT COUNT(*)
    FROM orders
    WHERE status IN (
        'Pending',
        'Confirmed',
        'Processing'
    )
")->fetchColumn();

$totalUsers = (int) $db->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'user'
    AND account_status = 'active'
")->fetchColumn();

$deletedUsers = (int) $db->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'user'
    AND account_status = 'deleted'
")->fetchColumn();

$totalRevenue = (float) $db->query("
    SELECT COALESCE(
        SUM(total_amount),
        0
    )
    FROM orders
    WHERE status NOT IN (
        'Cancelled',
        'Returned',
        'Refunded'
    )
")->fetchColumn();

include __DIR__ . '/includes/admin-header.php';
include __DIR__ . '/includes/admin-sidebar.php';

?>

<div class="admin-page">

<div class="page-header">

    <div>

        <h1>Admin Dashboard</h1>

        <p>
            Welcome,
            <?= htmlspecialchars(
                $_SESSION['admin_name'] ??
                'Administrator'
            ) ?>
        </p>

    </div>

</div>

<div class="admin-cards">

    <div class="admin-card">

        <i class="fa-solid fa-shoe-prints"></i>

        <h3>Products</h3>

        <h2><?= $totalProducts ?></h2>

    </div>

    <div class="admin-card">

        <i class="fa-solid fa-box"></i>

        <h3>Total Orders</h3>

        <h2><?= $totalOrders ?></h2>

    </div>

    <div class="admin-card">

        <i class="fa-solid fa-clock"></i>

        <h3>Pending Orders</h3>

        <h2><?= $pendingOrders ?></h2>

    </div>

    <div class="admin-card">

        <i class="fa-solid fa-users"></i>

        <h3>Active Customers</h3>

        <h2><?= $totalUsers ?></h2>

    </div>

    <div class="admin-card">

        <i class="fa-solid fa-user-slash"></i>

        <h3>Deleted Customers</h3>

        <h2><?= $deletedUsers ?></h2>

    </div>

    <div class="admin-card">

        <i class="fa-solid fa-indian-rupee-sign"></i>

        <h3>Revenue</h3>

        <h2>
            ₹<?= number_format(
                $totalRevenue,
                2
            ) ?>
        </h2>

    </div>

</div>


</div>

<?php

include __DIR__ . '/includes/admin-footer.php';

?>
