<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$id = slugged($_GET['id'] ?? '');
if ($id === '0') { http_response_code(404); require __DIR__ . '/404.php'; exit; }
$show = tmdb_request('/tv/' . $id, ['append_to_response'=>'credits,recommendations'], 21600);
if (!$show || empty($show['id'])) { http_response_code(404); require __DIR__ . '/404.php'; exit; }

$title = (string)($show['name'] ?? 'TV Series');
$slug = slugify($title);
$path = '/tv/' . $id . '/' . $slug;
$requestedSlug = (string)($_GET['slug'] ?? '');
if ($requestedSlug !== $slug) {
    header('Location: ' . site_url(ltrim($path, '/')), true, 301);
    exit;
}
$canonical = $path;
$metatitle = $title . ' - Seasons & Episodes | ' . SITE_NAME;
$overview = trim((string)($show['overview'] ?? ''));
$metadesc = $overview !== '' ? 'Browse seasons and episodes of ' . $title . '. ' . $overview : 'Explore all seasons and episodes of ' . $title . ' on ' . SITE_NAME . '.';
$metaimg = tmdb_image($show['backdrop_path'] ?? $show['poster_path'] ?? '', 'w1280');
$metaschema = json_ld([
 '@context'=>'https://schema.org','@type'=>'TVSeries',
 '@id'=>site_url(ltrim($path,'/')).'#series','url'=>site_url(ltrim($path,'/')),
 'name'=>$title,'description'=>$overview,
 'image'=>tmdb_image($show['poster_path'] ?? '', 'w780'),
 'datePublished'=>$show['first_air_date'] ?? null,
 'genre'=>array_values(array_filter(array_map(static fn($g)=>$g['name'] ?? null,$show['genres'] ?? []))),
 'numberOfSeasons'=>count($show['seasons'] ?? [])
]);
$metaschema .= json_ld([
 '@context'=>'https://schema.org','@type'=>'BreadcrumbList',
 'itemListElement'=>[
  ['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>site_url()],
  ['@type'=>'ListItem','position'=>2,'name'=>'TV Shows','item'=>site_url('tv')],
  ['@type'=>'ListItem','position'=>3,'name'=>$title,'item'=>site_url(ltrim($path,'/'))]
 ]
]);
require __DIR__ . '/includes/header.php';
?>
<main id="container" class="tstream-page">
 <div class="module"><div class="content right full">
  <section class="show-detail">
   <div class="media-details">
    <div class="detail-poster"><img src="<?= e(tmdb_image($show['poster_path'] ?? '', 'w342')) ?>" alt="<?= e($title) ?> poster" width="220" height="330" loading="lazy"></div>
    <div class="detail-copy">
     <span class="eyebrow">TV SERIES</span>
     <h1><?= e($title) ?></h1>
     <div class="meta-pills">
      <?php if (!empty($show['first_air_date'])): ?><span><?= e(substr((string)$show['first_air_date'],0,4)) ?></span><?php endif; ?>
      <span><?= count($show['seasons'] ?? []) ?> seasons</span>
      <?php if (isset($show['vote_average'])): ?><span>★ <?= e(Ratingtwo($show['vote_average'])) ?>/10</span><?php endif; ?>
     </div>
     <ul class="genre"><?php foreach (($show['genres'] ?? []) as $genre): ?><li><?= e($genre['name'] ?? '') ?></li><?php endforeach; ?></ul>
     <h2>Overview</h2><p><?= e($overview !== '' ? $overview : 'No overview is available for this series yet.') ?></p>
     <?php if (!empty($show['credits']['cast'])): ?><h2>Cast</h2><p><?= e(implode(', ', array_slice(array_map(static fn($person)=>(string)($person['name'] ?? ''),$show['credits']['cast']),0,8))) ?></p><?php endif; ?>
    </div>
   </div>
  </section>
  <div class="ott-seasons" id="seasons">
   <div class="ott-content-heading">
    <div><span class="ott-section-eyebrow">EVERY EPISODE</span><h2>Seasons</h2></div>
   </div>
   <div class="ott-poster-grid">
<?php foreach (($show['seasons'] ?? []) as $season): $seasonNumber=(int)($season['season_number'] ?? 0); $seasonName=(string)($season['name'] ?? 'Season '.$seasonNumber); $episodeCount=(int)($season['episode_count'] ?? 0); ?>
<?php if ($episodeCount > 0): ?>
    <a class="ott-poster-card" href="/episodes/<?= (int)$id ?>-<?= $seasonNumber ?>-1/<?= e($slug) ?>-season-<?= $seasonNumber ?>-episode-1">
      <span class="ott-poster-image">
        <img src="<?= e(tmdb_image($season['poster_path'] ?? '', 'w342')) ?>" alt="<?= e($seasonName) ?> poster" loading="lazy" decoding="async">
        <span class="ott-poster-rating"><?= $episodeCount ?> ep.</span>
      </span>
      <strong><?= e($seasonName) ?></strong>
      <small><?= !empty($season['air_date']) ? e(substr((string)$season['air_date'], 0, 4)) : 'Release date unavailable' ?></small>
    </a>
<?php else: ?>
    <div class="ott-poster-card is-static">
      <span class="ott-poster-image">
        <img src="<?= e(tmdb_image($season['poster_path'] ?? '', 'w342')) ?>" alt="<?= e($seasonName) ?> poster" loading="lazy" decoding="async">
        <span class="ott-poster-rating">Upcoming</span>
      </span>
      <strong><?= e($seasonName) ?></strong>
      <small><?= !empty($season['air_date']) ? e(substr((string)$season['air_date'], 0, 4)) : 'Release date unavailable' ?></small>
    </div>
<?php endif; ?>
<?php endforeach; ?>
   </div>
  </div>
 </div></div>
 <nav class="breadcrumb" aria-label="Breadcrumb"><ul><li><a href="/">Home</a></li><li><a href="/tv">TV Shows</a></li><li aria-current="page"><?= e($title) ?></li></ul></nav>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
