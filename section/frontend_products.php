<?php

include_once('./database/db_config.php');

// Logged-in customer_id if any
$customer_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;

// Build favorites set for current user
$fav_set = [];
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

//products
$prosurs_set = [];

// Pagination
$limit = 10;
$page  = isset($_GET['fpage']) ? max(1,(int)$_GET['fpage']) : 1;
$start = ($page - 1) * $limit;

// Fetch products
$sql = "SELECT * FROM products LIMIT $start, $limit";
$result = mysqli_query($conn, $sql);
?>

<!-- link to facebook -->
 <?php $product_url = "https://flower-store.com/index.php?id=" ?>


<section class="products" id="products-section">
    <h1 class="heading">All <span>Products</span></h1>

    <div class="box-container">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($product = mysqli_fetch_assoc($result)):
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
                    <img src="./assets/images/<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($name); ?>">
                    <div class="icons">
                        <a href="#"
                           class="fas fa-heart favorite-btn <?php echo $isFav ? 'active' : 'unActive'; ?>"
                           data-product-id="<?php echo $product_id; ?>"
                           title="Add to favorites">
                        </a>

                        <a href="#" class="cart-btn" data-product-id="<?php echo $product_id; ?>">add to cart</a>
                        




                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($product_url); ?>"  target="_blank"  class="fas fa-share"></a>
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
</section>

<style>
.favorite-btn { color:#888; text-decoration:none; font-size:22px; display:inline-block; padding:6px; cursor:pointer; }
.favorite-btn.active { color:#ff4b86; }
</style>

<script>
// ================= Cookie Helper Functions =================
function getCookie(name) {
    const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
    return match ? decodeURIComponent(match[2]) : null;
}

function setCookie(name, value, days = 7) {
    const expires = new Date();
    expires.setTime(expires.getTime() + (days*24*60*60*1000));
    document.cookie = name + "=" + encodeURIComponent(value) + ";expires=" + expires.toUTCString() + ";path=/";
}



//================= Product Add to Cart =================
document.addEventListener('DOMContentLoaded', function () {
    const cartButtons = document.querySelectorAll('.cart-btn');

    cartButtons.forEach(btn => {
        const productId = parseInt(btn.dataset.productId);

        btn.addEventListener('click', function(e) {
            e.preventDefault();

            fetch('add_to_card_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'product_id=' + encodeURIComponent(productId) + '&quantity=1',
                credentials: 'same-origin' // 👈 ADD THIS LINE
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'added') {
                    alert('✅ Product added to cart!');
                    updateCartBadge(); // 👈 Add this line
                } else if (data.status === 'updated') {
                    alert('🔄 Cart quantity updated!');
                    updateCartBadge(); // 👈 Add this line too
                } else {
                    alert(data.msg || 'Something went wrong.');
                }
            })
            .catch(err => console.error('Fetch error:', err));
        });
    });
});

//================= Function to Update Cart Badge =================
function updateCartBadge() {
    fetch('get_cart_quantity.php')
        .then(res => res.json())
        .then(data => {
            const qty = data.cart_quantity || 0;
            const badge = document.getElementById('cart-badge');
            const cartIcon = document.querySelector('.cart-icon');

            if (qty > 0) {
                if (badge) {
                    badge.textContent = qty;
                } else if (cartIcon) {
                    const newBadge = document.createElement('span');
                    newBadge.id = 'cart-badge';
                    newBadge.textContent = qty;
                    newBadge.classList.add('cart-badge');
                    cartIcon.appendChild(newBadge);
                }
            } else {
                if (badge) badge.remove();
            }
        })
        .catch(err => console.error('Error fetching cart quantity:', err));
}



// ================= Favorite Button Logic =================
document.addEventListener('DOMContentLoaded', function () {
    const favButtons = document.querySelectorAll('.favorite-btn');
    const isLoggedIn = <?php echo $customer_id ? 'true' : 'false'; ?>;

    // Guest favorites from cookie
    let guestFavCookie = getCookie("guest_favorites");
    let guestFavs = guestFavCookie ? JSON.parse(guestFavCookie) : [];

    favButtons.forEach(btn => {
        const productId = parseInt(btn.dataset.productId);

        // Set initial class for guest favorites
        if (!isLoggedIn) {
            if (guestFavs.includes(productId)) {
                btn.classList.add('active');
                btn.classList.remove('unActive');
            } else {
                btn.classList.add('unActive');
                btn.classList.remove('active');
            }
        }
        // Click listener
        btn.addEventListener('click', function(e) {
            e.preventDefault();

            fetch('favorite_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'product_id=' + encodeURIComponent(productId)
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'login_required') {
                    // Guest: toggle cookie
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
                    }
                    setCookie("guest_favorites", JSON.stringify(guestFavs), 7);
                    return;
                }

                // Logged-in users
                if (data.status === 'added') {
                    btn.classList.add('active');
                    btn.classList.remove('unActive');
                } else if (data.status === 'removed') {
                    btn.classList.remove('active');
                    btn.classList.add('unActive');
                }
            })
            .catch(err => console.error('Fetch error:', err));
        });
    });
});
</script>
