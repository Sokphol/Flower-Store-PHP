<?php
include_once('./database/db_config.php');

// Logged-in customer_id
$customer_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;

// --------------------------------------------------
// Handle guest cart merge after login
// --------------------------------------------------
if ($customer_id && isset($_COOKIE['guest_cart'])) {
    $guestCart = json_decode($_COOKIE['guest_cart'], true);
    if (!is_array($guestCart)) $guestCart = [];

    if (!empty($guestCart)) {
        // 1️⃣ Find or create active cart for user
        $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE customer_id=? AND LOWER(cart_status)='active' LIMIT 1");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $cart_id = $res->fetch_assoc()['cart_id'];
        } else {
            $insert = $conn->prepare("INSERT INTO cart(customer_id, cart_status, created_date, updated_date) VALUES(?, 'active', NOW(), NOW())");
            $insert->bind_param("i", $customer_id);
            $insert->execute();
            $cart_id = $insert->insert_id;
            $insert->close();
        }
        $stmt->close();

                // 2️⃣ Merge guest cart into user's database cart
        foreach ($guestCart as $pid => $qty) {
            $pid = (int)$pid;
            $qty = max(1, (int)$qty);

            // Check if product exists
            $stmtCheckProduct = $conn->prepare("SELECT price FROM products WHERE product_id=? LIMIT 1");
            $stmtCheckProduct->bind_param("i", $pid);
            $stmtCheckProduct->execute();
            $resCheckProduct = $stmtCheckProduct->get_result();

            if ($resCheckProduct->num_rows > 0) {
                $price = $resCheckProduct->fetch_assoc()['price'];

                // Check if product already exists in cart
                $stmtCheck = $conn->prepare("SELECT quantity FROM cartitems WHERE cart_id=? AND product_id=?");
                $stmtCheck->bind_param("ii", $cart_id, $pid);
                $stmtCheck->execute();
                $resCheck = $stmtCheck->get_result();

                if ($resCheck->num_rows > 0) {
                    $row = $resCheck->fetch_assoc();
                    $newQty = $row['quantity'] + $qty;
                    $stmtUpdate = $conn->prepare("UPDATE cartitems SET quantity=? WHERE cart_id=? AND product_id=?");
                    $stmtUpdate->bind_param("iii", $newQty, $cart_id, $pid);
                    $stmtUpdate->execute();
                    $stmtUpdate->close();
                } else {
                    $stmtInsert = $conn->prepare("INSERT INTO cartitems (cart_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
                    $stmtInsert->bind_param("iiid", $cart_id, $pid, $qty, $price);
                    $stmtInsert->execute();
                    $stmtInsert->close();
                }

                $stmtCheck->close();
            }
            $stmtCheckProduct->close();
        }


        // 3️⃣ Clear guest cart cookie
        setcookie('guest_cart', '', time() - 3600, '/');
    }
}

// --------------------------------------------------
// Handle actions (update quantity or remove product)
// --------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);

    // ========== Logged-in user ==========
    if ($customer_id) {
        // Find or create active cart
        $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE customer_id=? AND LOWER(cart_status)='active' LIMIT 1");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $cart_id = $res->fetch_assoc()['cart_id'];
        } else {
            $insert = $conn->prepare("INSERT INTO cart(customer_id, cart_status, created_date, updated_date) VALUES(?, 'active', NOW(), NOW())");
            $insert->bind_param("i", $customer_id);
            $insert->execute();
            $cart_id = $insert->insert_id;
            $insert->close();
        }
        $stmt->close();

        if ($action === 'add_quantity') {
            $stmtUpdate = $conn->prepare("UPDATE cartitems SET quantity = quantity + 1 WHERE cart_id=? AND product_id=?");
            $stmtUpdate->bind_param("ii", $cart_id, $product_id);
            $stmtUpdate->execute();
            $stmtUpdate->close();
        } elseif ($action === 'remove') {
            // Check current quantity
            $stmtCheck = $conn->prepare("SELECT quantity FROM cartitems WHERE cart_id=? AND product_id=?");
            $stmtCheck->bind_param("ii", $cart_id, $product_id);
            $stmtCheck->execute();
            $resCheck = $stmtCheck->get_result();
            if ($resCheck->num_rows > 0) {
                $currentQty = (int)$resCheck->fetch_assoc()['quantity'];
                if ($currentQty > 1) {
                    $stmtUpdate = $conn->prepare("UPDATE cartitems SET quantity = quantity - 1 WHERE cart_id=? AND product_id=?");
                    $stmtUpdate->bind_param("ii", $cart_id, $product_id);
                    $stmtUpdate->execute();
                    $stmtUpdate->close();
                } else {
                    $stmtDelete = $conn->prepare("DELETE FROM cartitems WHERE cart_id=? AND product_id=?");
                    $stmtDelete->bind_param("ii", $cart_id, $product_id);
                    $stmtDelete->execute();
                    $stmtDelete->close();
                }
            }
            $stmtCheck->close();
        }
    }
    // ========== Guest user ==========
    else {
        $cookie = isset($_COOKIE['guest_cart']) ? json_decode($_COOKIE['guest_cart'], true) : [];
        if (!is_array($cookie)) $cookie = [];

        if ($action === 'add_quantity') {
            if (isset($cookie[$product_id])) $cookie[$product_id] += 1;
            else $cookie[$product_id] = 1;
        } elseif ($action === 'remove') {
            if (isset($cookie[$product_id])) {
                $cookie[$product_id]--;
                if ($cookie[$product_id] <= 0) unset($cookie[$product_id]);
            }
        } elseif ($action === 'update') {
            $cookie[$product_id] = max(0, $quantity);
            if ($cookie[$product_id] === 0) unset($cookie[$product_id]);
        }

        if (empty($cookie)) setcookie('guest_cart', '', time() - 3600, '/');
        else setcookie('guest_cart', json_encode($cookie), time() + 7*24*60*60, '/');
    }

    header("Location: index.php?bucket=bucket");
    exit;
}

