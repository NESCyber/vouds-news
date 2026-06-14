<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $base = APP_BASE_URL === '/' ? '' : APP_BASE_URL;
    $path = ltrim($path, '/');

    if ($path === '') {
        return $base === '' ? '/' : $base;
    }

    return ($base === '' ? '' : $base) . '/' . $path;
}

function asset_url(string $path): string
{
    return base_url('assets/' . ltrim($path, '/'));
}

function logo_url(): string
{
    $svg = __DIR__ . '/../assets/images/logo.svg';
    $png = __DIR__ . '/../assets/images/logo.png';

    if (is_file($svg)) {
        return asset_url('images/logo.svg');
    }

    if (is_file($png)) {
        return asset_url('images/logo.png');
    }

    return asset_url('images/logo.svg');
}

function render_brand(string $href, string $variant = 'site'): void
{
    echo '<a class="brand brand--' . e($variant) . '" href="' . e($href) . '">';
    echo '<img class="brand-logo" src="' . e(logo_url()) . '" alt="' . e(APP_NAME) . '" width="168" height="52" decoding="async">';
    echo '<span class="brand-text-fallback">' . e(APP_NAME) . '</span>';
    echo '</a>';
}

function render_search_form(string $query = '', bool $compact = false): void
{
    $class = $compact ? 'search-form search-form--compact' : 'search-form search-form--page';
    $value = e($query);
    $action = e(base_url('index.php'));

    echo '<form class="' . $class . '" method="get" action="' . $action . '" role="search">';
    echo '<input type="hidden" name="page" value="search">';
    echo '<label class="search-field">';
    echo '<span class="search-icon" aria-hidden="true">&#128269;</span>';
    echo '<input class="input search-input" type="search" name="q" value="' . $value . '" placeholder="Search stories..." autocomplete="off" enterkeyhint="search">';
    echo '</label>';
    echo '<button class="btn btn-solid search-submit" type="submit">Search</button>';
    echo '</form>';
}

function render_empty_state(string $message, ?string $ctaLabel = null, ?string $ctaHref = null): void
{
    echo '<article class="card empty-state fade-up">';
    echo '<h2>Nothing here yet</h2>';
    echo '<p class="muted">' . e($message) . '</p>';
    if ($ctaLabel !== null && $ctaHref !== null) {
        echo '<a class="btn btn-solid" href="' . e($ctaHref) . '">' . e($ctaLabel) . '</a>';
    }
    echo '</article>';
}

function render_ad_card(array $ad): void
{
    $title = e((string) $ad['title']);
    $image = trim((string) ($ad['image_url'] ?? ''));
    $link = trim((string) ($ad['link_url'] ?? ''));

    if ($image === '') {
        return;
    }

    echo '<article class="card ad-card">';
    if ($link !== '') {
        echo '<a class="ad-card-link" href="' . e($link) . '" target="_blank" rel="noopener noreferrer sponsored">';
    } else {
        echo '<div class="ad-card-body">';
    }
    echo '<p class="pill">Sponsored</p>';
    echo '<h3>' . $title . '</h3>';
    echo '<img src="' . e($image) . '" alt="' . $title . '">';
    if ($link !== '') {
        echo '<span class="ad-card-cta">Learn more</span>';
        echo '</a>';
    } else {
        echo '</div>';
    }
    echo '</article>';
}

function ad_positions(): array
{
    return ['header', 'sidebar', 'popup'];
}

function fetch_ad_by_id(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    return db_fetch_one('SELECT * FROM ads WHERE id = :id LIMIT 1', [':id' => $id]);
}

function parse_datetime_local(?string $value): ?string
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }

    $normalized = str_replace('T', ' ', $value);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $normalized) === 1) {
        $normalized .= ':00';
    }

    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $normalized);
    if (!$dt) {
        return null;
    }

    return $dt->format('Y-m-d H:i:s');
}

function format_datetime_local(?string $value): string
{
    if (empty($value)) {
        return '';
    }

    $timestamp = strtotime((string) $value);
    if ($timestamp === false) {
        return '';
    }

    return date('Y-m-d\TH:i', $timestamp);
}

function ad_schedule_status(array $ad): string
{
    if ((int) ($ad['is_active'] ?? 0) !== 1) {
        return 'inactive';
    }

    $now = time();
    $start = !empty($ad['start_at']) ? strtotime((string) $ad['start_at']) : null;
    $end = !empty($ad['end_at']) ? strtotime((string) $ad['end_at']) : null;

    if ($start !== false && $start !== null && $start > $now) {
        return 'scheduled';
    }

    if ($end !== false && $end !== null && $end < $now) {
        return 'expired';
    }

    return 'live';
}

