<?php
include_once('./database/db_config.php');

$customer_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;

// Redirect guest to login
if (!$customer_id) {
    header("Location: index.php?login=login");
    exit;
}

// Get order ID from GET
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

// Fetch order and customer info
$stmt = $conn->prepare("
    SELECT o.order_id, o.payment_method, o.order_status, o.order_date,
           c.customer_name, c.customer_phone, c.customer_address
    FROM orders o
    INNER JOIN customers c ON o.customer_id = c.customer_id
    WHERE o.order_id=? AND o.customer_id=?
");
$stmt->bind_param("ii", $order_id, $customer_id);
$stmt->execute();
$res = $stmt->get_result();
$order = $res->fetch_assoc();
$stmt->close();

// Fetch order items
$stmtItems = $conn->prepare("
    SELECT oi.quantity, oi.unit_price, p.flower_name
    FROM orderitems oi
    INNER JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id=?
");
$stmtItems->bind_param("i", $order_id);
$stmtItems->execute();
$resItems = $stmtItems->get_result();
$items = $resItems->fetch_all(MYSQLI_ASSOC);
$stmtItems->close();

// Handle invoice download
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['download_invoice'])) {
    $invoice = "<!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Invoice #{$order['order_id']}</title>
        <style>
            body{font-family: Verdana, Geneva, Tahoma, sans-serif; padding:20px; background:#fff;}
            h1{color:#e84393;}
            table{width:100%; border-collapse:collapse; margin-top:20px;}
            th, td{border:1px solid #ccc; padding:8px; text-align:left;}
            th{background:#f2f2f2;}
            .total{text-align:right; font-weight:bold; margin-top:10px;}
        </style>
    </head>
    <body>
        <h1>Invoice #{$order['order_id']}</h1>
        <p><strong>Date:</strong> {$order['order_date']}</p>
        <p><strong>Status:</strong> {$order['order_status']}</p>
        <p><strong>Payment Method:</strong> {$order['payment_method']}</p>
        <h2>Customer Information</h2>
        <p><strong>Name:</strong> {$order['customer_name']}</p>
        <p><strong>Phone:</strong> {$order['customer_phone']}</p>
        <p><strong>Address:</strong> {$order['customer_address']}</p>
        <h2>Order Items</h2>
        <table>
            <tr>
                <th>Product</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Total</th>
            </tr>";
    $grand_total = 0;
    foreach ($items as $item) {
        $total = $item['quantity'] * $item['unit_price'];
        $grand_total += $total;
        $invoice .= "<tr>
                        <td>{$item['flower_name']}</td>
                        <td>{$item['quantity']}</td>
                        <td>$" . number_format($item['unit_price'],2) . "</td>
                        <td>$" . number_format($total,2) . "</td>
                     </tr>";
    }
    $invoice .= "</table>
                 <p class='total'>Grand Total: $" . number_format($grand_total,2) . "</p>
                 </body></html>";

    header("Content-Type: application/octet-stream");
    header("Content-Disposition: attachment; filename=invoice_{$order['order_id']}.html");
    echo $invoice;
    exit;
}

// Calculate grand total for display
$grand_total = 0;
foreach ($items as $item) {
    $grand_total += $item['quantity'] * $item['unit_price'];
}
?>



<div class="container-checkout-success">
    <h1 class="thx">Thank you for your order!</h1>
    <p>Your order #<strong><?= $order['order_id'] ?></strong> has been successfully placed.</p>

    <div class="order-info">
        <h2>Order Details</h2>
        <p><strong>Date:</strong> <?= $order['order_date'] ?></p>
        <p><strong>Status:</strong> <?= $order['order_status'] ?></p>
        <p><strong>Payment Method:</strong> <?= $order['payment_method'] ?></p>
    </div>

    <div class="customer-info">
        <h2>Customer Information</h2>
        <p><strong>Name:</strong> <?= $order['customer_name'] ?></p>
        <p><strong>Phone:</strong> <?= $order['customer_phone'] ?></p>
        <p><strong>Address:</strong> <?= $order['customer_address'] ?></p>
    </div>

    <div class="items-table-a">
        <h2>Order Items</h2>
        <table class="items-table">
            <tr>
                <th id="pro-success">Product</th>
                <th id="q-success">Quantity</th>
                <th id="u-success">Unit Price</th>
                <th id="t-success">Total</th>
            </tr>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?= $item['flower_name'] ?></td>
                <td><?= $item['quantity'] ?></td>
                <td>$<?= number_format($item['unit_price'],2) ?></td>
                <td>$<?= number_format($item['quantity'] * $item['unit_price'],2) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <p class="total">Grand Total: $<?= number_format($grand_total,2) ?></p>
    </div>

    <form method="post" class="invoice-form">
        <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
        <button class="submit" type="submit" name="download_invoice">Download Invoice</button>
    </form>

    <a href="index.php" class="continue">Continue Shopping</a>
</div>

