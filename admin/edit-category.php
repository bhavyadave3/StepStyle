<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$id = (int)$_GET['id'];

$stmt = $db->prepare("
SELECT *
FROM categories
WHERE id=?
");

$stmt->execute([$id]);

$category = $stmt->fetch();

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $name = trim($_POST['name']);

    $update = $db->prepare("
    UPDATE categories
    SET name=?
    WHERE id=?
    ");

    $update->execute([
        $name,
        $id
    ]);

    header("Location: categories.php");
    exit;
}

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <h1>Edit Category</h1>

    </div>

    <div class="form-card">

        <form method="POST">

            <div class="form-group">

                <label>Category Name</label>

                <input
                type="text"
                name="name"
                value="<?= htmlspecialchars($category['name']) ?>"
                required
                >

            </div>

            <button
            type="submit"
            class="save-btn"
            >
                Update Category
            </button>

        </form>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>