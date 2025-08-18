<?php
include '../includes/auth.php';
include '../includes/db.php';

// Handle Restore Request
if (isset($_POST['restore'])) {
    $id = $_POST['ingredient_id'];

    $result = $conn->query("SELECT * FROM archived_ingredients WHERE id=$id");
    if ($result && $ingredient = $result->fetch_assoc()) {
        // Insert back to ingredients table
        $stmt = $conn->prepare("INSERT INTO ingredients (name, unit, stock_quantity, minimum_threshold) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssdd", $ingredient['name'], $ingredient['unit'], $ingredient['stock_quantity'], $ingredient['minimum_threshold']);
        $stmt->execute();
        $stmt->close();

        // Remove from archived table
        $conn->query("DELETE FROM archived_ingredients WHERE id=$id");
    }
}

// Fetch all archived ingredients (Alphabetical)
$archived = $conn->query("SELECT * FROM archived_ingredients ORDER BY name ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Archived Ingredients</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h2>📦 Archived Ingredients</h2>

        <?php if ($archived->num_rows === 0): ?>
            <div class="alert alert-info mt-4">No archived ingredients.</div>
        <?php else: ?>
            <table class="table table-bordered mt-4">
                <thead class="table-dark">
                    <tr>
                        <th>Name</th>
                        <th>Unit</th>
                        <th>Stock Qty</th>
                        <th>Threshold</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $archived->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['name'] ?></td>
                            <td><?= $row['unit'] ?></td>
                            <td><?= $row['stock_quantity'] ?></td>
                            <td><?= $row['minimum_threshold'] ?></td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="ingredient_id" value="<?= $row['id'] ?>">
                                    <button name="restore" class="btn btn-sm btn-success" onclick="return confirm('Restore this ingredient?')">Restore</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <a href="ingredients.php" class="btn btn-secondary mt-3">← Back to Ingredients</a>
    </div>
</body>
</html>
