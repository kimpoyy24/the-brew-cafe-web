<?php
include '../includes/auth.php';
include '../includes/db.php';

// Add Ingredient
if (isset($_POST['add'])) {
    $name = $_POST['name'];
    $unit = $_POST['unit'];
    $quantity = $_POST['stock_quantity'];
    $threshold = $_POST['minimum_threshold'];

    $stmt = $conn->prepare("INSERT INTO ingredients (name, unit, stock_quantity, minimum_threshold) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssdd", $name, $unit, $quantity, $threshold);
    $stmt->execute();
    $stmt->close();
}

// Restock Ingredient
if (isset($_POST['restock'])) {
    $id = $_POST['ingredient_id'];
    $amount = $_POST['add_quantity'];

    $stmt = $conn->prepare("UPDATE ingredients SET stock_quantity = stock_quantity + ? WHERE id = ?");
    $stmt->bind_param("di", $amount, $id);
    $stmt->execute();
    $stmt->close();
}

// Archive Ingredient
if (isset($_POST['archive'])) {
    $id = $_POST['ingredient_id'];

    $result = $conn->query("SELECT * FROM ingredients WHERE id=$id");
    if ($result && $ingredient = $result->fetch_assoc()) {
        $stmt = $conn->prepare("INSERT INTO archived_ingredients (name, unit, stock_quantity, minimum_threshold, date_archived) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssdd", $ingredient['name'], $ingredient['unit'], $ingredient['stock_quantity'], $ingredient['minimum_threshold']);
        $stmt->execute();
        $stmt->close();

        $conn->query("DELETE FROM ingredients WHERE id=$id");
    }
}

// Fetch All Ingredients (Alphabetically)
$ingredients = $conn->query("SELECT * FROM ingredients ORDER BY name ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Ingredient Management</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h2>🧂 Ingredient Management</h2>

        <!-- Navigation Buttons -->
        <div class="mb-3 d-flex gap-2">
            <a href="../dashboard.php" class="btn btn-outline-dark">🏠 Back to Dashboard</a>
            <a href="archived_ingredients.php" class="btn btn-outline-secondary">📦 View Archived Ingredients</a>
        </div>

        <!-- Add Ingredient Form -->
        <form method="POST" class="row g-3 mt-4 mb-5 border p-3 bg-light">
            <div class="col-md-3">
                <input type="text" name="name" class="form-control" placeholder="Ingredient name" required>
            </div>
            <div class="col-md-2">
                <select name="unit" class="form-select" required>
                    <option value="" disabled selected>Select Unit</option>
                    <option value="g">Grams (g)</option>
                    <option value="kg">Kilograms (kg)</option>
                    <option value="ml">Milliliters (ml)</option>
                    <option value="l">Liters (l)</option>
                    <option value="pcs">Pieces (pcs)</option>
                    <option value="pack">Pack</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" step="0.01" name="stock_quantity" class="form-control" placeholder="Initial Qty" required>
            </div>
            <div class="col-md-2">
                <input type="number" step="0.01" name="minimum_threshold" class="form-control" placeholder="Min Threshold" required>
            </div>
            <div class="col-md-2">
                <button name="add" class="btn btn-success w-100">➕ Add</button>
            </div>
        </form>

        <!-- Ingredient Table -->
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Name</th>
                    <th>Unit</th>
                    <th>Stock Qty</th>
                    <th>Threshold</th>
                    <th>Status</th>
                    <th>Restock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $ingredients->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['name'] ?></td>
                        <td><?= $row['unit'] ?></td>
                        <td><?= $row['stock_quantity'] ?></td>
                        <td><?= $row['minimum_threshold'] ?></td>
                        <td>
                            <?php if ($row['stock_quantity'] <= $row['minimum_threshold']): ?>
                                <span class="badge bg-danger">Low</span>
                            <?php else: ?>
                                <span class="badge bg-success">OK</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" class="d-flex">
                                <input type="hidden" name="ingredient_id" value="<?= $row['id'] ?>">
                                <input type="number" step="0.01" name="add_quantity" class="form-control me-2" placeholder="Qty" required>
                                <button name="restock" class="btn btn-sm btn-primary">Restock</button>
                            </form>
                        </td>
                        <td class="d-flex gap-1">
                            <a href="edit_ingredient.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            <form method="POST">
                                <input type="hidden" name="ingredient_id" value="<?= $row['id'] ?>">
                                <button name="archive" class="btn btn-sm btn-outline-danger" onclick="return confirm('Archive this ingredient?')">Archive</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
