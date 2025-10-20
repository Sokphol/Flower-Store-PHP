<?php
include_once('./database/db_config.php'); // adjust path if needed

// Fetch popular products (products with orders only)
$sql = "SELECT p.*, SUM(oi.quantity) as total_ordered
        FROM products p
        JOIN orderitems oi ON p.product_id = oi.product_id
        JOIN orders o ON oi.order_id = o.order_id
        GROUP BY p.product_id
        HAVING total_ordered > 0
        ORDER BY total_ordered DESC
        LIMIT 10"; // show top 10 popular products

$result = mysqli_query($conn, $sql);
?>

<!-- Popular Products Section -->
<section class="products popular-products" id="popular-products">
    <h1 class="heading">Popular <span>Products</span></h1>
    <div class="box-container">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($product = mysqli_fetch_assoc($result)):
                $name  = $product['flower_name'];
                $image = $product['image'] != '' ? $product['image'] : 'default.png';
                $price = $product['price'];
                $discount = $product['discount_percent'];
                $finalPrice = $discount > 0 ? $price - ($price * $discount / 100) : $price;
            ?>
            <div class="box">
                <?php if ($discount > 0): ?>
                    <span class="discount">-<?php echo $discount; ?>%</span>
                <?php endif; ?>
                <div class="image">
                    <img src="./assets/images/<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($name); ?>">
                    <div class="icons">
                        <a href="#" class="fas fa-heart"></a>
                        <a href="cart.php?product=<?php echo urlencode($image); ?>&name=<?php echo urlencode($name); ?>&price=<?php echo $finalPrice; ?>" class="cart-btn">add to cart</a>
                        <a href="#" class="fas fa-share"></a>
                    </div>
                </div>
                <div class="content">
                    <h3><?php echo htmlspecialchars($name); ?></h3>
                    <div class="price">
                        $<?php echo number_format($finalPrice, 2); ?>
                        <?php if ($discount > 0): ?>
                            <span>$<?php echo number_format($price, 2); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No popular products found.</p>
        <?php endif; ?>
    </div>
</section>
