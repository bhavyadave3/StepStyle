<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$id = (int)($_GET['id'] ?? 0);
$status = (int)($_GET['status'] ?? 0);

$stmt = $db->prepare("
UPDATE coupons
SET status = ?
WHERE id = ?
");

$stmt->execute([
    $status,
    $id
]);

header("Location: coupons.php");
exit;