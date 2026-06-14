<?php
declare(strict_types=1);

$slug = (string) ($_GET['slug'] ?? '');
$category = $slug !== '' ? db_fetch_one('SELECT id, name, slug FROM categories WHERE slug = :slug LIMIT 1', [':slug' => $slug]) : null;

if (!$category) {
    http_response_code(404);
    render_public_header('Category Not Found');
    render_empty_state('That category does not exist or may have been removed.', 'Back to home', base_url('index.php'));
    render_public_footer();
    return;
}

$list = fetch_posts_page((int) ($_GET['p'] ?? 1), 8, (string) $category['slug']);

render_public_header('Category: ' . (string) $category['name']);
?>
<div class="content-layout">
  <section>
    <section class="section-head">
      <h2><?= e((string) $category['name']) ?></h2>
      <a class="btn" href="<?= e(base_url('index.php')) ?>">All stories</a>
    </section>

    <?php if (empty($list['items'])): ?>
      <?php render_empty_state('No published stories in this category yet.', 'Browse home', base_url('index.php')); ?>
    <?php else: ?>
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
      <?= pagination_links($list['page'], $list['pages'], 'category', ['slug' => (string) $category['slug']]) ?>
    <?php endif; ?>
  </section>

  <aside class="stack">
    <?php render_sidebar_ads(); ?>
  </aside>
</div>
<?php render_public_footer(); ?>
