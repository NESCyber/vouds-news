<?php
declare(strict_types=1);

$featured = fetch_posts_page(1, 3);
$list = fetch_posts_page((int) ($_GET['p'] ?? 1), 6);
$hero = $featured['items'][0] ?? null;
$hasPosts = $featured['total'] > 0;

render_public_header('Home');
?>

<section class="hero-hero">
  <?php if ($hero && !empty($hero['image_url'])): ?>
    <div class="hero-media" style="background-image: url('<?= e((string) $hero['image_url']) ?>')"></div>
  <?php else: ?>
    <div class="hero-media hero-media--fallback"></div>
  <?php endif; ?>
  <div class="hero-overlay container">
    <div class="hero-left">
      <p class="pill">Top story</p>
      <h1><?= e((string) ($hero['title'] ?? 'Latest headlines')) ?></h1>
      <p class="muted"><?= e((string) ($hero['excerpt'] ?? 'Fresh stories and updates from VOUDS News.')) ?></p>
      <?php if ($hero): ?>
        <div class="hero-actions">
          <a class="btn btn-solid" href="<?= e(base_url('index.php?page=post&slug=' . urlencode((string) $hero['slug']))) ?>">Read story</a>
        </div>
      <?php else: ?>
        <div class="hero-actions">
          <a class="btn btn-solid" href="<?= e(base_url('index.php?page=search')) ?>">Explore stories</a>
        </div>
      <?php endif; ?>
    </div>
    <?php if ($hero): ?>
      <div class="hero-right">
        <a class="play-button" href="<?= e(base_url('index.php?page=post&slug=' . urlencode((string) $hero['slug']))) ?>" aria-label="Read top story">&#9654;</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<div class="content-layout">
  <section>
    <section class="section-head"><h2>Trending stories</h2></section>
    <?php if ($hasPosts): ?>
      <section class="trending-grid fade-up">
        <?php foreach ($featured['items'] as $post): ?>
          <article class="card trending-card">
            <?php if (!empty($post['image_url'])): ?>
              <a class="thumb" href="<?= e(base_url('index.php?page=post&slug=' . urlencode((string) $post['slug']))) ?>" style="background-image: url('<?= e((string) $post['image_url']) ?>')" aria-label="<?= e((string) $post['title']) ?>"></a>
            <?php else: ?>
              <a class="thumb thumb--empty" href="<?= e(base_url('index.php?page=post&slug=' . urlencode((string) $post['slug']))) ?>"></a>
            <?php endif; ?>
            <div class="trending-body">
              <p class="pill"><?= e((string) ($post['category_name'] ?? 'General')) ?></p>
              <h3><a href="<?= e(base_url('index.php?page=post&slug=' . urlencode((string) $post['slug']))) ?>"><?= e((string) $post['title']) ?></a></h3>
              <p class="muted"><?= e((string) $post['excerpt']) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </section>
    <?php else: ?>
      <?php render_empty_state('Stories will appear here once they are published.'); ?>
    <?php endif; ?>

    <?php if (!empty($list['items'])): ?>
      <section class="section-head"><h2>Featured news</h2></section>
      <div class="featured-carousel fade-up">
        <?php foreach ($list['items'] as $post): ?>
          <article class="carousel-item card">
            <a href="<?= e(base_url('index.php?page=post&slug=' . urlencode((string) $post['slug']))) ?>">
              <?php if (!empty($post['image_url'])): ?>
                <img src="<?= e((string) $post['image_url']) ?>" alt="<?= e((string) $post['title']) ?>">
              <?php else: ?>
                <div class="carousel-placeholder" aria-hidden="true"></div>
              <?php endif; ?>
              <div class="carousel-caption">
                <h4><?= e((string) $post['title']) ?></h4>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <aside class="stack">
    <article class="card">
      <h3>Latest stories</h3>
      <?php if (!empty($list['items'])): ?>
        <ul class="latest-list">
          <?php foreach ($list['items'] as $post): ?>
            <li>
              <a href="<?= e(base_url('index.php?page=post&slug=' . urlencode((string) $post['slug']))) ?>"><?= e((string) $post['title']) ?></a>
              <p class="muted"><?= e((string) excerpt((string) $post['excerpt'], 80)) ?></p>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted">No stories published yet.</p>
      <?php endif; ?>
    </article>

    <article class="card">
      <h3>Categories</h3>
      <?php foreach (fetch_categories() as $cat): ?>
        <p><a href="<?= e(base_url('index.php?page=category&slug=' . urlencode((string) $cat['slug']))) ?>"><?= e((string) $cat['name']) ?></a></p>
      <?php endforeach; ?>
    </article>

    <?php render_sidebar_ads(); ?>
  </aside>
</div>

<?php render_public_footer(); ?>
