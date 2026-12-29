<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$id = (int)$_GET['id'];

$stmt = $db->prepare("
DELETE FROM categories
WHERE id=?
");

$stmt->execute([$id]);

header("Location: categories.php");
exit;