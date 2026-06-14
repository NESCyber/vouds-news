<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if (is_admin_logged_in()) {
    header('Location: ' . admin_url('dashboard.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (attempt_login($email, $password)) {
        flash_set('success', 'Welcome back.');
        header('Location: ' . admin_url('dashboard.php'));
        exit;
    }

    $error = 'Invalid email or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= e(APP_NAME) ?> Admin Login</title>
  <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body class="auth-body">
  <main class="auth-wrap fade-up">
    <a class="auth-brand" href="<?= e(base_url('index.php')) ?>">
      <img class="brand-logo brand-logo--auth" src="<?= e(logo_url()) ?>" alt="<?= e(APP_NAME) ?>" width="220" height="68" decoding="async">
    </a>
    <form method="post" class="card auth-card">
      <h1>Admin Login</h1>
      <p class="muted">Use your admin credentials.</p>
      <?php if ($error !== ''): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
      <?php endif; ?>
      <?= csrf_input() ?>
      <label>Email
        <input class="input" type="email" name="email" required>
      </label>
      <label>Password
        <input class="input" type="password" name="password" required>
      </label>
      <button class="btn btn-solid" type="submit">Sign in</button>
    </form>
  </main>
</body>
</html>
