<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$keyword = trim((string)($_GET['keyword'] ?? ''));
if (function_exists('mb_substr')) $keyword = mb_substr($keyword, 0, 100, 'UTF-8');
else $keyword = substr($keyword, 0, 100);
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1, 'max_range' => 500]]);
$movies = $keyword !== '' ? (tmdb_request('/search/movie', ['query' => $keyword, 'page' => $page, 'include_adult' => 'false'], 180) ?? ['results' => [], 'total_pages' => 1]) : ['results' => [], 'total_pages' => 1];
$shows = $keyword !== '' ? (tmdb_request('/search/tv', ['query' => $keyword, 'page' => $page], 180) ?? ['results' => [], 'total_pages' => 1]) : ['results' => [], 'total_pages' => 1];
$metatitle = 'Search results for ' . $keyword . ' - ' . SITE_NAME;
$metadesc = 'Search movies and TV shows on ' . SITE_NAME . '.';
$robots = 'noindex,follow';
require __DIR__ . '/includes/header.php';
?>
<main id="container" class="tstream-page ott-archive">
  <header class="ott-archive-header">
    <span class="ott-section-eyebrow">SEARCH</span>
    <h1><?= $keyword !== '' ? 'Results for “' . e($keyword) . '”' : 'Search' ?></h1>
    <?php if ($keyword === ''): ?><p>Enter a movie or TV show title in the search bar to browse the library.</p><?php endif; ?>
  </header>

  <?php if ($keyword !== ''): ?>
    <?php $movieResults = array_values(array_filter((array)($movies['results'] ?? []), static fn($item) => !empty($item['id']))); ?>
    <?php $showResults = array_values(array_filter((array)($shows['results'] ?? []), static fn($item) => !empty($item['id']))); ?>

    <?php if ($movieResults !== []): ?>
      <section class="ott-search-group">
        <div class="ott-content-heading">
          <div><span class="ott-section-eyebrow">FILMS</span><h2>Movies</h2></div>
        </div>
        <div class="ott-poster-grid">
          <?php foreach ($movieResults as $item): $title = (string)($item['title'] ?? 'Movie'); ?>
            <a class="ott-poster-card" href="<?= e('/movies/' . (int)$item['id'] . '/' . slugify($title)) ?>">
              <span class="ott-poster-image">
                <img src="<?= e(tmdb_image($item['poster_path'] ?? '', 'w342')) ?>" alt="<?= e($title) ?>" loading="lazy" decoding="async">
                <span class="ott-poster-rating">★ <?= e(Ratingtwo($item['vote_average'] ?? 0)) ?></span>
              </span>
              <strong><?= e($title) ?></strong>
              <small><?= !empty($item['release_date']) ? e(substr((string)$item['release_date'], 0, 4)) : 'Movie' ?></small>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($showResults !== []): ?>
      <section class="ott-search-group">
        <div class="ott-content-heading">
          <div><span class="ott-section-eyebrow">SERIES</span><h2>TV Shows</h2></div>
        </div>
        <div class="ott-poster-grid">
          <?php foreach ($showResults as $item): $title = (string)($item['name'] ?? 'TV Show'); ?>
            <a class="ott-poster-card" href="<?= e('/tv/' . (int)$item['id'] . '/' . slugify($title)) ?>">
              <span class="ott-poster-image">
                <img src="<?= e(tmdb_image($item['poster_path'] ?? '', 'w342')) ?>" alt="<?= e($title) ?>" loading="lazy" decoding="async">
                <span class="ott-poster-rating">★ <?= e(Ratingtwo($item['vote_average'] ?? 0)) ?></span>
              </span>
              <strong><?= e($title) ?></strong>
              <small><?= !empty($item['first_air_date']) ? e(substr((string)$item['first_air_date'], 0, 4)) : 'TV Series' ?></small>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($movieResults === [] && $showResults === []): ?><p class="empty-state">No results found for “<?= e($keyword) ?>”. Try another title.</p><?php endif; ?>
  <?php endif; ?>

  <nav class="breadcrumb" aria-label="Breadcrumb">
    <ul>
      <li><a href="/">Home</a></li>
      <li aria-current="page">Search</li>
    </ul>
  </nav>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
