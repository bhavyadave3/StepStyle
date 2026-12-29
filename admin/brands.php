<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$brands = $db->query("
SELECT *
FROM brands
ORDER BY id DESC
")->fetchAll();

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <div>

            <h1>Brands</h1>

            <p>Manage product brands</p>

        </div>

        <a
        href="add-brand.php"
        class="save-btn"
        >
            <i class="fa-solid fa-plus"></i>
            Add Brand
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

            <?php foreach($brands as $brand): ?>

                <tr>

                    <td><?= $brand['id'] ?></td>

                    <td>
                        <?= htmlspecialchars($brand['name']) ?>
                    </td>

                    <td>

                        <a
                        href="edit-brand.php?id=<?= $brand['id'] ?>"
                        class="btn-edit"
                        >
                            Edit
                        </a>

                        <a
                        href="delete-brand.php?id=<?= $brand['id'] ?>"
                        class="btn-delete"
                        onclick="return confirm('Delete Brand?')"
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