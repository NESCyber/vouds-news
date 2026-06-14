<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/bootstrap.php';

$page = (string) ($_GET['page'] ?? 'home');

$routes = [
	'home' => __DIR__ . '/backend/public/home.php',
	'post' => __DIR__ . '/backend/public/post.php',
	'category' => __DIR__ . '/backend/public/category.php',
	'search' => __DIR__ . '/backend/public/search.php',
];

if (!isset($routes[$page])) {
    http_response_code(404);
    render_public_header('Page Not Found');
    render_empty_state('The page you requested does not exist.', 'Back to home', base_url('index.php'));
    render_public_footer();
    return;
}

require $routes[$page];
