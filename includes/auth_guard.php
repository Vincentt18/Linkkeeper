<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function require_auth(): int
{
    global $pdo;
    if (empty($_SESSION['user_id'])) {
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            json_response(['error' => 'Authentication required.'], 401);
        }
        header('Location: login.php');
        exit;
    }

    $userId = (int) $_SESSION['user_id'];
    $stmt = $pdo->prepare('SELECT name, role, session_version FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch();
    if (!$user || !isset($_SESSION['session_version']) || (int) $_SESSION['session_version'] !== (int) $user['session_version']) {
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
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            json_response(['error' => 'Your session has expired. Please sign in again.'], 401);
        }
        header('Location: login.php');
        exit;
    }
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
    return $userId;
}

function require_admin(): int
{
    $userId = require_auth();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Forbidden.');
    }
    return $userId;
}
