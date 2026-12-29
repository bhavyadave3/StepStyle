<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$name = '';
$email = '';
$successMessage = '';
$errorMessage = '';

if (empty($_SESSION['admin_register_csrf'])) {
    $_SESSION['admin_register_csrf'] =
        bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken =
        $_POST['csrf_token'] ?? '';

    $name = trim(
        $_POST['name'] ?? ''
    );

    $email = strtolower(
        trim($_POST['email'] ?? '')
    );

    $password =
        $_POST['password'] ?? '';

    $confirmPassword =
        $_POST['confirm_password'] ?? '';

    $registrationCode = trim(
        $_POST['registration_code'] ?? ''
    );

    if (
        empty($csrfToken) ||
        !hash_equals(
            $_SESSION['admin_register_csrf'],
            $csrfToken
        )
    ) {
        $errorMessage =
            'Invalid request. Please refresh and try again.';

    } elseif (
        $name === '' ||
        $email === '' ||
        $password === '' ||
        $confirmPassword === '' ||
        $registrationCode === ''
    ) {
        $errorMessage =
            'Please complete all fields.';

    } elseif (strlen($name) < 2) {

        $errorMessage =
            'Name must contain at least 2 characters.';

    } elseif (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {
        $errorMessage =
            'Please enter a valid email address.';

    } elseif (strlen($password) < 8) {

        $errorMessage =
            'Password must contain at least 8 characters.';

    } elseif ($password !== $confirmPassword) {

        $errorMessage =
            'Passwords do not match.';

    } elseif (
        !defined('ADMIN_REGISTRATION_CODE') ||
        !hash_equals(
            ADMIN_REGISTRATION_CODE,
            $registrationCode
        )
    ) {
        $errorMessage =
            'Invalid administrator registration code.';

    } else {

        try {

            $checkStatement = $db->prepare("
                SELECT id
                FROM users
                WHERE email = ?
                LIMIT 1
            ");

            $checkStatement->execute([$email]);

            $existingAccount =
                $checkStatement->fetch(
                    PDO::FETCH_ASSOC
                );

            if ($existingAccount) {

                $errorMessage =
                    'An account with this email already exists.';

            } else {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $insertStatement = $db->prepare("
                    INSERT INTO users
                    (
                        name,
                        email,
                        password,
                        role,
                        status,
                        account_status
                    )
                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        'admin',
                        'active',
                        'active'
                    )
                ");

                $insertStatement->execute([
                    $name,
                    $email,
                    $hashedPassword
                ]);

                unset(
                    $_SESSION['admin_register_csrf']
                );

                header(
                    'Location: login.php?registered=1'
                );

                exit;
            }

        } catch (PDOException $exception) {

            $errorMessage =
                'Unable to create the administrator account.';
        }
    }
}

if (
    isset($_GET['registered']) &&
    $_GET['registered'] === '1'
) {
    $successMessage =
        'Administrator account created successfully.';
}


?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Admin Registration | StepStyle</title>

    <link
        rel="stylesheet"
        href="<?= SITE_URL ?>/assets/css/admin.css"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

</head>

<body class="admin-login-page">

    <main class="admin-login-wrapper">

        <div class="admin-login-card">

            <div class="admin-login-heading">

                <div class="admin-login-logo">
                    <i class="fa-solid fa-user-shield"></i>
                </div>

                <h1>Create Admin Account</h1>

                <p>
                    Register a new StepStyle administrator.
                </p>

            </div>

            <?php if ($errorMessage !== ''): ?>

                <div
                    class="admin-error-message"
                    role="alert"
                >

                    <i class="fa-solid fa-circle-exclamation"></i>

                    <span>
                        <?= htmlspecialchars($errorMessage) ?>
                    </span>

                </div>

            <?php endif; ?>

            <form
                method="POST"
                action=""
                class="admin-login-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['admin_register_csrf']
                    ) ?>"
                >

                <div class="admin-login-field">

                    <label for="adminName">
                        Full Name
                    </label>

                    <div class="admin-login-input">

                        <i class="fa-solid fa-user"></i>

                        <input
                            type="text"
                            id="adminName"
                            name="name"
                            value="<?= htmlspecialchars($name) ?>"
                            placeholder="Enter full name"
                            autocomplete="name"
                            maxlength="100"
                            required
                        >

                    </div>

                </div>

                <div class="admin-login-field">

                    <label for="adminEmail">
                        Admin Email
                    </label>

                    <div class="admin-login-input">

                        <i class="fa-solid fa-envelope"></i>

                        <input
                            type="email"
                            id="adminEmail"
                            name="email"
                            value="<?= htmlspecialchars($email) ?>"
                            placeholder="Enter admin email"
                            autocomplete="email"
                            required
                        >

                    </div>

                </div>
                <div class="admin-login-field">

                    <label for="adminPassword">
                        Password
                    </label>

                    <div class="admin-login-input">

                        <i class="fa-solid fa-lock"></i>

                        <input
                            type="password"
                            id="adminPassword"
                            name="password"
                            placeholder="Minimum 8 characters"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="admin-password-toggle"
                            data-password-target="adminPassword"
                            aria-label="Show password"
                        >
                            <i class="fa-solid fa-eye"></i>
                        </button>

                    </div>

                </div>

                <div class="admin-login-field">

                    <label for="confirmAdminPassword">
                        Confirm Password
                    </label>

                    <div class="admin-login-input">

                        <i class="fa-solid fa-shield-halved"></i>

                        <input
                            type="password"
                            id="confirmAdminPassword"
                            name="confirm_password"
                            placeholder="Enter password again"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="admin-password-toggle"
                            data-password-target="confirmAdminPassword"
                            aria-label="Show password"
                        >
                            <i class="fa-solid fa-eye"></i>
                        </button>

                    </div>

                </div>

                <div class="admin-login-field">

                    <label for="registrationCode">
                        Admin Registration Code
                    </label>

                    <div class="admin-login-input">

                        <i class="fa-solid fa-key"></i>

                        <input
                            type="password"
                            id="registrationCode"
                            name="registration_code"
                            placeholder="Enter registration code"
                            autocomplete="off"
                            required
                        >

                    </div>

                </div>

                <button
                    type="submit"
                    class="admin-login-button"
                >
                    <i class="fa-solid fa-user-plus"></i>
                    Create Admin Account
                </button>

            </form>

            <div class="admin-login-footer">

                <a href="login.php">

                    <i class="fa-solid fa-arrow-left"></i>

                    Back to Admin Login

                </a>

            </div>

        </div>

    </main>

    <script>

        document
            .querySelectorAll(
                '.admin-password-toggle'
            )
            .forEach(function (button) {

                button.addEventListener(
                    'click',
                    function () {

                        const targetId =
                            this.dataset.passwordTarget;

                        const passwordInput =
                            document.getElementById(targetId);

                        if (!passwordInput) {
                            return;
                        }

                        const showPassword =
                            passwordInput.type === 'password';

                        passwordInput.type =
                            showPassword ? 'text' : 'password';

                        this.innerHTML = showPassword
                            ? '<i class="fa-solid fa-eye-slash"></i>'
                            : '<i class="fa-solid fa-eye"></i>';

                    }
                );

            });

    </script>

</body>

</html>
