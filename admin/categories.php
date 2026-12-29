<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$categories = $db->query("
SELECT *
FROM categories
ORDER BY id DESC
")->fetchAll();

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <div>

            <h1>Categories</h1>

            <p>Manage product categories</p>

        </div>

        <a
        href="add-category.php"
        class="save-btn"
        >
            <i class="fa-solid fa-plus"></i>
            Add Category
        </a>

    </div>

    <div class="table-card">

        <table class="admin-table">

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

            <?php foreach($categories as $category): ?>

                <tr>

                    <td><?= $category['id'] ?></td>

                    <td>
                        <?= htmlspecialchars($category['name']) ?>
                    </td>

                    <td>

                        <a
                        href="edit-category.php?id=<?= $category['id'] ?>"
                        class="btn-edit"
                        >
                            Edit
                        </a>

                        <a
                        href="delete-category.php?id=<?= $category['id'] ?>"
                        class="btn-delete"
                        onclick="return confirm('Delete category?')"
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