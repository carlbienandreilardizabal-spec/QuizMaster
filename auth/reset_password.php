<?php
session_start();
include("../config/db.php");

$error="";
$success="";

if(!isset($_GET['token'])){
die("Invalid link.");
}

$token=$_GET['token'];

$stmt = $conn->prepare("SELECT id FROM users WHERE reset_token=? AND reset_expire > NOW()");
$stmt->bind_param("s",$token);
$stmt->execute();
$result=$stmt->get_result();

if($result->num_rows==0){
die("Token expired or invalid.");
}

$user=$result->fetch_assoc();

if(isset($_POST['reset_password'])){

$new = $_POST['password'];
$confirm = $_POST['confirm'];

if(strlen($new)<6){
$error="Password must be at least 6 characters.";

}elseif($new!=$confirm){
$error="Passwords do not match.";

}else{

$hash=password_hash($new,PASSWORD_DEFAULT);

$stmt=$conn->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expire=NULL WHERE id=?");
$stmt->bind_param("si",$hash,$user['id']);
$stmt->execute();

$success="✅ Password updated successfully.";

}

}

include("../includes/header.php");
?>

<form method="POST">

<input type="password" name="password" placeholder="New Password" required>

<input type="password" name="confirm" placeholder="Confirm Password" required>

<button name="reset_password">Reset Password</button>

</form>