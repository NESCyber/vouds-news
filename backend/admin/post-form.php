<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$post = null;

if ($id > 0) {
    $post = db_fetch_one('SELECT * FROM posts WHERE id = :id LIMIT 1', [':id' => $id]);
    if (!$post) {
        flash_set('error', 'Post not found.');
        header('Location: ' . admin_url('posts.php'));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $id = (int) ($_POST['id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    $slug = trim((string) ($_POST['slug'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $excerptText = trim((string) ($_POST['excerpt'] ?? ''));
    $content = trim((string) ($_POST['content'] ?? ''));
    $imageUrl = trim((string) ($_POST['image_url'] ?? ''));
    $status = (string) ($_POST['status'] ?? 'draft');

    $seoTitle = trim((string) ($_POST['seo_title'] ?? ''));
    $seoDescription = trim((string) ($_POST['seo_description'] ?? ''));
    $seoKeywords = trim((string) ($_POST['seo_keywords'] ?? ''));
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

    // handle uploaded image file (optional)
    $uploadedImage = save_uploaded_image('image_file');

    if ($title === '' || $content === '') {
        flash_set('error', 'Title and content are required.');
        header('Location: ' . admin_url('post-form.php' . ($id > 0 ? '?id=' . $id : '')));
        exit;
    }

    if ($slug === '') {
        $slug = slugify($title);
    }

    if ($excerptText === '') {
        $excerptText = excerpt($content);
    }

    $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;

    if ($id > 0) {
      // determine published_at for update: preserve existing if already set when publishing
      $publishedAtForUpdate = null;
      if ($status === 'published') {
        $publishedAtForUpdate = !empty($post['published_at']) ? $post['published_at'] : ($publishedAt ?? null);
      }

      db_execute(
        'UPDATE posts
         SET category_id = :category_id, title = :title, slug = :slug, excerpt = :excerpt, content = :content,
           image_url = :image_url, status = :status, published_at = :published_at,
           seo_title = :seo_title, seo_description = :seo_description, seo_keywords = :seo_keywords,
           is_featured = :is_featured
         WHERE id = :id',
        [
          ':id' => $id,
          ':category_id' => $categoryId > 0 ? $categoryId : null,
          ':title' => $title,
          ':slug' => $slug,
          ':excerpt' => $excerptText,
          ':content' => $content,
          ':image_url' => $uploadedImage !== null ? $uploadedImage : ($imageUrl !== '' ? $imageUrl : null),
          ':status' => $status,
          ':published_at' => $publishedAtForUpdate,
          ':seo_title' => $seoTitle !== '' ? $seoTitle : null,
          ':seo_description' => $seoDescription !== '' ? $seoDescription : null,
          ':seo_keywords' => $seoKeywords !== '' ? $seoKeywords : null,
          ':is_featured' => $isFeatured,
        ]
      );
      // if uploaded new image, remove old local image
      if ($uploadedImage !== null && !empty($post['image_url'])) {
        unlink_local_image((string) $post['image_url']);
      }
      flash_set('success', 'Post updated.');
    } else {
      $finalImage = $uploadedImage !== null ? $uploadedImage : ($imageUrl !== '' ? $imageUrl : null);

      db_execute(
            'INSERT INTO posts (category_id, title, slug, excerpt, content, image_url, status, published_at, seo_title, seo_description, seo_keywords, is_featured)
             VALUES (:category_id, :title, :slug, :excerpt, :content, :image_url, :status, :published_at, :seo_title, :seo_description, :seo_keywords, :is_featured)',
            [
                ':category_id' => $categoryId > 0 ? $categoryId : null,
                ':title' => $title,
                ':slug' => $slug,
                ':excerpt' => $excerptText,
                ':content' => $content,
                ':image_url' => $finalImage,
                ':status' => $status,
                ':published_at' => $publishedAt,
                ':seo_title' => $seoTitle !== '' ? $seoTitle : null,
                ':seo_description' => $seoDescription !== '' ? $seoDescription : null,
                ':seo_keywords' => $seoKeywords !== '' ? $seoKeywords : null,
                ':is_featured' => $isFeatured,
            ]
        );
        flash_set('success', 'Post created.');
    }

    header('Location: ' . admin_url('posts.php'));
    exit;
}

$categories = fetch_categories();
admin_layout_start($post ? 'Edit Post' : 'New Post');
?>
<section class="card fade-up">
  <form method="post" class="form-grid" enctype="multipart/form-data">
    <?= csrf_input() ?>
    <input type="hidden" name="id" value="<?= (int) ($post['id'] ?? 0) ?>">

    <label>Title
      <input class="input" type="text" name="title" value="<?= e((string) ($post['title'] ?? '')) ?>" required>
    </label>

    <label>Slug
      <input class="input" type="text" name="slug" value="<?= e((string) ($post['slug'] ?? '')) ?>">
    </label>

    <label>Category
      <select class="input" name="category_id">
        <option value="0">Uncategorized</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= (int) ($post['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>><?= e((string) $cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label>Status
      <select class="input" name="status">
        <option value="draft" <?= (string) ($post['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
        <option value="published" <?= (string) ($post['status'] ?? 'draft') === 'published' ? 'selected' : '' ?>>Published</option>
      </select>
    </label>

    <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; user-select: none; margin-top: auto; padding-bottom: 0.5rem;">
      <input type="checkbox" name="is_featured" value="1" <?= !empty($post['is_featured']) ? 'checked' : '' ?> style="width: 18px; height: 18px; margin: 0; cursor: pointer;">
      <strong>Feature on Homepage</strong>
    </label>

    <label>Current image
      <?php if (!empty($post['image_url'])): ?>
        <div class="thumb-preview"><img src="<?= e((string) $post['image_url']) ?>" alt="current image"></div>
      <?php else: ?>
        <div class="muted">No image</div>
      <?php endif; ?>
    </label>

    <label class="full">Upload image
      <input class="input" type="file" name="image_file" accept="image/*">
      <small class="muted">Or provide an external URL below</small>
    </label>

    <label class="full">Image URL (optional)
      <input class="input" type="url" name="image_url" value="<?= e((string) ($post['image_url'] ?? '')) ?>">
    </label>

    <label class="full">Excerpt
      <textarea class="input" name="excerpt" rows="3"><?= e((string) ($post['excerpt'] ?? '')) ?></textarea>
    </label>

    <label class="full">Content
      <textarea class="input" name="content" rows="12" required><?= e((string) ($post['content'] ?? '')) ?></textarea>
    </label>

    <div class="full" style="border-top: 1px solid var(--line); margin-top: 1.2rem; padding-top: 1.2rem;">
      <h3 style="margin: 0 0 0.5rem 0; font-size:1.15rem;">SEO Metadata (Optional)</h3>
    </div>

    <label class="full">SEO Title
      <input class="input" type="text" name="seo_title" value="<?= e((string) ($post['seo_title'] ?? '')) ?>" placeholder="Custom title tag (max 70 chars)">
    </label>

    <label class="full">SEO Description
      <textarea class="input" name="seo_description" rows="2" placeholder="Custom description tag (max 160 chars)"><?= e((string) ($post['seo_description'] ?? '')) ?></textarea>
    </label>

    <label class="full">SEO Keywords
      <input class="input" type="text" name="seo_keywords" value="<?= e((string) ($post['seo_keywords'] ?? '')) ?>" placeholder="Comma-separated keywords, e.g. news, update">
    </label>

    <div class="full actions">
      <button class="btn btn-solid" type="submit">Save Post</button>
      <a class="btn" href="<?= e(admin_url('posts.php')) ?>">Cancel</a>
    </div>
  </form>
</section>
<?php admin_layout_end(); ?>
