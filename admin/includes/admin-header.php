<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/config.php';

$currentPage = basename($_SERVER['PHP_SELF']);

$pageTitle = $pageTitle ?? 'Admin Dashboard';

/* =========================================================
   ASSET FILE PATHS
   ========================================================= */

$styleFile =
    __DIR__ . '/../../assets/css/style.css';

$adminStyleFile =
    __DIR__ . '/../../assets/css/admin.css';

$inventoryStyleFile =
    __DIR__ . '/../../assets/css/admin-inventory.css';

$ordersStyleFile =
    __DIR__ . '/../../assets/css/admin-orders.css';

$orderDetailsStyleFile =
    __DIR__ . '/../../assets/css/admin-order-details.css';

$userDetailsStyleFile =
    __DIR__ . '/../../assets/css/admin-user-details.css';

$themeScriptFile =
    __DIR__ . '/../../assets/js/admin-theme.js';

/* =========================================================
   CACHE VERSIONS
   ========================================================= */

$styleVersion = file_exists($styleFile)
    ? filemtime($styleFile)
    : time();

$adminStyleVersion = file_exists($adminStyleFile)
    ? filemtime($adminStyleFile)
    : time();

$inventoryStyleVersion = file_exists($inventoryStyleFile)
    ? filemtime($inventoryStyleFile)
    : time();

$ordersStyleVersion = file_exists($ordersStyleFile)
    ? filemtime($ordersStyleFile)
    : time();

$orderDetailsStyleVersion = file_exists($orderDetailsStyleFile)
    ? filemtime($orderDetailsStyleFile)
    : time();

$userDetailsStyleVersion = file_exists($userDetailsStyleFile)
    ? filemtime($userDetailsStyleFile)
    : time();

$themeScriptVersion = file_exists($themeScriptFile)
    ? filemtime($themeScriptFile)
    : time();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="robots"
        content="noindex, nofollow"
    >

    <title>
        <?= htmlspecialchars(
            $pageTitle,
            ENT_QUOTES,
            'UTF-8'
        ) ?> | StepStyle Admin
    </title>

    <!-- Main website CSS -->

    <link
        rel="stylesheet"
        href="<?= SITE_URL ?>/assets/css/style.css?v=<?= $styleVersion ?>"
    >

    <!-- Main admin CSS -->

    <link
        rel="stylesheet"
        href="<?= SITE_URL ?>/assets/css/admin.css?v=<?= $adminStyleVersion ?>"
    >

    <!-- Inventory page CSS -->

    <?php if ($currentPage === 'inventory.php'): ?>

        <link
            rel="stylesheet"
            href="<?= SITE_URL ?>/assets/css/admin-inventory.css?v=<?= $inventoryStyleVersion ?>"
        >

    <?php endif; ?>

    <!-- Orders page CSS -->

    <?php if ($currentPage === 'orders.php'): ?>

        <link
            rel="stylesheet"
            href="<?= SITE_URL ?>/assets/css/admin-orders.css?v=<?= $ordersStyleVersion ?>"
        >

    <?php endif; ?>

    <!-- Order details page CSS -->

    <?php if ($currentPage === 'order-details.php'): ?>

        <link
            rel="stylesheet"
            href="<?= SITE_URL ?>/assets/css/admin-order-details.css?v=<?= $orderDetailsStyleVersion ?>"
        >

    <?php endif; ?>

    <!-- User details page CSS -->

    <?php if ($currentPage === 'user-details.php'): ?>

        <link
            rel="stylesheet"
            href="<?= SITE_URL ?>/assets/css/admin-user-details.css?v=<?= $userDetailsStyleVersion ?>"
        >

    <?php endif; ?>

    <!-- Font Awesome -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <!-- Admin theme JavaScript -->

    <script
        src="<?= SITE_URL ?>/assets/js/admin-theme.js?v=<?= $themeScriptVersion ?>"
        defer
    ></script>

</head>

<body class="admin-body">

    <div class="admin-layout">