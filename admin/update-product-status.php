<?php

require_once '../includes/db.php';
require_once 'auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_id = $_POST['product_id'] ?? null;
    $status = $_POST['status'] ?? null;

    $allowed = ['in_stock', 'out_of_stock'];

    if ($product_id && in_array($status, $allowed)) {

        $stmt = $db->prepare("
            UPDATE products
            SET status = ?
            WHERE id = ?
        ");

        $stmt->execute([$status, $product_id]);
    }

    header("Location: products.php");
    exit;
}