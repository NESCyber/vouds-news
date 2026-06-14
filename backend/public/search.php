<?php
declare(strict_types=1);

$query = trim((string) ($_GET['q'] ?? ''));
$list = fetch_posts_page((int) ($_GET['p'] ?? 1), 8, null, $query !== '' ? $query : null);

render_public_header('Search');
?>
<div class="content-layout">
  <section class="search-page">
    <div class="section-head">
      <h2>Search</h2>
    </div>
    <?php render_search_form($query); ?>

    <?php if ($query === ''): ?>
      <?php render_empty_state('Enter a keyword to find stories by title, excerpt, or content.', 'Browse home', base_url('index.php')); ?>
    <?php elseif (empty($list['items'])): ?>
      <?php render_empty_state('No stories matched "' . $query . '". Try a different keyword.', 'Back to home', base_url('index.php')); ?>
    <?php else: ?>
      <section class="section-head">
        <h2><?= (int) $list['total'] ?> result<?= (int) $list['total'] === 1 ? '' : 's' ?> for "<?= e($query) ?>"</h2>
      </section>
      <section class="post-grid fade-up">
        <?php foreach ($list['items'] as $post): ?>
          <article class="card post-card">
            <a href="<?= e(base_url('index.php?page=post&slug=' . urlencode((string) $post['slug']))) ?>">
              <?php if (!empty($post['image_url'])): ?>
                <img class="post-image" src="<?= e((string) $post['image_url']) ?>" alt="<?= e((string) $post['title']) ?>">
              <?php else: ?>
                <div class="post-image post-image--empty" aria-hidden="true"></div>
              <?php endif; ?>
              <div class="post-body">
                <h3><?= e((string) $post['title']) ?></h3>
                <p class="muted"><?= e((string) $post['excerpt']) ?></p>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </section>
      <?= pagination_links($list['page'], $list['pages'], 'search', ['q' => $query]) ?>
    <?php endif; ?>
  </section>

  <aside class="stack">
    <?php render_sidebar_ads(); ?>
  </aside>
</div>
<?php render_public_footer(); ?>
