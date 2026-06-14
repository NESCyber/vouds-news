<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $ad = fetch_ad_by_id($id);
            if ($ad && !empty($ad['image_url'])) {
                unlink_local_image((string) $ad['image_url']);
            }
            db_execute('DELETE FROM ads WHERE id = :id', [':id' => $id]);
            flash_set('success', 'Ad deleted.');
        }
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            db_execute('UPDATE ads SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id', [':id' => $id]);
            flash_set('success', 'Ad status updated.');
        }
    }

    redirect('backend/admin/ads.php');
}

$ads = db_fetch_all('SELECT * FROM ads ORDER BY created_at DESC');
admin_layout_start('Ads');
?>
<section class="card fade-up">
  <div class="section-head">
    <h2>All Ads</h2>
    <a class="btn btn-solid" href="<?= e(admin_url('ad-form.php')) ?>">New Ad</a>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Preview</th>
          <th>Title</th>
          <th>Position</th>
          <th>Status</th>
          <th>Schedule</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($ads === []): ?>
        <tr>
          <td colspan="6" class="muted">No ads yet. Create your first banner or popup.</td>
        </tr>
      <?php endif; ?>
      <?php foreach ($ads as $ad): ?>
        <?php $status = ad_schedule_status($ad); ?>
        <tr>
          <td>
            <?php if (!empty($ad['image_url'])): ?>
              <img class="ad-table-thumb" src="<?= e((string) $ad['image_url']) ?>" alt="<?= e((string) $ad['title']) ?>">
            <?php else: ?>
              <span class="muted">No image</span>
            <?php endif; ?>
          </td>
          <td><?= e((string) $ad['title']) ?></td>
          <td><?= e(ucfirst((string) $ad['position'])) ?></td>
          <td><span class="ad-status ad-status--<?= e($status) ?>"><?= e(ad_schedule_label($status)) ?></span></td>
          <td class="ad-schedule">
            <?php if (!empty($ad['start_at']) || !empty($ad['end_at'])): ?>
              <?php if (!empty($ad['start_at'])): ?>
                <span>From <?= e(date('M d, Y H:i', strtotime((string) $ad['start_at']))) ?></span>
              <?php endif; ?>
              <?php if (!empty($ad['end_at'])): ?>
                <span>To <?= e(date('M d, Y H:i', strtotime((string) $ad['end_at']))) ?></span>
              <?php endif; ?>
            <?php else: ?>
              <span class="muted">Always on</span>
            <?php endif; ?>
          </td>
          <td class="actions">
            <a class="btn" href="<?= e(admin_url('ad-form.php?id=' . (int) $ad['id'])) ?>">Edit</a>
            <form method="post">
              <?= csrf_input() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?= (int) $ad['id'] ?>">
              <button class="btn" type="submit"><?= (int) $ad['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
            </form>
            <form method="post" onsubmit="return confirm('Delete this ad?')">
              <?= csrf_input() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $ad['id'] ?>">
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
