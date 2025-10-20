<?php
require_once('./database/db_config.php');

// === Handle Deletion ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        echo "<script>alert('Product deleted successfully'); window.location.href='index.php?product=product';</script>";
        exit;
    } else {
        echo "<script>alert('Failed to delete product');</script>";
    }
}

// === Pagination & Search ===
$limit = 8;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// === Count total products ===
$count_sql = "SELECT COUNT(*) AS total FROM products p
              LEFT JOIN categories c ON p.category_id = c.category_id
              WHERE p.flower_name LIKE ?";
$stmt = $conn->prepare($count_sql);
$like = "%$search%";
$stmt->bind_param("s", $like);
$stmt->execute();
$total_products = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total_products / $limit);

// === Fetch products ===
$sql = "SELECT p.*, c.category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.flower_name LIKE ?
        ORDER BY p.product_id DESC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sii", $like, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);
?>

<!-- ====== PAGE CONTENT ====== -->
<div id="content">
  <main>
    <div class="head-title">
      <div class="left">
        <h1>Products</h1>
        <ul class="breadcrumb">
          <li><a href="index.php?dashboard=dashboard">Dashboard</a></li>
          <li><i class="bx bx-chevron-right"></i></li>
          <li><a href="#" class="active">Products</a></li>
        </ul>
      </div>
      <a href="index.php?addProduct=addProduct" class="btn-download">
        <i class="bx bx-plus"></i> Add Product
      </a>
    </div>

    <!-- ===== Search ===== -->
    <form method="GET" action="index.php" class="product-search">
      <input type="hidden" name="product" value="product">
      <input type="text" name="search" placeholder="Search product..." value="<?php echo htmlspecialchars($search); ?>">
      <button type="submit">Search</button>
    </form>

    <div class="table-data">
      <div class="order">
        <div class="head">
          <h3>All Products</h3>
        </div>
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Image</th>
              <th>Name</th>
              <th>Category</th>
              <th>Status</th>
              <th>Price</th>
              <th>Created</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($products)): ?>
              <?php foreach ($products as $i => $p): ?>
                <tr>
                  <td><?php echo $offset + $i + 1; ?></td>
                  <td><img src="./assets/img/products/<?php echo htmlspecialchars($p['image'] ?? './assets/img/img-9.jpg'); ?>" alt=""></td>
                  <td><?php echo htmlspecialchars($p['flower_name']); ?></td>
                  <td><?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?></td>
                  <td><span class="status completed">Active</span></td>
                  <td>$<?php echo number_format($p['price'], 2); ?></td>
                  <td><?php echo date('d M Y', strtotime($p['created_at'] ?? 'now')); ?></td>
                  <td>
                    <a href="index.php?editProduct=editProduct&id=<?php echo $p['product_id']; ?>" class="btn edit-btn">Edit</a>

                    <form method="POST" action="index.php?product=product" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this product?');">
                      <input type="hidden" name="delete_id" value="<?php echo $p['product_id']; ?>">
                      <button type="submit" class="btn delete-btn">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="8" style="text-align:center;">No products found</td></tr>
            <?php endif; ?>
          </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
          <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="index.php?product=product&page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
               class="<?php echo $i == $page ? 'active' : ''; ?>">
               <?php echo $i; ?>
            </a>
          <?php endfor; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<!-- ===== CSS ===== -->
<style>
.product-search {
  margin-bottom: 15px;
}
.product-search input[type="text"] {
  padding: 5px 10px;
  width: 250px;
  border: 1px solid #ccc;
  border-radius: 4px;
}
.product-search button {
  padding: 5px 10px;
  border: none;
  background-color: var(--blue);
  color: white;
  border-radius: 4px;
  cursor: pointer;
}

.table-data table {
  width: 100%;
  border-collapse: collapse;
}
.table-data th, .table-data td {
  padding: 10px;
  border: 1px solid #ddd;
  text-align: center;
}
.table-data img {
  width: 50px;
  height: 50px;
  object-fit: cover;
  border-radius: 4px;
}

.btn {
  padding: 4px 8px;
  border-radius: 4px;
  text-decoration: none;
  font-size: 0.85rem;
}

.edit-btn {
  background-color: #4CAF50;
  color: white;
  margin-right: 4px;
}

.delete-btn {
  background-color: #f44336;
  color: white;
  border: none;
  cursor: pointer;
}

/* Pagination */
.pagination {
  display: flex;
  justify-content: center;
  margin-top: 20px;
  gap: 6px;
}
.pagination a {
  padding: 6px 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
  color: var(--dark);
  text-decoration: none;
}
.pagination a.active {
  background: var(--blue);
  color: white;
}
</style>
