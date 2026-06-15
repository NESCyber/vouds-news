<?php
declare(strict_types=1);

// Fetch hero post: latest featured post, falling back to latest published post if none
$heroList = fetch_featured_posts(1);
$hero = !empty($heroList) ? $heroList[0] : null;
if (!$hero) {
    $latestList = fetch_latest_posts(1);
    $hero = !empty($latestList) ? $latestList[0] : null;
}
$excludeId = $hero ? (int)$hero['id'] : null;

// Fetch carousel posts: other featured posts, falling back to latest if count < 3
$carouselPosts = fetch_featured_posts(5, $excludeId);
if (count($carouselPosts) < 3) {
    $needed = 5 - count($carouselPosts);
    $excludeIds = [];
    if ($excludeId !== null) {
        $excludeIds[] = $excludeId;
    }
    foreach ($carouselPosts as $cp) {
        $excludeIds[] = (int)$cp['id'];
    }
    
    $excludeSql = '';
    if (!empty($excludeIds)) {
        $excludeSql = ' AND p.id NOT IN (' . implode(',', $excludeIds) . ')';
    }
    
    $fillPosts = db_fetch_all(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM posts p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.status = "published"' . $excludeSql . '
         ORDER BY p.published_at DESC
         LIMIT ' . (int)$needed
    );
    $carouselPosts = array_merge($carouselPosts, $fillPosts);
}

// Fetch latest posts for the Sidebar (excluding hero)
$sidebarLatest = fetch_latest_posts(5, $excludeId);

// Fetch trending posts by view count
$trendingPosts = db_fetch_all(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM posts p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.status = "published"
     ORDER BY p.views DESC, p.published_at DESC
     LIMIT 3'
);

// Fetch active poll
$activePoll = fetch_active_poll();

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
    <?php if (!empty($trendingPosts)): ?>
      <section class="trending-grid fade-up">
        <?php foreach ($trendingPosts as $post): ?>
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

    <?php if (!empty($carouselPosts)): ?>
      <section class="section-head"><h2>Featured news</h2></section>
      <div class="featured-carousel fade-up">
        <?php foreach ($carouselPosts as $post): ?>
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
    <!-- Quick Poll Widget -->
    <?php if ($activePoll): ?>
      <article class="card">
        <h3>Quick Poll</h3>
        <div id="poll-widget-container">
          <?php
          $pollId = (int)$activePoll['id'];
          $cookieName = 'vouds_poll_voted_' . $pollId;
          $voted = isset($_COOKIE[$cookieName]);
          
          if ($voted): 
            $totalVotes = array_sum(array_column($activePoll['options'], 'votes'));
          ?>
            <div class="poll-widget">
              <p class="poll-question"><?= e((string)$activePoll['question']) ?></p>
              <div class="poll-results-list">
                <?php foreach ($activePoll['options'] as $opt): 
                  $pct = $totalVotes > 0 ? (int)round(($opt['votes'] / $totalVotes) * 100) : 0;
                ?>
                  <div class="poll-result-bar-wrapper">
                    <div class="poll-result-info">
                      <span class="poll-result-label"><?= e((string)$opt['option_text']) ?></span>
                      <span class="poll-result-percent"><?= $pct ?>%</span>
                    </div>
                    <div class="poll-result-bar-outer">
                      <div class="poll-result-bar-inner" style="width: <?= $pct ?>%;"></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              <p class="muted" style="font-size:0.85rem;margin-top:0.5rem;text-align:center;">Total votes: <?= $totalVotes ?></p>
            </div>
          <?php else: ?>
            <form id="poll-voting-form" method="post" class="poll-widget">
              <p class="poll-question"><?= e((string)$activePoll['question']) ?></p>
              <input type="hidden" name="poll_id" value="<?= $pollId ?>">
              <div class="poll-options-list" style="margin-bottom: 0.75rem;">
                <?php foreach ($activePoll['options'] as $opt): ?>
                  <label class="poll-option-item">
                    <input type="radio" name="option_id" value="<?= (int)$opt['id'] ?>" required>
                    <span><?= e((string)$opt['option_text']) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
              <button class="btn btn-solid" type="submit" style="width:100%;">Submit Vote</button>
              <div id="poll-status" class="ajax-status"></div>
            </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endif; ?>

    <!-- Newsletter Subscriber Form -->
    <article class="card">
      <h3>Newsletter</h3>
      <p class="muted" style="margin-bottom: 0.8rem;">Get the latest stories delivered straight to your inbox.</p>
      <form id="newsletter-subscribe-form" method="post" class="newsletter-form-group">
        <input class="input" type="email" name="email" placeholder="email@example.com" required>
        <button class="btn btn-solid" type="submit">Subscribe</button>
      </form>
      <div id="newsletter-status" class="ajax-status"></div>
    </article>

    <article class="card">
      <h3>Latest stories</h3>
      <?php if (!empty($sidebarLatest)): ?>
        <ul class="latest-list">
          <?php foreach ($sidebarLatest as $post): ?>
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
