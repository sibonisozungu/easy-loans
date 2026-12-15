<?php
// Minimal fake Google OAuth/OpenID server for local login testing. NOT for production.
// /authorize  -> redirects back with a code. Use ?mock_user=<key> to skip the account picker.
// /token      -> exchanges the code for an access token.
// /userinfo   -> returns the profile for the access token.

$users = [
    'newuser'    => ['sub' => 'g-1001', 'email' => 'new.google.user@example.com', 'email_verified' => true,  'given_name' => 'Nandi', 'family_name' => 'Google'],
    'applicant'  => ['sub' => 'g-1002', 'email' => 'applicant@easyloans.local',     'email_verified' => true,  'given_name' => 'Applicant', 'family_name' => 'Test'],
    'unverified' => ['sub' => 'g-1003', 'email' => 'unverified@example.com',      'email_verified' => false, 'given_name' => 'Una', 'family_name' => 'Verified'],
    'preregistered' => ['sub' => 'g-1004', 'email' => 'victim@example.com',       'email_verified' => true,  'given_name' => 'Vic', 'family_name' => 'Tim'],
    'admin'      => ['sub' => 'g-1005', 'email' => 'admin@easyloans.local',         'email_verified' => true,  'given_name' => 'Admin', 'family_name' => 'Test'],
];

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($path === '/authorize') {
    $redirect = $_GET['redirect_uri'] ?? '';
    $state = $_GET['state'] ?? '';
    $key = $_GET['mock_user'] ?? '';
    if ($key === '' || !isset($users[$key])) {
        header('Content-Type: text/html; charset=utf-8');
        echo '<h1>Mock Google: choose an account</h1><ul>';
        foreach ($users as $k => $u) {
            $q = http_build_query($_GET + []) . '&mock_user=' . $k;
            echo '<li><a href="/authorize?' . htmlspecialchars($q) . '">' . htmlspecialchars($u['email']) . '</a></li>';
        }
        echo '<li><a href="' . htmlspecialchars($redirect . '?error=access_denied&state=' . urlencode($state)) . '">Cancel</a></li></ul>';
        exit;
    }
    header('Location: ' . $redirect . '?' . http_build_query(['code' => 'code-' . $key, 'state' => $state]));
    exit;
}

header('Content-Type: application/json');

if ($path === '/token') {
    $code = $_POST['code'] ?? '';
    if (!str_starts_with($code, 'code-') || ($_POST['client_secret'] ?? '') !== 'mock-client-secret') {
        http_response_code(400);
        echo json_encode(['error' => 'invalid_grant']);
        exit;
    }
    echo json_encode(['access_token' => 'tok-' . substr($code, 5), 'token_type' => 'Bearer', 'expires_in' => 3600]);
    exit;
}

if ($path === '/userinfo') {
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $key = str_starts_with($auth, 'Bearer tok-') ? substr($auth, 11) : '';
    if (!isset($users[$key])) {
        http_response_code(401);
        echo json_encode(['error' => 'invalid_token']);
        exit;
    }
    $u = $users[$key];
    echo json_encode($u + ['name' => $u['given_name'] . ' ' . $u['family_name']]);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'not_found']);
