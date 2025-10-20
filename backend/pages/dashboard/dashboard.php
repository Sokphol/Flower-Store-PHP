<?php
require_once('./database/db_config.php'); // adjust path if needed

// ---------- helper: safe check if table exists ----------
function table_exists($conn, $table_name) {
    $table_name_esc = mysqli_real_escape_string($conn, $table_name);
    $sql = "SHOW TABLES LIKE '$table_name_esc'";
    $res = mysqli_query($conn, $sql);
    return ($res && mysqli_num_rows($res) > 0);
}

// ---------- TOTAL CUSTOMERS ----------
$total_customers = 0;
if (table_exists($conn, 'customers')) {
    $sql = "SELECT COUNT(*) AS total_customers FROM customers";
    if ($res = mysqli_query($conn, $sql)) {
        $row = mysqli_fetch_assoc($res);
        $total_customers = (int)($row['total_customers'] ?? 0);
    }
}

// ---------- TOTAL PRODUCTS ----------
$total_products = 0;
if (table_exists($conn, 'products')) {
    $sql = "SELECT COUNT(*) AS total_products FROM products";
    if ($res = mysqli_query($conn, $sql)) {
        $row = mysqli_fetch_assoc($res);
        $total_products = (int)($row['total_products'] ?? 0);
    }
}

// ---------- TOTAL PRODUCTS SOLD (SUM quantity) ----------
$total_bought = 0;
if (table_exists($conn, 'orderitems')) {
    $sql = "SELECT SUM(quantity) AS total_bought FROM orderitems";
    if ($res = mysqli_query($conn, $sql)) {
        $row = mysqli_fetch_assoc($res);
        $total_bought = (int)($row['total_bought'] ?? 0);
    }
}

// ---------- ORDER STATUS COUNTS ----------
$status_data = []; // dynamic: collects all statuses found
if (table_exists($conn, 'orders')) {
    $sql = "SELECT LOWER(TRIM(order_status)) AS status, COUNT(*) AS cnt FROM orders GROUP BY LOWER(TRIM(order_status))";
    if ($res = mysqli_query($conn, $sql)) {
        while ($r = mysqli_fetch_assoc($res)) {
            $st = $r['status'] ?? '';
            $status_data[$st] = (int)$r['cnt'];
        }
    }
}
// Ensure some common statuses exist (0 if none)
$common_statuses = ['completed','pending','process'];
foreach ($common_statuses as $s) {
    if (!isset($status_data[$s])) $status_data[$s] = 0;
}

// ---------- RECENT ORDERS (5) ----------
$recent_orders = [];
if (table_exists($conn, 'orders') && table_exists($conn, 'customers')) {
    // Note: orders has order_date and order_status per your DDL
    $sql = "
      SELECT o.order_id, o.customer_id, o.order_date, o.order_status,
             c.customer_name
      FROM orders o
      LEFT JOIN customers c ON o.customer_id = c.customer_id
      ORDER BY o.order_date DESC
      LIMIT 5
    ";
    if ($res = mysqli_query($conn, $sql)) {
        while ($r = mysqli_fetch_assoc($res)) {
            $recent_orders[] = $r;
        }
    }
}
?>

<!-- === DASHBOARD CONTENT (inject into your admin layout) === -->
<section id="content">
  <main>
    <div class="head-title">
      <div class="left">
        <h1>Dashboard</h1>
        <ul class="breadcrumb">
          <li><a href="#">Dashboard</a></li>
          <li><i class="bx bx-chevron-right"></i></li>
          <li><a class="active" href="#">Home</a></li>
        </ul>
      </div>
      <a href="export_pdf.php" class="btn-download">
        <i class="bx bxs-cloud-download"></i>
        <span class="text">Download PDF</span>
      </a>
    </div>

    <!-- Summary Cards -->
    <ul class="box-info">
      <li>
        <i class="bx bxs-group"></i>
        <span class="text">
          <h3><?php echo number_format($total_customers); ?></h3>
          <p>Total Customers</p>
        </span>
      </li>

      <li>
        <i class="bx bxs-package"></i>
        <span class="text">
          <h3><?php echo number_format($total_products); ?></h3>
          <p>Total Products</p>
        </span>
      </li>

      <li>
        <i class="bx bxs-cart"></i>
        <span class="text">
          <h3><?php echo number_format($total_bought); ?></h3>
          <p>Products Sold</p>
        </span>
      </li>
    </ul>

    <!-- Status Summary -->
    <div class="status-summary" style="display:flex; gap:1rem; margin-top:1.5rem; flex-wrap:wrap;">
      <div style="background:#d4edda; padding:1rem 1.25rem; border-radius:0.5rem; flex:1; text-align:center;">
        ✅ Completed: <strong><?php echo $status_data['completed']; ?></strong>
      </div>

      <div style="background:#fff3cd; padding:1rem 1.25rem; border-radius:0.5rem; flex:1; text-align:center;">
        ⏳ Pending: <strong><?php echo $status_data['pending']; ?></strong>
      </div>

      <div style="background:#d1ecf1; padding:1rem 1.25rem; border-radius:0.5rem; flex:1; text-align:center;">
        ⚙️ In Process: <strong><?php echo $status_data['process']; ?></strong>
      </div>

      <!-- If there are other statuses, show them -->
      <?php
      foreach ($status_data as $st => $cnt) {
          if (in_array($st, $common_statuses) || $cnt === 0) continue;
          // show other status
          echo '<div style="background:#f0f0f0; padding:1rem 1.25rem; border-radius:0.5rem; flex:1; text-align:center;">';
          echo htmlspecialchars(ucfirst($st)) . ': <strong>' . number_format($cnt) . '</strong>';
          echo '</div>';
      }
      ?>
    </div>

    <!-- Recent Orders -->
    <div class="table-data" style="margin-top:2rem;">
      <div class="order">
        <div class="head">
          <h3>Recent Orders</h3>
          <i class="bx bx-search"></i>
          <i class="bx bx-filter"></i>
        </div>

        <table>
          <thead>
            <tr>
              <th>User</th>
              <th>Date Order</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($recent_orders)): ?>
              <?php foreach ($recent_orders as $order): ?>
                <tr>
                  <td>
                    <img src="img/people.png" alt="user" />
                    <p><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?></p>
                  </td>
                  <td>
                    <?php
                      $d = $order['order_date'] ?? null;
                      echo $d ? date('d-m-Y H:i', strtotime($d)) : '-';
                    ?>
                  </td>
                  <td>
                    <?php $status_label = htmlspecialchars(ucfirst($order['order_status'] ?? 'unknown')); ?>
                    <span class="status <?php echo strtolower(preg_replace('/\s+/','_', $order['order_status'] ?? 'unknown')); ?>">
                      <?php echo $status_label; ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="3" style="text-align:center;">No recent orders found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>

      </div>
    </div>

  </main>
</section>
