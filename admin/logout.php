<?php

require_once __DIR__ . '/auth.php';

unset(
    $_SESSION['admin_id'],
    $_SESSION['admin_name'],
    $_SESSION['admin_email'],
    $_SESSION['admin_role'],
    $_SESSION['admin_login_csrf'],
    $_SESSION['admin_register_csrf']
);

session_regenerate_id(true);

header('Location: login.php');
exit;
