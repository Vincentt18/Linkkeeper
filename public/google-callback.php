<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/google_auth.php';

function google_callback_error(string $message): never
{
    $_SESSION['google_auth_error'] = $message;
    header('Location: login.php');
    exit;
}

try {
    require_method(['GET']);
    $pending = $_SESSION['google_oauth'] ?? null;
    unset($_SESSION['google_oauth']);
    if (!is_array($pending)
        || !is_string($pending['state'] ?? null)
        || !is_string($pending['nonce'] ?? null)
        || !is_string($pending['code_verifier'] ?? null)
        || !is_int($pending['created_at'] ?? null)
        || $pending['created_at'] < time() - 600
        || !is_string($_GET['state'] ?? null)
        || !hash_equals($pending['state'], $_GET['state'])) {
        google_callback_error('Google sign-in could not be verified. Please try again.');
    }
    if (isset($_GET['error'])) {
        google_callback_error('Google sign-in was cancelled or denied.');
    }
    if (!is_string($_GET['code'] ?? null) || $_GET['code'] === '') {
        google_callback_error('Google sign-in did not return an authorization code.');
    }

    $client = google_oauth_client();
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code'], $pending['code_verifier']);
    if (!is_array($token) || isset($token['error']) || !is_string($token['id_token'] ?? null)) {
        throw new RuntimeException('Google token exchange failed.');
    }
    $identity = google_identity_from_token($client, $token['id_token'], $pending['nonce']);
    $user = google_user_for_identity($pdo, $identity);

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['session_version'] = (int) $user['session_version'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    unset($_SESSION['google_auth_error']);

    header('Location: dashboard.php');
    exit;
} catch (DomainException $exception) {
    google_callback_error($exception->getMessage());
} catch (Throwable $exception) {
    error_log('Google sign-in callback failed: ' . get_class($exception), 4);
    google_callback_error('Google sign-in could not be completed. Please try again.');
}
