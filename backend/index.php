<?php
// =======================================
// index.php - Admin Dashboard Entry Point
// =======================================
ob_start(); // Start output buffering
session_start();

// Database connection
require_once('./database/db_config.php');

// ---------------------------------------
// Redirect to login if not logged in
// ---------------------------------------
if (empty($_SESSION['customer_id'])) {
    header("Location: ../index.php?login=login");
    exit();
}

// ---------------------------------------
// Fetch user role from database
// ---------------------------------------
$customer_id = $_SESSION['customer_id'];
$stmt = $conn->prepare("SELECT role FROM customers WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// ---------------------------------------
// Redirect if not admin
// ---------------------------------------
if (!$user || strtolower($user['role']) !== 'admin') {
    // Option 1: redirect back to main site
    header("Location: ../index.php");
    exit();

    // Option 2 (alternative): show access denied message
    /*
    echo "<h1 style='color:red;text-align:center;margin-top:50px;'>
            Access Denied: Admins Only
          </h1>";
    exit();
    */
}

// ---------------------------------------
// Handle POST requests before HTML
// ---------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // === ADD PRODUCT ===
    if (isset($_POST['flower_name'])) {
        $flower_name = trim($_POST['flower_name']);
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
        $price = floatval($_POST['price'] ?? 0);
        $discount_percent = floatval($_POST['discount_percent'] ?? 0);

        // Handle image upload
        $image_path = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = './assets/img/products/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            $filename = time() . '_' . basename($_FILES['image']['name']);
            $target_file = $upload_dir . $filename;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_path = $target_file;
            }
        }

        // Insert product into database
        $stmt = $conn->prepare("INSERT INTO products (flower_name, category_id, supplier_id, price, discount_percent, image) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("siidds", $flower_name, $category_id, $supplier_id, $price, $discount_percent, $image_path);

        if ($stmt->execute()) {
            header("Location: index.php?product=product");
            exit;
        } else {
            $error = "Failed to add product: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>AdminHub</title>

    <!-- Boxicons -->
    <link href="https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css" rel="stylesheet" />

    <!-- Custom CSS -->
    <?php include("layout/style.php"); ?>
</head>
<body>

<!-- Sidebar -->
<section id="sidebar">
    <?php include("layout/side-bar.php"); ?>
</section>

<!-- Content -->
<section id="content">
    <?php include("layout/header.php"); ?>
</section>

<main class="main">
    <?php
    // === PAGE ROUTING ===
    if (isset($_GET['customer']) && !empty($_GET['customer'])) {
        $file = "pages/customer/" . basename($_GET['customer']) . ".php";
    } elseif (isset($_GET['dashboard']) && !empty($_GET['dashboard'])) {
        $file = "pages/dashboard/" . basename($_GET['dashboard']) . ".php";
    } elseif (isset($_GET['message']) && !empty($_GET['message'])) {
        $file = "pages/message/" . basename($_GET['message']) . ".php";
    } elseif (isset($_GET['order']) && !empty($_GET['order'])) {
        $file = "pages/order/" . basename($_GET['order']) . ".php";
    } elseif (isset($_GET['product']) && !empty($_GET['product'])) {
        $file = "pages/product/" . basename($_GET['product']) . ".php";
    } elseif (isset($_GET['transation']) && !empty($_GET['transation'])) {
        $file = "pages/transation/" . basename($_GET['transation']) . ".php";
    } elseif (isset($_GET['addProduct']) && !empty($_GET['addProduct'])) {
        $file = "pages/addProduct/" . basename($_GET['addProduct']) . ".php";
    } elseif (isset($_GET['editProduct']) && !empty($_GET['editProduct'])) {
        $file = "pages/editProduct/" . basename($_GET['editProduct']) . ".php";
    } else {
        $file = "pages/dashboard/dashboard.php";
    }

    if (file_exists($file)) {
        include($file);
    } else {
        echo "<p>Page not found.</p>";
    }
    ?>
</main>

<script src="./assets/javascript/script.js"></script>
</body>
</html>

<?php ob_end_flush(); ?>
