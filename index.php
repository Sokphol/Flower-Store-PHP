<?php 
    session_start();
    include_once('./database/db_config.php');
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Mini Mart Flower Store</title>

        <!-- style -->
    <?php include ("./layouts/style.php"); ?>
    

    </head>
    <body>

        <header id="header" class="header sticky-top">
            <?php include './layouts/header.php'; ?>
        </header>

        <main class="main">
            <?php 
            // Favorite page
            if (isset($_GET['favorite']) && !empty($_GET['favorite'])) {
                $file = "pages/favorite/" . basename($_GET['favorite']) . ".php";
                if(file_exists($file)) include($file);
                else echo "<p>Favorite page not found.</p>";

            // Login page
            } elseif (isset($_GET['login']) && !empty($_GET['login'])) {
                $file = "pages/login/" . basename($_GET['login']) . ".php";
                if(file_exists($file)) include($file);
                else echo "<p>Login page not found.</p>";

            // Signup page
            } elseif (isset($_GET['signup']) && !empty($_GET['signup'])) {
                $file = "pages/signup/" . basename($_GET['signup']) . ".php";
                if(file_exists($file)) include($file);
                else echo "<p>Signup page not found.</p>";

            // Product list page
            } elseif (isset($_GET['product'])) {
                $file = "pages/product/list.php";
                if(file_exists($file)) include($file);
                else echo "<p>Product list not found.</p>";

            // Popular page
            } elseif (isset($_GET['popular']) && !empty($_GET['popular'])) {
                $file = "pages/popular/" . basename($_GET['popular']) . ".php";
                if(file_exists($file)) include($file);
                else echo "<p>Popular page not found.</p>";

            // About page
            } elseif (isset($_GET['about']) && !empty($_GET['about'])) {
                $file = "pages/about/" . basename($_GET['about']) . ".php";
                if(file_exists($file)) include($file);
                else echo "<p>About page not found.</p>";

            // Contact page
            } elseif (isset($_GET['contact']) && !empty($_GET['contact'])) {
                $file = "pages/contact/" . basename($_GET['contact']) . ".php";
                if(file_exists($file)) include($file);
                else echo "<p>Contact page not found.</p>";

            // Bucket page
            } elseif (isset($_GET['bucket']) && !empty($_GET['bucket'])) {
                $file = "pages/bucket/" . basename($_GET['bucket']) . ".php";
                if(file_exists($file)) include($file);
                else echo "<p>Bucket page not found.</p>";

            // profile page
            } elseif (isset($_GET['profile']) && !empty($_GET['profile'])) {
                $file = "pages/profile/" . basename($_GET['profile']) . ".php";
                if(file_exists($file)) include($file);
                else echo "<p>profile page not found.</p>";

            // Default page
            } elseif (isset($_GET['checkout']) && !empty($_GET['checkout'])) {
                $file = "pages/checkout/" . basename($_GET['checkout']) . ".php";
                if(file_exists($file)) include($file);
                else echo "<p>Checkout page not found.</p>";

            } elseif (isset($_GET['checkout-success']) && !empty($_GET['checkout-success'])) {
                $file = "pages/checkout-success/" . basename($_GET['checkout-success']) . ".php";
                if(file_exists($file)) include($file);
                else echo "<p>Checkout Success page not found.</p>";

            }
            
            else {
                include ("./layouts/master.php");
            }
            ?>
   
        </main>

        <footer class="footer">
            <?php include ("./layouts/footer.php"); ?>
        </footer>
        
    <script src="./assets/Javascript/script.js"></script>
    <script src="./assets/Javascript/check_validate.js"></script>

    </body>

</html>