<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
Dotenv\Dotenv::createUnsafeImmutable(dirname(__DIR__))->safeLoad();

header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' https: data:; font-src 'self'; connect-src 'self'; form-action 'self' https://accounts.google.com; base-uri 'self'; frame-ancestors 'none'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
$appUrl = getenv('APP_URL');
$appUrlScheme = is_string($appUrl) ? parse_url($appUrl, PHP_URL_SCHEME) : false;
$appUrlHost = is_string($appUrl) ? parse_url($appUrl, PHP_URL_HOST) : false;
if (!is_string($appUrl) || filter_var($appUrl, FILTER_VALIDATE_URL) === false
    || !in_array(strtolower((string) $appUrlScheme), ['http', 'https'], true)
    || !is_string($appUrlHost) || $appUrlHost === '') {
    error_log('Missing or invalid required application environment variable: APP_URL');
    http_response_code(500);
    exit('Application configuration is incomplete.');
}
$serverHttps = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
$isHttps = ($serverHttps !== '' && $serverHttps !== 'off' && $serverHttps !== '0')
    || strtolower((string) getenv('APP_HTTPS')) === 'on';
if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../config/database.php';
