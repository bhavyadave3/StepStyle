<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$totalRevenue = $db->query("
SELECT COALESCE(
SUM(total_amount),
0
)
FROM orders
WHERE status='Delivered'
")->fetchColumn();

$totalOrders = $db->query("
SELECT COUNT(*)
FROM orders
")->fetchColumn();

$totalCustomers = $db->query("
SELECT COUNT(*)
FROM users
WHERE role='customer'
")->fetchColumn();

$totalProducts = $db->query("
SELECT COUNT(*)
FROM products
")->fetchColumn();

$pendingOrders = $db->query("
SELECT COUNT(*)
FROM orders
WHERE status='Pending'
")->fetchColumn();

$deliveredOrders = $db->query("
SELECT COUNT(*)
FROM orders
WHERE status='Delivered'
")->fetchColumn();

$lowStockProducts = $db->query("
SELECT COUNT(*)
FROM products
WHERE stock_quantity <= low_stock_limit
")->fetchColumn();

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';
?>

<div class="admin-page">

    <div class="page-header">

        <div>

            <h1>Reports & Analytics</h1>

            <p>
                Business performance overview
            </p>

        </div>

    </div>

    <div class="admin-cards">

        <div class="admin-card">

            <h3>Total Revenue</h3>

            <h2>
                ₹<?= number_format($totalRevenue,2) ?>
            </h2>

        </div>

        <div class="admin-card">

            <h3>Total Orders</h3>

            <h2>
                <?= $totalOrders ?>
            </h2>

        </div>

        <div class="admin-card">

            <h3>Total Customers</h3>

            <h2>
                <?= $totalCustomers ?>
            </h2>

        </div>

        <div class="admin-card">

            <h3>Total Products</h3>

            <h2>
                <?= $totalProducts ?>
            </h2>

        </div>

        <div class="admin-card">

            <h3>Pending Orders</h3>

            <h2>
                <?= $pendingOrders ?>
            </h2>

        </div>

        <div class="admin-card">

            <h3>Delivered Orders</h3>

            <h2>
                <?= $deliveredOrders ?>
            </h2>

        </div>

        <div class="admin-card">

            <h3>Low Stock Products</h3>

            <h2>
                <?= $lowStockProducts ?>
            </h2>

        </div>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>