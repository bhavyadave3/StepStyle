
<?php

require_once __DIR__ . '/auth.php';
requireAdmin();

require_once __DIR__ . '/../includes/db.php';

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';
$roleFilter = $_GET['role'] ?? 'all';

$allowedStatuses = [
    'all',
    'active',
    'blocked',
    'deleted'
];

$allowedRoles = [
    'all',
    'user',
    'admin'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

if (!in_array($roleFilter, $allowedRoles, true)) {
    $roleFilter = 'all';
}

$query = "
    SELECT
        u.*,
        (
            SELECT COUNT(*)
            FROM orders o
            WHERE o.user_id = u.id
        ) AS total_orders
    FROM users u
    WHERE 1 = 1
";

$parameters = [];

if ($search !== '') {
    $query .= "
        AND (
            u.name LIKE ?
            OR u.email LIKE ?
            OR u.phone LIKE ?
        )
    ";

    $searchValue = '%' . $search . '%';

    $parameters[] = $searchValue;
    $parameters[] = $searchValue;
    $parameters[] = $searchValue;
}

if ($roleFilter !== 'all') {
    $query .= " AND u.role = ? ";
    $parameters[] = $roleFilter;
}

if ($statusFilter === 'deleted') {

    $query .= "
        AND u.account_status = 'deleted'
    ";

} elseif ($statusFilter === 'active') {

    $query .= "
        AND u.account_status = 'active'
        AND u.status = 'active'
    ";

} elseif ($statusFilter === 'blocked') {

    $query .= "
        AND u.account_status = 'active'
        AND u.status <> 'active'
    ";
}

$query .= " ORDER BY u.id DESC ";

$statement = $db->prepare($query);
$statement->execute($parameters);

$users = $statement->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/admin-header.php';
include __DIR__ . '/includes/admin-sidebar.php';

?>

<div class="admin-page">
    <?php

$successCode = $_GET['success'] ?? '';
$errorCode = $_GET['error'] ?? '';

$successMessages = [
    'user_blocked' =>
        'User account blocked successfully.',

    'user_activated' =>
        'User account activated successfully.'
];

$errorMessages = [
    'invalid_user' =>
        'Invalid user selected.',

    'cannot_block_self' =>
        'You cannot block your own administrator account.',

    'unable_to_block' =>
        'Unable to block this user.',

    'unable_to_activate' =>
        'Unable to activate this user.',

    'database_error' =>
        'A database error occurred. Please try again.'
];

?>

<?php if (isset($successMessages[$successCode])): ?>

    <div class="admin-success-message">

        <i class="fa-solid fa-circle-check"></i>

        <span>
            <?= htmlspecialchars(
                $successMessages[$successCode]
            ) ?>
        </span>

    </div>

<?php endif; ?>

<?php if (isset($errorMessages[$errorCode])): ?>

    <div class="admin-error-message">

        <i class="fa-solid fa-circle-exclamation"></i>

        <span>
            <?= htmlspecialchars(
                $errorMessages[$errorCode]
            ) ?>
        </span>

    </div>

<?php endif; ?>

    <div class="page-header">

        <div>
            <h1>Users Management</h1>

            <p>
                Manage active, blocked and deleted accounts.
            </p>
        </div>

    </div>

    <div class="form-card">

        <form method="GET" class="admin-filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search name, email or phone..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <select name="status">

                <option value="all"
                    <?= $statusFilter === 'all' ? 'selected' : '' ?>>
                    All Statuses
                </option>

                <option value="active"
                    <?= $statusFilter === 'active' ? 'selected' : '' ?>>
                    Active
                </option>

                <option value="blocked"
                    <?= $statusFilter === 'blocked' ? 'selected' : '' ?>>
                    Blocked
                </option>

                <option value="deleted"
                    <?= $statusFilter === 'deleted' ? 'selected' : '' ?>>
                    Deleted
                </option>

            </select>

            <select name="role">

                <option value="all"
                    <?= $roleFilter === 'all' ? 'selected' : '' ?>>
                    All Roles
                </option>

                <option value="user"
                    <?= $roleFilter === 'user' ? 'selected' : '' ?>>
                    Customers
                </option>

                <option value="admin"
                    <?= $roleFilter === 'admin' ? 'selected' : '' ?>>
                    Administrators
                </option>

            </select>

            <button type="submit" class="btn-edit">
                Apply Filters
            </button>

            <a href="users.php" class="btn-delete">
                Reset
            </a>

        </form>

    </div>

    <br>

    <div class="table-card">

        <table class="admin-table">

            <thead>

                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Contact</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Orders</th>
                    <th>Joined</th>
                    <th>Deleted</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

            <?php if (empty($users)): ?>

                <tr>
                    <td colspan="9" class="admin-empty-row">
                        No users found.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($users as $user): ?>
                    <?php
                    $isDeleted =
                        ($user['account_status'] ?? 'active') === 'deleted';

                    $isBlocked =
                        !$isDeleted &&
                        ($user['status'] ?? 'active') !== 'active';
                    ?>

                    <tr>

                       <td class="admin-user-actions">

    <a
        href="user-details.php?id=<?= (int) $user['id'] ?>"
        class="btn-view"
    >
        <i class="fa-solid fa-eye"></i>
        View
    </a>

    <?php if ($isDeleted): ?>

        <span class="admin-no-action">
            Deleted
        </span>

    <?php elseif ($isBlocked): ?>

        <a
            href="activate-user.php?id=<?= (int) $user['id'] ?>"
            class="btn-edit"
            onclick="return confirm(
                'Activate this user account?'
            );"
        >
            Activate
        </a>

    <?php elseif (
        (int) $user['id'] !==
        (int) ($_SESSION['admin_id'] ?? 0)
    ): ?>

        <a
            href="block-user.php?id=<?= (int) $user['id'] ?>"
            class="btn-delete"
            onclick="return confirm(
                'Block this user account?'
            );"
        >
            Block
        </a>

    <?php else: ?>

        <span class="admin-no-action">
            Current Admin
        </span>

    <?php endif; ?>

</td>
                        <td>

                            <?php if ($isDeleted): ?>

                                <span class="user-status-deleted">
                                    Deleted
                                </span>

                            <?php elseif ($isBlocked): ?>

                                <span class="stock-low">
                                    Blocked
                                </span>

                            <?php else: ?>

                                <span class="stock-good">
                                    Active
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>
                            <?= (int) $user['total_orders'] ?>
                        </td>

                        <td>
                            <?= !empty($user['created_at'])
                                ? date(
                                    'd M Y',
                                    strtotime($user['created_at'])
                                )
                                : '—' ?>
                        </td>

                        <td>
                            <?= !empty($user['deleted_at'])
                                ? date(
                                    'd M Y',
                                    strtotime($user['deleted_at'])
                                )
                                : '—' ?>
                        </td>

                        <td>

                            <?php if ($isDeleted): ?>

                                <span class="admin-no-action">
                                    No actions
                                </span>

                            <?php elseif ($isBlocked): ?>

                                <a
                                    href="activate-user.php?id=<?= (int) $user['id'] ?>"
                                    class="btn-edit"
                                >
                                    Activate
                                </a>

                            <?php elseif (
                                (int) $user['id'] !==
                                (int) ($_SESSION['user_id'] ?? 0)
                            ): ?>

                                <a
                                    href="block-user.php?id=<?= (int) $user['id'] ?>"
                                    class="btn-delete"
                                >
                                    Block
                                </a>

                            <?php else: ?>

                                <span class="admin-no-action">
                                    Current Admin
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php

include __DIR__ . '/includes/admin-footer.php';

?>