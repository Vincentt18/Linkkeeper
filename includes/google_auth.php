<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

function google_oauth_client(): Google\Client
{
    $clientId = getenv('GOOGLE_CLIENT_ID');
    $clientSecret = getenv('GOOGLE_CLIENT_SECRET');
    if ($clientId === false || $clientId === '' || $clientSecret === false || $clientSecret === '') {
        throw new RuntimeException('Google OAuth is not configured.');
    }

    $client = new Google\Client();
    $client->setClientId($clientId);
    $client->setClientSecret($clientSecret);
    $client->setRedirectUri(rtrim((string) getenv('APP_URL'), '/') . '/google-callback.php');
    $client->setScopes(['openid', 'email', 'profile']);
    return $client;
}

function google_oauth_authorization_url(
    Google\Client $client,
    string $state,
    string $nonce,
    string $codeVerifier
): string
{
    $client->setState($state);
    $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
    return $client->createAuthUrl(null, [
        'nonce' => $nonce,
        'code_challenge' => $codeChallenge,
        'code_challenge_method' => 'S256',
    ]);
}

function google_identity_from_token(Google\Client $client, string $idToken, string $expectedNonce): array
{
    $claims = $client->verifyIdToken($idToken);
    $audience = is_array($claims) ? ($claims['aud'] ?? null) : null;
    $clientId = $client->getClientId();
    $audienceMatches = is_string($audience)
        ? hash_equals($clientId, $audience)
        : (is_array($audience) && in_array($clientId, $audience, true));
    $authorizedParty = is_array($claims) ? ($claims['azp'] ?? null) : null;
    if (!is_array($claims)
        || !in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
        || !$audienceMatches
        || ($authorizedParty !== null
            && (!is_string($authorizedParty) || !hash_equals($clientId, $authorizedParty)))
        || (is_array($audience) && count($audience) > 1
            && (!is_string($authorizedParty) || !hash_equals($clientId, $authorizedParty)))
        || !is_string($claims['sub'] ?? null) || $claims['sub'] === '' || strlen($claims['sub']) > 255
        || !is_string($claims['email'] ?? null)
        || !in_array($claims['email_verified'] ?? false, [true, 'true'], true)
        || !is_string($claims['nonce'] ?? null)
        || !hash_equals($expectedNonce, $claims['nonce'])) {
        throw new UnexpectedValueException('Google returned an invalid identity token.');
    }

    $email = strtolower(trim($claims['email']));
    if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new UnexpectedValueException('Google returned an invalid email address.');
    }

    $name = is_string($claims['name'] ?? null) ? trim($claims['name']) : '';
    if ($name === '') {
        $name = strstr($email, '@', true) ?: $email;
    }

    return [
        'sub' => $claims['sub'],
        'email' => $email,
        'name' => mb_substr($name, 0, 100),
    ];
}

function google_user_for_identity(PDO $pdo, array $identity): array
{
    try {
        $pdo->beginTransaction();

        $findBySubject = $pdo->prepare(
            'SELECT id, name, email, role, session_version, google_sub
             FROM users
             WHERE google_sub = :google_sub
             LIMIT 1
             FOR UPDATE'
        );
        $findBySubject->execute(['google_sub' => $identity['sub']]);
        $user = $findBySubject->fetch();

        if (!$user) {
            $findByEmail = $pdo->prepare(
                'SELECT id, name, email, role, session_version, google_sub
                 FROM users
                 WHERE email = :email
                 LIMIT 1
                 FOR UPDATE'
            );
            $findByEmail->execute(['email' => $identity['email']]);
            $user = $findByEmail->fetch();

            if ($user) {
                if ($user['google_sub'] !== null && !hash_equals((string) $user['google_sub'], $identity['sub'])) {
                    throw new DomainException('This email is already linked to a different Google account.');
                }
                if ($user['google_sub'] === null) {
                    $link = $pdo->prepare('UPDATE users SET google_sub = :google_sub WHERE id = :id AND google_sub IS NULL');
                    $link->execute(['google_sub' => $identity['sub'], 'id' => $user['id']]);
                    if ($link->rowCount() !== 1) {
                        throw new RuntimeException('The Google account could not be linked.');
                    }
                    $user['google_sub'] = $identity['sub'];
                }
            } else {
                $create = $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, google_sub)
                     VALUES (:name, :email, :password_hash, :google_sub)'
                );
                $create->execute([
                    'name' => $identity['name'],
                    'email' => $identity['email'],
                    'password_hash' => hash_password(bin2hex(random_bytes(32))),
                    'google_sub' => $identity['sub'],
                ]);
                $user = [
                    'id' => (int) $pdo->lastInsertId(),
                    'name' => $identity['name'],
                    'email' => $identity['email'],
                    'role' => 'user',
                    'session_version' => 0,
                    'google_sub' => $identity['sub'],
                ];
            }
        }

        $pdo->commit();
        return $user;
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception->getCode() !== '23000') {
            throw $exception;
        }

        $find = $pdo->prepare(
            'SELECT id, name, email, role, session_version, google_sub
             FROM users
             WHERE google_sub = :google_sub
             LIMIT 1'
        );
        $find->execute(['google_sub' => $identity['sub']]);
        $user = $find->fetch();
        if ($user) {
            return $user;
        }
        throw new DomainException('This email is already linked to a different Google account.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
