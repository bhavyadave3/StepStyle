<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
UPDATE products
SET status='inactive'
WHERE id=?
");

$stmt->execute([$id]);

header("Location: products.php");
exit;