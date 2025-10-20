
<div class="box">
    <?php if (!empty($discount)): ?>
        <span class="discount"><?php echo $discount; ?></span>
    <?php endif; ?>
    <div class="image">
        <img src="<?php echo $image; ?>" alt="<?php echo $alt; ?>">
        <div class="icons">
            <a href="#" class="fas fa-heart"></a>
            <a href="cart.php?product=<?php echo basename($image); ?>&name=<?php echo urlencode($name); ?>&price=<?php echo $price; ?>" class="cart-btn">add to cart</a>
            <a href="#" class="fas fa-share"></a>
        </div>
    </div>
    <div class="content">
        <h3><?php echo $name; ?></h3>
        <div class="price">$<?php echo $price; ?> <span>$<?php echo $old_price; ?></span></div>
    </div>
</div>
