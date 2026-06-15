<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_admin();

$stats = [
    'posts' => (int) (db_fetch_one('SELECT COUNT(*) AS total FROM posts')['total'] ?? 0),
    'categories' => (int) (db_fetch_one('SELECT COUNT(*) AS total FROM categories')['total'] ?? 0),
    'ads' => (int) (db_fetch_one('SELECT COUNT(*) AS total FROM ads')['total'] ?? 0),
    'subscribers' => (int) (db_fetch_one('SELECT COUNT(*) AS total FROM subscribers')['total'] ?? 0),
    'views' => (int) (db_fetch_one('SELECT SUM(views) AS total FROM posts')['total'] ?? 0),
    'comments' => (int) (db_fetch_one('SELECT COUNT(*) AS total FROM comments WHERE status = "pending"')['total'] ?? 0),
];

$recentPosts = db_fetch_all('SELECT id, title, status, published_at FROM posts ORDER BY created_at DESC LIMIT 5');
$topPosts = db_fetch_all('SELECT id, title, slug, views, status, published_at FROM posts WHERE status = "published" ORDER BY views DESC LIMIT 5');

// Fetch past 7 days daily views
$dailyTraffic = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('D', strtotime("-$i days"));
    $dailyTraffic[$date] = [
        'label' => $label,
        'count' => 0
    ];
}

$trafficData = db_fetch_all(
    'SELECT view_date, SUM(view_count) AS total 
     FROM post_views_daily 
     WHERE view_date >= :start_date 
     GROUP BY view_date',
    [':start_date' => date('Y-m-d', strtotime('-6 days'))]
);

foreach ($trafficData as $row) {
    $date = (string) $row['view_date'];
    if (isset($dailyTraffic[$date])) {
        $dailyTraffic[$date]['count'] = (int) $row['total'];
    }
}

$maxViews = max(1, ...array_column($dailyTraffic, 'count'));

admin_layout_start('Dashboard');
?>
<section class="stats-grid fade-up">
  <article class="card stat"><h3>Total Views</h3><p><?= number_format($stats['views']) ?></p></article>
  <article class="card stat"><h3>Subscribers</h3><p><?= number_format($stats['subscribers']) ?></p></article>
  <article class="card stat"><h3>Pending Comments</h3><p><?= number_format($stats['comments']) ?></p></article>
  <article class="card stat"><h3>Total Posts</h3><p><?= number_format($stats['posts']) ?></p></article>
</section>

<!-- Traffic Analytics Chart -->
<section class="card fade-up" style="margin-top: 1.5rem;">
  <h3>7-Day Visitor Traffic (Post Views)</h3>
  <div class="analytics-chart-container">
    <div class="chart-bars-wrap">
      <?php foreach ($dailyTraffic as $date => $data): 
        $pct = (int)round(($data['count'] / $maxViews) * 100);
      ?>
        <div class="chart-bar-item">
          <div class="chart-bar-height" style="height: <?= max(4, $pct) ?>%;">
            <span class="chart-bar-value"><?= $data['count'] ?></span>
          </div>
          <span class="chart-bar-label"><?= $data['label'] ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<div class="content-layout" style="margin-top: 1.5rem;">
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

  <section class="card fade-up">
    <div class="section-head"><h2>Trending Stories (Views)</h2></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Title</th><th>Views</th></tr></thead>
        <tbody>
        <?php foreach ($topPosts as $post): ?>
          <tr>
            <td><a href="<?= e(base_url('index.php?page=post&slug=' . urlencode((string)$post['slug']))) ?>" target="_blank" style="text-decoration: underline;"><?= e((string) $post['title']) ?></a></td>
            <td><strong><?= number_format((int)$post['views']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php admin_layout_end(); ?>
