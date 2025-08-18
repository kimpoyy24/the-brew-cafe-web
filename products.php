<?php
include '../includes/auth.php';
include '../includes/db.php';

// ADD PRODUCT
if (isset($_POST['add'])) {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];

    if (!empty($name) && !empty($category) && !empty($price)) {
        $stmt = $conn->prepare("INSERT INTO products (name, category, price) VALUES (?, ?, ?)");
        $stmt->bind_param("ssd", $name, $category, $price);
        $stmt->execute();
        $stmt->close();
    }
}

// ARCHIVE PRODUCT
if (isset($_POST['archive'])) {
    $id = $_POST['product_id'];
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($product) {
        $stmt = $conn->prepare("INSERT INTO archived_products (name, category, price, date_archived) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("ssd", $product['name'], $product['category'], $product['price']);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
}

// UPDATE PRICE
if (isset($_POST['update_price'])) {
    $id = $_POST['product_id'];
    $new_price = $_POST['new_price'];

    if (!empty($new_price) && is_numeric($new_price)) {
        $stmt = $conn->prepare("UPDATE products SET price = ? WHERE id = ?");
        $stmt->bind_param("di", $new_price, $id);
        $stmt->execute();
        $stmt->close();
    }
}

// NEW CATEGORIES LIST
$categories = [
    'Coffee',
    'Hot & Cold Coffee Based',
    'Matcha Series',
    'Non-Coffee',
    'Iced Blended',
    'Refreshers',
    'Cakes & Pastries',
    'Starters'
];

// FETCH PRODUCTS BY CATEGORY
$products_by_category = [];
foreach ($categories as $cat) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE category = ? ORDER BY name ASC");
    $stmt->bind_param("s", $cat);
    $stmt->execute();
    $products_by_category[$cat] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Product Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    .category-tab { 
        cursor: pointer; 
        padding: 10px 20px; 
        border-radius: 20px; 
        background-color: #f5f5f5; 
        margin: 5px; 
        font-weight: bold; 
        transition: all 0.2s ease; 
    }
    .category-tab.active { background-color: #5d4037; color: white; }
    .category-tab:hover { background-color: #d7ccc8; transform: scale(1.05); }

    .product-card { 
        background: white; 
        border-radius: 12px; 
        box-shadow: 0 4px 8px rgba(0,0,0,0.1); 
        overflow: hidden; 
        transition: all 0.3s ease; 
    }
    .product-card:hover { 
        transform: translateY(-5px); 
        box-shadow: 0 8px 16px rgba(0,0,0,0.15); 
    }

    .product-img { 
        width: 100%; 
        height: 140px; 
        object-fit: contain; 
        background-color: #fafafa; 
        transition: transform 0.3s ease; 
    }
    .product-card:hover .product-img { transform: scale(1.05); }

    .archive-btn { 
        font-size: 0.9rem; 
        background-color: #ff5252; 
        color: white; 
        border: none; 
        padding: 5px 10px; 
        border-radius: 6px; 
        cursor: pointer; 
        transition: background-color 0.2s ease; 
    }
    .archive-btn:hover { background-color: #e53935; }

    .price-btn { 
        font-size: 0.9rem; 
        background-color: #4caf50; 
        color: white; 
        border: none; 
        padding: 5px 10px; 
        border-radius: 6px; 
        cursor: pointer; 
        transition: background-color 0.2s ease; 
    }
    .price-btn:hover { background-color: #388e3c; }
</style>

</head>
<body class="bg-light">

<div class="container mt-5">
    <h2 class="mb-4">📋 Product Management</h2>

    <div class="mb-3">
        <a href="../dashboard.php" class="btn btn-outline-dark">🏠 Back to Dashboard</a>
    </div>

    <!-- Add Product Form -->
    <form method="POST" class="row g-3 p-3 bg-white rounded shadow-sm mb-4">
        <div class="col-md-4"><input type="text" name="name" class="form-control" placeholder="Product Name" required></div>
        <div class="col-md-3">
            <select name="category" class="form-select" required>
                <option disabled selected>Choose Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat ?>"><?= $cat ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><input type="number" name="price" step="0.01" class="form-control" placeholder="Price (₱)" required></div>
        <div class="col-md-2"><button type="submit" name="add" class="btn btn-success w-100">➕ Add</button></div>
    </form>

    <!-- Category Tabs -->
    <div class="d-flex flex-wrap mb-3">
        <?php foreach ($categories as $index => $cat): ?>
            <div class="category-tab <?= $index === 0 ? 'active' : '' ?>" onclick="showCategory('<?= $cat ?>')"><?= $cat ?></div>
        <?php endforeach; ?>
    </div>

    <!-- Product Cards -->
    <?php foreach ($categories as $index => $cat): ?>
        <div class="row g-3 category-section" id="cat-<?= $cat ?>" style="<?= $index !== 0 ? 'display:none;' : '' ?>">
            <?php if (!empty($products_by_category[$cat])): ?>
                <?php foreach ($products_by_category[$cat] as $row): ?>
                    <div class="col-md-3">
                        <div class="product-card p-2">
                            <img src="assets/images/products/<?= $row['image'] ?? 'default.png' ?>" alt="<?= $row['name'] ?>" class="product-img">
                            <div class="p-2">
                                <h6><?= htmlspecialchars($row['name']) ?></h6>
                                <p class="text-muted mb-2">₱<?= number_format($row['price'], 2) ?></p>

                                <!-- Archive -->
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                    <button type="submit" name="archive" class="archive-btn" onclick="return confirm('Archive this product?')">Archive</button>
                                </form>

                                <!-- Change Price -->
                                <button type="button" class="price-btn" onclick="document.getElementById('price-form-<?= $row['id'] ?>').style.display='block'">Change Price</button>
                                <form method="POST" id="price-form-<?= $row['id'] ?>" style="display:none;" class="mt-2">
                                    <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                    <input type="number" name="new_price" step="0.01" class="form-control mb-1" placeholder="New Price" required>
                                    <button type="submit" name="update_price" class="btn btn-sm btn-primary w-100">Update</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted">No products in this category.</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <a href="archived_products.php" class="btn btn-outline-secondary mt-3">📦 View Archived Products</a>
</div>

<script>
function showCategory(cat) {
    document.querySelectorAll('.category-section').forEach(sec => sec.style.display = 'none');
    document.getElementById('cat-' + cat).style.display = 'flex';
    document.querySelectorAll('.category-tab').forEach(tab => tab.classList.remove('active'));
    event.target.classList.add('active');
}
</script>

</body>
</html>
