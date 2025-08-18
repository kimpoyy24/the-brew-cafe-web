<?php
include '../includes/db.php';

// Define categories and fetch products
$categories = ['Coffee', 'Hot & Cold Coffee Based', 'Matcha Series', 'Non-Coffee', 'Iced Blended', 'Refreshers', 'Cakes & Pastries', 'Starters'];
$products_by_category = [];

foreach ($categories as $cat) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE status = 'Active' AND category = ? ORDER BY name");
    $stmt->bind_param("s", $cat);
    $stmt->execute();
    $result = $stmt->get_result();
    $products_by_category[$cat] = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>The Brew Cafe | POS Kiosk</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body, html { height: 100%; margin: 0; font-family: 'Segoe UI', sans-serif; }
        .main-container { display: flex; height: 100vh; overflow: hidden; }
        .products-section { flex: 3; padding: 20px; overflow-y: auto; background: #fffaf5; }
        .sidebar-cart { flex: 1; background-color: #ffffff; border-left: 1px solid #e0d6cf; display: flex; flex-direction: column; padding: 20px; }
        
        /* Header */
        .sticky-header { position: sticky; top: 0; background: #fffaf5; padding: 10px 0; z-index: 100; }
        .sticky-header .btn { border-radius: 20px; }

        /* Section Titles */
        .category-title { font-weight: 600; font-size: 1.2rem; color: #6f4e37; }

        /* Product Cards */
        .product-card { 
            border: none; 
            border-radius: 15px; 
            background: #ffffff; 
            cursor: pointer; 
            height: 100%; 
            padding: 10px; 
            transition: transform 0.2s ease, box-shadow 0.2s ease; 
            box-shadow: 0 2px 6px rgba(0,0,0,0.08); 
        }
        .product-card:hover { transform: translateY(-3px); box-shadow: 0 6px 14px rgba(0,0,0,0.15); }
        .product-img { width: 100%; height: 140px; object-fit: cover; border-radius: 12px; }
        .product-card h6 { color: #4e342e; font-weight: 600; }
        .product-card p { color: #2e7d32; font-weight: bold; }

        /* Cart */
        .cart-title { font-size: 1.3rem; font-weight: 600; color: #6f4e37; margin-bottom: 10px; }
        .cart-body { flex-grow: 1; overflow-y: auto; border-top: 2px solid #eee; border-bottom: 2px solid #eee; padding: 10px 0; margin: 10px 0; }
        .cart-item { display: flex; justify-content: space-between; align-items: center; padding: 8px; background: #f9f5f1; border-radius: 10px; margin-bottom: 8px; }
        .cart-item strong { color: #4e342e; }
        .cart-item-buttons button { padding: 2px 8px; font-size: 0.8rem; }
        .cart-total { font-size: 1.2rem; font-weight: bold; text-align: right; margin-top: 10px; color: #6f4e37; }
        .btn-success { background-color: #6f4e37; border: none; }
        .btn-success:hover { background-color: #5d4037; }
        .btn-outline-danger { border-radius: 20px; }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Left: Products -->
        <div class="products-section">
            <div class="sticky-header">
                <a href="../dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
            </div>
            <h2 class="mb-3" style="color:#6f4e37;">Kiosk</h2>

            <div class="accordion" id="productsAccordion">
                <?php foreach ($products_by_category as $category => $items): ?>
                    <?php if (count($items) > 0): ?>
                        <div class="accordion-item mb-2 border-0 shadow-sm rounded">
                            <h2 class="accordion-header" id="heading-<?= md5($category) ?>">
                                <button class="accordion-button collapsed category-title" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?= md5($category) ?>" aria-expanded="false">
                                    <?= htmlspecialchars($category) ?>
                                </button>
                            </h2>
                            <div id="collapse-<?= md5($category) ?>" class="accordion-collapse collapse" data-bs-parent="#productsAccordion">
                                <div class="accordion-body">
                                    <div class="row g-3">
                                        <?php foreach ($items as $row): ?>
                                            <div class="col-6 col-md-4 col-lg-3">
                                                <div class="card product-card" onclick="addToCart(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name']) ?>', <?= $row['price'] ?>)">
                                                    <img src="<?= htmlspecialchars($row['image_path'] ?: 'assets/images/no-image.png') ?>" alt="<?= htmlspecialchars($row['name']) ?>" class="product-img mb-2">
                                                    <h6 class="mb-1 text-truncate"><?= htmlspecialchars($row['name']) ?></h6>
                                                    <p class="mb-0 small">₱ <?= number_format($row['price'], 2) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Right: Sidebar Cart -->
        <div class="sidebar-cart">
            <div class="cart-title">Your Order</div>
            <input type="text" id="customerNameInput" class="form-control mb-2" placeholder="Enter customer name">
            
            <div class="cart-body">
                <ul id="cart-list" class="list-unstyled mb-0"></ul>
            </div>
            
            <div class="cart-total">Total: ₱ <span id="cart-total">0.00</span></div>
            <div class="d-grid gap-2 mt-3">
                <button class="btn btn-success" onclick="placeOrder()">Place Order</button>
                <button class="btn btn-outline-danger" onclick="clearCart()">Clear Cart</button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let cart = [];

        function addToCart(id, name, price) {
            const item = cart.find(i => i.id === id);
            if (item) {
                item.qty += 1;
            } else {
                cart.push({ id, name, price, qty: 1 });
            }
            renderCart();
        }

        function increaseQty(id) {
            const item = cart.find(i => i.id === id);
            if (item) { item.qty += 1; renderCart(); }
        }

        function decreaseQty(id) {
            const item = cart.find(i => i.id === id);
            if (item) {
                item.qty -= 1;
                if (item.qty <= 0) cart = cart.filter(i => i.id !== id);
                renderCart();
            }
        }

        function clearCart() {
            cart = [];
            renderCart();
        }

        function renderCart() {
            const list = document.getElementById('cart-list');
            const totalDisplay = document.getElementById('cart-total');
            list.innerHTML = '';
            let total = 0;

            cart.forEach(item => {
                total += item.price * item.qty;
                const li = document.createElement('li');
                li.className = 'cart-item';
                li.innerHTML = `
                    <div>
                        <strong>${item.name}</strong> x${item.qty}
                        <div class="cart-item-buttons">
                            <button class="btn btn-sm btn-outline-success me-1" onclick="increaseQty(${item.id})">+</button>
                            <button class="btn btn-sm btn-outline-danger" onclick="decreaseQty(${item.id})">-</button>
                        </div>
                    </div>
                    <span>₱ ${(item.price * item.qty).toFixed(2)}</span>
                `;
                list.appendChild(li);
            });

            totalDisplay.textContent = total.toFixed(2);
        }

        function placeOrder() {
            const customerName = document.getElementById('customerNameInput').value.trim();
            if (!customerName) return alert('Please enter the customer name.');
            if (cart.length === 0) return alert('Cart is empty!');

            fetch('place_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ customer_name: customerName, cart: cart })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Order placed successfully!');
                    clearCart();
                    window.location.href = `receipt.php?order_id=${data.order_id}`;
                } else {
                    alert(data.message || 'Something went wrong.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to place order.');
            });
        }
    </script>
</body>
</html>
