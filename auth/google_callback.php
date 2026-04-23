<?php
session_start();
include("../config/db.php");

$clientID = getenv("GOOGLE_CLIENT_ID"); 
$clientSecret = getenv("GOOGLE_CLIENT_SECRET"); 
$redirect_uri = getenv("GOOGLE_REDIRECT_URI");
// ── CSRF check ────────────────────────────────────────────────────────────
if (!isset($_GET['state']) || $_GET['state'] !== $_SESSION['oauth_state']) {
    die("❌ Invalid state. Possible CSRF attack.");
}
unset($_SESSION['oauth_state']);

// ── Check for error from Google ───────────────────────────────────────────
if (isset($_GET['error'])) {
    header("Location: login.php?error=" . urlencode($_GET['error']));
    exit();
}

// ── Exchange code for access token ───────────────────────────────────────
$code = $_GET['code'];

$token_response = file_get_contents('https://oauth2.googleapis.com/token', false, stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query([
            'code'          => $code,
            'client_id'     => $clientID,
            'client_secret' => $clientSecret,
            'redirect_uri'  => $redirect_uri,
            'grant_type'    => 'authorization_code',
        ]),
        'ignore_errors' => true,
    ]
]));

$token_data = json_decode($token_response, true);

if (!isset($token_data['access_token'])) {
    header("Location: login.php?error=token_failed");
    exit();
}

// ── Get user info from Google ─────────────────────────────────────────────
$user_response = file_get_contents('https://www.googleapis.com/oauth2/v3/userinfo', false, stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => "Authorization: Bearer " . $token_data['access_token'] . "\r\n",
        'ignore_errors' => true,
    ]
]));

$google_user = json_decode($user_response, true);

if (!isset($google_user['email'])) {
    header("Location: login.php?error=userinfo_failed");
    exit();
}

$google_id = $conn->real_escape_string($google_user['sub']);
$email     = $conn->real_escape_string($google_user['email']);
$name      = $conn->real_escape_string($google_user['name'] ?? $google_user['email']);

// ── Check if user exists by google_id ────────────────────────────────────
$stmt = $conn->prepare("SELECT id, email, role FROM users WHERE google_id = ?");
$stmt->bind_param("s", $google_id);
$stmt->execute();
$result = $stmt->get_result();
$user   = $result->fetch_assoc();

// ── If not found by google_id, check by email ────────────────────────────
if (!$user) {
    $stmt2 = $conn->prepare("SELECT id, email, role FROM users WHERE email = ?");
    $stmt2->bind_param("s", $email);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    $user    = $result2->fetch_assoc();

    if ($user) {
        // Link existing account to Google
        $upd = $conn->prepare("UPDATE users SET google_id = ? WHERE id = ?");
        $upd->bind_param("si", $google_id, $user['id']);
        $upd->execute();
    }
}

// ── Existing user — log them in directly ─────────────────────────────────
if ($user) {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => $user['id'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];
    header($user['role'] === 'teacher'
        ? "Location: ../teacher/dashboard.php"
        : "Location: ../student/home.php");
    exit();
}

// ── New user — save Google info in session and go to role selection ───────
$_SESSION['google_pending'] = [
    'google_id' => $google_user['sub'],
    'email'     => $google_user['email'],
    'name'      => $google_user['name'] ?? $google_user['email'],
];

header("Location: google_role.php");
exit();
?>