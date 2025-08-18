<?php
include '../includes/db.php';

$sql = "SELECT 
            o.id AS order_id, 
            o.customer_name, 
            o.total_amount, 
            o.order_date, 
            o.status,
            p.name AS product_name, 
            oi.quantity, 
            oi.price
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.status = 'Completed'
        ORDER BY o.id DESC";

$result = $conn->query($sql);

$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[$row['order_id']]['customer_name'] = $row['customer_name'];
    $orders[$row['order_id']]['order_date'] = $row['order_date'];
    $orders[$row['order_id']]['total_amount'] = $row['total_amount'];
    $orders[$row['order_id']]['status'] = $row['status'];
    $orders[$row['order_id']]['items'][] = [
        'name' => $row['product_name'],
        'qty' => $row['quantity'],
        'price' => $row['price']
    ];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order History - Receipts</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f7f3ef;
            font-family: 'Segoe UI', sans-serif;
        }
        h2 {
            color: #5b3924;
            font-weight: bold;
        }
        .coffee-header {
            background-color: #6f4e37;
            color: white;
            border-radius: 8px 8px 0 0;
            padding: 10px 15px;
        }
        .accordion-button {
            background-color: #fffaf5;
            color: #5b3924;
            font-weight: 500;
        }
        .accordion-button:not(.collapsed) {
            background-color: #f0e1d2;
            color: #5b3924;
        }
        .accordion-item {
            border: none;
            margin-bottom: 8px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        .list-group-item {
            background-color: #fffaf5;
        }
    </style>
</head>
<body class="p-4">
    <h2 class="mb-3">📜 Order Receipt History</h2>
    <div class="mb-4">
        <a href="../dashboard.php" class="btn btn-outline-dark">🏠 Back to Dashboard</a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="alert alert-info">No completed receipts yet.</div>
    <?php else: ?>
        <div class="accordion" id="orderAccordion">
            <?php $i = 1; foreach ($orders as $order_id => $order): ?>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="heading<?= $i ?>">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $i ?>" aria-expanded="false" aria-controls="collapse<?= $i ?>">
                            ☕ Receipt #<?= $order_id ?> — <?= htmlspecialchars($order['customer_name']) ?> 
                            <span class="ms-auto text-muted" style="font-size: 0.85rem;">
                                <?= date('M d, Y h:i A', strtotime($order['order_date'])) ?>
                            </span>
                        </button>
                    </h2>
                    <div id="collapse<?= $i ?>" class="accordion-collapse collapse" aria-labelledby="heading<?= $i ?>" data-bs-parent="#orderAccordion">
                        <div class="accordion-body">
                            <ul class="list-group mb-3">
                                <?php foreach ($order['items'] as $item): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <?= htmlspecialchars($item['name']) ?> 
                                            <small class="text-muted">x<?= $item['qty'] ?></small>
                                        </div>
                                        <span>₱ <?= number_format($item['price'] * $item['qty'], 2) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <h6 class="text-end mb-0"><strong>Total:</strong> ₱ <?= number_format($order['total_amount'], 2) ?></h6>
                        </div>
                    </div>
                </div>
            <?php $i++; endforeach; ?>
        </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