// --------------------------------------------------
// Display cart items
// --------------------------------------------------
$cart_items = [];
$total = 0;

// ========== Logged-in user ==========
if ($customer_id) {
    $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE customer_id=? AND LOWER(cart_status)='active' LIMIT 1");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $cart_id = $res->num_rows ? $res->fetch_assoc()['cart_id'] : 0;

    if ($cart_id) {
        $sql = "SELECT ci.quantity, ci.unit_price, p.product_id, p.flower_name, p.image, p.discount_percent
                FROM cartitems ci
                INNER JOIN products p ON ci.product_id = p.product_id
                WHERE ci.cart_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $cart_id);
        $stmt->execute();
        $res = $stmt->get_result();

        while ($row = $res->fetch_assoc()) {
            $discount = $row['discount_percent'];
            $price = $row['unit_price'];
            $final_price = $discount > 0 ? $price - ($price * $discount / 100) : $price;
            $subtotal = $final_price * $row['quantity'];
            $total += $subtotal;
            $cart_items[] = [
                'product_id' => $row['product_id'],
                'name' => $row['flower_name'],
                'image' => $row['image'] ?: 'default.png',
                'quantity' => $row['quantity'],
                'price' => $final_price,
                'subtotal' => $subtotal
            ];
        }
    }
}

// ========== Guest user ==========
else {
    $guestCartCookie = isset($_COOKIE['guest_cart']) ? json_decode($_COOKIE['guest_cart'], true) : [];
    if (is_array($guestCartCookie) && count($guestCartCookie) > 0) {
        $ids = implode(',', array_map('intval', array_keys($guestCartCookie)));
        $sql = "SELECT * FROM products WHERE product_id IN ($ids)";
        $result = $conn->query($sql);

        while ($row = $result->fetch_assoc()) {
            $pid = $row['product_id'];
            $quantity = (int)$guestCartCookie[$pid];
            $price = $row['price'];
            $discount = $row['discount_percent'];
            $final_price = $discount > 0 ? $price - ($price * $discount / 100) : $price;
            $subtotal = $final_price * $quantity;
            $total += $subtotal;
            $cart_items[] = [
                'product_id' => $pid,
                'name' => $row['flower_name'],
                'image' => $row['image'] ?: 'default.png',
                'quantity' => $quantity,
                'price' => $final_price,
                'subtotal' => $subtotal
            ];
        }
    }
}
?>


<section class="cart" id="cart">
    <h1 class="heading">My <span>Cart</span></h1>

    <?php if (count($cart_items) > 0): ?>
    <div class="cart-container">
        <table class="cart-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Subtotal</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($cart_items as $item): ?>
                <tr>
                    <td>
                        <img src="./assets/images/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                        <br><?= htmlspecialchars($item['name']) ?>
                    </td>

                    <td><?= $item['quantity'] ?></td>
                    <td>$<?= number_format($item['price'], 2) ?></td>
                    <td>$<?= number_format($item['subtotal'], 2) ?></td>

                    <td>
                        <!-- Add Quantity -->
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="action" value="add_quantity">
                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                            <button type="submit" class="add-btn" style="background:#007bff; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;">Add</button>
                        </form>

                        <!-- Remove -->
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                            <button type="submit" class="remove-btn">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>

        </table>

        <div class="cart-summary">
            <p><strong>Total:</strong> $<?= number_format($total, 2) ?></p>
            <a href="index.php?checkout=checkout" class="checkout-btn">Proceed to Checkout</a>
        </div>
    </div>
    <?php else: ?>
        <p class="cart-empty">Your cart is empty.</p>
    <?php endif; ?>
</section>


