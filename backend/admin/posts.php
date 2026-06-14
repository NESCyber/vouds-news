<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        db_execute('DELETE FROM posts WHERE id = :id', [':id' => $id]);
        flash_set('success', 'Post deleted.');
    }
    header('Location: ' . admin_url('posts.php'));
    exit;
}

$posts = db_fetch_all(
    'SELECT p.id, p.title, p.slug, p.status, c.name AS category_name
     FROM posts p
     LEFT JOIN categories c ON c.id = p.category_id
     ORDER BY p.created_at DESC'
);

admin_layout_start('Posts');
?>
<section class="card fade-up">
  <div class="section-head"><h2>All Posts</h2><a class="btn btn-solid" href="<?= e(admin_url('post-form.php')) ?>">New Post</a></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($posts as $post): ?>
        <tr>
          <td><?= e((string) $post['title']) ?></td>
          <td><?= e((string) ($post['category_name'] ?? '-')) ?></td>
          <td><?= e((string) $post['status']) ?></td>
          <td class="actions">
            <a class="btn" href="<?= e(admin_url('post-form.php?id=' . (int) $post['id'])) ?>">Edit</a>
            <form method="post" onsubmit="return confirm('Delete this post?')">
              <?= csrf_input() ?>
              <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
              <button class="btn" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php admin_layout_end(); ?>
