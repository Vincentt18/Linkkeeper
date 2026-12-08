<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_guard.php';
require_auth();
require_method(['POST']);
verify_csrf();

try {
    $data = request_data();
    $url = validate_url((string) ($data['url'] ?? ''));
    $currentUrl = $url;
    $html = '';
    for ($redirect = 0; $redirect <= 3; $redirect++) {
        $host = public_url_host($currentUrl);
        $ips = resolve_public_ips($host);
        if (!$ips) throw new InvalidArgumentException('The host could not be resolved.');
        $ip = $ips[0];
        $ch = curl_init($currentUrl);
        if ($ch === false) throw new RuntimeException('Unable to initialize the network request.');
        $resolveHost = trim((string) parse_url($currentUrl, PHP_URL_HOST), '[]');
        $port = parse_url($currentUrl, PHP_URL_PORT) ?: (parse_url($currentUrl, PHP_URL_SCHEME) === 'https' ? 443 : 80);
        $body = '';
        $location = '';
        $options = [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_MAXFILESIZE_LARGE => 1048576,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'Linkkeeper/1.0 metadata fetcher',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml'],
            CURLOPT_HEADERFUNCTION => static function ($curl, string $header) use (&$location): int {
                if (stripos($header, 'Location:') === 0) $location = trim(substr($header, 9));
                return strlen($header);
            },
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > 1048576) return 0;
                $body .= $chunk;
                return strlen($chunk);
            },
        ];
        if (!filter_var($resolveHost, FILTER_VALIDATE_IP)) {
            $options[CURLOPT_RESOLVE] = [sprintf('%s:%d:%s', $resolveHost, $port, str_contains($ip, ':') ? '[' . $ip . ']' : $ip)];
        }
        curl_setopt_array($ch, $options);
        $executed = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $error = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);
        if ($executed === false) {
            if ($curlErrno === CURLE_WRITE_ERROR && strlen($body) >= 1048576) throw new RuntimeException('The page is larger than the metadata size limit.');
            throw new RuntimeException('The page could not be fetched: ' . $error);
        }
        if ($status >= 300 && $status < 400) {
            if ($redirect === 3) throw new RuntimeException('The page redirected too many times.');
            $next = $location;
            if ($next === '') throw new RuntimeException('The page returned an invalid redirect.');
            $currentUrl = resolve_http_url($currentUrl, $next);
            continue;
        }
        if ($status < 200 || $status >= 400) throw new RuntimeException('The page returned HTTP ' . $status . '.');
        if ($contentType !== '' && stripos($contentType, 'html') === false) throw new RuntimeException('The URL did not return an HTML page.');
        break;
    }

    $title = '';
    if (preg_match('/<title\b[^>]*>(.*?)<\/title>/is', $body, $match)) {
        $title = html_entity_decode(trim(strip_tags($match[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    $icon = '';
    if (preg_match('/<link\b(?=[^>]*\brel\s*=\s*["\'][^"\']*(?:icon|apple-touch-icon)[^"\']*["\'])(?=[^>]*\bhref\s*=\s*["\']([^"\']+)["\'])[^>]*>/i', $body, $match)) {
        $icon = trim(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        try {
            $icon = validate_favicon_url(resolve_http_url($currentUrl, $icon)) ?? '';
        } catch (InvalidArgumentException $exception) {
            $icon = '';
        }
    }
    if ($title === '') $title = (string) parse_url($currentUrl, PHP_URL_HOST);
    json_response(['title' => mb_substr($title, 0, 255), 'favicon' => $icon]);
} catch (InvalidArgumentException $exception) {
    json_response(['error' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('Metadata fetch failed: ' . $exception->getMessage());
    json_response(['error' => 'Page metadata could not be fetched.'], 502);
}
