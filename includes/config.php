<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('SITE_NAME', 'StepStyle');
$siteUrl = getenv('STEPSTYLE_SITE_URL');

if ($siteUrl === false || $siteUrl === '') {
    $siteUrl = getenv('RENDER_EXTERNAL_URL') ?: 'http://localhost/StepStyle';
}

define(
    'SITE_URL',
    rtrim($siteUrl, '/')
);

define('DB_HOST', getenv('STEPSTYLE_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int) (getenv('STEPSTYLE_DB_PORT') ?: 3307));
define('DB_NAME', getenv('STEPSTYLE_DB_NAME') ?: 'stepstyle');
define('DB_USER', getenv('STEPSTYLE_DB_USER') ?: 'root');
$dbPassword = getenv('STEPSTYLE_DB_PASS');
define('DB_PASS', $dbPassword === false ? '' : $dbPassword);
$adminRegistrationCode = getenv('STEPSTYLE_ADMIN_REGISTRATION_CODE');

if (
    $adminRegistrationCode !== false &&
    $adminRegistrationCode !== ''
) {
    define('ADMIN_REGISTRATION_CODE', $adminRegistrationCode);
}

date_default_timezone_set('Asia/Kolkata');

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
