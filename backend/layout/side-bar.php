<!-- SIDEBAR -->
<a href="#" class="brand">
  <i class="bx bxs-smile"></i>
  <span class="text">AdminHub</span>
</a>
<ul class="side-menu top">
  <li class="<?= isset($_GET['dashboard']) ? 'active' : '' ?>">
    <a href="index.php?dashboard=dashboard">
      <i class="bx bxs-dashboard"></i>
      <span class="text">Dashboard</span>
    </a>
  </li>
  <li class="<?= isset($_GET['product']) ? 'active' : '' ?>">
    <a href="index.php?product=product">
      <i class="bx bxs-shopping-bag-alt"></i>
      <span class="text">Product</span>
    </a>
  </li>
  <li class="<?= isset($_GET['customer']) ? 'active' : '' ?>">
    <a href="index.php?customer=customer">
      <i class="bx bxs-group"></i>
      <span class="text">Customer</span>
    </a>
  </li>
  <li class="<?= isset($_GET['order']) ? 'active' : '' ?>">
    <a href="index.php?order=order">
      <i class="bx bxs-message-dots"></i>
      <span class="text">Order</span>
    </a>
  </li>
  <li class="<?= isset($_GET['transation']) ? 'active' : '' ?>">
    <a href="index.php?transation=transation">
      <i class="bx bxs-group"></i>
      <span class="text">Transaction</span>
    </a>
  </li>
  <li class="<?= isset($_GET['message']) ? 'active' : '' ?>">
    <a href="index.php?message=message">
      <i class="bx bxs-message-dots"></i>
      <span class="text">Message</span>
    </a>
  </li>
</ul>

<ul class="side-menu">
  <li class="<?= isset($_GET['settings']) ? 'active' : '' ?>">
    <a href="index.php?settings=settings">
      <i class="bx bxs-cog"></i>
      <span class="text">Settings</span>
    </a>
  </li>

<li>
  <a href="logout.php" class="logout">
    <i class="bx bxs-log-out-circle"></i>
    <span class="text">Logout</span>
  </a>
</li>

</ul>