function ad_schedule_label(string $status): string
{
    return match ($status) {
        'live' => 'Live',
        'scheduled' => 'Scheduled',
        'expired' => 'Expired',
        default => 'Inactive',
    };
}

function resolve_ad_image_url(?string $uploaded, string $imageUrl, ?string $existing = null): ?string
{
    if ($uploaded !== null && $uploaded !== '') {
        return $uploaded;
    }

    $imageUrl = trim($imageUrl);
    if ($imageUrl !== '') {
        return $imageUrl;
    }

    return $existing !== null && $existing !== '' ? $existing : null;
}

function render_header_ads(): void
{
    $headerAds = fetch_active_ads('header');
    if ($headerAds === []) {
        return;
    }

    echo '<section class="header-ads fade-up" aria-label="Sponsored banners">';
    foreach ($headerAds as $ad) {
        render_header_ad($ad);
    }
    echo '</section>';
}

function render_header_ad(array $ad): void
{
    $title = e((string) $ad['title']);
    $image = trim((string) ($ad['image_url'] ?? ''));
    $link = trim((string) ($ad['link_url'] ?? ''));

    if ($image === '') {
        return;
    }

    if ($link !== '') {
        echo '<a class="header-ad" href="' . e($link) . '" target="_blank" rel="noopener noreferrer sponsored">';
    } else {
        echo '<div class="header-ad">';
    }
    echo '<img src="' . e($image) . '" alt="' . $title . '">';
    echo $link !== '' ? '</a>' : '</div>';
}

function render_sidebar_ads(): void
{
    foreach (fetch_active_ads('sidebar') as $ad) {
        render_ad_card($ad);
    }
}

function render_popup_ad(): void
{
    $popup = fetch_popup_ad();
    if (!$popup || trim((string) ($popup['image_url'] ?? '')) === '') {
        return;
    }

    $id = (int) ($popup['id'] ?? 0);
    echo '<div class="popup" data-popup data-popup-id="' . $id . '" hidden>';
    echo '<div class="popup-backdrop" data-popup-close></div><div class="popup-card">';
    echo '<button class="popup-close" type="button" aria-label="Close" data-popup-close>&times;</button>';
    echo '<p class="pill">Sponsored</p><h3>' . e((string) $popup['title']) . '</h3>';

    $link = trim((string) ($popup['link_url'] ?? ''));
    if ($link !== '') {
        echo '<a class="popup-link" href="' . e($link) . '" target="_blank" rel="noopener noreferrer sponsored">';
    }
    echo '<img src="' . e((string) $popup['image_url']) . '" alt="' . e((string) $popup['title']) . '">';
    if ($link !== '') {
        echo '</a>';
        echo '<a class="btn btn-solid" target="_blank" rel="noopener noreferrer sponsored" href="' . e($link) . '">Learn more</a>';
    }
    echo '</div></div>';
}

function admin_url(string $path = ''): string
{
    return base_url('backend/admin/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

function slugify(string $value): string
{
    $value = trim($value);
    $value = preg_replace('/[^\pL\pN]+/u', '-', $value) ?? '';
    $value = trim($value, '-');
    $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9-]/', '', $value) ?? '';

    return $value !== '' ? $value : 'item';
}

function excerpt(string $text, int $length = 170): string
{
    $clean = trim((string) preg_replace('/\s+/', ' ', strip_tags($text)));

    return mb_strlen($clean) > $length ? mb_substr($clean, 0, $length - 1) . '…' : $clean;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (!isset($_SESSION['_flash'])) {
        return null;
    }

    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);

    return $flash;
}

function fetch_categories(): array
{
    return db_fetch_all('SELECT id, name, slug FROM categories ORDER BY name ASC');
}

function fetch_post_by_slug(string $slug): ?array
{
    return db_fetch_one(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM posts p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.slug = :slug AND p.status = "published"
         LIMIT 1',
        [':slug' => $slug]
    );
}

