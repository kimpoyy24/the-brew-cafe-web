<?php
include 'includes/auth.php';
include 'includes/db.php';

// Fetch total sales today
$sales_today = 0;
$orders_today = 0;
$today = date('Y-m-d');

$sql_sales = "SELECT SUM(total_amount) as total_sales, COUNT(*) as total_orders FROM orders WHERE DATE(order_date) = '$today' AND status != 'Cancelled'";
$result = $conn->query($sql_sales);
if ($result && $row = $result->fetch_assoc()) {
    $sales_today = $row['total_sales'] ?? 0;
    $orders_today = $row['total_orders'] ?? 0;
}

// Total revenue excluding cancelled
$revenue = $conn->query("SELECT SUM(total_amount) AS total FROM orders WHERE status != 'Cancelled'")->fetch_assoc()['total'];

// --- Monthly Sales
$monthly_sql = "
    SELECT MONTH(order_date) AS month, SUM(total_amount) AS total
    FROM orders
    WHERE status = 'Completed' AND YEAR(order_date) = YEAR(CURDATE())
    GROUP BY month
    ORDER BY month
";
$monthly_result = $conn->query($monthly_sql);
$monthly_data = array_fill(1, 12, 0);
while ($row = $monthly_result->fetch_assoc()) {
    $monthly_data[(int)$row['month']] = (float)$row['total'];
}

// --- Daily Sales (last 7 days)
$daily_sql = "
    SELECT DATE(order_date) AS date, SUM(total_amount) AS total
    FROM orders
    WHERE status = 'Completed' AND order_date >= CURDATE() - INTERVAL 6 DAY
    GROUP BY DATE(order_date)
    ORDER BY DATE(order_date)
";
$daily_result = $conn->query($daily_sql);
$daily_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $daily_data[$date] = 0;
}
while ($row = $daily_result->fetch_assoc()) {
    $daily_data[$row['date']] = (float)$row['total'];
}

// --- Weekly Sales (last 4 weeks)
$weekly_sql = "
    SELECT WEEK(order_date) AS week, SUM(total_amount) AS total
    FROM orders
    WHERE status = 'Completed' AND order_date >= CURDATE() - INTERVAL 28 DAY
    GROUP BY WEEK(order_date)
    ORDER BY WEEK(order_date)
";
$weekly_result = $conn->query($weekly_sql);
$weekly_data = array_fill(0, 4, 0);
$current_week = date('W');
for ($i = 3; $i >= 0; $i--) {
    $weekly_data[$i] = 0;
}
while ($row = $weekly_result->fetch_assoc()) {
    $index = 3 - ((int)$current_week - (int)$row['week']);
    if (isset($weekly_data[$index])) {
        $weekly_data[$index] = (float)$row['total'];
    }
}

// --- Top Selling Products
$top_products_sql = "
    SELECT p.name, SUM(oi.quantity) AS total_sold
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'Completed'
    GROUP BY oi.product_id
    ORDER BY total_sold DESC
    LIMIT 5
