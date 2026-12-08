<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
$userId = require_auth();

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        $stmt = $pdo->prepare('SELECT c.id, c.name, c.is_public, c.share_token, COUNT(l.id) AS link_count FROM categories c LEFT JOIN links l ON l.category_id = c.id AND l.user_id = c.user_id WHERE c.user_id = :user GROUP BY c.id ORDER BY c.name');
        $stmt->execute(['user' => $userId]);
        json_response(['categories' => $stmt->fetchAll()]);
    }
    if (!in_array($method, ['POST', 'PATCH', 'DELETE'], true)) require_method(['GET', 'POST', 'PATCH', 'DELETE']);
    verify_csrf();
    $data = request_data();
    if ($method === 'POST') {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) json_response(['error' => 'Category name is required (100 characters maximum).'], 422);
        $pdo->prepare('INSERT INTO categories (user_id, name) VALUES (:user, :name)')->execute(['user' => $userId, 'name' => $name]);
        json_response(['ok' => true, 'id' => (int) $pdo->lastInsertId()], 201);
    }
    $id = (int) ($data['id'] ?? $_GET['id'] ?? 0);
    $check = $pdo->prepare('SELECT id, is_public, share_token FROM categories WHERE id = :id AND user_id = :user');
    $check->execute(['id' => $id, 'user' => $userId]);
    $category = $check->fetch();
    if (!$category) json_response(['error' => 'Category not found.'], 404);
    if ($method === 'DELETE') {
        $pdo->prepare('DELETE FROM categories WHERE id = :id AND user_id = :user')->execute(['id' => $id, 'user' => $userId]);
        json_response(['ok' => true]);
    }
    if (array_key_exists('is_public', $data)) {
        $public = !empty($data['is_public']);
        $token = $public
            ? ((bool) $category['is_public'] && is_string($category['share_token']) ? $category['share_token'] : bin2hex(random_bytes(32)))
            : null;
        $stmt = $pdo->prepare('UPDATE categories SET is_public = :public, share_token = :token WHERE id = :id AND user_id = :user');
        $stmt->execute(['public' => $public ? 1 : 0, 'token' => $token, 'id' => $id, 'user' => $userId]);
        json_response(['ok' => true, 'share_token' => $token]);
    }
    $name = trim((string) ($data['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 100) json_response(['error' => 'Category name is required (100 characters maximum).'], 422);
    $pdo->prepare('UPDATE categories SET name = :name WHERE id = :id AND user_id = :user')->execute(['name' => $name, 'id' => $id, 'user' => $userId]);
    json_response(['ok' => true]);
} catch (Throwable $exception) {
    error_log('Categories API failed: ' . $exception->getMessage());
    json_response(['error' => 'The category request could not be completed.'], 500);
}
