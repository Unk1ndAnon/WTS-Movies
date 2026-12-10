<?php
declare(strict_types=1);

/** Escape all dynamic content before inserting it into HTML attributes or text. */
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function slugify($text): string {
    $text = trim((string)$text);
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false) $text = $converted;
    }
    $text = strtolower((string)preg_replace('~[^a-zA-Z0-9]+~', '-', $text));
    $text = trim((string)preg_replace('~-+~', '-', $text), '-');
    return $text !== '' ? $text : 'title';
}

function slugged($value): string {
    $id = preg_replace('/[^0-9]/', '', (string)$value);
    return $id !== '' ? $id : '0';
}

function RemoveSpecialChar($value): string {
    return trim((string)preg_replace('/[\\x00-\\x1F\\x7F]/u', ' ', (string)$value));
}

function Ratingtwo($value): string {
    $number = (float)$value;
    return $number > 0 ? number_format($number, 1, '.', '') : 'N/A';
}

/**
 * Resolve the TMDB language parameter shared by every page.
 * Accepts the legacy '&language=en-US' config string or a plain locale.
 */
function tmdb_language(?string $language = null): string {
    $candidate = $language ?? ($GLOBALS['language'] ?? null);
    if (is_string($candidate) && trim($candidate) !== '') {
        parse_str(ltrim($candidate, '&?'), $params);
        $value = is_array($params) ? ($params['language'] ?? '') : '';
        if (is_string($value) && preg_match('/^[a-z]{2}(?:-[A-Z]{2})?$/', $value)) {
            return $value;
        }
    }
    return 'en-US';
}

/** Render the shared catalogue pagination with windowed page numbers. */
function render_pagination(int $current, int $max = 500): string {
    $max = max(1, $max);
    $current = max(1, min($max, $current));
    if ($max === 1) return '';

    $items = [];
    if ($current > 1) $items[] = ['page' => $current - 1, 'label' => '‹', 'rel' => 'prev', 'class' => 'ott-page-prev'];
    $windowStart = max(1, $current - 2);
    $windowEnd = min($max, $current + 3);
    if ($windowStart > 1) {
        $items[] = ['page' => 1, 'label' => '1', 'rel' => null, 'class' => ''];
        if ($windowStart > 2) $items[] = ['page' => 0, 'label' => '…', 'rel' => null, 'class' => 'ott-page-gap'];
    }
    for ($page = $windowStart; $page <= $windowEnd; $page++) {
        $items[] = [
            'page' => $page,
            'label' => (string)$page,
            'rel' => null,
            'class' => $page === $current ? 'is-active' : ''
        ];
    }
    if ($windowEnd < $max) {
        if ($windowEnd < $max - 1) $items[] = ['page' => 0, 'label' => '…', 'rel' => null, 'class' => 'ott-page-gap'];
        $items[] = ['page' => $max, 'label' => (string)$max, 'rel' => null, 'class' => ''];
    }
    if ($current < $max) $items[] = ['page' => $current + 1, 'label' => '›', 'rel' => 'next', 'class' => 'ott-page-next'];

    $html = '<nav class="ott-pagination" aria-label="Pagination"><ul>';
    foreach ($items as $item) {
        $class = $item['class'] !== '' ? ' class="' . e($item['class']) . '"' : '';
        if ($item['page'] < 1) {
            $html .= '<li' . $class . '><span aria-hidden="true">' . e($item['label']) . '</span></li>';
            continue;
        }
        $rel = $item['rel'] !== null ? ' rel="' . e($item['rel']) . '"' : '';
        $currentAttr = $item['class'] === 'is-active' ? ' aria-current="page"' : '';
        $html .= '<li' . $class . '><a href="?page=' . $item['page'] . '"' . $rel . $currentAttr . '>' . e($item['label']) . '</a></li>';
    }
    return $html . '</ul></nav>';
}

function tmdb_request(string $endpoint, array $params = [], int $ttl = 3600): ?array {
    global $TMDB_API_KEY, $TMDB_CACHE_DIR;
    if ($TMDB_API_KEY === '') return null;

    $endpoint = '/' . ltrim($endpoint, '/');
    if (strpos($endpoint, '..') !== false) return null;
    unset($params['api_key']);
    $params['api_key'] = $TMDB_API_KEY;
    $params['language'] = $params['language'] ?? 'en-US';

    $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    $url = 'https://api.themoviedb.org/3' . $endpoint . '?' . $query;
    $cacheDir = (string)$TMDB_CACHE_DIR;
    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0750, true);
    $cacheFile = $cacheDir . '/' . hash('sha256', $endpoint . '?' . http_build_query(array_diff_key($params, ['api_key' => true]))) . '.json';

    if (is_file($cacheFile) && (time() - (int)@filemtime($cacheFile) < $ttl)) {
        $cached = @file_get_contents($cacheFile);
        $decoded = is_string($cached) ? json_decode($cached, true) : null;
        if (is_array($decoded)) return $decoded;
    }

    $body = false;
    $status = 0;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'TStreamWATCH/1.0 (+https://tstream.watch)',
            CURLOPT_HTTPHEADER => ['Accept: application/json']
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => ['timeout' => 10, 'ignore_errors' => true, 'header' => "Accept: application/json\r\nUser-Agent: TStreamWATCH/1.0\r\n"],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false]
        ]);
        $body = @file_get_contents($url, false, $context);
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $header) {
                if (preg_match('/^HTTP\\/\\S+\\s+(\\d{3})/', $header, $m)) $status = (int)$m[1];
            }
        }
    }
    if (!is_string($body) || $status < 200 || $status >= 300) return null;
    $data = json_decode($body, true);
    if (!is_array($data)) return null;

    if (is_dir($cacheDir) && is_writable($cacheDir)) {
        $tmp = $cacheFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $body, LOCK_EX) !== false) @rename($tmp, $cacheFile);
    }
    return $data;
}

/**
 * Compatibility wrapper for legacy pages which previously fetched TMDB URLs
 * directly. Only api.themoviedb.org is accepted; TLS verification and cache
 * are enforced by tmdb_request().
 */
function tmdb_fetch_url($url) {
    $parts = parse_url((string)$url);
    if (!$parts || ($parts['host'] ?? '') !== 'api.themoviedb.org') return false;
    parse_str($parts['query'] ?? '', $params);
    unset($params['api_key']);
    $data = tmdb_request($parts['path'] ?? '/', $params);
    return $data === null ? false : json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/** Format a TMDB date (YYYY-MM-DD) as a sitemap <lastmod> element, or '' when unavailable. */
function sitemap_lastmod($date): string {
    return is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
        ? '<lastmod>' . e($date) . '</lastmod>'
        : '';
}

/** Build a TMDB still/poster URL, falling back to the local placeholder. */
function tmdb_image($path, string $size = 'w500'): string {
    return $path ? 'https://image.tmdb.org/t/p/' . rawurlencode($size) . '/' . ltrim((string)$path, '/') : '/img/noposter.png';
}

function site_url(string $path = ''): string {
    return rtrim(SITE_URL, '/') . ($path === '' ? '/' : '/' . ltrim($path, '/'));
}

function json_ld(array $data): string {
    return '<script type="application/ld+json">' .
        json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) .
        '</script>';
}
