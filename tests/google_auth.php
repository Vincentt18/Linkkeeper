<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/google_auth.php';

function google_auth_expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expect_invalid_google_identity(Google\Client $client, string $nonce): void
{
    try {
        google_identity_from_token($client, 'test-token', $nonce);
    } catch (UnexpectedValueException) {
        return;
    }
    throw new RuntimeException('Invalid Google identity claims were accepted.');
}

final class GoogleAuthTestClient extends Google\Client
{
    public array $claims = [];

    public function verifyIdToken($idToken = null)
    {
        return $this->claims;
    }
}

putenv('APP_URL=https://links.example.com');
putenv('GOOGLE_CLIENT_ID=google-auth-test-client');
putenv('GOOGLE_CLIENT_SECRET=google-auth-test-secret');

$state = bin2hex(random_bytes(32));
$nonce = bin2hex(random_bytes(32));
$codeVerifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
$client = google_oauth_client();
$authorizationUrl = google_oauth_authorization_url($client, $state, $nonce, $codeVerifier);
parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $query);
$expectedChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
google_auth_expect(($query['state'] ?? '') === $state, 'The authorization URL should include the session state.');
google_auth_expect(($query['nonce'] ?? '') === $nonce, 'The authorization URL should include the OIDC nonce.');
google_auth_expect(($query['code_challenge'] ?? '') === $expectedChallenge, 'The authorization URL should include the PKCE challenge.');
google_auth_expect(($query['code_challenge_method'] ?? '') === 'S256', 'The authorization URL should use S256 PKCE.');
google_auth_expect(
    ($query['redirect_uri'] ?? '') === 'https://links.example.com/google-callback.php',
    'The authorization URL should use the configured callback.'
);

$testClient = new GoogleAuthTestClient();
$testClient->setClientId('google-auth-test-client');
$validClaims = [
    'iss' => 'https://accounts.google.com',
    'aud' => 'google-auth-test-client',
    'sub' => 'google-user-123',
    'email' => 'Test.User@example.com',
    'email_verified' => true,
    'nonce' => $nonce,
    'name' => 'Test User',
];
$testClient->claims = $validClaims;
$identity = google_identity_from_token($testClient, 'test-token', $nonce);
google_auth_expect($identity['email'] === 'test.user@example.com', 'Verified email addresses should be normalized.');
google_auth_expect($identity['sub'] === 'google-user-123', 'The stable Google subject should be retained.');

$invalidCases = [
    ['aud' => 'another-client'],
    ['nonce' => 'another-nonce'],
    ['email_verified' => false],
    ['azp' => 'another-client'],
    ['aud' => null],
];
foreach ($invalidCases as $override) {
    $testClient->claims = array_replace($validClaims, $override);
    expect_invalid_google_identity($testClient, $nonce);
}

echo "Google authentication checks passed.\n";
