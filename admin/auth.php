<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id'])
        && ($_SESSION['admin_role'] ?? '') === 'admin';
}

function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function redirectLoggedInAdmin(): void
{
    if (isAdminLoggedIn()) {
        header('Location: dashboard.php');
        exit;
    }
}