<?php
declare(strict_types=1);

$slug = (string) ($_GET['slug'] ?? '');
$post = $slug !== '' ? fetch_post_by_slug($slug) : null;

if (!$post) {
    http_response_code(404);
    render_public_header('Post Not Found');
    render_empty_state('The article you are looking for does not exist or is no longer published.', 'Back to home', base_url('index.php'));
    render_public_footer();
    return;
}

render_public_header((string) $post['title']);
?>
<div class="content-layout">
  <article class="card article fade-up">
    <div class="article-meta">
      <?php if (!empty($post['category_slug'])): ?>
        <a class="pill pill-link" href="<?= e(base_url('index.php?page=category&slug=' . urlencode((string) $post['category_slug']))) ?>"><?= e((string) ($post['category_name'] ?? 'General')) ?></a>
      <?php else: ?>
        <p class="pill"><?= e((string) ($post['category_name'] ?? 'General')) ?></p>
      <?php endif; ?>
      <a class="article-back muted" href="<?= e(base_url('index.php')) ?>">&larr; Back to home</a>
    </div>
    <h1><?= e((string) $post['title']) ?></h1>
    <p class="muted">Published: <?= e((string) date('M d, Y', strtotime((string) $post['published_at']))) ?></p>
    <?php if (!empty($post['image_url'])): ?>
      <img class="article-image" src="<?= e((string) $post['image_url']) ?>" alt="<?= e((string) $post['title']) ?>">
    <?php endif; ?>
    <div class="article-content"><?= nl2br(e((string) $post['content'])) ?></div>
  </article>

  <aside class="stack">
    <?php render_sidebar_ads(); ?>
  </aside>
</div>
<?php render_public_footer(); ?>
