<?php
declare(strict_types=1);

/**
 * Front controller for runtimes without Apache mod_rewrite (e.g. Vercel).
 * Mirrors the public routes defined in .htaccess and keeps direct requests
 * to internal .php files out (they answer 404 instead of leaking source).
 */

$root = dirname(__DIR__);
chdir($root);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . trim($path, '/');
if ($path !== '/') $path = rtrim($path, '/');

$exact = [
    '/' => 'index.php',
    '/movies' => 'movies.php',
    '/tv' => 'tv.php',
    '/trending-movies' => 'trending-movies.php',
    '/trending-tv' => 'trending-tv.php',
    '/top-rated-movies' => 'top-rated-movies.php',
    '/top-rated-tv' => 'top-rated-tv.php',
    '/search' => 'search.php',
    '/dmca' => 'dmca.php',
    '/privacy' => 'privacy.php',
    '/terms' => 'terms.php',
    '/sitemap_index.xml' => 'sitemap_index.php',
    '/page-sitemap.xml' => 'page-sitemap.php',
];

$dynamic = [
    '#^/movies/([0-9]+)/([^/]+)$#' => ['watchmovie.php', ['id', 'slug']],
    '#^/tv/([0-9]+)/([^/]+)$#' => ['seasons.php', ['id', 'slug']],
    '#^/episodes/([0-9]+)-([0-9]+)-([0-9]+)/([^/]+)$#' => ['watchep.php', ['id', 'season', 'episode', 'slug']],
    '#^/search/([^/]+)$#' => ['search.php', ['keyword']],
    '#^/movies-sitemap([1-9]|[1-9][0-9]|[1-4][0-9]{2}|500)\.xml$#' => ['movies-sitemap.php', ['page']],
    '#^/tv-sitemap([1-9]|[1-9][0-9]|[1-4][0-9]{2}|500)\.xml$#' => ['tv-sitemap.php', ['page']],
    '#^/tv-episodes-sitemap([1-9]|[1-9][0-9]|[1-4][0-9]{2}|500)\.xml$#' => ['tv-episodes-sitemap.php', ['page']],
];

$run = static function (string $script, array $params = []) use ($root): void {
    foreach ($params as $key => $value) {
        $_GET[$key] = urldecode((string)$value);
    }
    // header.php detects the homepage via SCRIPT_NAME basename.
    $_SERVER['SCRIPT_NAME'] = '/' . $script;
    $_SERVER['SCRIPT_FILENAME'] = $root . '/' . $script;
    require $root . '/' . $script;
    exit;
};

if (isset($exact[$path])) {
    $run($exact[$path]);
}

foreach ($dynamic as $pattern => $target) {
    if (preg_match($pattern, $path, $matches)) {
        array_shift($matches);
        $run($target[0], array_combine($target[1], $matches));
    }
}

http_response_code(404);
require $root . '/404.php';
__PHP
cat > /workspace/github__Unk1ndAnon__WTS-Movies/vercel.json <<'__JSON__'
{
  "functions": {
    "api/index.php": {
      "runtime": "vercel-php@0.7.4"
    }
  },
  "routes": [
    { "src": "/CSS/(.*)", "dest": "/CSS/$1" },
    { "src": "/JS/(.*)", "dest": "/JS/$1" },
    { "src": "/img/(.*)", "dest": "/img/$1" },
    { "src": "/favicon/(.*)", "dest": "/favicon/$1" },
    { "src": "/favicon\\.ico", "dest": "/favicon.ico" },
    { "src": "/robots\\.txt", "dest": "/robots.txt" },
    { "src": "/(.*)", "dest": "/api/index.php" }
  ],
  "env": {
    "TMDB_CACHE_DIR": "/tmp/tstream-cache"
  }
}
__JSON
php -r 'exit;' 2>/dev/null || python3 -c "import json;json.load(open('/workspace/github__Unk1ndAnon__WTS-Movies/vercel.json'));print('vercel.json OK')"