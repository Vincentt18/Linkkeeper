<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/tags.php';
require_once __DIR__ . '/../includes/bookmarks.php';
require_once __DIR__ . '/../includes/links.php';
$userId = require_auth();

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        $format = (string) ($_GET['format'] ?? 'json');
        $data = export_bookmark_data($pdo, $userId);
        if ($format === 'html') {
            header('Content-Type: text/html; charset=utf-8');
            header('Content-Disposition: attachment; filename="linkkeeper-bookmarks.html"');
            $html = '<!DOCTYPE NETSCAPE-Bookmark-file-1>' . "\n"
                . '<META HTTP-EQUIV="Content-Type" CONTENT="text/html; charset=UTF-8">' . "\n"
                . '<TITLE>Linkkeeper bookmarks</TITLE>' . "\n"
                . '<H1>Linkkeeper bookmarks</H1>' . "\n"
                . '<DL><p>' . "\n";
            $groups = [];
            foreach ($data['links'] as $link) $groups[(string) ($link['category'] ?? '')][] = $link;

            foreach ($data['categories'] as $category) {
                $html .= '<DT><H3>' . h($category) . '</H3></DT><DL><p>' . "\n";
                foreach ($groups[$category] ?? [] as $link) append_netscape_link($html, $link);
                $html .= '</DL><p>' . "\n";
                unset($groups[$category]);
            }
            foreach ($groups[''] ?? [] as $link) append_netscape_link($html, $link);
            $html .= '</DL>' . "\n";
            echo $html;
            exit;
        }
        if ($format !== 'json') json_response(['error' => 'Format must be json or html.'], 422);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="linkkeeper-bookmarks.json"');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    if ($method !== 'POST') require_method(['GET', 'POST']);
    verify_csrf();
    if (!isset($_FILES['bookmarks']) || $_FILES['bookmarks']['error'] !== UPLOAD_ERR_OK || $_FILES['bookmarks']['size'] > 2097152) {
        json_response(['error' => 'Upload a bookmark file smaller than 2 MB.'], 422);
    }
    $contents = file_get_contents($_FILES['bookmarks']['tmp_name']);
    if ($contents === false) json_response(['error' => 'The uploaded file could not be read.'], 400);

    $data = json_decode($contents, true);
    if (is_array($data) && isset($data['links'])) {
        $items = $data['links'];
        $categoryNames = $data['categories'] ?? [];
    } elseif (is_array($data) && array_is_list($data)) {
        $items = $data;
        $categoryNames = [];
    } else {
        $parsed = netscape_bookmarks($contents);
        $items = $parsed['links'];
        $categoryNames = $parsed['categories'];
    }
    if (!is_array($items) || count($items) > 500) json_response(['error' => 'Import files may contain at most 500 bookmarks.'], 422);
    if (!is_array($categoryNames)) json_response(['error' => 'Collection data must be a list of names.'], 422);

    $pdo->beginTransaction();
    foreach ($categoryNames as $categoryName) {
        if (!is_string($categoryName)) throw new InvalidArgumentException('Collection names must be text.');
        import_category($pdo, $userId, $categoryName);
    }

    $insert = $pdo->prepare(
        'INSERT INTO links (user_id, category_id, url, title, description, favicon_url, is_favorite, created_at)
         VALUES (:user, :category, :url, :title, :description, :favicon, :favorite, COALESCE(:created_at, UTC_TIMESTAMP()))'
    );
    $imported = 0;
    $skipped = 0;
    $duplicates = 0;
    foreach ($items as $item) {
        if (!is_array($item)) {
            $skipped++;
            continue;
        }
        if (!isset($item['url']) || !is_string($item['url'])) {
            $skipped++;
            continue;
        }
        try {
            $url = validate_url($item['url']);
        } catch (InvalidArgumentException $exception) {
            $skipped++;
            continue;
        }

        $titleValue = $item['title'] ?? parse_url($url, PHP_URL_HOST);
        $descriptionValue = $item['description'] ?? '';
        if (!is_string($titleValue) || !is_string($descriptionValue)) {
            throw new InvalidArgumentException('Bookmark titles and descriptions must be text.');
        }
        $title = trim($titleValue);
        if ($title === '') $title = $url;
        $faviconUrl = validate_favicon_url($item['favicon_url'] ?? null);
        $categoryName = $item['category'] ?? $item['category_name'] ?? null;
        if ($categoryName !== null && !is_string($categoryName)) throw new InvalidArgumentException('Collection names must be text.');
        $categoryId = import_category($pdo, $userId, $categoryName);
        if (find_duplicate_link($pdo, $userId, $url, $categoryId)) {
            $duplicates++;
            continue;
        }
        $createdAt = null;
        if (isset($item['created_at']) && !is_string($item['created_at'])) {
            throw new InvalidArgumentException('Bookmark creation dates must be text.');
        }
        if (isset($item['created_at']) && trim($item['created_at']) !== '') {
            try {
                $createdAt = (new DateTimeImmutable($item['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            } catch (Throwable $exception) {
                throw new InvalidArgumentException('A bookmark has an invalid creation date.');
            }
        }
        $insert->execute([
            'user' => $userId,
            'category' => $categoryId,
            'url' => $url,
            'title' => mb_substr($title, 0, 255),
            'description' => trim($descriptionValue) ?: null,
            'favicon' => $faviconUrl,
            'favorite' => !empty($item['is_favorite']) ? 1 : 0,
            'created_at' => $createdAt,
        ]);
        $linkId = (int) $pdo->lastInsertId();
        save_link_tags($pdo, $userId, $linkId, normalize_tag_names($item['tags'] ?? []));
        $imported++;
    }
    $pdo->commit();
    json_response(['ok' => true, 'imported' => $imported, 'skipped' => $skipped, 'duplicates' => $duplicates]);
} catch (InvalidArgumentException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    json_response(['error' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Bookmark import/export failed: ' . $exception->getMessage());
    json_response(['error' => 'The bookmark operation could not be completed.'], 500);
}
