<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

$userId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

$currentAdminId =
    (int) ($_SESSION['admin_id'] ?? 0);

if (!$userId || $userId < 1) {
    header(
        'Location: users.php?error=invalid_user'
    );
    exit;
}

if ($userId === $currentAdminId) {
    header(
        'Location: users.php?error=cannot_block_self'
    );
    exit;
}

try {

    $statement = $db->prepare("
        UPDATE users
        SET status = 'blocked'
        WHERE id = ?
        AND role = 'user'
        AND account_status = 'active'
        AND status = 'active'
    ");

    $statement->execute([$userId]);

    if ($statement->rowCount() === 1) {
        header(
            'Location: users.php?success=user_blocked'
        );
    } else {
        header(
            'Location: users.php?error=unable_to_block'
        );
    }

    exit;

} catch (PDOException $exception) {

    header(
        'Location: users.php?error=database_error'
    );
    exit;
}