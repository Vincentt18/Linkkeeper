<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/google_auth.php';

try {
    require_method(['POST']);
    verify_csrf();
    if (!empty($_SESSION['user_id'])) {
        header('Location: dashboard.php');
        exit;
    }

    $client = google_oauth_client();
    $state = bin2hex(random_bytes(32));
    $nonce = bin2hex(random_bytes(32));
    $codeVerifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $_SESSION['google_oauth'] = [
        'state' => $state,
        'nonce' => $nonce,
        'code_verifier' => $codeVerifier,
        'created_at' => time(),
    ];

    header('Cache-Control: no-store');
    header('Location: ' . google_oauth_authorization_url($client, $state, $nonce, $codeVerifier), true, 303);
    exit;
} catch (Throwable $exception) {
    error_log('Google sign-in initiation failed: ' . get_class($exception), 4);
    $_SESSION['google_auth_error'] = 'Google sign-in is currently unavailable. Try again or use your email and password.';
    header('Location: login.php');
    exit;
}
