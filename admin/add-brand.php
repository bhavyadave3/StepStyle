<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $name = trim($_POST['name']);

    $stmt = $db->prepare("
    INSERT INTO brands(name)
    VALUES(?)
    ");

    $stmt->execute([$name]);

    header("Location: brands.php");
    exit;
}

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <h1>Add Brand</h1>

    </div>

    <div class="form-card">

        <form method="POST">

            <div class="form-group">

                <label>Brand Name</label>

                <input
                type="text"
                name="name"
                required
                >

            </div>

            <button
            type="submit"
            class="save-btn"
            >
                Save Brand
            </button>

        </form>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>