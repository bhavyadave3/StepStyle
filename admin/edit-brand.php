<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$id = (int)$_GET['id'];

$stmt = $db->prepare("
SELECT *
FROM brands
WHERE id = ?
");

$stmt->execute([$id]);

$brand = $stmt->fetch();

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $name = trim($_POST['name']);

    $update = $db->prepare("
    UPDATE brands
    SET name = ?
    WHERE id = ?
    ");

    $update->execute([
        $name,
        $id
    ]);

    header("Location: brands.php");
    exit;
}

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <h1>Edit Brand</h1>

    </div>

    <div class="form-card">

        <form method="POST">

            <div class="form-group">

                <label>Brand Name</label>

                <input
                type="text"
                name="name"
                value="<?= htmlspecialchars($brand['name']) ?>"
                required
                >

            </div>

            <button
            type="submit"
            class="save-btn"
            >
                Update Brand
            </button>

        </form>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>