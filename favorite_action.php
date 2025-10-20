<?php
session_start();
include_once('./database/db_config.php');

$customer_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;
$product_id  = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if ($product_id <= 0) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid product ID']);
    exit;
}

// Logged-in user
if ($customer_id) {
    // Check if product already exists in favorites
    $stmtCheck = $conn->prepare("SELECT 1 FROM favorites WHERE customer_id=? AND product_id=?");
    $stmtCheck->bind_param("ii", $customer_id, $product_id);
    $stmtCheck->execute();
    $stmtCheck->store_result();

    if ($stmtCheck->num_rows > 0) {
        // Product already in favorites → remove it
        $stmtDel = $conn->prepare("DELETE FROM favorites WHERE customer_id=? AND product_id=?");
        $stmtDel->bind_param("ii", $customer_id, $product_id);
        $stmtDel->execute();
        $stmtDel->close();

        echo json_encode(['status' => 'removed']);
    } else {
        // Product not in favorites → insert it
        $stmtInsert = $conn->prepare("INSERT INTO favorites (customer_id, product_id, created_at) VALUES (?, ?, NOW())");
        $stmtInsert->bind_param("ii", $customer_id, $product_id);
        if ($stmtInsert->execute()) {
            echo json_encode(['status' => 'added']);
        } else {
            echo json_encode(['status' => 'error', 'msg' => 'Database error']);
        }
        $stmtInsert->close();
    }

    $stmtCheck->close();

} else {
    // Guest user → store in cookie
    $guestFavs = isset($_COOKIE['guest_favorites']) ? json_decode($_COOKIE['guest_favorites'], true) : [];
    if (!is_array($guestFavs)) $guestFavs = [];

    if (!in_array($product_id, $guestFavs)) {
        $guestFavs[] = $product_id;
        setcookie("guest_favorites", json_encode($guestFavs), time() + 7*24*60*60, "/");
        echo json_encode(['status' => 'added']);
    } else {
        // Remove if clicked again
        $guestFavs = array_filter($guestFavs, fn($id) => $id != $product_id);
        setcookie("guest_favorites", json_encode(array_values($guestFavs)), time() + 7*24*60*60, "/");
        echo json_encode(['status' => 'removed']);
    }
}
?>
