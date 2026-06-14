<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

logout_admin();
flash_set('success', 'Logged out.');
header('Location: ' . admin_url('login.php'));
exit;
