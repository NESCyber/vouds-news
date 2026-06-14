<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if (is_admin_logged_in()) {
    header('Location: ' . admin_url('dashboard.php'));
} else {
    header('Location: ' . admin_url('login.php'));
}
exit;