function fetch_posts_page(int $page, int $perPage = 8, ?string $category = null, ?string $search = null): array
{
    $where = ['p.status = "published"'];
    $params = [];

    if ($category !== null && $category !== '') {
        $where[] = 'c.slug = :category';
        $params[':category'] = $category;
    }

    if ($search !== null && $search !== '') {
        $where[] = '(p.title LIKE :search OR p.excerpt LIKE :search OR p.content LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    $whereSql = implode(' AND ', $where);

    $count = db_fetch_one(
        'SELECT COUNT(*) AS total
         FROM posts p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE ' . $whereSql,
        $params
    );

    $total = (int) ($count['total'] ?? 0);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;

    $items = db_fetch_all(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM posts p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE ' . $whereSql . '
         ORDER BY p.published_at DESC, p.created_at DESC
         LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
        $params
    );

    return [
        'items' => $items,
        'page' => $page,
        'pages' => $pages,
        'total' => $total,
    ];
}

function fetch_active_ads(string $position): array
{
    if (!in_array($position, ad_positions(), true)) {
        return [];
    }

    return db_fetch_all(
        'SELECT id, title, image_url, link_url
         FROM ads
         WHERE position = :position
           AND is_active = 1
           AND image_url != ""
           AND (start_at IS NULL OR start_at <= NOW())
           AND (end_at IS NULL OR end_at >= NOW())
         ORDER BY created_at DESC',
        [':position' => $position]
    );
}

function fetch_popup_ad(): ?array
{
    return db_fetch_one(
        'SELECT id, title, image_url, link_url
         FROM ads
         WHERE position = "popup"
           AND is_active = 1
           AND image_url != ""
           AND (start_at IS NULL OR start_at <= NOW())
           AND (end_at IS NULL OR end_at >= NOW())
         ORDER BY created_at DESC
         LIMIT 1'
    );
}

// Image upload helpers
function save_uploaded_image(string $field): ?string
{
    if (!isset($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$field];
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return null;
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extMap[$mime])) {
        return null;
    }

    $ext = $extMap[$mime];
    $uploadsDir = __DIR__ . '/../assets/uploads';
    if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0755, true);
    }

    $basename = bin2hex(random_bytes(10));
    $mainName = $basename . '.' . $ext;
    $thumbName = $basename . '-thumb.' . $ext;

    $targetMain = $uploadsDir . '/' . $mainName;
    $targetThumb = $uploadsDir . '/' . $thumbName;

    if (!move_uploaded_file($file['tmp_name'], $targetMain)) {
        return null;
    }

    // generate resized main image (max width 1400) and thumbnail (width 400)
    generate_image_variant($targetMain, $targetMain, 1400);
    generate_image_variant($targetMain, $targetThumb, 400);

    return asset_url('uploads/' . $mainName);
}

function unlink_local_image(?string $imageUrl): void
{
    if (empty($imageUrl)) {
        return;
    }

    if (!preg_match('#assets/uploads/([^/?#]+)#', (string) $imageUrl, $matches)) {
        return;
    }

    $fs = __DIR__ . '/../assets/uploads/' . $matches[1];
    if (file_exists($fs)) {
        @unlink($fs);
    }

    $pathInfo = pathinfo($fs);
    $thumb = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '-thumb.' . ($pathInfo['extension'] ?? '');
    if (file_exists($thumb)) {
        @unlink($thumb);
    }
}

function generate_image_variant(string $sourcePath, string $destPath, int $maxWidth): bool
{
    if (!extension_loaded('gd')) {
        // if GD not available, just copy source
        return copy($sourcePath, $destPath);
    }

    $info = getimagesize($sourcePath);
    if ($info === false) {
        return false;
    }

    [$width, $height, $type] = [$info[0], $info[1], $info[2]];

    if ($width <= $maxWidth) {
        // simply copy
        return copy($sourcePath, $destPath);
    }

    $ratio = $height / $width;
    $newWidth = $maxWidth;
    $newHeight = (int) round($newWidth * $ratio);

    switch ($type) {
        case IMAGETYPE_JPEG:
            $src = imagecreatefromjpeg($sourcePath);
            break;
        case IMAGETYPE_PNG:
            $src = imagecreatefrompng($sourcePath);
            break;
        case IMAGETYPE_WEBP:
            if (function_exists('imagecreatefromwebp')) {
                $src = imagecreatefromwebp($sourcePath);
            } else {
                return copy($sourcePath, $destPath);
            }
            break;
        default:
            return copy($sourcePath, $destPath);
    }

    $dst = imagecreatetruecolor($newWidth, $newHeight);
    // preserve PNG transparency
    if ($type === IMAGETYPE_PNG) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $newWidth, $newHeight, $transparent);
    }

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    $ok = false;
    switch ($type) {
        case IMAGETYPE_JPEG:
            $ok = imagejpeg($dst, $destPath, 86);
            break;
        case IMAGETYPE_PNG:
            $ok = imagepng($dst, $destPath, 6);
            break;
        case IMAGETYPE_WEBP:
            $ok = imagewebp($dst, $destPath, 86);
            break;
    }

    imagedestroy($src);
    imagedestroy($dst);

    return $ok;
}

