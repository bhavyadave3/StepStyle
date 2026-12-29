<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST'){

    header("Location: orders.php");
    exit;
}

$orderId = (int)($_POST['order_id'] ?? 0);
$status = trim($_POST['status'] ?? '');

$allowedStatuses = [
    'Pending',
    'Confirmed',
    'Processing',
    'Shipped',
    'Delivered',
    'Cancelled'
];

if(
    $orderId > 0 &&
    in_array($status, $allowedStatuses)
){

    $stmt = $db->prepare("
    UPDATE orders
    SET status = ?
    WHERE id = ?
    ");

    $stmt->execute([
        $status,
        $orderId
    ]);
}

header("Location: orders.php");
exit;