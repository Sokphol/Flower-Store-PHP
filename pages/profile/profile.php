<?php
include_once('./database/db_config.php'); // Database connection

// Redirect to login page if user not logged in
if (empty($_SESSION['customer_id'])) {
    header("Location: index.php?login=login");
    exit();
}

// Fetch user data from database (include role and profile image)
$customer_id = $_SESSION['customer_id'];
$stmt = $conn->prepare("SELECT customer_name, customer_email, customer_phone, customer_address, role, profile_image 
                        FROM customers 
                        WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Fallback image if profile_image is empty
$profile_image = !empty($user['profile_image']) ? $user['profile_image'] : "assets/images/default-profile.jpg";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile - <?php echo htmlspecialchars($user['customer_name']); ?></title>
<style>
:root { 
  --pink: #ff4b86; 
  --pink-dark: #e84393;
  --blue1: #4b79ff;
  --blue2: #283eaf;
  --white: #fff; 
  --gray: #666; 
  --text-dark: #333;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: 'Verdana', sans-serif;
}

body {
  background: #f8f8f8;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

.profile-page {
  margin-top: 80px;
  flex: 1;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 20px;
}

.profile-card1 {
  max-width: 420px;
  width: 100%;
  background: var(--white);
  border-radius: 20px;
  padding: 2rem;
  text-align: center;
  box-shadow: 0 8px 20px rgba(0,0,0,0.1);
  position: relative;
  overflow: hidden;
}

.profile-card1::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 140px;
  background: linear-gradient(135deg, var(--pink), #ff758c);
  border-radius: 20px 20px 0 0;
}

.profile-img {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  border: 4px solid var(--white);
  object-fit: cover;
  margin-top: 70px;
  z-index: 2;
  position: relative;
}

.profile-card1 h2 {
  font-size: 1.8rem;
  margin-top: 1rem;
  color: var(--text-dark);
}

.profile-card1 p {
  color: var(--gray);
  margin-top: 0.4rem;
  font-size: 1.1rem;
}

.stats {
  display: flex;
  justify-content: space-around;
  margin-top: 1.5rem;
}

.stats div {
  text-align: center;
}

.stats div h3 {
  font-size: 1.4rem;
  color: var(--text-dark);
  margin-bottom: 0.2rem;
}

.stats div span {
  font-size: 0.95rem;
  color: var(--gray);
}

.btn-logout, .btn-dashboard {
  margin-top: 1.2rem;
  padding: 0.8rem 2rem;
  color: var(--white);
  border: none;
  border-radius: 30px;
  cursor: pointer;
  font-size: 1.2rem;
  transition: all 0.3s ease;
  text-decoration: none;
  display: inline-block;
}

.btn-logout {
  background: linear-gradient(135deg, var(--pink), var(--pink-dark));
}

.btn-logout:hover {
  opacity: 0.9;
}

.btn-dashboard {
  background: linear-gradient(135deg, var(--blue1), var(--blue2));
}

.btn-dashboard:hover {
  opacity: 0.9;
}

@media(max-width:480px) {
  .profile-card1 {
    margin: 20px;
    padding: 1.5rem;
  }
  .profile-img {
    width: 100px;
    height: 100px;
    margin-top: 60px;
  }
  .stats div h3 {
    font-size: 1.2rem;
  }
  .stats div span {
    font-size: 0.85rem;
  }
  .btn-logout, .btn-dashboard {
    font-size: 1rem;
    padding: 0.6rem 1.2rem;
  }
}
</style>
</head>
<body>

<div class="profile-page">
    <div class="profile-card1">
        <img src="./assets/images/<?php echo htmlspecialchars($profile_image); ?>" alt="Profile Image" class="profile-img">
        <h2><?php echo htmlspecialchars($user['customer_name']); ?></h2>
        <p>Email: <?php echo htmlspecialchars($user['customer_email']); ?></p>
        <p>Phone: <?php echo htmlspecialchars($user['customer_phone'] ?? 'N/A'); ?></p>
        <p>Address: <?php echo htmlspecialchars($user['customer_address'] ?? 'N/A'); ?></p>

        <div class="stats">
            <div>
                <h3>65</h3>
                <span>Friends</span>
            </div>
            <div>
                <h3>20</h3>
                <span>Photos</span>
            </div>
            <div>
                <h3>21</h3>
                <span>Comments</span>
            </div>
        </div>

        <?php if ($user['role'] === 'admin'): ?>
            <a href="backend/index.php?dashboard=dashboard" target="_blank" class="btn-dashboard">Goto Dashboard</a>
        <?php endif; ?>

        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>

</body>
</html>
