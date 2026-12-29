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

if (!$userId || $userId < 1) {
    header(
        'Location: users.php?error=invalid_user'
    );
    exit;
}

try {

    $statement = $db->prepare("
        UPDATE users
        SET status = 'active'
        WHERE id = ?
        AND role = 'user'
        AND account_status = 'active'
        AND status = 'blocked'
    ");

    $statement->execute([$userId]);

    if ($statement->rowCount() === 1) {
        header(
            'Location: users.php?success=user_activated'
        );
    } else {
        header(
            'Location: users.php?error=unable_to_activate'
        );
    }

    exit;

} catch (PDOException $exception) {

    header(
        'Location: users.php?error=database_error'
    );
    exit;
}