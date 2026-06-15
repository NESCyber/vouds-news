<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_admin();

$admin = admin_user();
$adminId = (int)$admin['id'];
$adminDetails = db_fetch_one('SELECT name, email FROM admin_users WHERE id = :id LIMIT 1', [':id' => $adminId]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $formSection = (string) ($_POST['section'] ?? '');

    if ($formSection === 'profile') {
        $adminName = trim((string) ($_POST['admin_name'] ?? ''));
        $adminEmail = trim((string) ($_POST['admin_email'] ?? ''));
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($adminName === '' || $adminEmail === '' || $currentPassword === '') {
            flash_set('error', 'Name, email, and current password are required.');
            redirect('backend/admin/settings.php');
        }

        // Fetch current credentials
        $dbAdmin = db_fetch_one('SELECT password_hash FROM admin_users WHERE id = :id LIMIT 1', [':id' => $adminId]);
        
        if (!$dbAdmin || !password_verify($currentPassword, (string) $dbAdmin['password_hash'])) {
            flash_set('error', 'Incorrect current password. Profile update failed.');
            redirect('backend/admin/settings.php');
        }

        $passwordUpdateSql = '';
        $params = [
            ':id' => $adminId,
            ':name' => $adminName,
            ':email' => $adminEmail
        ];

        if ($newPassword !== '') {
            if ($newPassword !== $confirmPassword) {
                flash_set('error', 'New passwords do not match.');
                redirect('backend/admin/settings.php');
            }
            $passwordUpdateSql = ', password_hash = :password_hash';
            $params[':password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $ok = db_execute(
            "UPDATE admin_users SET name = :name, email = :email {$passwordUpdateSql} WHERE id = :id",
            $params
        );

        if ($ok) {
            // Update session data
            $_SESSION['admin_user']['name'] = $adminName;
            $_SESSION['admin_user']['email'] = $adminEmail;
            flash_set('success', 'Profile updated successfully.');
        } else {
            flash_set('error', 'Could not update profile.');
        }

    } elseif ($formSection === 'site_settings') {
        // Contact Information
        set_setting('contact_email', trim((string) ($_POST['contact_email'] ?? '')));
        set_setting('contact_phone', trim((string) ($_POST['contact_phone'] ?? '')));
        set_setting('contact_address', trim((string) ($_POST['contact_address'] ?? '')));

        // Social Media
        set_setting('social_facebook', trim((string) ($_POST['social_facebook'] ?? '')));
        set_setting('social_twitter', trim((string) ($_POST['social_twitter'] ?? '')));
        set_setting('social_instagram', trim((string) ($_POST['social_instagram'] ?? '')));
        set_setting('social_linkedin', trim((string) ($_POST['social_linkedin'] ?? '')));

        // Logo Upload
        $uploadedLogo = save_uploaded_image('site_logo_file');
        if ($uploadedLogo !== null) {
            // If there was an old custom logo, we can remove it (optional)
            $oldLogo = get_setting('site_logo');
            if ($oldLogo !== '') {
                unlink_local_image($oldLogo);
            }
            set_setting('site_logo', $uploadedLogo);
        }

        flash_set('success', 'Website settings saved successfully.');
    }

    redirect('backend/admin/settings.php');
}

admin_layout_start('Settings');
?>
<div class="content-layout">
  <div>
    <!-- Site Settings Section -->
    <section class="card fade-up" style="margin-bottom: 1.5rem;">
      <div class="section-head"><h2>Website Customization</h2></div>
      
      <form method="post" class="form-grid" enctype="multipart/form-data">
        <?= csrf_input() ?>
        <input type="hidden" name="section" value="site_settings">

        <!-- Logo Customization -->
        <div class="full" style="display:flex; flex-direction:column; gap:0.5rem; margin-bottom: 0.8rem;">
          <label>Current Logo</label>
          <div style="padding: 1rem; background: var(--bg-card); border: 1px dashed var(--line); border-radius:10px; display:inline-flex; align-items:center; justify-content:center; max-width:260px;">
            <img src="<?= e(logo_url()) ?>" alt="Website Logo" style="max-height: 52px; width: auto; object-fit: contain; border-radius:0;">
          </div>
        </div>

        <label class="full">Upload Website Logo
          <input class="input" type="file" name="site_logo_file" accept="image/*">
          <small class="muted">Supported formats: JPG, PNG, WEBP (overrides original asset logo).</small>
        </label>

        <!-- Contact details -->
        <div class="full" style="margin-top: 1rem; border-top: 1px solid var(--line); padding-top: 1rem;">
          <h3 style="margin: 0 0 0.5rem; font-size:1.15rem;">Contact Information</h3>
        </div>

        <label>Contact Email
          <input class="input" type="email" name="contact_email" value="<?= e(get_setting('contact_email')) ?>" placeholder="info@example.com">
        </label>

        <label>Contact Phone
          <input class="input" type="text" name="contact_phone" value="<?= e(get_setting('contact_phone')) ?>" placeholder="+1 234 567 890">
        </label>

        <label class="full">Physical Address
          <textarea class="input" name="contact_address" rows="3" placeholder="123 Street Address, City, Country"><?= e(get_setting('contact_address')) ?></textarea>
        </label>

        <!-- Social Media links -->
        <div class="full" style="margin-top: 1rem; border-top: 1px solid var(--line); padding-top: 1rem;">
          <h3 style="margin: 0 0 0.5rem; font-size:1.15rem;">Social Media Links</h3>
        </div>

        <label>Facebook URL
          <input class="input" type="url" name="social_facebook" value="<?= e(get_setting('social_facebook')) ?>" placeholder="https://facebook.com/yourpage">
        </label>

        <label>Twitter/X URL
          <input class="input" type="url" name="social_twitter" value="<?= e(get_setting('social_twitter')) ?>" placeholder="https://twitter.com/yourprofile">
        </label>

        <label>Instagram URL
          <input class="input" type="url" name="social_instagram" value="<?= e(get_setting('social_instagram')) ?>" placeholder="https://instagram.com/yourprofile">
        </label>

        <label>LinkedIn URL
          <input class="input" type="url" name="social_linkedin" value="<?= e(get_setting('social_linkedin')) ?>" placeholder="https://linkedin.com/in/yourprofile">
        </label>

        <div class="full actions" style="margin-top: 1.25rem;">
          <button class="btn btn-solid" type="submit">Save Site Settings</button>
        </div>
      </form>
    </section>
  </div>

  <aside class="stack">
    <!-- Admin profile/password updates -->
    <article class="card fade-up">
      <h3>Admin Profile Settings</h3>
      <p class="muted" style="margin-bottom:1rem; font-size:0.9rem;">
        Change admin details or update dashboard login password.
      </p>

      <form method="post" class="inline-form">
        <?= csrf_input() ?>
        <input type="hidden" name="section" value="profile">

        <label>Name
          <input class="input" type="text" name="admin_name" value="<?= e((string)($adminDetails['name'] ?? $admin['name'])) ?>" required>
        </label>

        <label>Email
          <input class="input" type="email" name="admin_email" value="<?= e((string)($adminDetails['email'] ?? $admin['email'])) ?>" required>
        </label>

        <label>New Password (optional)
          <input class="input" type="password" name="new_password" placeholder="Leave blank to keep current">
        </label>

        <label>Confirm New Password
          <input class="input" type="password" name="confirm_password" placeholder="Confirm new password">
        </label>

        <label style="border-top: 1px solid var(--line); margin-top: 0.5rem; padding-top: 0.8rem;">
          <strong>Verify Current Password *</strong>
          <input class="input" type="password" name="current_password" required placeholder="Enter current password to save changes">
        </label>

        <button class="btn btn-solid" type="submit">Update Profile</button>
      </form>
    </article>
  </aside>
</div>
<?php admin_layout_end(); ?>
