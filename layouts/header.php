<?php
include_once('./database/db_config.php');

// ===== Get total cart quantity =====
$cart_quantity = 0;
$profile_img = "assets/images/default-profile.jpg"; // fallback image

if (!empty($_SESSION['customer_id'])) {
    $customer_id = (int)$_SESSION['customer_id'];

    // --- Get cart quantity ---
    $stmt = $conn->prepare("SELECT SUM(quantity) AS total_qty 
                            FROM cartitems ci 
                            INNER JOIN cart c ON ci.cart_id = c.cart_id
                            WHERE c.customer_id=? AND LOWER(c.cart_status)='active'");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $cart_quantity = (int)($row['total_qty'] ?? 0);

    // --- Get customer profile image ---
    $stmt2 = $conn->prepare("SELECT profile_image FROM customers WHERE customer_id=? LIMIT 1");
    $stmt2->bind_param("i", $customer_id);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    $user = $res2->fetch_assoc();

    if (!empty($user['profile_image'])) {
        $profile_img = $user['profile_image']; // dynamic image
    }
} else {
    // guest cart from cookie
    $guestCartCookie = isset($_COOKIE['guest_cart']) ? json_decode($_COOKIE['guest_cart'], true) : [];
    if (is_array($guestCartCookie)) {
        $cart_quantity = array_sum($guestCartCookie);
    }
}
?>

<!-- ===== Header Section ===== -->
<style>
/* ===== Header Icons & Profile Styling ===== */
.icons {
    display: flex;
    align-items: center;
    gap: 1.5rem;
}
.icons a {
    font-size: 3rem;
    color: #333;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    text-align: center;
    line-height: 1;
}
.icons a:hover {
    color: var(--pink);
}
.cart-icon {
    position: relative;
    display: inline-block;
    font-size: 2rem;
    color: #333;
}
#cart-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background-color: red;
    color: white;
    font-size: 1rem;
    min-width: 18px;
    height: 18px;
    padding: 0 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-weight: bold;
    box-shadow: 0 0 2px rgba(0,0,0,0.3);
}
.profile-img1 {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #fff;
    box-shadow: 0 0 4px rgba(0,0,0,0.2);
    cursor: pointer;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.profile-img1:hover {
    transform: scale(1.1);
    box-shadow: 0 0 6px rgba(0,0,0,0.3);
}
@media (max-width: 768px) {
    .icons a, .profile-img1 { width: 32px; height: 32px; font-size: 2.5rem; }
}
@media (max-width: 450px) {
    .icons a, .profile-img1 { width: 28px; height: 28px; font-size: 2rem; }
}
</style>

<input type="checkbox" name="" id="toggler">
<label for="toggler" class="fas fa-bars"></label>

<a href="index.php" class="logo">FlowerFusion<span>.</span></a>

<nav class="navbar">
    <a href="index.php">Home</a>
    <a href="index.php?product=product">Products</a>
    <a href="index.php?popular=popular">Popular</a>
    <a href="index.php?about=about">About Us</a>
    <a href="index.php?contact=contact">Contact</a>
</nav>

<div class="icons">
    <a href="index.php?favorite=favorite" class="fas fa-heart" title="Favorites"></a>

    <a href="index.php?bucket=bucket" class="cart-icon" title="Shopping Cart">
        <i class="fas fa-shopping-cart"></i>
        <?php if($cart_quantity > 0): ?>
            <span id="cart-badge"><?= $cart_quantity ?></span>
        <?php endif; ?>
    </a>

    <?php if (!empty($_SESSION['customer_id'])): ?>
        <a href="index.php?profile=profile">
            <img src="./assets/images/<?= htmlspecialchars($profile_img) ?>" class="profile-img1" width="36" height="36" alt="Profile">
        </a>
    <?php else: ?>
        <a href="index.php?login=login" class="fas fa-user" title="User Account"></a>
    <?php endif; ?>
</div>
