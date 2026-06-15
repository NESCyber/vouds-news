<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    $action = (string) ($_POST['action'] ?? '');
    
    if ($action === 'admin_reply') {
        $postId = (int) ($_POST['post_id'] ?? 0);
        $parentId = (int) ($_POST['parent_id'] ?? 0);
        $replyContent = trim((string) ($_POST['reply_content'] ?? ''));
        
        $admin = admin_user();
        $adminName = $admin ? $admin['name'] : 'Admin';
        $adminEmail = $admin ? $admin['email'] : 'admin@vouds.local';
        
        if ($postId > 0 && $parentId > 0 && $replyContent !== '') {
            if (create_admin_comment_reply($postId, $parentId, $adminName, $adminEmail, $replyContent)) {
                flash_set('success', 'Admin reply posted successfully.');
            } else {
                flash_set('error', 'Could not post reply.');
            }
        } else {
            flash_set('error', 'Reply content cannot be empty.');
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            if ($action === 'approve') {
                update_comment_status($id, 'approved');
                flash_set('success', 'Comment approved.');
            } elseif ($action === 'spam') {
                update_comment_status($id, 'spam');
                flash_set('success', 'Comment marked as spam.');
            } elseif ($action === 'delete') {
                delete_comment($id);
                flash_set('success', 'Comment deleted.');
            }
        }
    }
    header('Location: ' . admin_url('comments.php'));
    exit;
}

$comments = fetch_all_comments_admin();

admin_layout_start('Comments');
?>
<section class="card fade-up">
  <div class="section-head"><h2>All Comments</h2></div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Author</th>
          <th>Comment</th>
          <th>Story</th>
          <th>Status</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($comments)): ?>
        <tr><td colspan="6" class="muted" style="text-align:center;">No comments found.</td></tr>
      <?php else: ?>
        <?php foreach ($comments as $c): ?>
          <tr>
            <td>
              <strong><?= e((string)$c['author_name']) ?></strong><br>
              <span class="muted" style="font-size:0.82rem;"><?= e((string)$c['author_email']) ?></span>
            </td>
            <td>
              <?php if (!empty($c['parent_id'])): ?>
                <span style="font-size: 0.75rem; background: var(--line); color: var(--text); padding: 0.15rem 0.35rem; border-radius: 4px; display: inline-block; margin-bottom: 0.3rem;">Reply to #<?= (int)$c['parent_id'] ?></span><br>
              <?php endif; ?>
              <div style="max-width:320px; white-space:pre-wrap; font-size:0.92rem;"><?= e((string)$c['content']) ?></div>
              
              <!-- Inline Admin Reply Form -->
              <button class="btn" type="button" onclick="document.getElementById('admin-reply-<?= (int)$c['id'] ?>').style.display = 'block'; this.style.display = 'none';" style="min-height:unset; padding:0.25rem 0.5rem; font-size:0.78rem; margin-top:0.4rem; cursor:pointer;">Write Reply</button>
              <div id="admin-reply-<?= (int)$c['id'] ?>" style="display:none; margin-top:0.5rem;">
                <form method="post" class="inline-form">
                  <?= csrf_input() ?>
                  <input type="hidden" name="action" value="admin_reply">
                  <input type="hidden" name="post_id" value="<?= (int)$c['post_id'] ?>">
                  <input type="hidden" name="parent_id" value="<?= (int)$c['id'] ?>">
                  <textarea class="input" name="reply_content" rows="2" placeholder="Write admin reply..." required style="font-size:0.85rem; padding:0.4rem; min-width:280px;"></textarea>
                  <div style="display:flex; gap:0.4rem; margin-top:0.3rem;">
                    <button class="btn btn-solid" type="submit" style="min-height:unset; padding:0.3rem 0.6rem; font-size:0.8rem;">Send Reply</button>
                    <button class="btn" type="button" onclick="this.parentNode.parentNode.parentNode.style.display = 'none'; this.parentNode.parentNode.parentNode.previousElementSibling.style.display = 'inline-block';" style="min-height:unset; padding:0.3rem 0.6rem; font-size:0.8rem; cursor:pointer;">Cancel</button>
                  </div>
                </form>
              </div>
            </td>
            <td>
              <a href="<?= e(base_url('index.php?page=post&slug=' . urlencode((string)$c['post_slug']))) ?>" target="_blank" style="text-decoration: underline; font-size:0.92rem;">
                <?= e((string)$c['post_title']) ?>
              </a>
            </td>
            <td>
              <?php 
              $status = (string)$c['status'];
              $class = 'ad-status ';
              if ($status === 'approved') {
                  $class .= 'ad-status--live';
              } elseif ($status === 'pending') {
                  $class .= 'ad-status--scheduled';
              } else {
                  $class .= 'ad-status--expired';
              }
              ?>
              <span class="<?= $class ?>"><?= ucfirst($status) ?></span>
            </td>
            <td style="font-size:0.85rem;"><?= e(date('M d, Y g:i a', strtotime((string)$c['created_at']))) ?></td>
            <td>
              <div class="actions">
                <?php if ($status !== 'approved'): ?>
                  <form method="post" style="display:inline;">
                    <?= csrf_input() ?>
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="btn" type="submit" style="min-height:unset; padding:0.35rem 0.65rem; font-size:0.85rem;">Approve</button>
                  </form>
                <?php endif; ?>
                <?php if ($status !== 'spam'): ?>
                  <form method="post" style="display:inline;">
                    <?= csrf_input() ?>
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <input type="hidden" name="action" value="spam">
                    <button class="btn" type="submit" style="min-height:unset; padding:0.35rem 0.65rem; font-size:0.85rem;">Spam</button>
                  </form>
                <?php endif; ?>
                <form method="post" style="display:inline;" onsubmit="return confirm('Delete this comment?')">
                  <?= csrf_input() ?>
                  <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button class="btn" type="submit" style="min-height:unset; padding:0.35rem 0.65rem; font-size:0.85rem;">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php admin_layout_end(); ?>
