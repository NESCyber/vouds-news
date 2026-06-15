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
            delete_subscriber($id);
            flash_set('success', 'Subscriber removed.');
        }
    } elseif ($action === 'send_newsletter') {
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        
        if ($subject === '' || $content === '') {
            flash_set('error', 'Subject and content are required.');
        } else {
            $subscribers = fetch_subscribers();
            $activeSubscribers = array_filter($subscribers, function($s) {
                return (int)($s['is_active'] ?? 0) === 1;
            });
            $count = count($activeSubscribers);
            
            if ($count === 0) {
                flash_set('error', 'No active subscribers to send newsletter to.');
            } else {
                log_newsletter($subject, $content);
                
                $successCount = 0;
                $failCount = 0;
                
                foreach ($activeSubscribers as $s) {
                    $email = (string) $s['email'];
                    if (SMTPMailer::send($email, $subject, $content)) {
                        $successCount++;
                    } else {
                        $failCount++;
                    }
                }
                
                if ($failCount === 0) {
                    flash_set('success', "Newsletter successfully broadcasted to {$successCount} subscriber(s).");
                } else {
                    flash_set('success', "Newsletter broadcast finished: {$successCount} sent successfully, {$failCount} failed to deliver.");
                }
            }
        }
    }
    
    header('Location: ' . admin_url('subscribers.php'));
    exit;
}

$subscribers = fetch_subscribers();
$newsletters = fetch_newsletters();

admin_layout_start('Subscribers');
?>
<div class="content-layout">
  <div>
    <section class="card fade-up" style="margin-bottom: 1.5rem;">
      <div class="section-head"><h2>Active Subscribers (<?= count($subscribers) ?>)</h2></div>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Email</th>
              <th>Subscribed At</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($subscribers)): ?>
            <tr><td colspan="3" class="muted" style="text-align:center;">No subscribers yet.</td></tr>
          <?php else: ?>
            <?php foreach ($subscribers as $s): ?>
              <tr>
                <td><strong><?= e((string)$s['email']) ?></strong></td>
                <td><?= e(date('M d, Y g:i a', strtotime((string)$s['created_at']))) ?></td>
                <td>
                  <form method="post" onsubmit="return confirm('Remove subscriber?')">
                    <?= csrf_input() ?>
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <input type="hidden" name="action" value="delete">
                    <button class="btn" type="submit" style="min-height:unset; padding:0.35rem 0.65rem; font-size:0.85rem;">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="card fade-up">
      <div class="section-head"><h2>Sent Newsletters History</h2></div>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Subject</th>
              <th>Sent Date</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($newsletters)): ?>
            <tr><td colspan="2" class="muted" style="text-align:center;">No newsletter bulletins sent yet.</td></tr>
          <?php else: ?>
            <?php foreach ($newsletters as $n): ?>
              <tr>
                <td>
                  <strong><?= e((string)$n['subject']) ?></strong><br>
                  <div class="muted" style="font-size:0.85rem; max-width:400px; white-space:nowrap; text-overflow:ellipsis; overflow:hidden;">
                    <?= e((string)$n['content']) ?>
                  </div>
                </td>
                <td><?= e(date('M d, Y g:i a', strtotime((string)$n['sent_at']))) ?></td>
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
      <h3>Compose Newsletter</h3>
      <p class="muted" style="margin-bottom:0.8rem; font-size:0.9rem;">
        Draft a news bulletin to send out to all active subscribers.
      </p>
      <form method="post" class="inline-form">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="send_newsletter">
        
        <label>Subject
          <input class="input" type="text" name="subject" required placeholder="Newsletter Subject Line">
        </label>
        
        <label>Message Content
          <textarea class="input" name="content" rows="6" required placeholder="Type your newsletter body content..."></textarea>
        </label>
        
        <button class="btn btn-solid" type="submit">Broadcast Bulletin</button>
      </form>
    </article>
  </aside>
</div>
<?php admin_layout_end(); ?>
