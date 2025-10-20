<?php
session_start();
include_once('./database/db_config.php');
header('Content-Type: application/json');

$cart_quantity = 0;

if (!empty($_SESSION['customer_id'])) {
    $customer_id = (int)$_SESSION['customer_id'];
    $stmt = $conn->prepare("SELECT SUM(quantity) AS total_qty 
                            FROM cartitems ci 
                            INNER JOIN cart c ON ci.cart_id = c.cart_id
                            WHERE c.customer_id=? AND LOWER(c.cart_status)='active'");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $cart_quantity = (int)($row['total_qty'] ?? 0);
} else {
    $guestCartCookie = isset($_COOKIE['guest_cart']) ? json_decode($_COOKIE['guest_cart'], true) : [];
    if (is_array($guestCartCookie)) {
        $cart_quantity = array_sum($guestCartCookie);
    }
}

echo json_encode(['cart_quantity' => $cart_quantity]);
