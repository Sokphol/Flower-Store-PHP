<?php
require_once('./database/db_config.php'); // Adjust path if needed

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id <= 0) {
    echo "<p>Invalid product ID.</p>";
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flower_name = trim($_POST['flower_name'] ?? '');
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $price = floatval($_POST['price'] ?? 0);
    $discount_percent = floatval($_POST['discount_percent'] ?? 0);

    // Handle new image upload
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../assets/img/products/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $filename = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $filename;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image_path = $target_file;
        }
    }

    // Build UPDATE query
    if ($image_path) {
        $stmt = $conn->prepare("UPDATE products SET flower_name=?, category_id=?, supplier_id=?, price=?, discount_percent=?, image=? WHERE product_id=?");
        $stmt->bind_param("siiddsi", $flower_name, $category_id, $supplier_id, $price, $discount_percent, $image_path, $product_id);
    } else {
        $stmt = $conn->prepare("UPDATE products SET flower_name=?, category_id=?, supplier_id=?, price=?, discount_percent=? WHERE product_id=?");
        $stmt->bind_param("siiddi", $flower_name, $category_id, $supplier_id, $price, $discount_percent, $product_id);
    }

    if ($stmt->execute()) {
        // Redirect to product list after success
        header("Location: index.php?product=product");
        exit;
    } else {
        $error = "Failed to update product: " . $stmt->error;
    }
}

// Fetch existing product data
$stmt = $conn->prepare("SELECT * FROM products WHERE product_id=?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    echo "<p>Product not found.</p>";
    exit;
}

// Fetch categories and suppliers
$category_stmt = $conn->prepare("SELECT category_id, category_name FROM categories ORDER BY category_name ASC");
$category_stmt->execute();
$categories = $category_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$supplier_stmt = $conn->prepare("SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name ASC");
$supplier_stmt->execute();
$suppliers = $supplier_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div id="content">
  <main>
    <div class="head-title">
      <div class="left">
        <h1>Edit Product</h1>
        <ul class="breadcrumb">
          <li><a href="index.php?dashboard=dashboard">Dashboard</a></li>
          <li><i class="bx bx-chevron-right"></i></li>
          <li><a href="index.php?product=product">Products</a></li>
          <li><i class="bx bx-chevron-right"></i></li>
          <li><a href="#" class="active">Edit Product</a></li>
        </ul>
      </div>
    </div>

    <div class="form-container">
      <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
      <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
          <label>Product Name</label>
          <input type="text" name="flower_name" value="<?php echo htmlspecialchars($product['flower_name']); ?>" required>
        </div>

        <div class="form-group">
          <label>Category</label>
          <select name="category_id">
            <option value="">Select Category</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?php echo $cat['category_id']; ?>" <?php if($product['category_id']==$cat['category_id']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($cat['category_name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Supplier</label>
          <select name="supplier_id">
            <option value="">Select Supplier</option>
            <?php foreach ($suppliers as $sup): ?>
              <option value="<?php echo $sup['supplier_id']; ?>" <?php if($product['supplier_id']==$sup['supplier_id']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($sup['supplier_name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Price ($)</label>
          <input type="number" step="0.01" name="price" value="<?php echo $product['price']; ?>" required>
        </div>

        <div class="form-group">
          <label>Discount (%)</label>
          <input type="number" step="0.01" name="discount_percent" value="<?php echo $product['discount_percent']; ?>">
        </div>

        <div class="form-group">
          <label>Current Image</label>
          <?php if (!empty($product['image'])): ?>
            <img src="<?php echo $product['image']; ?>" alt="" style="max-width:100px; display:block; margin-bottom:5px;">
          <?php else: ?>
            <p>No image uploaded</p>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label>Change Image</label>
          <input type="file" name="image" accept="image/*">
        </div>

        <button type="submit" class="btn submit-btn">Update Product</button>
      </form>
    </div>
  </main>
</div>

<style>
.form-container {
  max-width: 500px;
  margin: 20px auto;
  padding: 15px;
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 0 10px rgba(0,0,0,0.1);
}
.form-group {
  margin-bottom: 15px;
}
.form-group label {
  display: block;
  margin-bottom: 5px;
  font-weight: bold;
}
.form-group input, .form-group select {
  width: 100%;
  padding: 6px 10px;
  border-radius: 4px;
  border: 1px solid #ccc;
}
.btn.submit-btn {
  background-color: #4CAF50;
  color: white;
  padding: 8px 15px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
}
</style>
