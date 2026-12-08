<?php
declare(strict_types=1);

function normalize_tag_names(mixed $value): array
{
    if (is_string($value)) {
        $value = preg_split('/[,\n]+/', $value) ?: [];
    }
    if (!is_array($value)) {
        throw new InvalidArgumentException('Tags must be a list of names.');
    }

    $tags = [];
    foreach ($value as $tag) {
        if (!is_string($tag)) {
            throw new InvalidArgumentException('Each tag name must be text.');
        }
        $tag = trim($tag);
        if ($tag === '') continue;
        if (mb_strlen($tag) > 50) {
            throw new InvalidArgumentException('Tag names must be 50 characters or fewer.');
        }
        $tags[mb_strtolower($tag)] = $tag;
    }
    return array_values($tags);
}

function save_link_tags(PDO $pdo, int $userId, int $linkId, array $tags): void
{
    $pdo->prepare('DELETE FROM link_tags WHERE link_id = :link')->execute(['link' => $linkId]);
    $insertTag = $pdo->prepare(
        'INSERT INTO tags (user_id, name) VALUES (:user, :name)
         ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
    );
    $findTag = $pdo->prepare('SELECT id FROM tags WHERE user_id = :user AND name = :name');
    $map = $pdo->prepare('INSERT INTO link_tags (link_id, tag_id) VALUES (:link, :tag)');

    foreach (normalize_tag_names($tags) as $tagName) {
        $insertTag->execute(['user' => $userId, 'name' => $tagName]);
        $findTag->execute(['user' => $userId, 'name' => $tagName]);
        $tagId = $findTag->fetchColumn();
        if ($tagId === false) throw new RuntimeException('The tag could not be saved.');
        $map->execute(['link' => $linkId, 'tag' => $tagId]);
    }
}
