<?php
declare(strict_types=1);

function find_owned_link(PDO $pdo, int $userId, int $linkId): ?array
{
    $stmt = $pdo->prepare('SELECT id, url, title FROM links WHERE id = :id AND user_id = :user LIMIT 1');
    $stmt->execute(['id' => $linkId, 'user' => $userId]);
    $link = $stmt->fetch();
    return $link ?: null;
}

function find_duplicate_link(PDO $pdo, int $userId, string $url, ?int $categoryId, int $excludeId = 0): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, title FROM links
         WHERE user_id = :user AND BINARY url = BINARY :url
           AND category_id <=> :category AND id <> :exclude
         LIMIT 1'
    );
    $stmt->execute([
        'user' => $userId,
        'url' => $url,
        'category' => $categoryId,
        'exclude' => $excludeId,
    ]);
    $link = $stmt->fetch();
    return $link ?: null;
}
