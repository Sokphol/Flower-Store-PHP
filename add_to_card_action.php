<?php
session_start();
include_once('./database/db_config.php');
header('Content-Type: application/json');

//get uer id by session
$customer_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;

//get product id and quantity from post 
$product_id  = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity    = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

//check on file php_log
error_log("add to cart action called with product_id: $product_id, quantity: $quantity, customer_id: $customer_id");

// Validate product_id
if ($product_id <= 0) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid product ID']);
    exit;
}

// Validate quantity if if equal 0 assign value 1 else keep the value
if ($quantity <= 0) $quantity = 1;

// ====================== Logged-in User ======================
if ($customer_id) {
    
    // 1️⃣ Check if customer already has an active cart
    $stmtCart = $conn->prepare("SELECT cart_id FROM cart WHERE customer_id=? AND cart_status='active'");
    $stmtCart->bind_param("i", $customer_id);
    $stmtCart->execute();
    $resultCart = $stmtCart->get_result();

    if ($rowCart = $resultCart->fetch_assoc()) {
        $cart_id = $rowCart['cart_id'];
    } else {
        // 2️⃣ Create a new cart for the user
        $stmtCreate = $conn->prepare("INSERT INTO cart (customer_id, created_date, updated_date, cart_status)
                                      VALUES (?, NOW(), NOW(), 'active')");
        $stmtCreate->bind_param("i", $customer_id);
        $stmtCreate->execute();
        $cart_id = $stmtCreate->insert_id;
        $stmtCreate->close();
    }
    $stmtCart->close();

    // 3️⃣ Check if the product already exists in the cartitems
    $stmtCheck = $conn->prepare("SELECT quantity FROM cartitems WHERE cart_id=? AND product_id=?");
    $stmtCheck->bind_param("ii", $cart_id, $product_id);
    $stmtCheck->execute();
    $result = $stmtCheck->get_result();

    if ($row = $result->fetch_assoc()) {
        // 4️⃣ Update quantity if already exists
        $newQty = $row['quantity'] + $quantity;
        $stmtUpdate = $conn->prepare("UPDATE cartitems SET quantity=?, unit_price=(SELECT price FROM products WHERE product_id=?) 
                                      WHERE cart_id=? AND product_id=?");
        $stmtUpdate->bind_param("diii", $newQty, $product_id, $cart_id, $product_id);
        if ($stmtUpdate->execute()) {
            echo json_encode(['status' => 'updated', 'msg' => 'Cart quantity updated']);
        } else {
            echo json_encode(['status' => 'error', 'msg' => 'Failed to update cart']);
        }
        $stmtUpdate->close();
    } else {
        // 5️⃣ Insert new product into cartitems
        $stmtInsert = $conn->prepare("INSERT INTO cartitems (cart_id, product_id, quantity, unit_price)
                                      VALUES (?, ?, ?, (SELECT price FROM products WHERE product_id=?))");
        $stmtInsert->bind_param("iiii", $cart_id, $product_id, $quantity, $product_id);
        if ($stmtInsert->execute()) {
            echo json_encode(['status' => 'added', 'msg' => 'Product added to cart']);
        } else {
            echo json_encode(['status' => 'error', 'msg' => 'Failed to add product']);
        }
        $stmtInsert->close();
    }

    $stmtCheck->close();

} else {
    // ====================== Guest User (cookie) ======================
    $cart = isset($_COOKIE['guest_cart']) ? json_decode($_COOKIE['guest_cart'], true) : [];
if (!is_array($cart)) $cart = [];

// Add or update quantity
if (isset($cart[$product_id])) {
    $cart[$product_id] += $quantity;
} else {
    $cart[$product_id] = $quantity;
}

// Save back to cookie
setcookie('guest_cart', json_encode($cart), time() + 7*24*60*60, "/");
echo json_encode(['status' => 'added', 'msg' => 'Cart updated', 'cart' => $cart]);
}
?>