function nav_link_class(string $type, ?string $slug = null): string
{
    $page = (string) ($_GET['page'] ?? 'home');

    $active = match ($type) {
        'home' => $page === 'home' || $page === '',
        'category' => $page === 'category' && $slug !== null && (string) ($_GET['slug'] ?? '') === $slug,
        default => $page === $type,
    };

    return $active ? 'nav-link is-active' : 'nav-link';
}

function render_public_header(string $title): void
{
    $categories = fetch_categories();
    $fullTitle = APP_NAME . ' | ' . $title;

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">';
    echo '<title>' . e($fullTitle) . '</title>';
    echo '<link rel="stylesheet" href="' . e(asset_url('css/style.css')) . '">';
    echo '</head><body><header class="site-header"><div class="container nav-wrap">';
    render_brand(base_url('index.php'), 'site');
    echo '<nav id="main-nav" class="main-nav"><div class="main-nav-inner">';
    echo '<a class="' . nav_link_class('home') . '" href="' . e(base_url('index.php')) . '">Home</a>';
    foreach ($categories as $cat) {
        echo '<a class="' . nav_link_class('category', (string) $cat['slug']) . '" href="' . e(base_url('index.php?page=category&slug=' . urlencode((string) $cat['slug']))) . '">' . e((string) $cat['name']) . '</a>';
    }
    echo '</div></nav>';
    echo '<div class="nav-actions">';
    $searchQuery = trim((string) ($_GET['q'] ?? ''));
    echo '<div class="nav-search-form">';
    render_search_form($searchQuery, true);
    echo '</div>';
    $searchActive = ((string) ($_GET['page'] ?? 'home')) === 'search' ? ' nav-cta--active' : '';
    echo '<a class="nav-cta nav-cta--compact nav-search-link' . $searchActive . '" href="' . e(base_url('index.php?page=search')) . '">Search</a>';
    echo '</div></div></header><main class="site-main"><div class="container">';
    render_header_ads();
}

function render_public_footer(): void
{
    render_popup_ad();

    echo '</div></main><footer class="site-footer"><div class="container">&copy; ' . date('Y') . ' ' . e(APP_NAME) . '</div></footer>';
    echo '<script src="' . e(asset_url('js/main.js')) . '"></script></body></html>';
}

function render_flash(): void
{
    $flash = flash_get();
    if (!$flash) {
        return;
    }

    echo '<div class="flash flash-' . e((string) $flash['type']) . '">' . e((string) $flash['message']) . '</div>';
}

function admin_layout_start(string $title): void
{
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">';
    echo '<title>' . e(APP_NAME . ' Admin | ' . $title) . '</title>';
    echo '<link rel="stylesheet" href="' . e(asset_url('css/style.css')) . '">';
    echo '</head><body class="admin-body"><div class="admin-shell"><aside class="admin-side" id="admin-side">';
    echo '<div class="admin-side-header">';
    render_brand(admin_url('dashboard.php'), 'admin');
    echo '<button class="admin-menu-toggle" type="button" aria-controls="admin-nav" aria-expanded="false">Menu</button>';
    echo '</div>';
    echo '<nav id="admin-nav" class="admin-nav">';
    echo '<a href="' . e(admin_url('dashboard.php')) . '">Dashboard</a>';
    echo '<a href="' . e(admin_url('posts.php')) . '">Posts</a>';
    echo '<a href="' . e(admin_url('categories.php')) . '">Categories</a>';
    echo '<a href="' . e(admin_url('ads.php')) . '">Ads</a>';
    echo '<a href="' . e(admin_url('logout.php')) . '">Logout</a>';
    echo '</nav></aside><section class="admin-main"><header class="admin-top"><h1>' . e($title) . '</h1></header>';
    render_flash();
}

function admin_layout_end(): void
{
    echo '</section></div><script src="' . e(asset_url('js/main.js')) . '"></script></body></html>';
}

function pagination_links(int $page, int $pages, string $route, array $params = []): string
{
    if ($pages <= 1) {
        return '';
    }

    $html = '<nav class="pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $query = array_merge($params, ['page' => $route, 'p' => $i]);
        $url = base_url('index.php?' . http_build_query($query));
        $class = $i === $page ? 'page-link active' : 'page-link';
        $html .= '<a class="' . $class . '" href="' . e($url) . '">' . $i . '</a>';
    }
    $html .= '</nav>';

    return $html;
}
