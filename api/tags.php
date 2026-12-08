<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
$userId = require_auth();

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        $stmt = $pdo->prepare('SELECT t.name, COUNT(lt.link_id) AS link_count FROM tags t LEFT JOIN link_tags lt ON lt.tag_id = t.id WHERE t.user_id = :user GROUP BY t.id ORDER BY t.name');
        $stmt->execute(['user' => $userId]);
        json_response(['tags' => $stmt->fetchAll()]);
    }
    if ($method !== 'DELETE') require_method(['GET', 'DELETE']);
    verify_csrf();
    if (($_GET['unused'] ?? '') === '1') {
        $stmt = $pdo->prepare('DELETE FROM tags WHERE user_id = :user AND NOT EXISTS (SELECT 1 FROM link_tags WHERE tag_id = tags.id)');
        $stmt->execute(['user' => $userId]);
        json_response(['ok' => true, 'removed' => $stmt->rowCount()]);
    }
    $name = trim((string) ($_GET['name'] ?? ''));
    if ($name === '') json_response(['error' => 'Tag name is required.'], 422);
    $stmt = $pdo->prepare('DELETE FROM tags WHERE user_id = :user AND name = :name AND NOT EXISTS (SELECT 1 FROM link_tags WHERE tag_id = tags.id)');
    $stmt->execute(['user' => $userId, 'name' => $name]);
    json_response(['ok' => true, 'removed' => $stmt->rowCount()]);
} catch (Throwable $exception) {
    error_log('Tags API failed: ' . $exception->getMessage());
    json_response(['error' => 'The tags request could not be completed.'], 500);
}
