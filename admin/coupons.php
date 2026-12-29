<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$coupons = $db->query("
SELECT *
FROM coupons
ORDER BY id DESC
")->fetchAll();

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <div>

            <h1>Coupons Management</h1>

            <p>
                Manage all discount coupons
            </p>

        </div>

        <a
        href="add-coupon.php"
        class="save-btn"
        >
            Add Coupon
        </a>

    </div>

    <div class="table-card">

        <table class="admin-table">

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Code</th>
                    <th>Type</th>
                    <th>Value</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

            <?php foreach($coupons as $coupon): ?>

                <tr>

                    <td><?= $coupon['id'] ?></td>

                    <td>
                        <?= htmlspecialchars($coupon['code']) ?>
                    </td>

                    <td>
                        <?= ucfirst($coupon['type']) ?>
                    </td>

                    <td>
                        <?= $coupon['value'] ?>
                    </td>

                    <td>
                        <?= $coupon['expiry_date'] ?>
                    </td>

                    <td>

                        <?php if($coupon['status'] == 1): ?>

                            <span class="status-approved">
                                Active
                            </span>

                        <?php else: ?>

                            <span class="status-rejected">
                                Inactive
                            </span>

                        <?php endif; ?>

                    </td>

                    <td>

                        <a
                        href="edit-coupon.php?id=<?= $coupon['id'] ?>"
                        class="btn-edit"
                        >
                            Edit
                        </a>

                        <?php if($coupon['status'] == 1): ?>

                            <a
                            href="toggle-coupon.php?id=<?= $coupon['id'] ?>&status=0"
                            class="btn-delete"
                            >
                                Disable
                            </a>

                        <?php else: ?>

                            <a
                            href="toggle-coupon.php?id=<?= $coupon['id'] ?>&status=1"
                            class="btn-edit"
                            >
                                Enable
                            </a>

                        <?php endif; ?>

                        <a
                        href="delete-coupon.php?id=<?= $coupon['id'] ?>"
                        class="btn-delete"
                        onclick="return confirm('Delete this coupon permanently?')"
                        >
                            Delete
                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>