<?php
declare(strict_types=1);
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/tags.php';

function export_bookmark_data(PDO $pdo, int $userId): array
{
    $categories = $pdo->prepare('SELECT DISTINCT name FROM categories WHERE user_id = :user ORDER BY name');
    $categories->execute(['user' => $userId]);

    $stmt = $pdo->prepare(
        'SELECT l.url, l.title, l.description, l.favicon_url, l.is_favorite, l.created_at, c.name AS category,
            (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR \',\')
             FROM link_tags lt JOIN tags t ON t.id = lt.tag_id
             WHERE lt.link_id = l.id AND t.user_id = l.user_id) AS tags
         FROM links l
         LEFT JOIN categories c ON c.id = l.category_id AND c.user_id = l.user_id
         WHERE l.user_id = :user
         ORDER BY l.created_at DESC, l.id DESC'
    );
    $stmt->execute(['user' => $userId]);
    $links = $stmt->fetchAll();
    foreach ($links as &$link) {
        $link['is_favorite'] = (bool) $link['is_favorite'];
        $link['tags'] = $link['tags'] ? explode(',', $link['tags']) : [];
    }
    unset($link);

    return ['categories' => array_column($categories->fetchAll(), 'name'), 'links' => $links];
}

function append_netscape_link(string &$html, array $link): void
{
    $timestamp = strtotime((string) $link['created_at'] . ' UTC') ?: time();
    $tagAttribute = implode(',', $link['tags']);
    $html .= '<DT><A HREF="' . h((string) $link['url'])
        . '" ADD_DATE="' . $timestamp
        . '" TAGS="' . h($tagAttribute)
        . '" DATA-LINKKEEPER-FAVORITE="' . (!empty($link['is_favorite']) ? '1' : '0')
        . '" DATA-LINKKEEPER-FAVICON="' . h((string) ($link['favicon_url'] ?? ''))
        . '">' . h((string) $link['title']) . '</A></DT>' . "\n";
    if (!empty($link['description'])) {
        $html .= '<DD>' . h((string) $link['description']) . '</DD>' . "\n";
    }
}

function import_category(PDO $pdo, int $userId, ?string $name): ?int
{
    if ($name === null || trim($name) === '') {
        return null;
    }
    $name = trim($name);
    if (mb_strlen($name) > 100) {
        throw new InvalidArgumentException('Collection names must be 100 characters or fewer.');
    }
    $find = $pdo->prepare('SELECT id FROM categories WHERE user_id = :user AND name = :name LIMIT 1');
    $find->execute(['user' => $userId, 'name' => $name]);
    $id = $find->fetchColumn();
    if ($id) return (int) $id;

    $insert = $pdo->prepare('INSERT INTO categories (user_id, name) VALUES (:user, :name)');
    try {
        $insert->execute(['user' => $userId, 'name' => $name]);
        return (int) $pdo->lastInsertId();
    } catch (PDOException $exception) {
        if ($exception->getCode() !== '23000') throw $exception;
        $find->execute(['user' => $userId, 'name' => $name]);
        $id = $find->fetchColumn();
        if (!$id) throw $exception;
        return (int) $id;
    }
}

function netscape_bookmarks(string $contents): array
{
    $previous = libxml_use_internal_errors(true);
    try {
        $document = new DOMDocument('1.0', 'UTF-8');
        if (!$document->loadHTML('<?xml encoding="UTF-8">' . $contents, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT)) {
            throw new InvalidArgumentException('The HTML bookmark file could not be parsed.');
        }
        $root = $document->getElementsByTagName('dl')->item(0);
        if (!$root instanceof DOMElement) {
            throw new InvalidArgumentException('The file contains no Netscape bookmarks.');
        }
        $items = [];
        $categories = [];
        $walk = static function (DOMElement $list, ?string $category) use (&$walk, &$items, &$categories): void {
            for ($node = $list->firstElementChild; $node !== null; $node = $node->nextElementSibling) {
                if (strtolower($node->tagName) !== 'dt') continue;
                $heading = $node->getElementsByTagName('h3')->item(0);
                if ($heading instanceof DOMElement) {
                    $folderName = trim($heading->textContent);
                    $folder = $category !== null && $folderName !== ''
                        ? $category . ' / ' . $folderName
                        : ($folderName !== '' ? $folderName : $category);
                    if ($folder !== null) $categories[$folder] = true;
                    $nested = $node->getElementsByTagName('dl')->item(0);
                    if (!$nested instanceof DOMElement) {
                        for ($sibling = $node->nextElementSibling; $sibling !== null; $sibling = $sibling->nextElementSibling) {
                            if (strtolower($sibling->tagName) === 'dt') break;
                            if (strtolower($sibling->tagName) === 'dl') {
                                $nested = $sibling;
                                break;
                            }
                        }
                    }
                    if ($nested instanceof DOMElement) $walk($nested, $folder);
                    continue;
                }

                $anchor = $node->getElementsByTagName('a')->item(0);
                if (!$anchor instanceof DOMElement) continue;
                $description = '';
                for ($sibling = $node->nextElementSibling; $sibling !== null; $sibling = $sibling->nextElementSibling) {
                    if (strtolower($sibling->tagName) === 'dt') break;
                    if (strtolower($sibling->tagName) === 'dd') {
                        $description = trim($sibling->textContent);
                        break;
                    }
                }
                $items[] = [
                    'url' => $anchor->getAttribute('href'),
                    'title' => trim($anchor->textContent),
                    'description' => $description,
                    'favicon_url' => $anchor->getAttribute('data-linkkeeper-favicon') ?: null,
                    'category' => $category,
                    'tags' => preg_split('/\s*,\s*/', $anchor->getAttribute('tags'), -1, PREG_SPLIT_NO_EMPTY) ?: [],
                    'is_favorite' => $anchor->getAttribute('data-linkkeeper-favorite') === '1',
                    'created_at' => ctype_digit($anchor->getAttribute('add_date'))
                        ? gmdate('Y-m-d H:i:s', (int) $anchor->getAttribute('add_date'))
                        : null,
                ];
            }
        };
        $walk($root, null);
        if (!$items && !$categories) throw new InvalidArgumentException('The file contains no Netscape bookmarks.');
        return ['links' => $items, 'categories' => array_keys($categories)];
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}
