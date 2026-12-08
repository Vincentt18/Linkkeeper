<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/links.php';
require_once __DIR__ . '/../includes/tags.php';
$userId = require_auth();

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        if (($_GET['stats'] ?? '') === '1') {
            $stats = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(is_favorite), 0) AS favorites FROM links WHERE user_id = :user');
            $stats->execute(['user' => $userId]);
            $counts = $stats->fetch();
            json_response(['total' => (int) $counts['total'], 'favorites' => (int) $counts['favorites']]);
        }
        if (array_key_exists('duplicate_url', $_GET)) {
            $url = validate_url((string) $_GET['duplicate_url']);
            $categoryId = ($_GET['category_id'] ?? '') !== '' ? (int) $_GET['category_id'] : null;
            $excludeId = max(0, (int) ($_GET['exclude_id'] ?? 0));
            $link = find_duplicate_link($pdo, $userId, $url, $categoryId, $excludeId);
            json_response(['duplicate' => $link ? ['id' => (int) $link['id'], 'title' => $link['title']] : null]);
        }
        $where = ['l.user_id = :user'];
        $params = ['user' => $userId];
        $query = trim((string) ($_GET['q'] ?? ''));
        if ($query !== '') {
            $where[] = '(l.title LIKE :q1 OR l.url LIKE :q2 OR l.description LIKE :q3 OR EXISTS (SELECT 1 FROM link_tags ltx JOIN tags tx ON tx.id = ltx.tag_id WHERE ltx.link_id = l.id AND tx.user_id = :tag_user AND tx.name LIKE :q4))';
            $params += ['q1' => '%' . $query . '%', 'q2' => '%' . $query . '%', 'q3' => '%' . $query . '%', 'tag_user' => $userId, 'q4' => '%' . $query . '%'];
        }
        if (!empty($_GET['category'])) {
            $where[] = 'l.category_id = :category';
            $params['category'] = (int) $_GET['category'];
        }
        if (!empty($_GET['tag'])) {
            $where[] = 'EXISTS (SELECT 1 FROM link_tags ltf JOIN tags tf ON tf.id = ltf.tag_id WHERE ltf.link_id = l.id AND tf.user_id = :filter_user AND tf.name = :filter_tag)';
            $params['filter_user'] = $userId;
            $params['filter_tag'] = (string) $_GET['tag'];
        }
        if (($_GET['favorites'] ?? '') === '1') {
            $where[] = 'l.is_favorite = 1';
        }
        $sorts = [
            'newest' => 'l.created_at DESC, l.id DESC',
            'oldest' => 'l.created_at ASC, l.id ASC',
            'title_asc' => 'l.title ASC, l.id ASC',
            'title_desc' => 'l.title DESC, l.id DESC',
        ];
        $sort = $sorts[(string) ($_GET['sort'] ?? 'newest')] ?? $sorts['newest'];
        $count = $pdo->prepare('SELECT COUNT(*) FROM links l WHERE ' . implode(' AND ', $where));
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $perPage = max(1, min(100, (int) ($_GET['per_page'] ?? 24)));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
        $offset = ($page - 1) * $perPage;
        $sql = 'SELECT l.id, l.url, l.title, l.description, l.favicon_url, l.broken,
                       l.category_id, l.is_favorite, l.created_at, c.name AS category,
                       (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR \',\')
                        FROM link_tags lt
                        JOIN tags t ON t.id = lt.tag_id
                        WHERE lt.link_id = l.id AND t.user_id = l.user_id) AS tags
                FROM links l
                LEFT JOIN categories c ON c.id = l.category_id AND c.user_id = l.user_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY ' . $sort . '
                LIMIT ' . $perPage . ' OFFSET ' . $offset;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $links = $stmt->fetchAll();
        foreach ($links as &$link) {
            $link['tags'] = $link['tags'] ? explode(',', $link['tags']) : [];
            $link['is_favorite'] = (bool) $link['is_favorite'];
            $link['broken'] = (bool) $link['broken'];
        }
        json_response(['links' => $links, 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => $pages]);
    }

    if (!in_array($method, ['POST', 'PATCH', 'DELETE'], true)) {
        require_method(['GET', 'POST', 'PATCH', 'DELETE']);
    }
    verify_csrf();
    $data = request_data();
    if ($method === 'PATCH' && isset($data['bulk_action'])) {
        $action = (string) $data['bulk_action'];
        $ids = $data['ids'] ?? null;
        if (!is_array($ids) || !$ids || count($ids) > 100) {
            json_response(['error' => 'Select between 1 and 100 links.'], 422);
        }
        $ids = array_values(array_unique(array_filter(array_map(
            static fn ($id): int => is_numeric($id) ? (int) $id : 0,
            $ids
        ), static fn (int $id): bool => $id > 0)));
        if (!$ids) json_response(['error' => 'Select valid links.'], 422);
        $placeholders = [];
        $params = ['user' => $userId];
        foreach ($ids as $index => $id) {
            $key = 'id' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }
        $idList = implode(', ', $placeholders);
        if ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM links WHERE user_id = :user AND id IN (' . $idList . ')');
        } elseif ($action === 'favorite') {
            $favorite = !empty($data['is_favorite']) ? 1 : 0;
            $stmt = $pdo->prepare('UPDATE links SET is_favorite = :favorite WHERE user_id = :user AND id IN (' . $idList . ')');
            $params['favorite'] = $favorite;
        } else {
            json_response(['error' => 'Unknown bulk action.'], 422);
        }
        $stmt->execute($params);
        json_response(['ok' => true, 'affected' => $stmt->rowCount()]);
    }
    if ($method === 'POST') {
        $url = validate_url((string) ($data['url'] ?? ''));
        $faviconUrl = validate_favicon_url($data['favicon_url'] ?? null);
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 255) {
            json_response(['error' => 'Title is required and must be 255 characters or fewer.'], 422);
        }
        $categoryId = !empty($data['category_id']) ? (int) $data['category_id'] : null;
        if ($categoryId !== null) {
            $check = $pdo->prepare('SELECT id FROM categories WHERE id = :id AND user_id = :user');
            $check->execute(['id' => $categoryId, 'user' => $userId]);
            if (!$check->fetchColumn()) {
                json_response(['error' => 'The selected category is unavailable.'], 422);
            }
        }
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO links (user_id, category_id, url, title, description, favicon_url, is_favorite)
             VALUES (:user, :category, :url, :title, :description, :favicon, :favorite)'
        );
        $stmt->execute(['user' => $userId, 'category' => $categoryId, 'url' => $url, 'title' => $title, 'description' => trim((string) ($data['description'] ?? '')) ?: null, 'favicon' => $faviconUrl, 'favorite' => !empty($data['is_favorite']) ? 1 : 0]);
        $id = (int) $pdo->lastInsertId();
        save_link_tags($pdo, $userId, $id, normalize_tag_names($data['tags'] ?? []));
        $pdo->commit();
        json_response(['ok' => true, 'id' => $id], 201);
    }

    $id = (int) ($data['id'] ?? $_GET['id'] ?? 0);
    if ($id < 1) {
        json_response(['error' => 'A valid link id is required.'], 422);
    }
    $ownedLink = find_owned_link($pdo, $userId, $id);
    if (!$ownedLink) {
        json_response(['error' => 'Link not found.'], 404);
    }
    if ($method === 'DELETE') {
        $pdo->prepare('DELETE FROM links WHERE id = :id AND user_id = :user')->execute(['id' => $id, 'user' => $userId]);
        json_response(['ok' => true]);
    }
    if (isset($data['is_favorite']) && count($data) <= 2) {
        $pdo->prepare('UPDATE links SET is_favorite = :favorite WHERE id = :id AND user_id = :user')->execute(['favorite' => !empty($data['is_favorite']) ? 1 : 0, 'id' => $id, 'user' => $userId]);
        json_response(['ok' => true]);
    }
    if (!empty($data['check_availability']) && count($data) <= 2) {
        $broken = is_url_unavailable((string) $ownedLink['url']);
        $pdo->prepare(
            'UPDATE links
             SET broken = :broken
             WHERE id = :id AND user_id = :user'
        )
            ->execute(['broken' => $broken ? 1 : 0, 'id' => $id, 'user' => $userId]);
        json_response(['ok' => true, 'broken' => $broken]);
    }
    $url = validate_url((string) ($data['url'] ?? ''));
    $faviconUrl = validate_favicon_url($data['favicon_url'] ?? null);
    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '' || mb_strlen($title) > 255) {
        json_response(['error' => 'Title is required and must be 255 characters or fewer.'], 422);
    }
    $categoryId = !empty($data['category_id']) ? (int) $data['category_id'] : null;
    if ($categoryId !== null) {
        $check = $pdo->prepare('SELECT id FROM categories WHERE id = :id AND user_id = :user');
        $check->execute(['id' => $categoryId, 'user' => $userId]);
        if (!$check->fetchColumn()) {
            json_response(['error' => 'The selected category is unavailable.'], 422);
        }
    }
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'UPDATE links
         SET broken = IF(BINARY url = BINARY :new_url, broken, 0),
             category_id = :category,
             url = :url,
             title = :title,
             description = :description,
             favicon_url = :favicon,
             is_favorite = :favorite
         WHERE id = :id AND user_id = :user'
    );
    $stmt->execute(['new_url' => $url, 'category' => $categoryId, 'url' => $url, 'title' => $title, 'description' => trim((string) ($data['description'] ?? '')) ?: null, 'favicon' => $faviconUrl, 'favorite' => !empty($data['is_favorite']) ? 1 : 0, 'id' => $id, 'user' => $userId]);
    save_link_tags($pdo, $userId, $id, normalize_tag_names($data['tags'] ?? []));
    $pdo->commit();
    json_response(['ok' => true]);
} catch (InvalidArgumentException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    json_response(['error' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Links API failed: ' . $exception->getMessage());
    json_response(['error' => 'The link request could not be completed.'], 500);
}
