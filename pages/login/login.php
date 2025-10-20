<?php

include_once('./database/db_config.php'); // Database connection

$signup_errors = [];
$signup_success = "";
$login_error   = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if this is a signup or login form
    if (isset($_POST['username'])) {
        // ================= SIGN UP =================
        $username = trim($_POST['username']);
        $email    = trim($_POST['email']);
        $password = trim($_POST['password']);

        // ===== Password validation =====
        if (strlen($password) < 6) {
            $signup_errors[] = "Password must be at least 6 characters.";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $signup_errors[] = "Password must contain at least one uppercase letter.";
        }
        if (!preg_match('/[a-z]/', $password)) {
            $signup_errors[] = "Password must contain at least one lowercase letter.";
        }
        if (!preg_match('/\d/', $password)) {
            $signup_errors[] = "Password must contain at least one number.";
        }
        if (!preg_match('/[@$!%*?&]/', $password)) {
            $signup_errors[] = "Password must contain at least one special character (@, $, !, %, *, ?, &).";
        }

        // ===== Email validation =====
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $signup_errors[] = "Invalid email format.";
        }

        // ===== Check if email already exists =====
        $stmt = $conn->prepare("SELECT customer_id FROM customers WHERE customer_email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $signup_errors[] = "Email is already registered.";
        }
        $stmt->close();

        // ===== Insert user if no errors =====
        if (empty($signup_errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO customers (customer_name, customer_email, customer_password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $email, $hashed_password);

            if ($stmt->execute()) {
                $signup_success = "Signup successful! You can now login.";
            } else {
                $signup_errors[] = "Error: " . $stmt->error;
            }
            $stmt->close();
        }

    } elseif (isset($_POST['login_email'])) {
        // ================= LOGIN =================
        $login_email    = trim($_POST['login_email']);
        $login_password = trim($_POST['login_password']);

        $stmt = $conn->prepare("SELECT customer_id, customer_name, customer_password FROM customers WHERE customer_email = ?");
        $stmt->bind_param("s", $login_email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($login_password, $user['customer_password'])) {
            // ✅ Login success → create session
            $_SESSION['customer_id']   = $user['customer_id'];
            $_SESSION['customer_name'] = $user['customer_name'];

            // ✅ Sync guest favorites from cookie to database
            if (!empty($_COOKIE['guest_favorites'])) {
                $guestFavs = json_decode($_COOKIE['guest_favorites'], true);
                if (is_array($guestFavs)) {
                    foreach ($guestFavs as $pid) {
                        $pid = (int)$pid;
                        if ($pid > 0) {
                            $stmtFav = $conn->prepare("INSERT IGNORE INTO favorites (customer_id, product_id) VALUES (?, ?)");
                            $stmtFav->bind_param("ii", $_SESSION['customer_id'], $pid);
                            $stmtFav->execute();
                            $stmtFav->close();
                        }
                    }
                }
                // ✅ Clear cookie after syncing
                setcookie("guest_favorites", "", time() - 3600, "/");
            }

            // Redirect to home page or dashboard
            header("Location: index.php");
            exit();
        } else {
            $login_error = "Invalid email or password.";
        }
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login & Signup</title>
<link rel="stylesheet" href="./assets/css/style.css">
<script>
function showLogin() {
    document.getElementById('login-form').style.display = 'block';
    document.getElementById('signup-form').style.display = 'none';
    document.getElementById('login-tab').classList.add('active');
    document.getElementById('signup-tab').classList.remove('active');
}
function showSignup() {
    document.getElementById('login-form').style.display = 'none';
    document.getElementById('signup-form').style.display = 'block';
    document.getElementById('login-tab').classList.remove('active');
    document.getElementById('signup-tab').classList.add('active');
}
</script>
</head>
<body>
<div class="login-page">
   <div class="wrapper">
      <!-- ===== LEFT: Form ===== -->
      <div class="form-box">
        <div class="tabs">
            <button class="tab active" id="login-tab" onclick="showLogin()">Login</button>
            <button class="tab" id="signup-tab" onclick="showSignup()">Sign Up</button>
        </div>

        <!-- Login Form -->
        <form id="login-form" action="" method="post">
            <?php if ($login_error): ?>
                <p style="color:red;"><?php echo $login_error; ?></p>
            <?php endif; ?>
            <div class="input-group">
                <input type="text" name="login_email" placeholder="Email" required>
            </div>
            <div class="input-group">
                <input type="password" name="login_password" placeholder="Password" required>
            </div>
            <a href="#" class="forgot">Forgot your password?</a>
            <button type="submit" class="btn">Login</button>
        </form>

        <!-- Sign Up Form -->
        <form id="signup-form" action="" method="post" style="display:none;">
            <?php
            if (!empty($signup_errors)) {
                echo '<div class="errors">';
                foreach ($signup_errors as $error) {
                    echo "<p style='color:red;'>$error</p>";
                }
                echo '</div>';
            }
            if ($signup_success) {
                echo "<script>alert('$signup_success'); showLogin();</script>";
            }
            ?>
            <div class="input-group">
                <input type="text" name="username" placeholder="Username" required>
            </div>
            <div class="input-group">
                <input type="email" name="email" placeholder="Email" required>
            </div>
            <div class="input-group">
                <input type="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit" class="btn">Sign Up</button>
        </form>
      </div>

      <!-- ===== RIGHT: Illustration ===== -->
      <div class="image-box">
          <img src="./assets/images/login_image.jpg" alt="image login">
      </div>
   </div>
</div>
</body>
</html>
