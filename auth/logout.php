<?php
session_start();

// Destroy session completely
$_SESSION = [];
session_destroy();

// Prevent browser from caching — so back button won't restore a logged-in page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

header("Location: login.php");
exit();
?>