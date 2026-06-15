<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    $action = (string) ($_POST['action'] ?? '');
    
    if ($action === 'create') {
        $question = trim((string) ($_POST['question'] ?? ''));
        $optsInput = $_POST['options'] ?? [];
        
        $options = [];
        if (is_array($optsInput)) {
            foreach ($optsInput as $opt) {
                $val = trim((string)$opt);
                if ($val !== '') {
                    $options[] = $val;
                }
            }
        }
        
        if ($question === '' || count($options) < 2) {
            flash_set('error', 'Please enter a question and at least 2 options.');
        } else {
            create_poll($question, $options);
            flash_set('success', 'New poll created and set to active.');
        }
    } elseif ($action === 'activate') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            set_active_poll($id);
            flash_set('success', 'Poll activated.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            delete_poll($id);
            flash_set('success', 'Poll deleted.');
        }
    }
    
    header('Location: ' . admin_url('polls.php'));
    exit;
}

$polls = fetch_polls_admin();

admin_layout_start('Polls');
?>
<div class="content-layout">
  <div>
    <section class="card fade-up">
      <div class="section-head"><h2>All Polls</h2></div>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Question & Choices</th>
              <th>Status</th>
              <th>Votes</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($polls)): ?>
            <tr><td colspan="4" class="muted" style="text-align:center;">No polls created yet.</td></tr>
          <?php else: ?>
            <?php foreach ($polls as $p): ?>
              <tr>
                <td>
                  <strong><?= e((string)$p['question']) ?></strong>
                  <ul style="margin: 0.4rem 0 0; padding-left: 1.2rem; font-size:0.88rem; list-style-type:circle;">
                    <?php foreach ($p['options'] as $o): ?>
                      <li><?= e((string)$o['option_text']) ?>: <strong><?= (int)$o['votes'] ?></strong></li>
                    <?php endforeach; ?>
                  </ul>
                </td>
                <td>
                  <?php if ((int)$p['is_active'] === 1): ?>
                    <span class="ad-status ad-status--live">Active</span>
                  <?php else: ?>
                    <span class="ad-status ad-status--inactive">Inactive</span>
                  <?php endif; ?>
                </td>
                <td><strong><?= (int)$p['total_votes'] ?></strong></td>
                <td>
                  <div class="actions">
                    <?php if ((int)$p['is_active'] !== 1): ?>
                      <form method="post" style="display:inline;">
                        <?= csrf_input() ?>
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <input type="hidden" name="action" value="activate">
                        <button class="btn" type="submit" style="min-height:unset; padding:0.35rem 0.65rem; font-size:0.85rem;">Activate</button>
                      </form>
                    <?php endif; ?>
                    <form method="post" style="display:inline;" onsubmit="return confirm('Delete this poll?')">
                      <?= csrf_input() ?>
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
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
  </div>

  <aside class="stack">
    <article class="card fade-up">
      <h3>Create New Poll</h3>
      <p class="muted" style="margin-bottom:0.8rem; font-size:0.9rem;">
        Creating a poll automatically sets it to active and deactivates others.
      </p>
      <form method="post" class="inline-form">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="create">
        
        <label>Poll Question
          <input class="input" type="text" name="question" required placeholder="What is your favorite...?">
        </label>
        
        <div style="display:grid; gap:0.5rem; margin-top:0.4rem;">
          <span style="font-size:0.9rem; font-weight:600;">Options (at least 2 required)</span>
          <input class="input" type="text" name="options[]" required placeholder="Choice 1">
          <input class="input" type="text" name="options[]" required placeholder="Choice 2">
          <input class="input" type="text" name="options[]" placeholder="Choice 3 (Optional)">
          <input class="input" type="text" name="options[]" placeholder="Choice 4 (Optional)">
          <input class="input" type="text" name="options[]" placeholder="Choice 5 (Optional)">
        </div>
        
        <button class="btn btn-solid" type="submit" style="margin-top:0.5rem;">Publish Poll</button>
      </form>
    </article>
  </aside>
</div>
<?php admin_layout_end(); ?>
