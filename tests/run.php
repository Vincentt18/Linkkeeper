<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/tags.php';
require_once __DIR__ . '/../includes/bookmarks.php';
require_once __DIR__ . '/../includes/links.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$testDatabase = getenv('TEST_DB_NAME') ?: '';
$productionDatabase = getenv('DB_NAME') ?: 'linkkeeper';
if ($testDatabase === '' || !preg_match('/^[A-Za-z0-9_]+$/', $testDatabase) || $testDatabase === $productionDatabase) {
    fwrite(STDERR, "Set TEST_DB_NAME to a separate database populated from schema.sql.\n");
    exit(2);
}

$host = getenv('TEST_DB_HOST') ?: (getenv('DB_HOST') ?: '127.0.0.1');
$port = getenv('TEST_DB_PORT') ?: (getenv('DB_PORT') ?: '3306');
$user = getenv('TEST_DB_USER') ?: (getenv('DB_USER') ?: 'root');
$password = getenv('TEST_DB_PASS') ?: (getenv('DB_PASS') ?: '');
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $testDatabase),
    $user,
    $password,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);
$pdo->exec("SET time_zone = '+00:00'");
$pdo->beginTransaction();

try {
    expect(
        validate_favicon_url('https://missing-linkkeeper-test-host.invalid/favicon.ico') === null,
        'An unresolved favicon URL should be discarded without rejecting its link.'
    );
    expect(validate_favicon_url('not a URL') === null, 'An invalid favicon should be discarded.');
    expect(validate_favicon_url(['https://example.com/favicon.ico']) === null, 'A non-text favicon should be discarded.');

    $suffix = bin2hex(random_bytes(6));
    $userInsert = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash)');
    $userInsert->execute(['name' => 'Linkkeeper test owner', 'email' => 'owner-' . $suffix . '@example.invalid', 'hash' => hash_password('Correct-Test-Password-2026!')]);
    $ownerId = (int) $pdo->lastInsertId();
    $userInsert->execute(['name' => 'Linkkeeper other user', 'email' => 'other-' . $suffix . '@example.invalid', 'hash' => hash_password('Other-Test-Password-2026!')]);
    $otherId = (int) $pdo->lastInsertId();

    $storedHash = (string) $pdo->query('SELECT password_hash FROM users WHERE id = ' . $ownerId)->fetchColumn();
    expect(verify_password('Correct-Test-Password-2026!', $storedHash), 'The correct password should verify.');
    expect(!verify_password('incorrect-password', $storedHash), 'An incorrect password must not verify.');

    $category = $pdo->prepare('INSERT INTO categories (user_id, name) VALUES (:user, :name)');
    $category->execute(['user' => $ownerId, 'name' => 'Test collection ' . $suffix]);
    $categoryId = (int) $pdo->lastInsertId();
    $otherCategory = $pdo->prepare('INSERT INTO categories (user_id, name) VALUES (:user, :name)');
    $otherCategory->execute(['user' => $otherId, 'name' => 'Other collection ' . $suffix]);
    $otherCategoryId = (int) $pdo->lastInsertId();

    $url = 'https://example.invalid/' . $suffix;
    $link = $pdo->prepare(
        'INSERT INTO links (user_id, category_id, url, title, description, is_favorite, created_at)
         VALUES (:user, :category, :url, :title, :description, 1, :created)'
    );
    $link->execute([
        'user' => $ownerId,
        'category' => $categoryId,
        'url' => $url,
        'title' => 'Round-trip test ' . $suffix,
        'description' => 'Description included in export.',
        'created' => '2025-01-02 03:04:05',
    ]);
    $linkId = (int) $pdo->lastInsertId();
    save_link_tags($pdo, $ownerId, $linkId, ['design', 'security']);

    expect(find_owned_link($pdo, $ownerId, $linkId) !== null, 'The owner should be able to find their link.');
    expect(find_owned_link($pdo, $otherId, $linkId) === null, 'A different user must not be able to find the link.');
    expect(find_duplicate_link($pdo, $ownerId, $url, $categoryId) !== null, 'Duplicate detection should find an existing URL in the same collection.');
    expect(find_duplicate_link($pdo, $ownerId, $url, $otherCategoryId) === null, 'Duplicate detection should include collection scope.');
    expect(find_duplicate_link($pdo, $otherId, $url, $categoryId) === null, 'Duplicate detection must be user-scoped.');

    $export = export_bookmark_data($pdo, $ownerId);
    $exportedLink = current(array_filter($export['links'], static fn (array $item): bool => $item['url'] === $url));
    expect(is_array($exportedLink), 'The export should include the test link.');
    expect($exportedLink['category'] === 'Test collection ' . $suffix, 'The export should preserve the collection.');
    expect($exportedLink['tags'] === ['design', 'security'], 'The export should preserve tags.');
    expect($exportedLink['is_favorite'] === true, 'The export should preserve favorite state.');
    expect(str_starts_with((string) $exportedLink['created_at'], '2025-01-02 03:04:05'), 'The export should preserve creation time.');
    $jsonRoundTrip = json_decode(json_encode($export, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    expect($jsonRoundTrip['links'][0]['url'] === $url, 'JSON serialization should preserve link URLs.');

    $html = '<!DOCTYPE NETSCAPE-Bookmark-file-1><DL><p><DT><H3>'
        . h('Test collection ' . $suffix)
        . '</H3></DT><DL><p>';
    append_netscape_link($html, $exportedLink);
    $html .= '</DL></DL>';
    $htmlRoundTrip = netscape_bookmarks($html);
    expect(count($htmlRoundTrip['links']) === 1, 'HTML parsing should recover one link.');
    expect($htmlRoundTrip['links'][0]['url'] === $url, 'HTML parsing should preserve the URL.');
    expect($htmlRoundTrip['links'][0]['tags'] === ['design', 'security'], 'HTML parsing should preserve tags.');
    expect($htmlRoundTrip['links'][0]['is_favorite'] === true, 'HTML parsing should preserve favorite state.');
    expect($htmlRoundTrip['links'][0]['category'] === 'Test collection ' . $suffix, 'HTML parsing should preserve the collection.');
    expect(normalize_tag_names([' design ', 'DESIGN', 'security']) === ['DESIGN', 'security'], 'Tag normalization should deduplicate names case-insensitively.');

    $initialVersion = (int) $pdo->query('SELECT session_version FROM users WHERE id = ' . $ownerId)->fetchColumn();
    $pdo->prepare('UPDATE users SET session_version = session_version + 1 WHERE id = :id')->execute(['id' => $ownerId]);
    $updatedVersion = (int) $pdo->query('SELECT session_version FROM users WHERE id = ' . $ownerId)->fetchColumn();
    expect($updatedVersion !== $initialVersion, 'Password/session revocation state should advance.');

    $pdo->rollBack();
    echo "All Linkkeeper integration checks passed.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
