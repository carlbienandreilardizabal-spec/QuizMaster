<?php
// edit_profile.php — place this file in /student/ folder
session_start();
include("../config/db.php");

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "student"){
    header("Location: ../auth/login.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header("Location: home.php");
    exit();
}

$student_id = intval($_SESSION['user']['id']);
$name       = trim($conn->real_escape_string($_POST['name'] ?? ''));
$email      = trim($conn->real_escape_string($_POST['email'] ?? ''));
$password   = $_POST['new_password'] ?? '';

if(empty($name)){
    $_SESSION['profile_msg'] = "⚠️ Name cannot be empty.";
    header("Location: home.php"); exit();
}

if(!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)){
    $_SESSION['profile_msg'] = "⚠️ Please enter a valid email address.";
    header("Location: home.php"); exit();
}

$dup = $conn->query("SELECT id FROM users WHERE email='$email' AND id != $student_id");
if($dup && $dup->num_rows > 0){
    $_SESSION['profile_msg'] = "⚠️ That email is already in use.";
    header("Location: home.php"); exit();
}

if(!empty($password)){
    if(strlen($password) < 6){
        $_SESSION['profile_msg'] = "⚠️ Password must be at least 6 characters.";
        header("Location: home.php"); exit();
    }
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $conn->query("UPDATE users SET name='$name', email='$email', password='$hashed' WHERE id=$student_id");
} else {
    $conn->query("UPDATE users SET name='$name', email='$email' WHERE id=$student_id");
}

$_SESSION['user']['name']  = $name;
$_SESSION['user']['email'] = $email;
$_SESSION['profile_msg']   = "✅ Profile updated successfully!";

header("Location: home.php");
exit();
?>