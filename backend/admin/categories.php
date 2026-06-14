<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name !== '') {
            db_execute('INSERT INTO categories (name, slug) VALUES (:name, :slug)', [
                ':name' => $name,
                ':slug' => slugify($name),
            ]);
            flash_set('success', 'Category created.');
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            db_execute('DELETE FROM categories WHERE id = :id', [':id' => $id]);
            flash_set('success', 'Category deleted.');
        }
    }

    header('Location: ' . admin_url('categories.php'));
    exit;
}

$categories = fetch_categories();
admin_layout_start('Categories');
?>
<section class="card fade-up">
  <h2>Create Category</h2>
  <form method="post" class="inline-form">
    <?= csrf_input() ?>
    <input type="hidden" name="action" value="create">
    <input class="input" type="text" name="name" placeholder="Category name" required>
    <button class="btn btn-solid" type="submit">Add</button>
  </form>
</section>

<section class="card fade-up">
  <h2>All Categories</h2>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Name</th><th>Slug</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($categories as $cat): ?>
        <tr>
          <td><?= e((string) $cat['name']) ?></td>
          <td><?= e((string) $cat['slug']) ?></td>
          <td>
            <form method="post" onsubmit="return confirm('Delete this category?')">
              <?= csrf_input() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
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
