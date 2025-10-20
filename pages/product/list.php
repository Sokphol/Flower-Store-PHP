<?php
include_once('./database/db_config.php'); // Database connection

// Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_sql = $search ? "WHERE flower_name LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'" : "";

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1);
$offset = ($page - 1) * $limit;

// Count total products for pagination
$count_sql = "SELECT COUNT(*) as total FROM products $search_sql";
$count_result = mysqli_query($conn, $count_sql);
$total_products = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_products / $limit);

// Fetch products
$sql = "SELECT * FROM products $search_sql ORDER BY product_id DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $sql);
?>


<!-- Products Section -->
<section class="products" id="products">
    <h1 class="heading">All <span>products</span></h1>
    <!-- Search Form -->

    <!-- Search form -->
    <form class="product-search-form" method="get" action="index.php">
        <input type="hidden" name="popular" value="popular">
        <input type="text" name="search" placeholder="Search popular products..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">Search</button>
    </form>





    <div class="box-container">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($product = mysqli_fetch_assoc($result)):
                $name  = $product['flower_name'] ?? 'No Name';
                $image = $product['image'] ?? 'default.png';
                $price = $product['price'] ?? 0;
                $discount = $product['discount_percent'] ?? 0;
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
            <p>No products found.</p>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
<div class="pagination">
    <?php if($page > 1): ?>
        <a href="?product=product&page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>" class="prev">« Previous</a>
    <?php endif; ?>

    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?product=product&page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="<?php echo $i==$page?'active':''; ?>">
            <?php echo $i; ?>
        </a>
    <?php endfor; ?>

    <?php if($page < $total_pages): ?>
        <a href="?product=product&page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>" class="next">Next »</a>
    <?php endif; ?>
</div>

</section>