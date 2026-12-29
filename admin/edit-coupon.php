<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
SELECT *
FROM coupons
WHERE id = ?
");

$stmt->execute([$id]);

$coupon = $stmt->fetch();

if(!$coupon){
    die("Coupon not found");
}

$message = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $code = strtoupper(trim($_POST['code']));
    $type = $_POST['type'];
    $value = (float)$_POST['value'];
    $expiryDate = $_POST['expiry_date'];
    $status = (int)$_POST['status'];

    $stmt = $db->prepare("
    UPDATE coupons
    SET
        code = ?,
        type = ?,
        value = ?,
        expiry_date = ?,
        status = ?
    WHERE id = ?
    ");

    $stmt->execute([
        $code,
        $type,
        $value,
        $expiryDate,
        $status,
        $id
    ]);

    $message = "Coupon updated successfully.";

    $stmt = $db->prepare("
    SELECT *
    FROM coupons
    WHERE id = ?
    ");

    $stmt->execute([$id]);

    $coupon = $stmt->fetch();
}

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <div>

            <h1>Edit Coupon</h1>

            <p>
                Update coupon details
            </p>

        </div>

        <a
        href="coupons.php"
        class="back-btn"
        >
            Back
        </a>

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
                    value="<?= htmlspecialchars($coupon['code']) ?>"
                    required
                    >

                </div>

                <div class="form-group">

                    <label>Coupon Type</label>

                    <select
                    name="type"
                    required
                    >

                        <option
                        value="percentage"
                        <?= $coupon['type']=='percentage' ? 'selected' : '' ?>
                        >
                            Percentage
                        </option>

                        <option
                        value="fixed"
                        <?= $coupon['type']=='fixed' ? 'selected' : '' ?>
                        >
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
                    value="<?= $coupon['value'] ?>"
                    required
                    >

                </div>

                <div class="form-group">

                    <label>Expiry Date</label>

                    <input
                    type="date"
                    name="expiry_date"
                    value="<?= $coupon['expiry_date'] ?>"
                    required
                    >

                </div>

                <div class="form-group">

                    <label>Status</label>

                    <select
                    name="status"
                    required
                    >

                        <option
                        value="1"
                        <?= $coupon['status']==1 ? 'selected' : '' ?>
                        >
                            Active
                        </option>

                        <option
                        value="0"
                        <?= $coupon['status']==0 ? 'selected' : '' ?>
                        >
                            Inactive
                        </option>

                    </select>

                </div>

            </div>

            <button
            type="submit"
            class="save-btn"
            >
                Update Coupon
            </button>

        </form>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>