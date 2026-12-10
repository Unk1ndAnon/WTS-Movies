<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// One episode sitemap per popular-TV page: every show on that TMDB page
// contributes its seasons and episodes as canonical /episodes/ URLs.
// Show details are served from the shared TMDB cache (12h TTL).
$page = max(1, min(500, (int)($_GET['page'] ?? 1)));
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$data = tmdb_request('/tv/popular', ['page' => $page], 3600) ?? ['results' => []];
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php
$urlCount = 0;
foreach (($data['results'] ?? []) as $item):
    if (empty($item['id']) || empty($item['name'])) continue;
    $showId = (int)$item['id'];
    $showSlug = slugify((string)$item['name']);
    $detail = tmdb_request('/tv/' . $showId, [], 21600);
    $seasons = is_array($detail['seasons'] ?? null) ? $detail['seasons'] : [];
    foreach ($seasons as $season):
        $seasonNumber = (int)($season['season_number'] ?? 0);
        $episodeCount = min((int)($season['episode_count'] ?? 0), 999);
        if ($seasonNumber < 0 || $episodeCount < 1) continue;
        $lastmod = sitemap_lastmod($season['air_date'] ?? null);
        for ($episode = 1; $episode <= $episodeCount; $episode++):
            if ($urlCount >= 45000) break 3;
            $url = '/episodes/' . $showId . '-' . $seasonNumber . '-' . $episode . '/'
                . $showSlug . '-season-' . $seasonNumber . '-episode-' . $episode;
            $urlCount++;
?>
 <url><loc><?= e(site_url(ltrim($url, '/'))) ?></loc><?= $lastmod ?><changefreq>monthly</changefreq><priority>0.6</priority></url>
<?php endfor; endforeach; endforeach; ?>
</urlset>
