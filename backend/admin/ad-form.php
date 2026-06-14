<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$ad = $id > 0 ? fetch_ad_by_id($id) : null;

if ($id > 0 && !$ad) {
    flash_set('error', 'Ad not found.');
    redirect('backend/admin/ads.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $id = (int) ($_POST['id'] ?? 0);
    $existing = $id > 0 ? fetch_ad_by_id($id) : null;

    if ($id > 0 && !$existing) {
        flash_set('error', 'Ad not found.');
        redirect('backend/admin/ads.php');
    }

    $title = trim((string) ($_POST['title'] ?? ''));
    $position = (string) ($_POST['position'] ?? 'sidebar');
    $imageUrlInput = trim((string) ($_POST['image_url'] ?? ''));
    $linkUrl = trim((string) ($_POST['link_url'] ?? ''));
    $startAt = parse_datetime_local((string) ($_POST['start_at'] ?? ''));
    $endAt = parse_datetime_local((string) ($_POST['end_at'] ?? ''));
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $uploaded = save_uploaded_image('image_file');
    $finalImage = resolve_ad_image_url($uploaded, $imageUrlInput, $existing['image_url'] ?? null);

    if ($title === '') {
        flash_set('error', 'Title is required.');
        redirect('backend/admin/ad-form.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    if (!in_array($position, ad_positions(), true)) {
        flash_set('error', 'Invalid ad position.');
        redirect('backend/admin/ad-form.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    if ($finalImage === null || $finalImage === '') {
        flash_set('error', 'An image upload or image URL is required.');
        redirect('backend/admin/ad-form.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    if ($imageUrlInput !== '' && filter_var($imageUrlInput, FILTER_VALIDATE_URL) === false) {
        flash_set('error', 'Image URL must be a valid URL.');
        redirect('backend/admin/ad-form.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    if ($linkUrl !== '' && filter_var($linkUrl, FILTER_VALIDATE_URL) === false) {
        flash_set('error', 'Link URL must be a valid URL.');
        redirect('backend/admin/ad-form.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    if ($startAt !== null && $endAt !== null && strtotime($startAt) > strtotime($endAt)) {
        flash_set('error', 'End date must be after the start date.');
        redirect('backend/admin/ad-form.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    if ($existing) {
        db_execute(
            'UPDATE ads
             SET title = :title, position = :position, image_url = :image_url, link_url = :link_url,
                 is_active = :is_active, start_at = :start_at, end_at = :end_at
             WHERE id = :id',
            [
                ':id' => $id,
                ':title' => $title,
                ':position' => $position,
                ':image_url' => $finalImage,
                ':link_url' => $linkUrl !== '' ? $linkUrl : null,
                ':is_active' => $isActive,
                ':start_at' => $startAt,
                ':end_at' => $endAt,
            ]
        );

        if ($uploaded !== null && !empty($existing['image_url']) && $existing['image_url'] !== $finalImage) {
            unlink_local_image((string) $existing['image_url']);
        }

        flash_set('success', 'Ad updated.');
    } else {
        db_execute(
            'INSERT INTO ads (title, position, image_url, link_url, is_active, start_at, end_at)
             VALUES (:title, :position, :image_url, :link_url, :is_active, :start_at, :end_at)',
            [
                ':title' => $title,
                ':position' => $position,
                ':image_url' => $finalImage,
                ':link_url' => $linkUrl !== '' ? $linkUrl : null,
                ':is_active' => $isActive,
                ':start_at' => $startAt,
                ':end_at' => $endAt,
            ]
        );
        flash_set('success', 'Ad created.');
    }

    redirect('backend/admin/ads.php');
}

$ad = $ad ?? null;
admin_layout_start($ad ? 'Edit Ad' : 'New Ad');
?>
<section class="card fade-up">
  <form method="post" class="form-grid" enctype="multipart/form-data">
    <?= csrf_input() ?>
    <input type="hidden" name="id" value="<?= (int) ($ad['id'] ?? 0) ?>">

    <label>Title
      <input class="input" type="text" name="title" value="<?= e((string) ($ad['title'] ?? '')) ?>" required>
    </label>

    <label>Position
      <select class="input" name="position">
        <?php foreach (ad_positions() as $position): ?>
          <option value="<?= e($position) ?>" <?= (string) ($ad['position'] ?? 'sidebar') === $position ? 'selected' : '' ?>><?= e(ucfirst($position)) ?></option>
        <?php endforeach; ?>
      </select>
      <small class="muted">Header ads appear below the site navigation. Sidebar ads show in the right column. Only the newest active popup is shown site-wide.</small>
    </label>

    <label class="full">Current image
      <?php if (!empty($ad['image_url'])): ?>
        <div class="thumb-preview"><img src="<?= e((string) $ad['image_url']) ?>" alt="Current ad image"></div>
      <?php else: ?>
        <div class="muted">No image yet</div>
      <?php endif; ?>
    </label>

    <label class="full">Upload image
      <input class="input" type="file" name="image_file" accept="image/jpeg,image/png,image/webp">
      <small class="muted">JPG, PNG, or WebP up to 5 MB. Required for new ads unless you provide an image URL.</small>
    </label>

    <label class="full">Image URL
      <input class="input" type="url" name="image_url" value="<?= e((string) ($ad['image_url'] ?? '')) ?>" placeholder="https://example.com/banner.jpg">
    </label>

    <label class="full">Link URL
      <input class="input" type="url" name="link_url" value="<?= e((string) ($ad['link_url'] ?? '')) ?>" placeholder="https://example.com">
    </label>

    <label>Start at
      <input class="input" type="datetime-local" name="start_at" value="<?= e(format_datetime_local($ad['start_at'] ?? null)) ?>">
    </label>

    <label>End at
      <input class="input" type="datetime-local" name="end_at" value="<?= e(format_datetime_local($ad['end_at'] ?? null)) ?>">
    </label>

    <label class="check">
      <input type="checkbox" name="is_active" <?= (int) ($ad['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
      Active
    </label>

    <div class="full actions">
      <button class="btn btn-solid" type="submit">Save Ad</button>
      <a class="btn" href="<?= e(admin_url('ads.php')) ?>">Cancel</a>
    </div>
  </form>
</section>
<?php admin_layout_end(); ?>
