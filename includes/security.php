<?php
declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function request_data(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_response(['error' => 'Request body must be valid JSON.'], 400);
    }
    return $data;
}

function validate_url(string $url): string
{
    $url = trim($url);
    if (strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false) {
        throw new InvalidArgumentException('Enter a valid http or https URL.');
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        throw new InvalidArgumentException('Only http and https URLs are allowed.');
    }
    return $url;
}

function hash_password(string $password): string
{
    $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    $hash = password_hash($password, $algorithm);
    if ($hash === false) throw new RuntimeException('Password hashing failed.');
    return $hash;
}

function verify_password(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

function public_url_host(string $url): string
{
    validate_url($url);
    $host = strtolower(trim((string) parse_url($url, PHP_URL_HOST), '[]'));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
        throw new InvalidArgumentException('This host is not publicly reachable.');
    }
    $ips = resolve_public_ips($host);
    if (!$ips) {
        throw new InvalidArgumentException('The host could not be resolved.');
    }
    return $host;
}

function resolve_public_ips(string $host): array
{
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $ips = [$host];
    } else {
        $records = dns_get_record($host, DNS_A | DNS_AAAA);
        $ips = [];
        foreach ($records ?: [] as $record) {
            if (isset($record['ip'])) $ips[] = $record['ip'];
            if (isset($record['ipv6'])) $ips[] = $record['ipv6'];
        }
    }
    $ips = array_values(array_unique($ips));
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new InvalidArgumentException('Private or reserved network addresses are not allowed.');
        }
    }
    return $ips;
}

function validate_favicon_url(mixed $value): ?string
{
    if (!is_string($value) || trim($value) === '') return null;
    try {
        $url = validate_url(trim($value));
        public_url_host($url);
    } catch (InvalidArgumentException $exception) {
        return null;
    }
    return $url;
}

function resolve_http_url(string $baseUrl, string $reference): string
{
    $reference = trim($reference);
    if (parse_url($reference, PHP_URL_SCHEME) !== null) return validate_url($reference);

    $base = parse_url(validate_url($baseUrl));
    if (!is_array($base) || empty($base['scheme']) || empty($base['host'])) {
        throw new InvalidArgumentException('The page returned an invalid redirect.');
    }
    if (str_starts_with($reference, '//')) return validate_url($base['scheme'] . ':' . $reference);

    $origin = $base['scheme'] . '://' . $base['host'] . (isset($base['port']) ? ':' . $base['port'] : '');
    if (str_starts_with($reference, '/')) return validate_url($origin . $reference);
    if (str_starts_with($reference, '?')) return validate_url($origin . ($base['path'] ?? '/') . $reference);

    $directory = preg_replace('#/[^/]*$#', '/', $base['path'] ?? '/');
    return validate_url($origin . $directory . $reference);
}

function is_url_unavailable(string $url): bool
{
    $currentUrl = validate_url($url);
    for ($redirect = 0; $redirect <= 3; $redirect++) {
        $host = strtolower(trim((string) parse_url($currentUrl, PHP_URL_HOST), '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
            throw new InvalidArgumentException('This host is not publicly reachable.');
        }
        $ips = resolve_public_ips($host);
        if (!$ips) return true;

        $ip = $ips[0];
        $resolveHost = trim((string) parse_url($currentUrl, PHP_URL_HOST), '[]');
        $port = parse_url($currentUrl, PHP_URL_PORT) ?: (parse_url($currentUrl, PHP_URL_SCHEME) === 'https' ? 443 : 80);
        $location = '';
        $ch = curl_init($currentUrl);
        if ($ch === false) throw new RuntimeException('Unable to initialize the availability check.');
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_NOBODY => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'Linkkeeper/1.0 link checker',
            CURLOPT_HEADERFUNCTION => static function ($curl, string $header) use (&$location): int {
                if (stripos($header, 'Location:') === 0) $location = trim(substr($header, 9));
                return strlen($header);
            },
        ];
        if (!filter_var($resolveHost, FILTER_VALIDATE_IP)) {
            $options[CURLOPT_RESOLVE] = [sprintf('%s:%d:%s', $resolveHost, $port, str_contains($ip, ':') ? '[' . $ip . ']' : $ip)];
        }
        curl_setopt_array($ch, $options);
        $executed = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($executed === false) return true;

        if ($status >= 300 && $status < 400) {
            if ($redirect === 3 || $location === '') return true;
            $currentUrl = resolve_http_url($currentUrl, $location);
            continue;
        }
        return $status < 200 || $status >= 400;
    }
    return true;
}

function require_method(array $allowed): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        json_response(['error' => 'Method not allowed.'], 405);
    }
}

function rate_limit_key(string $scope, string $identifier): string
{
    return hash('sha256', "linkkeeper\0" . $scope . "\0" . $identifier);
}

function enforce_rate_limit(PDO $pdo, string $scope, string $identifier, int $limit, int $windowSeconds): void
{
    $windowSeconds = max(1, $windowSeconds);
    $key = rate_limit_key($scope, $identifier);
    $sql = 'INSERT INTO auth_rate_limits (bucket_key, attempts, window_started_at)
            VALUES (:key, 1, UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE
                attempts = IF(window_started_at <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $windowSeconds . ' SECOND), 1, attempts + 1),
                window_started_at = IF(window_started_at <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $windowSeconds . ' SECOND), UTC_TIMESTAMP(), window_started_at)';
    $pdo->prepare($sql)->execute(['key' => $key]);

    $stmt = $pdo->prepare('SELECT attempts, GREATEST(1, :window - TIMESTAMPDIFF(SECOND, window_started_at, UTC_TIMESTAMP())) AS retry_after FROM auth_rate_limits WHERE bucket_key = :key');
    $stmt->execute(['window' => $windowSeconds, 'key' => $key]);
    $record = $stmt->fetch();
    if ($record && (int) $record['attempts'] > $limit) {
        header('Retry-After: ' . (int) $record['retry_after']);
        json_response(['error' => 'Too many attempts. Please wait before trying again.'], 429);
    }

    if (random_int(1, 100) === 1) {
        $pdo->prepare('DELETE FROM auth_rate_limits WHERE window_started_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)')->execute();
    }
}

function clear_rate_limit(PDO $pdo, string $scope, string $identifier): void
{
    $pdo->prepare('DELETE FROM auth_rate_limits WHERE bucket_key = :key')
        ->execute(['key' => rate_limit_key($scope, $identifier)]);
}
