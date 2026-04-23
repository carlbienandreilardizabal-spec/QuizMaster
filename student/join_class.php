<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "student"){
    header("Location: ../auth/login.php");
    exit();
}

if(isset($_POST['class_code'])){
    $code = strtoupper(substr($conn->real_escape_string($_POST['class_code']), 0, 6));
    $student_id = $_SESSION['user']['id'];

    // Check if class exists
    $class = $conn->query("SELECT * FROM classes WHERE class_code='$code'");

    if($class && $class->num_rows > 0){
        $class_data = $class->fetch_assoc();
        $class_id = $class_data['id'];

        // Check if already joined
        $exists = $conn->query("SELECT * FROM class_students WHERE class_id=$class_id AND student_id=$student_id");
        if($exists->num_rows == 0){
            $conn->query("INSERT INTO class_students (class_id, student_id) VALUES ($class_id, $student_id)");
            $_SESSION['msg'] = "✅ Joined class successfully!";
        } else {
            $_SESSION['msg'] = "⚠️ You already joined this class.";
        }
    } else {
        $_SESSION['msg'] = "❌ Invalid class code.";
    }
}

header("Location: home.php");
exit();