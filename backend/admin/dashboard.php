<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_admin();

$stats = [
    'posts' => (int) (db_fetch_one('SELECT COUNT(*) AS total FROM posts')['total'] ?? 0),
    'categories' => (int) (db_fetch_one('SELECT COUNT(*) AS total FROM categories')['total'] ?? 0),
    'ads' => (int) (db_fetch_one('SELECT COUNT(*) AS total FROM ads')['total'] ?? 0),
];

$recentPosts = db_fetch_all('SELECT id, title, status, published_at FROM posts ORDER BY created_at DESC LIMIT 6');

admin_layout_start('Dashboard');
?>
<section class="stats-grid fade-up">
  <article class="card stat"><h3>Posts</h3><p><?= $stats['posts'] ?></p></article>
  <article class="card stat"><h3>Categories</h3><p><?= $stats['categories'] ?></p></article>
  <article class="card stat"><h3>Ads</h3><p><?= $stats['ads'] ?></p></article>
</section>

<section class="card fade-up">
  <div class="section-head"><h2>Recent Posts</h2><a class="btn" href="<?= e(admin_url('posts.php')) ?>">Manage Posts</a></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Title</th><th>Status</th><th>Published</th></tr></thead>
      <tbody>
      <?php foreach ($recentPosts as $post): ?>
        <tr>
          <td><?= e((string) $post['title']) ?></td>
          <td><?= e((string) $post['status']) ?></td>
          <td><?= e((string) ($post['published_at'] ?? '-')) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php admin_layout_end(); ?>
