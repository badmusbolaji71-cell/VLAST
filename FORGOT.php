<?php
session_start();
$connection = new mysqli("localhost", "root", "", "social_media");
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['submit'])){
    $emailtogetotp = $_POST['email'];
    $_SESSION['email'] = $emailtogetotp;
    $select = mysqli_fetch_assoc(mysqli_query($connection,"SELECT email FROM user_details"));
  
   
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <center>Enter email to receive OTP</center>
    <form action="" method="post">
    <input type="email" name="email" id="">
    <input type="submit" value="submit" name = "submit">
    </form>
   

</body>
</html>
