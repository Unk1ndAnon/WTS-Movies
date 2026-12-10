<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$current_page = max(1, min(500, (int)($_GET['page'] ?? 1)));
$paginationCanonical = true;

$catalogueData = tmdb_request(
    '/trending/movie/week',
    ['language' => tmdb_language(), 'page' => $current_page],
    1800
) ?? [];
$titles = is_array($catalogueData['results'] ?? null) ? $catalogueData['results'] : [];

$canonical = 'trending-movies';
$metatitle = 'Trending Movies This Week | TStream WATCH';
$metadesc = 'Explore movies trending this week, discover popular releases and browse film information on TStream WATCH.';
require __DIR__ . '/includes/header.php';
?>
<main id="container" class="tstream-page ott-archive">
  <header class="ott-archive-header">
    <span class="ott-section-eyebrow">WHAT EVERYONE IS WATCHING</span>
    <h1>Trending Movies</h1>
    <p>The most-watched films of the week across the TStream WATCH library, updated daily from global viewing data.</p>
  </header>

  <div class="ott-poster-grid">
<?php foreach ($titles as $data): ?>
<?php
        $titleId = (int)($data['id'] ?? 0);
        if ($titleId < 1) continue;
        $titleName = (string)($data['title'] ?? 'Movie');
        $titleUrl = '/movies/' . $titleId . '/' . slugify($titleName);
?>
    <a class="ott-poster-card" href="<?= e($titleUrl) ?>">
      <span class="ott-poster-image">
        <img src="<?= e(tmdb_image($data['poster_path'] ?? '', 'w342')) ?>" alt="<?= e($titleName) ?>" loading="lazy" decoding="async">
        <span class="ott-poster-rating">★ <?= e(Ratingtwo($data['vote_average'] ?? 0)) ?></span>
      </span>
      <strong><?= e($titleName) ?></strong>
      <small><?= !empty($data['release_date']) ? e(substr((string)$data['release_date'], 0, 4)) : 'Movie' ?></small>
    </a>
<?php endforeach; ?>
  </div>

<?php if ($titles === []): ?><p class="empty-state">No titles to show right now. Please check back soon.</p><?php endif; ?>

  <?= render_pagination($current_page) ?>

  <nav class="breadcrumb" aria-label="Breadcrumb">
    <ul>
      <li><a href="/">Home</a></li>
      <li aria-current="page">Trending Movies</li>
    </ul>
  </nav>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
