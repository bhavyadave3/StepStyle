<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$message = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $code = strtoupper(trim($_POST['code']));
    $type = $_POST['type'];
    $value = (float)$_POST['value'];
    $expiryDate = $_POST['expiry_date'];
    $status = (int)$_POST['status'];

    $stmt = $db->prepare("
    INSERT INTO coupons
    (
        code,
        type,
        value,
        expiry_date,
        status
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?
    )
    ");

    $stmt->execute([
        $code,
        $type,
        $value,
        $expiryDate,
        $status
    ]);

    $message = "Coupon added successfully.";
}

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <div>

            <h1>Add Coupon</h1>

            <p>
                Create and manage discount coupons
            </p>

        </div>

    </div>

    <?php if($message): ?>

        <div class="success-alert">

            <?= $message ?>

        </div>

    <?php endif; ?>

    <div class="form-card">

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">

                    <label>Coupon Code</label>

                    <input
                    type="text"
                    name="code"
                    placeholder="WELCOME10"
                    required
                    >

                </div>

                <div class="form-group">

                    <label>Coupon Type</label>

                    <select
                    name="type"
                    required
                    >

                        <option value="percentage">
                            Percentage
                        </option>

                        <option value="fixed">
                            Fixed Amount
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label>Coupon Value</label>

                    <input
                    type="number"
                    step="0.01"
                    name="value"
                    placeholder="10"
                    required
                    >

                </div>

                <div class="form-group">

                    <label>Expiry Date</label>

                    <input
                    type="date"
                    name="expiry_date"
                    required
                    >

                </div>

                <div class="form-group">

                    <label>Status</label>

                    <select
                    name="status"
                    required
                    >

                        <option value="1">
                            Active
                        </option>

                        <option value="0">
                            Inactive
                        </option>

                    </select>

                </div>

            </div>

            <button
            type="submit"
            class="save-btn"
            >

                <i class="fa-solid fa-floppy-disk"></i>

                Save Coupon

            </button>

        </form>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>