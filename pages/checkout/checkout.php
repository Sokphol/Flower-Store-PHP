<?php

include_once('./database/db_config.php');

$customer_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;

// Redirect guest to login
if (!$customer_id) {
    header("Location: index.php?login=login");
    exit;
}

// Fetch cart items for logged-in customer
$stmtCart = $conn->prepare("
    SELECT ci.cart_item_id, ci.product_id, ci.quantity, ci.unit_price, p.flower_name, p.image, p.discount_percent
    FROM cartitems ci
    INNER JOIN cart c ON ci.cart_id = c.cart_id
    INNER JOIN products p ON ci.product_id = p.product_id
    WHERE c.customer_id=? AND c.cart_status='active'
");
$stmtCart->bind_param("i", $customer_id);
$stmtCart->execute();
$resCart = $stmtCart->get_result();
$cart_items = $resCart->fetch_all(MYSQLI_ASSOC);
$stmtCart->close();

// Handle checkout submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $name    = $_POST['name'];
    $phone   = $_POST['phone'];
    $address = $_POST['address'];
    $payment = $_POST['payment_method'] ?? 'Cash';

    // Update customer info
    $stmtCust = $conn->prepare("UPDATE customers SET customer_name=?, customer_phone=?, customer_address=? WHERE customer_id=?");
    $stmtCust->bind_param("sssi", $name, $phone, $address, $customer_id);
    $stmtCust->execute();
    $stmtCust->close();

    // Create order
    $stmtOrder = $conn->prepare("INSERT INTO orders (customer_id, payment_method, order_status) VALUES (?, ?, 'Pending')");
    $stmtOrder->bind_param("is", $customer_id, $payment);
    $stmtOrder->execute();
    $order_id = $stmtOrder->insert_id;
    $stmtOrder->close();

    // Insert order items
    foreach ($cart_items as $item) {
        $stmtOI = $conn->prepare("INSERT INTO orderitems (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        $stmtOI->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['unit_price']);
        $stmtOI->execute();
        $stmtOI->close();
    }

    // Clear cart
    $stmtClear = $conn->prepare("
        DELETE ci FROM cartitems ci
        INNER JOIN cart c ON ci.cart_id = c.cart_id
        WHERE c.customer_id=?
    ");
    $stmtClear->bind_param("i", $customer_id);
    $stmtClear->execute();
    $stmtClear->close();

    header("Location: index.php?checkout-success=checkout_success&order_id=$order_id");
    exit;

}

// Calculate total
$total_price = 0;
foreach ($cart_items as $item) {
    $total_price += $item['quantity'] * $item['unit_price'];
}
?>



<div class="container-checkout">
    <div class="billing-details">
        <h2>Billing Details</h2>
        <form method="post">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" value="" required>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" value="" required>
            </div>
            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address" value="" required>
            </div>
            <div class="payment-method">
                <h2>Payment Method</h2>
                <label><input type="radio" name="payment_method" value="Cash" checked> Cash on Delivery</label>
            </div>
            <button type="submit" name="checkout">Place Order</button>
        </form>
    </div>

    <div class="cart-summary">
        <h2>Cart Summary</h2>
        <?php if(count($cart_items) === 0): ?>
            <p>Your cart is empty.</p>
        <?php else: ?>
            <?php foreach($cart_items as $item): ?>
                <div class="cart-item">
                    <img src="./assets/images/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['flower_name']) ?>">
                    <span><?= htmlspecialchars($item['flower_name']) ?> x <?= $item['quantity'] ?></span>
                    <span>$<?= number_format($item['unit_price'] * $item['quantity'],2) ?></span>
                    <div class="desc">Discount: <?= $item['discount_percent'] ?>%</div>
                </div>
            <?php endforeach; ?>
            <div class="sub-total">Sub total: $<?= number_format($total_price,2) ?></div>
        <?php endif; ?>
    </div>
</div>