";
$top_products_result = $conn->query($top_products_sql);
$top_products = [];
while ($row = $top_products_result->fetch_assoc()) {
    $top_products[] = $row;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>The Brew Cafe | Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            display: flex;
            min-height: 100vh;
            margin: 0;
        }
        /* Sidebar styles */
        .sidebar {
            width: 220px;
            background-color: #212529;
            color: white;
            padding-top: 20px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100%;
            overflow-y: auto;
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 12px 20px;
        }
        .sidebar a:hover {
            background-color: #343a40;
        }
        /* Main content area */
        .content {
            margin-left: 220px;
            padding: 20px;
            flex: 1;
        }
        .sidebar .brand {
            font-size: 1.3rem;
            font-weight: bold;
            text-align: center;
            padding: 10px;
            border-bottom: 1px solid #444;
        }
        /* Sticky top stats */
        .top-stats {
            position: sticky;
            top: 0;
            z-index: 1050;
            background: rgba(248, 249, 250, 0.9);
            backdrop-filter: blur(8px);
            padding-top: 10px;
            padding-bottom: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>

<!-- Sidebar Navigation -->
<div class="sidebar" style="width: 220px; background-color: #3e2723; color: white; height: 100vh; position: fixed; padding-top: 20px;">
    <div class="brand" style="text-align: center; margin-bottom: 20px;">
    <div style="
        width: 120px;
        height: 120px;
        border-radius: 50%;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
        border: 4px solid #fff;
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        background-color: #fff;
    ">
        <img src="assets/images/brew-logo.png" alt="The Brew Cafe Logo" style="width: 100%; height: auto; display: block;">
    </div>
</div>

   <a href="dashboard.php">🏠 Dashboard</a>
    <a href="admin/ingredients.php">🧂 Manage Ingredients</a>
    <a href="admin/products.php">🍽️ Manage Products</a>
    <a href="admin/pos.php">🧾 Point of Sale</a>
    <a href="admin/order_history.php">📜 Order History</a>
    <a href="logout.php">🚪 Logout</a> 
</div>


    <!-- Main Content -->
    <div class="content">
        <div class="container-fluid">

            <!-- KPI Cards (Sticky) -->
            <div class="row mt-4 top-stats">
                <div class="col-md-4">
                    <div class="card text-white bg-success mb-3 shadow">
                        <div class="card-body">
                            <h5 class="card-title">Total Sales Today</h5>
                            <p class="card-text">₱ <?= number_format($sales_today, 2) ?></p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card text-white bg-primary mb-3 shadow">
                        <div class="card-body">
                            <h5 class="card-title">Orders Today</h5>
                            <p class="card-text"><?= $orders_today ?> orders</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card text-white bg-dark mb-3 shadow">
                        <div class="card-body">
                            <h5 class="card-title">Total Revenue</h5>
                            <p class="card-text">₱ <?= number_format($revenue, 2) ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Selling Products -->
            <div class="mt-5">
                <h2 class="mb-4">🏆 Top 5 Best-Selling Products</h2>
                <ul class="list-group mb-5">
                    <?php foreach ($top_products as $product): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($product['name']) ?>
                            <span class="badge bg-primary rounded-pill">x<?= $product['total_sold'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Sales Charts -->
            <div>
                <h2 class="mb-4">📈 Sales Overview</h2>

                <div class="mb-5">
                    <h5>Monthly Sales (This Year)</h5>
                    <canvas id="monthlyChart" height="90"></canvas>
                </div>

                <div class="mb-5">
                    <h5>Weekly Sales (Last 4 Weeks)</h5>
                    <canvas id="weeklyChart" height="80"></canvas>
                </div>

                <div class="mb-5">
                    <h5>Daily Sales (Last 7 Days)</h5>
                    <canvas id="dailyChart" height="80"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        const monthlyLabels = ["January","February","March","April","May","June","July","August","September","October","November","December"];
        const monthlyData = <?= json_encode(array_values($monthly_data)) ?>;

        new Chart(document.getElementById('monthlyChart'), {
            type: 'bar',
            data: {
                labels: monthlyLabels,
                datasets: [{
                    label: '₱ Sales',
                    data: monthlyData,
                    backgroundColor: 'rgba(75, 192, 192, 0.6)'
                }]
            },
            options: { scales: { y: { beginAtZero: true } } }
        });

        const weeklyLabels = ["4 Weeks Ago", "3 Weeks Ago", "2 Weeks Ago", "Last Week"];
        const weeklyData = <?= json_encode(array_values($weekly_data)) ?>;

        new Chart(document.getElementById('weeklyChart'), {
            type: 'bar',
            data: {
                labels: weeklyLabels,
                datasets: [{
                    label: '₱ Sales',
                    data: weeklyData,
                    backgroundColor: 'rgba(255, 159, 64, 0.6)'
                }]
            },
            options: { scales: { y: { beginAtZero: true } } }
        });

        const dailyLabels = <?= json_encode(array_keys($daily_data)) ?>;
        const dailyData = <?= json_encode(array_values($daily_data)) ?>;

        new Chart(document.getElementById('dailyChart'), {
            type: 'line',
            data: {
                labels: dailyLabels,
                datasets: [{
                    label: '₱ Sales',
                    data: dailyData,
                    fill: false,
                    borderColor: 'rgba(153, 102, 255, 1)',
                    tension: 0.2
                }]
            },
            options: { scales: { y: { beginAtZero: true } } }
        });
    </script>
</body>
</html>
