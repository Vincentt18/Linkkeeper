<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method !== 'POST') {
        require_method(['POST']);
    }
    verify_csrf();
    $data = request_data();
    $action = (string) ($data['action'] ?? '');

    if ($action === 'register') {
        enforce_rate_limit($pdo, 'register-ip', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 5, 3600);
        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
            json_response(['error' => 'Enter a name, valid email, and password with at least 10 characters.'], 422);
        }
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash)
             VALUES (:name, :email, :password)'
        );
        try {
            $stmt->execute(['name' => $name, 'email' => $email, 'password' => hash_password($password)]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                json_response(['ok' => true, 'message' => 'If registration is available for that email, you can now sign in.'], 202);
            }
            throw $exception;
        }
        json_response(['ok' => true, 'message' => 'If registration is available for that email, you can now sign in.'], 202);
    }

    if ($action === 'login') {
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $emailIdentifier = mb_substr($email, 0, 255);
        $password = (string) ($data['password'] ?? '');
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        enforce_rate_limit($pdo, 'login-ip', $ip, 20, 900);
        if ($emailIdentifier !== '') {
            enforce_rate_limit($pdo, 'login-ip-email', $ip . "\0" . $emailIdentifier, 8, 900);
            enforce_rate_limit($pdo, 'login-email', $emailIdentifier, 40, 900);
        }
        $stmt = $pdo->prepare(
            'SELECT id, name, email, password_hash, role, session_version
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        if (!$user || !verify_password($password, $user['password_hash'])) {
            json_response(['error' => 'Email or password is incorrect.'], 401);
        }
        if ($emailIdentifier !== '') {
            clear_rate_limit($pdo, 'login-ip-email', $ip . "\0" . $emailIdentifier);
            clear_rate_limit($pdo, 'login-email', $emailIdentifier);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['session_version'] = (int) $user['session_version'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        json_response(['ok' => true, 'redirect' => 'dashboard.php']);
    }

    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'secure' => $params['secure'],
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
        json_response(['ok' => true, 'redirect' => 'index.php']);
    }

    if ($action === 'request_reset') {
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        enforce_rate_limit($pdo, 'reset-request-ip', $ip, 5, 3600);
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            enforce_rate_limit($pdo, 'reset-request-email', $email, 3, 3600);
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $update = $pdo->prepare(
                    'UPDATE users
                     SET reset_token_hash = :hash,
                         reset_expires_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR)
                     WHERE id = :id'
                );
                $update->execute(['hash' => hash('sha256', $token), 'id' => $user['id']]);
                $base = rtrim((string) (getenv('APP_URL') ?: 'http://localhost'), '/');
                $resetUrl = $base . '/reset-password.php?token=' . rawurlencode($token);
                $sent = mail($email, 'Linkkeeper password reset', "Use this link within one hour to reset your password:\n\n" . $resetUrl);
                if (!$sent) {
                    error_log('Password reset email could not be sent for user id ' . (int) $user['id']);
                }
            }
        }
        json_response(['ok' => true, 'message' => 'If that email is registered, a reset link will be sent.']);
    }

    if ($action === 'reset_password') {
        $token = (string) ($data['token'] ?? '');
        $password = (string) ($data['password'] ?? '');
        enforce_rate_limit($pdo, 'reset-submit-ip', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 20, 3600);
        if (strlen($password) < 10 || strlen($token) !== 64 || !ctype_xdigit($token)) {
            json_response(['error' => 'A valid reset token and password of at least 10 characters are required.'], 422);
        }
        $tokenHash = hash('sha256', $token);
        $lookup = $pdo->prepare(
            'SELECT id
             FROM users
             WHERE reset_token_hash = :token_hash
               AND reset_expires_at > UTC_TIMESTAMP()
             LIMIT 1'
        );
        $lookup->execute(['token_hash' => $tokenHash]);
        $userId = $lookup->fetchColumn();
        if (!$userId) {
            json_response(['error' => 'This reset link is invalid or has expired.'], 400);
        }
        $stmt = $pdo->prepare(
            'UPDATE users
             SET password_hash = :password,
                 session_version = session_version + 1,
                 reset_token_hash = NULL,
                 reset_expires_at = NULL
             WHERE id = :id
               AND reset_token_hash = :token_hash
               AND reset_expires_at > UTC_TIMESTAMP()'
        );
        $stmt->execute([
            'password' => hash_password($password),
            'id' => $userId,
            'token_hash' => $tokenHash,
        ]);
        if ($stmt->rowCount() !== 1) {
            json_response(['error' => 'This reset link is invalid or has expired.'], 400);
        }
        json_response(['ok' => true, 'message' => 'Password updated. You can now sign in.']);
    }
    json_response(['error' => 'Unknown authentication action.'], 400);
} catch (InvalidArgumentException $exception) {
    json_response(['error' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('Authentication request failed: ' . $exception->getMessage());
    json_response(['error' => 'The request could not be completed.'], 500);
}
