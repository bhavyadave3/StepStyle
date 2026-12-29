<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$reviews = $db->query("
SELECT
    reviews.*,
    users.name AS user_name,
    products.name AS product_name
FROM reviews
INNER JOIN users
ON reviews.user_id = users.id
INNER JOIN products
ON reviews.product_id = products.id
ORDER BY reviews.created_at DESC
")->fetchAll();

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';
?>

<div class="admin-page">

    <div class="page-header">

        <div>

            <h1>Reviews Management</h1>

            <p>
                Manage customer reviews and ratings
            </p>

        </div>

    </div>

    <div class="table-card">

        <table class="admin-table">

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

            <?php foreach($reviews as $review): ?>

                <tr>

                    <td>
                        <?= $review['id'] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($review['user_name']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($review['product_name']) ?>
                    </td>

                    <td>
                        <?= str_repeat('⭐', $review['rating']) ?>
                    </td>

                <td>
                <?= strlen($review['comment']) > 120
                    ? htmlspecialchars(substr($review['comment'],0,120)) . '...'
                    : htmlspecialchars($review['comment']) ?>
                </td>

                    <td>
                        <?= ucfirst($review['status']) ?>
                    </td>

                    <td>
                        <?= date(
                            'd M Y',
                            strtotime($review['created_at'])
                        ) ?>
                    </td>

                   <td>

                    <div class="action-buttons">

                        <?php if($review['status'] == 'pending'): ?>

                            <a
                            href="approve-review.php?id=<?= $review['id'] ?>"
                            class="btn-edit">
                                Approve
                            </a>

                            <a
                            href="reject-review.php?id=<?= $review['id'] ?>"
                            class="btn-delete">
                                Reject
                            </a>

                        <?php elseif($review['status'] == 'approved'): ?>

                            <a
                            href="reject-review.php?id=<?= $review['id'] ?>"
                            class="btn-delete">
                                Reject
                            </a>

                        <?php else: ?>

                            <a
                            href="approve-review.php?id=<?= $review['id'] ?>"
                            class="btn-edit">
                                Approve
                            </a>

                        <?php endif; ?>

                    </div>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>