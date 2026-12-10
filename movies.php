<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$current_page = max(1, min(500, (int)($_GET['page'] ?? 1)));
$paginationCanonical = true;

$catalogueData = tmdb_request(
    '/movie/popular',
    ['language' => tmdb_language(), 'page' => $current_page],
    1800
) ?? [];
$movies = is_array($catalogueData['results'] ?? null) ? $catalogueData['results'] : [];

$canonical = 'movies';
$metatitle = 'Popular Movies to Watch Online | TStream WATCH';
$metadesc = 'Browse popular movies by release date and audience interest. Discover film details, ratings, genres and cast on TStream WATCH.';
require __DIR__ . '/includes/header.php';
?>
<main id="container" class="tstream-page ott-archive">
  <header class="ott-archive-header">
    <span class="ott-section-eyebrow">BROWSE THE LIBRARY</span>
    <h1>Popular Movies</h1>
    <p>The films audiences are watching right now, ranked by popularity. Open any title for ratings, cast and streaming options.</p>
  </header>

  <div class="ott-poster-grid">
    <?php foreach ($movies as $data): ?>
      <?php
        $movieId = (int)($data['id'] ?? 0);
        if ($movieId < 1) continue;
        $movieTitle = (string)($data['title'] ?? 'Movie');
        $movieUrl = '/movies/' . $movieId . '/' . slugify($movieTitle);
      ?>
      <a class="ott-poster-card" href="<?= e($movieUrl) ?>">
        <span class="ott-poster-image">
          <img src="<?= e(tmdb_image($data['poster_path'] ?? '', 'w342')) ?>" alt="<?= e($movieTitle) ?>" loading="lazy" decoding="async">
          <span class="ott-poster-rating">★ <?= e(Ratingtwo($data['vote_average'] ?? 0)) ?></span>
        </span>
        <strong><?= e($movieTitle) ?></strong>
        <small><?= !empty($data['release_date']) ? e(substr((string)$data['release_date'], 0, 4)) : 'Movie' ?></small>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($movies === []): ?><p class="empty-state">No titles to show right now. Please check back soon.</p><?php endif; ?>

  <?= render_pagination($current_page) ?>

  <nav class="breadcrumb" aria-label="Breadcrumb">
    <ul>
      <li><a href="/">Home</a></li>
      <li aria-current="page">Movies</li>
    </ul>
  </nav>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
