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

$postId = (int) $post['id'];
if (!isset($_SESSION['viewed_posts'])) {
    $_SESSION['viewed_posts'] = [];
}
if (!in_array($postId, $_SESSION['viewed_posts'], true)) {
    increment_post_views($postId);
    $_SESSION['viewed_posts'][] = $postId;
    $post['views'] = (int) $post['views'] + 1; // Sync local display variable
}

$comments = fetch_comments_for_post($postId);

render_public_header((string) $post['title'], $post);
?>
<div class="content-layout">
  <div>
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
      <p class="muted">
        Published: <?= e((string) date('M d, Y', strtotime((string) $post['published_at']))) ?> 
        &bull; 
        Views: <?= (int) ($post['views'] ?? 0) ?>
        &bull; 
        ⏱️ <?= estimate_read_time((string) $post['content']) ?> min read
      </p>
      <?php if (!empty($post['image_url'])): ?>
        <img class="article-image" src="<?= e((string) $post['image_url']) ?>" alt="<?= e((string) $post['title']) ?>">
      <?php endif; ?>
      <div class="article-content"><?= nl2br(e((string) $post['content'])) ?></div>

<?php
$totalCommentsCount = 0;
$countRecursive = function($commentList) use (&$countRecursive, &$totalCommentsCount) {
    foreach ($commentList as $c) {
        $totalCommentsCount++;
        if (!empty($c['replies'])) {
            $countRecursive($c['replies']);
        }
    }
};
$countRecursive($comments);

if (!function_exists('render_comment_item')) {
    function render_comment_item(array $c, int $postId, int $depth = 0): void {
        ?>
        <article class="comment-card <?= $depth > 0 ? 'comment-card--reply' : '' ?>" style="margin-left: <?= min(3, $depth) * 1.5 ?>rem;">
          <div class="comment-header">
            <span class="comment-author"><?= e((string) $c['author_name']) ?></span>
            <span class="comment-date"><?= e(date('M d, Y \a\t g:i a', strtotime((string) $c['created_at']))) ?></span>
          </div>
          <div class="comment-body"><?= nl2br(e((string) $c['content'])) ?></div>
          <div class="comment-actions" style="margin-top: 0.4rem;">
            <button class="btn btn-reply-toggle" type="button" data-reply-to="<?= (int)$c['id'] ?>" style="min-height:unset; padding:0.2rem 0.5rem; font-size:0.8rem; background:transparent; border:1px solid var(--border-color); color:var(--text-muted); cursor:pointer;">Reply</button>
          </div>
          
          <!-- Inline Reply Form (hidden by default) -->
          <div class="reply-form-container" id="reply-form-<?= (int)$c['id'] ?>" style="display:none; margin-top: 0.8rem; padding: 0.8rem; background: var(--bg-card); border-left: 2px solid var(--primary-color);">
            <form class="comment-submission-form-nested comment-form" method="post">
              <?= csrf_input() ?>
              <input type="hidden" name="post_id" value="<?= $postId ?>">
              <input type="hidden" name="parent_id" value="<?= (int)$c['id'] ?>">
              
              <div class="form-grid" style="margin-bottom: 0.6rem;">
                <label>Name
                  <input class="input" type="text" name="name" required placeholder="Your name">
                </label>
                <label>Email (will not be published)
                  <input class="input" type="email" name="email" required placeholder="your.email@example.com">
                </label>
              </div>
              <label style="display: block; margin-bottom: 0.6rem;">Reply
                <textarea class="input" name="content" rows="3" required placeholder="Write your reply here..."></textarea>
              </label>
              <div style="display:flex; gap:0.5rem;">
                <button class="btn btn-solid" type="submit" style="min-height:unset; padding: 0.4rem 0.8rem; font-size: 0.85rem;">Submit Reply</button>
                <button class="btn btn-reply-cancel" type="button" data-reply-to="<?= (int)$c['id'] ?>" style="min-height:unset; padding: 0.4rem 0.8rem; font-size: 0.85rem; cursor:pointer;">Cancel</button>
              </div>
              <div class="ajax-status nested-comment-status" style="margin-top:0.4rem;"></div>
            </form>
          </div>
        </article>
        <?php
        if (!empty($c['replies'])) {
            foreach ($c['replies'] as $reply) {
                render_comment_item($reply, $postId, $depth + 1);
            }
        }
    }
}
?>

      <!-- Comments Section -->
      <section class="comments-section">
        <h2>Comments (<?= $totalCommentsCount ?>)</h2>
        
        <div class="comments-list">
          <?php if (empty($comments)): ?>
            <p class="muted">No comments yet. Be the first to share your thoughts!</p>
          <?php else: ?>
            <?php foreach ($comments as $c): ?>
              <?php render_comment_item($c, $postId); ?>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div class="comment-form-wrap">
          <h3>Leave a Comment</h3>
          <form id="comment-submission-form" class="comment-form" method="post">
            <?= csrf_input() ?>
            <input type="hidden" name="post_id" value="<?= $postId ?>">
            
            <div class="form-grid" style="margin-bottom: 0.85rem;">
              <label>Name
                <input class="input" type="text" name="name" required placeholder="Your name">
              </label>
              <label>Email (will not be published)
                <input class="input" type="email" name="email" required placeholder="your.email@example.com">
              </label>
            </div>
            
            <label style="display: block; margin-bottom: 0.85rem;">Comment
              <textarea class="input" name="content" rows="4" required placeholder="Write your comment here..."></textarea>
            </label>
            
            <button class="btn btn-solid" type="submit" style="justify-self: start;">Post Comment</button>
            <div id="comment-status" class="ajax-status"></div>
          </form>
        </div>
      </section>
    </article>
  </div>

  <aside class="stack">
    <?php render_sidebar_ads(); ?>
  </aside>
</div>
<?php render_public_footer(); ?>

