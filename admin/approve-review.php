<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$id = (int)$_GET['id'];

$stmt = $db->prepare("
UPDATE reviews
SET status = 'approved'
WHERE id = ?
");

$stmt->execute([$id]);

header("Location: reviews.php");
exit;