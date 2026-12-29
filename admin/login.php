<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

redirectLoggedInAdmin();

$errorMessage = '';
$email = '';

if (empty($_SESSION['admin_login_csrf'])) {
    $_SESSION['admin_login_csrf'] =
        bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (
        empty($csrfToken) ||
        !hash_equals(
            $_SESSION['admin_login_csrf'],
            $csrfToken
        )
    ) {
        $errorMessage =
            'Invalid request. Please refresh and try again.';

    } elseif ($email === '' || $password === '') {

        $errorMessage =
            'Please enter your admin email and password.';

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $errorMessage =
            'Please enter a valid email address.';

    } else {

        try {

            $statement = $db->prepare("
                SELECT
                    id,
                    name,
                    email,
                    password,
                    role,
                    status,
                    account_status
                FROM users
                WHERE email = ?
                AND role = 'admin'
                LIMIT 1
            ");

            $statement->execute([$email]);

            $admin = $statement->fetch(
                PDO::FETCH_ASSOC
            );

            if (
                !$admin ||
                !password_verify(
                    $password,
                    $admin['password']
                )
            ) {
                $errorMessage =
                    'Incorrect admin email or password.';

            } elseif (
                ($admin['account_status'] ?? 'active')
                !== 'active'
            ) {
                $errorMessage =
                    'This administrator account is deleted.';

            } elseif (
                ($admin['status'] ?? 'active')
                !== 'active'
            ) {
                $errorMessage =
                    'This administrator account is blocked.';

            } else {

                session_regenerate_id(true);

                $_SESSION['admin_id'] =
                    (int) $admin['id'];

                $_SESSION['admin_name'] =
                    $admin['name'];

                $_SESSION['admin_email'] =
                    $admin['email'];

                $_SESSION['admin_role'] = 'admin';

                unset($_SESSION['admin_login_csrf']);

                header('Location: dashboard.php');
                exit;
            }

        } catch (PDOException $exception) {

            $errorMessage =
                'Unable to access the admin panel right now.';
        }
    }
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

<title>Admin Login | StepStyle</title>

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
                <i class="fa-solid fa-shoe-prints"></i>
            </div>

            <h1>StepStyle Admin</h1>

            <p>
                Login or create an administrator account.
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
                    $_SESSION['admin_login_csrf']
                ) ?>"
            >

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
                    Admin Password
                </label>

                <div class="admin-login-input">

                    <i class="fa-solid fa-lock"></i>

                    <input
                        type="password"
                        id="adminPassword"
                        name="password"
                        placeholder="Enter admin password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="admin-password-toggle"
                        aria-label="Show password"
                    >
                        <i class="fa-solid fa-eye"></i>
                    </button>

                </div>

            </div>

            <div class="admin-auth-actions">

                <button
                    type="submit"
                    class="admin-login-button"
                >
                    <i class="fa-solid fa-right-to-bracket"></i>
                    Login
                </button>

                <a
                    href="<?= SITE_URL ?>/admin/register.php"
                    class="admin-register-link"
                >
                    <i class="fa-solid fa-user-plus"></i>
                    Register
                </a>

            </div>

        </form>

        <div class="admin-login-footer">

        </div>

    </div>

</main>

<script>

    const passwordToggle =
        document.querySelector(
            '.admin-password-toggle'
        );

    const passwordInput =
        document.getElementById(
            'adminPassword'
        );

    if (passwordToggle && passwordInput) {

        passwordToggle.addEventListener(
            'click',
            function () {

                const showPassword =
                    passwordInput.type === 'password';

                passwordInput.type =
                    showPassword ? 'text' : 'password';

                this.innerHTML = showPassword
                    ? '<i class="fa-solid fa-eye-slash"></i>'
                    : '<i class="fa-solid fa-eye"></i>';

                this.setAttribute(
                    'aria-label',
                    showPassword
                        ? 'Hide password'
                        : 'Show password'
                );
            }
        );
    }

</script>

</body>

</html>
