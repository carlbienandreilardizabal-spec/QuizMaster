<?php
// edit_teacher_profile.php — place this file in /auth/ folder
session_start();
include("../config/db.php");

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "teacher"){
    header("Location: ../auth/login.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header("Location: ../teacher/dashboard.php");
    exit();
}

$teacher_id = intval($_SESSION['user']['id']);
$name       = trim($conn->real_escape_string($_POST['name'] ?? ''));
$email      = trim($conn->real_escape_string($_POST['email'] ?? ''));
$password   = $_POST['new_password'] ?? '';

// ── Validate ───────────────────────────────────────────────────────────────
if(empty($name)){
    $_SESSION['profile_msg'] = ['type' => 'error', 'text' => '⚠️ Name cannot be empty.'];
    header("Location: ../teacher/dashboard.php"); exit();
}

if(!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)){
    $_SESSION['profile_msg'] = ['type' => 'error', 'text' => '⚠️ Please enter a valid email address.'];
    header("Location: ../teacher/dashboard.php"); exit();
}

// Check email not taken by another user
$dup = $conn->query("SELECT id FROM users WHERE email='$email' AND id != $teacher_id");
if($dup && $dup->num_rows > 0){
    $_SESSION['profile_msg'] = ['type' => 'error', 'text' => '⚠️ That email is already in use by another account.'];
    header("Location: ../teacher/dashboard.php"); exit();
}

if(!empty($password)){
    if(strlen($password) < 6){
        $_SESSION['profile_msg'] = ['type' => 'error', 'text' => '⚠️ Password must be at least 6 characters.'];
        header("Location: ../teacher/dashboard.php"); exit();
    }
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $conn->query("UPDATE users SET name='$name', email='$email', password='$hashed' WHERE id=$teacher_id");
} else {
    $conn->query("UPDATE users SET name='$name', email='$email' WHERE id=$teacher_id");
}

// Update session immediately
$_SESSION['user']['name']  = $name;
$_SESSION['user']['email'] = $email;

$_SESSION['profile_msg'] = ['type' => 'success', 'text' => '✅ Profile updated successfully!'];
header("Location: ../teacher/dashboard.php");
exit();
?>