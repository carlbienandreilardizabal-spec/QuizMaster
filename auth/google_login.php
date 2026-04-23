<?php
session_start();

$client_id    = '402746684376-90bvj92j2srgnccmv85jq1sof6eioh0v.apps.googleusercontent.com';
$redirect_uri = 'http://localhost/QuizMaster/auth/google_callback.php';

// Generate a random state token to prevent CSRF
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

$params = http_build_query([
    'client_id'             => $client_id,
    'redirect_uri'          => $redirect_uri,
    'response_type'         => 'code',
    'scope'                 => 'openid email profile',
    'access_type'           => 'online',
    'state'                 => $state,
    'prompt'                => 'select_account',
]);

header("Location: https://accounts.google.com/o/oauth2/v2/auth?" . $params);
exit();
?>