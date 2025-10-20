<?php
include_once('./database/db_config.php');

// Logged-in customer_id if any
$customer_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;

// Build favorites set for current user
$fav_set = [];

// -------- Logged-in user favorites --------
if ($customer_id) {
    $stmtFav = $conn->prepare("SELECT product_id FROM favorites WHERE customer_id = ?");
    $stmtFav->bind_param("i", $customer_id);
    $stmtFav->execute();
    $resFav = $stmtFav->get_result();
    while ($r = $resFav->fetch_assoc()) {
        $fav_set[(int)$r['product_id']] = true;
    }
    $stmtFav->close();
}

// -------- Guest favorites from cookie --------
if (!$customer_id && isset($_COOKIE['guest_favorites'])) {
    $guestFavsCookie = json_decode($_COOKIE['guest_favorites'], true);
    if (is_array($guestFavsCookie)) {
        foreach ($guestFavsCookie as $pid) {
            $fav_set[(int)$pid] = true;
        }
    }
}

// -------- Pagination --------
$limit = 10;
$page  = isset($_GET['fpage']) ? max(1, (int)$_GET['fpage']) : 1;
$start = ($page - 1) * $limit;

$total_pages = 1; // default: no pagination

if ($customer_id) {
    // Fetch favorite products for logged-in users
    $sql = "SELECT p.* FROM products p INNER JOIN favorites f 
            ON p.product_id=f.product_id WHERE f.customer_id=? 
            ORDER BY f.created_at DESC LIMIT ?, ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $customer_id, $start, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    // Count total favorite products
    $count_sql = "SELECT COUNT(*) as total FROM favorites WHERE customer_id=?";
    $stmtCount = $conn->prepare($count_sql);
    $stmtCount->bind_param("i", $customer_id);
    $stmtCount->execute();
    $total = $stmtCount->get_result()->fetch_assoc()['total'];
    $stmtCount->close();

    $total_pages = ceil($total / $limit);
} else {
    // Guest user
    $guestFavs = array_keys($fav_set);
    $total_fav = count($guestFavs);
    $total_pages = ceil($total_fav / $limit);

    $guestFavsPage = array_slice($guestFavs, $start, $limit);
    if ($guestFavsPage) {
        $sql = "SELECT * FROM products WHERE product_id IN (" . implode(',', $guestFavsPage) . ")";
        $result = mysqli_query($conn, $sql);
    } else {
        $result = false;
    }
}

?>

<section class="products" id="products">
    <h1 class="heading">My <span>Favorites</span></h1>

    <div class="box-container">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($product = $result->fetch_assoc() ?? mysqli_fetch_assoc($result)):
                $product_id = (int)$product['product_id'];
                $name       = $product['flower_name'];
                $image      = !empty($product['image']) ? $product['image'] : 'default.png';
                $price      = $product['price'];
                $discount   = $product['discount_percent'];
                $finalPrice = $discount > 0 ? $price - ($price * $discount / 100) : $price;
                $isFav      = isset($fav_set[$product_id]);
            ?>
            <div class="box product-card">
                <?php if ($discount > 0): ?>
                    <span class="discount">-<?php echo htmlspecialchars($discount); ?>%</span>
                <?php endif; ?>

                <div class="image">
                    <img src="./assets/images/<?php echo htmlspecialchars($image); ?>" 
                         alt="<?php echo htmlspecialchars($name); ?>">
                    <div class="icons">
                        <a href="#"
                           class="fas fa-heart favorite-btn <?php echo $isFav ? 'active' : 'unActive'; ?>"
                           data-product-id="<?php echo $product_id; ?>"
                           title="Add to favorites"></a>

                        <a href="#" class="cart-btn">add to cart</a>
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
            <p class="fav-empty">You don’t have any favorites yet.</p>
        <?php endif; ?>
    </div>

<!-- Display pagination ONLY if total_pages > 1 -->
<?php if ($total_pages > 1): ?>
    <div class="fav-pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?fpage=<?php echo $i; ?>" 
               class="fav-page <?php echo ($i == $page) ? 'active' : ''; ?>">
               <?php echo $i; ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>
</section>

<style>
.favorite-btn { color:#888; text-decoration:none; font-size:22px; display:inline-block; padding:6px; cursor:pointer; }
.favorite-btn.active { color:#ff4b86; }
</style>

<script>
// ===== Cookie Helper Functions =====
function getCookie(name) {
    const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
    return match ? decodeURIComponent(match[2]) : null;
}
function setCookie(name, value, days = 7) {
    const expires = new Date();
    expires.setTime(expires.getTime() + (days*24*60*60*1000));
    document.cookie = name + "=" + encodeURIComponent(value) + ";expires=" + expires.toUTCString() + ";path=/";
}

// ===== Favorite Button Logic =====
document.addEventListener('DOMContentLoaded', function () {
    const favButtons = document.querySelectorAll('.favorite-btn');
    const isLoggedIn = <?php echo $customer_id ? 'true' : 'false'; ?>;

    // Guest favorites
    let guestFavCookie = getCookie("guest_favorites");
    let guestFavs = guestFavCookie ? JSON.parse(guestFavCookie).map(x => parseInt(x)) : [];

    favButtons.forEach(btn => {
        const productId = parseInt(btn.dataset.productId);

        // Initialize button
        if (!isLoggedIn) {
            if (guestFavs.includes(productId)) {
                btn.classList.add('active');
                btn.classList.remove('unActive');
            } else {
                btn.classList.add('unActive');
                btn.classList.remove('active');
            }
        }

        btn.addEventListener('click', function(e) {
            e.preventDefault();

            // Guest user
            if (!isLoggedIn) {
                if (!guestFavs.includes(productId)) {
                    guestFavs.push(productId);
                    btn.classList.add('active');
                    btn.classList.remove('unActive');
                    alert('✅ Added to favorites!');
                } else {
                    guestFavs = guestFavs.filter(id => id !== productId);
                    btn.classList.remove('active');
                    btn.classList.add('unActive');
                    alert('❌ Removed from favorites!');
                    const productCard = btn.closest('.product-card');
                    if (productCard) productCard.remove(); // remove from page
                }
                setCookie("guest_favorites", JSON.stringify(guestFavs), 7);
                return;
            }

            // Logged-in users
            fetch('favorite_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'product_id=' + encodeURIComponent(productId)
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'added') {
                    btn.classList.add('active');
                    btn.classList.remove('unActive');
                } else if (data.status === 'removed') {
                    btn.classList.remove('active');
                    btn.classList.add('unActive');
                    const productCard = btn.closest('.product-card');
                    if (productCard) productCard.remove(); // optional: remove from page
                } else if (data.status === 'error') {
                    alert('⚠️ Database error: ' + (data.msg || 'unknown'));
                }
            })
            .catch(err => console.error(err));
        });
    });
});
</script>
