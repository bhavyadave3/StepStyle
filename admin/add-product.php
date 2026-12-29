<?php

require_once 'auth.php';
requireAdmin();

require_once '../includes/db.php';

$message = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $name = trim($_POST['name']);
    $categoryId = (int)$_POST['category_id'];
    $brandId = (int)$_POST['brand_id'];
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $salePrice = (float)$_POST['sale_price'];
    $stock = (int)$_POST['stock_quantity'];

    $image = '';

    if(
        isset($_FILES['image']) &&
        $_FILES['image']['error'] === 0
    ){

        $uploadDir = '../assets/uploads/';

        if(!is_dir($uploadDir)){
            mkdir($uploadDir, 0777, true);
        }

        $fileName =
        time() . '_' .
        basename($_FILES['image']['name']);

        $targetFile =
        $uploadDir . $fileName;

        move_uploaded_file(
            $_FILES['image']['tmp_name'],
            $targetFile
        );

        $image =
        'assets/uploads/' . $fileName;
    }

    $sku =
    'SKU' .
    strtoupper(
        substr(
            md5(uniqid()),
            0,
            8
        )
    );

    $stmt = $db->prepare("
    INSERT INTO products
    (
        category_id,
        brand_id,
        name,
        sku,
        description,
        price,
        sale_price,
        stock_quantity,
        featured,
        status,
        main_image
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        0,
        'active',
        ?
    )
    ");

    $stmt->execute([
        $categoryId,
        $brandId,
        $name,
        $sku,
        $description,
        $price,
        $salePrice,
        $stock,
        $image
    ]);

    $message = "Product Added Successfully!";
}

$categories = $db->query("
SELECT *
FROM categories
ORDER BY name
")->fetchAll();

$brands = $db->query("
SELECT *
FROM brands
ORDER BY name
")->fetchAll();

include 'includes/admin-header.php';
include 'includes/admin-sidebar.php';

?>

<div class="admin-page">

    <div class="page-header">

        <div>

            <h1>Add New Product</h1>

            <p>
                Create and manage products for StepStyle
            </p>

        </div>

        <a
        href="products.php"
        class="back-btn"
        >
            <i class="fa-solid fa-arrow-left"></i>
            Back To Products
        </a>

    </div>

    <div class="form-card">

        <?php if($message): ?>

        <div class="success-alert">

            <i class="fa-solid fa-circle-check"></i>

            <?= $message ?>

        </div>

        <?php endif; ?>

        <form
        method="POST"
        enctype="multipart/form-data"
        class="modern-form"
        >

            <div class="form-grid">

                <div class="form-group">

                    <label>Product Name</label>

                    <input
                    type="text"
                    name="name"
                    placeholder="Nike Air Max 270"
                    required
                    >

                </div>

                <div class="form-group">

                    <label>Category</label>

                    <select
                    name="category_id"
                    required
                    >

                        <option value="">
                            Select Category
                        </option>

                        <?php foreach($categories as $category): ?>

                        <option
                        value="<?= $category['id'] ?>"
                        >

                            <?= htmlspecialchars($category['name']) ?>

                        </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label>Brand</label>

                    <select
                    name="brand_id"
                    required
                    >

                        <option value="">
                            Select Brand
                        </option>

                        <?php foreach($brands as $brand): ?>

                        <option
                        value="<?= $brand['id'] ?>"
                        >

                            <?= htmlspecialchars($brand['name']) ?>

                        </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label>Price (₹)</label>

                    <input
                    type="number"
                    step="0.01"
                    name="price"
                    required
                    >

                </div>

                <div class="form-group">

                    <label>Sale Price (₹)</label>

                    <input
                    type="number"
                    step="0.01"
                    name="sale_price"
                    required
                    >

                </div>

                <div class="form-group">

                    <label>Stock Quantity</label>

                    <input
                    type="number"
                    name="stock_quantity"
                    required
                    >

                </div>

            </div>

            <div class="form-group">

                <label>Description</label>

                <textarea
                name="description"
                rows="6"
                placeholder="Enter product description..."
                required
                ></textarea>

            </div>

            <div class="form-group">

                <label>Product Image</label>

                <label class="custom-file-upload">

                    <i class="fa-solid fa-cloud-arrow-up"></i>

                    Upload Image

                    <input
                    type="file"
                    id="imageInput"
                    name="image"
                    accept="image/*"
                    required
                    >

                </label>

                <span id="fileName">
                    No file selected
                </span>

            </div>

            <img
            id="imagePreview"
            style="
            display:none;
            margin-top:15px;
            width:150px;
            height:150px;
            object-fit:cover;
            border-radius:12px;
            border:1px solid #ddd;
            "
            >

            <button
            type="submit"
            class="save-btn"
            >

                <i class="fa-solid fa-floppy-disk"></i>

                Add Product

            </button>

        </form>

    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>