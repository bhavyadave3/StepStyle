<?php

$currentPage = basename($_SERVER['PHP_SELF']);

$productPages = [
    'products.php',
    'add-product.php',
    'edit-product.php'
];

$orderPages = [
    'orders.php',
    'order-details.php'
];

$userPages = [
    'users.php',
    'user-details.php'
];

?>

<aside class="admin-sidebar">

    <div class="sidebar-logo">

        <div class="sidebar-brand-icon">
            <i class="fa-solid fa-shoe-prints"></i>
        </div>

        <div class="sidebar-brand-content">

            <div class="sidebar-brand-title-row">

                <strong>StepStyle</strong>

                <button
                    type="button"
                    id="darkModeBtn"
                    class="sidebar-brand-theme-button"
                    aria-label="Switch to dark mode"
                    title="Switch to dark mode"
                >
                    <i class="fa-solid fa-moon"></i>
                </button>

            </div>

            <span>Admin Panel</span>

        </div>

    </div>

    <nav class="sidebar-nav">

        <a
            href="<?= SITE_URL ?>/admin/dashboard.php"
            class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
        >
            <i class="fa-solid fa-gauge-high"></i>
            <span>Dashboard</span>
        </a>

        <a
            href="<?= SITE_URL ?>/admin/products.php"
            class="<?= in_array($currentPage, $productPages, true) ? 'active' : '' ?>"
        >
            <i class="fa-solid fa-box"></i>
            <span>Products</span>
        </a>

        <a
            href="<?= SITE_URL ?>/admin/orders.php"
            class="<?= in_array($currentPage, $orderPages, true) ? 'active' : '' ?>"
        >
            <i class="fa-solid fa-receipt"></i>
            <span>Orders</span>
        </a>

        <a
            href="<?= SITE_URL ?>/admin/inventory.php"
            class="<?= $currentPage === 'inventory.php' ? 'active' : '' ?>"
        >
            <i class="fa-solid fa-warehouse"></i>
            <span>Inventory</span>
        </a>

        <a
            href="<?= SITE_URL ?>/admin/categories.php"
            class="<?= $currentPage === 'categories.php' ? 'active' : '' ?>"
        >
            <i class="fa-solid fa-layer-group"></i>
            <span>Categories</span>
        </a>

        <a
            href="<?= SITE_URL ?>/admin/brands.php"
            class="<?= $currentPage === 'brands.php' ? 'active' : '' ?>"
        >
            <i class="fa-solid fa-tags"></i>
            <span>Brands</span>
        </a>

        <a
            href="<?= SITE_URL ?>/admin/users.php"
            class="<?= in_array($currentPage, $userPages, true) ? 'active' : '' ?>"
        >
            <i class="fa-solid fa-users"></i>
            <span>Users</span>
        </a>

        <a
            href="<?= SITE_URL ?>/admin/coupons.php"
            class="<?= $currentPage === 'coupons.php' ? 'active' : '' ?>"
        >
            <i class="fa-solid fa-ticket"></i>
            <span>Coupons</span>
        </a>

    </nav>

    <div class="sidebar-footer">

        <a href="<?= SITE_URL ?>/index.php">
            <i class="fa-solid fa-store"></i>
            <span>View Store</span>
        </a>

        <a
            href="<?= SITE_URL ?>/admin/logout.php"
            class="sidebar-logout"
        >
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>

    </div>

</aside>
