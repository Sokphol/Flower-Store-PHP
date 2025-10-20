<?php
include_once('./database/db_config.php'); // adjust path if needed

// Pagination settings
$limit = 10; // products per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Search handling
$search = isset($_GET['search']) ? trim($_GET['search']) : "";

// Count total popular products for pagination
$countSql = "SELECT COUNT(DISTINCT p.product_id) as total
FROM products p
JOIN orderitems oi ON p.product_id = oi.product_id
JOIN orders o ON oi.order_id = o.order_id
WHERE 1=1";

if($search !== "") {
    $countSql .= " AND p.flower_name LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
}

$countResult = mysqli_query($conn, $countSql);
$totalProducts = mysqli_fetch_assoc($countResult)['total'];
$totalPages = ceil($totalProducts / $limit);

// Fetch popular products
$sql = "SELECT p.*, SUM(oi.quantity) as total_ordered
FROM products p
JOIN orderitems oi ON p.product_id = oi.product_id
JOIN orders o ON oi.order_id = o.order_id
WHERE 1=1";

if($search !== "") {
    $sql .= " AND p.flower_name LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
}

$sql .= " GROUP BY p.product_id
ORDER BY total_ordered DESC
LIMIT $offset, $limit";

$result = mysqli_query($conn, $sql);
?>

<!-- Products section starts -->
<section class="products" id="products">
    <h1 class="heading">Popular <span>products</span></h1>

    <!-- Search form -->
    <form class="product-search-form" method="get" action="index.php">
        <input type="hidden" name="popular" value="popular">
        <input type="text" name="search" placeholder="Search popular products..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">Search</button>
    </form>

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

    <!-- Pagination -->
    <div class="pagination">
        <?php if($page > 1): ?>
            <a href="index.php?popular=popular&search=<?php echo urlencode($search); ?>&page=<?php echo $page-1; ?>" class="prev">&laquo; Previous</a>
        <?php endif; ?>

        <?php for($i=1; $i<=$totalPages; $i++): ?>
            <a href="index.php?popular=popular&search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>" class="<?php echo $i==$page?'active':''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>

        <?php if($page < $totalPages): ?>
            <a href="index.php?popular=popular&search=<?php echo urlencode($search); ?>&page=<?php echo $page+1; ?>" class="next">Next &raquo;</a>
        <?php endif; ?>
    </div>
</section>
