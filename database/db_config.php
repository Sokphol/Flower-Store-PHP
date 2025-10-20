<?php

  $host = 'localhost:3306';
  $user = 'root';
  $pwd = 'Spl@$19285';

  $conn = mysqli_connect($host, $user, $pwd);

  if (!$conn) {
      die("Connection failed: " . mysqli_connect_error());
      exit();
  }
   
  mysqli_select_db($conn, 'flowerstore') or die("Database selection failed: " . mysqli_error($conn));

?>