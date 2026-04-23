// toggle_privacy.php
<?php
session_start();
include("../config/db.php");


if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "student"){
    exit("Not logged in");
}

$student_id = $_SESSION['user']['id'];

// Fetch current privacy
$current = $conn->query("SELECT hide_name FROM users WHERE id=$student_id")->fetch_assoc()['hide_name'];

// Toggle value
$newValue = ($current == 1) ? 0 : 1;

$conn->query("UPDATE users SET hide_name = $newValue WHERE id=$student_id");

// Redirect back to dashboard or send JSON for AJAX
header("Location: home.php");
exit();