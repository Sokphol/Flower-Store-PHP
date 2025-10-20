<?php
include_once('./database/db_config.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['customer_name']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['customer_email']);
    $phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);
    $address = mysqli_real_escape_string($conn, $_POST['customer_address']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Check if username exists
    $check_sql = "SELECT * FROM customers WHERE username = '$username' OR customer_email = '$email'";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        $error = "Username or email already exists!";
    } else {
        $sql = "INSERT INTO customers (customer_name, username, customer_email, customer_phone, customer_address, password) 
                VALUES ('$name', '$username', '$email', '$phone', '$address', '$password')";
        
        if (mysqli_query($conn, $sql)) {
            header('Location: login.php?registered=1');
            exit();
        } else {
            $error = "Registration failed: " . mysqli_error($conn);
        }
    }
}
?>

<!-- Similar HTML structure as login.php for registration form -->