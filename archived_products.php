<?php
include '../includes/auth.php';
include '../includes/db.php';

// RESTORE PRODUCT
if (isset($_POST['restore'])) {
    $id = $_POST['product_id'];

    // Fetch from archive
    $stmt = $conn->prepare("SELECT * FROM archived_products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();

    if ($product) {
        // Insert back to products
        $stmt = $conn->prepare("INSERT INTO products (name, category, price) VALUES (?, ?, ?)");
        $stmt->bind_param("ssd", $product['name'], $product['category'], $product['price']);
        $stmt->execute();
        $stmt->close();

        // Remove from archive
        $stmt = $conn->prepare("DELETE FROM archived_products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
}

// Fetch archived
$result = $conn->query("SELECT * FROM archived_products ORDER BY name ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Archived Products</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2>📦 Archived Products</h2>

    <?php if ($result->num_rows == 0): ?>
        <div class="alert alert-info mt-4">No archived products found.</div>
    <?php else: ?>
        <table class="table table-bordered mt-4">
            <thead class="table-dark">
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price (₱)</th>
                    <th>Date Archived</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= $row['category'] ?></td>
                    <td>₱<?= number_format($row['price'], 2) ?></td>
                    <td><?= date("M d, Y h:i A", strtotime($row['date_archived'])) ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                            <button name="restore" class="btn btn-sm btn-success" onclick="return confirm('Restore this product?')">Restore</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="products.php" class="btn btn-secondary mt-3">← Back to Products</a>
</div>
</body>
</html>
