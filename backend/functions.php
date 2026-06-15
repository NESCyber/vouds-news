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
    $dbLogo = get_setting('site_logo');
    if ($dbLogo !== '') {
        return $dbLogo;
    }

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
        $where[] = '(p.title LIKE :search1 OR p.excerpt LIKE :search2 OR p.content LIKE :search3)';
        $params[':search1'] = '%' . $search . '%';
        $params[':search2'] = '%' . $search . '%';
        $params[':search3'] = '%' . $search . '%';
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

function render_public_header(string $title, ?array $post = null): void
{
    $categories = fetch_categories();
    
    $metaTitle = APP_NAME . ' | ' . $title;
    if ($post && !empty($post['seo_title'])) {
        $metaTitle = $post['seo_title'];
    }

    $metaDescription = 'Fresh stories and updates from VOUDS News.';
    if ($post) {
        if (!empty($post['seo_description'])) {
            $metaDescription = $post['seo_description'];
        } elseif (!empty($post['excerpt'])) {
            $metaDescription = excerpt((string)$post['excerpt'], 160);
        }
    }

    $metaKeywords = '';
    if ($post && !empty($post['seo_keywords'])) {
        $metaKeywords = $post['seo_keywords'];
    }

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">';
    echo '<title>' . e($metaTitle) . '</title>';
    echo '<meta name="description" content="' . e($metaDescription) . '">';
    if ($metaKeywords !== '') {
        echo '<meta name="keywords" content="' . e($metaKeywords) . '">';
    }

    echo '<meta property="og:title" content="' . e($post && !empty($post['seo_title']) ? $post['seo_title'] : $title) . '">';
    echo '<meta property="og:description" content="' . e($metaDescription) . '">';
    echo '<meta property="og:site_name" content="' . e(APP_NAME) . '">';
    
    if ($post) {
        echo '<meta property="og:type" content="article">';
        $currentUrl = base_url('index.php?page=post&slug=' . urlencode((string)$post['slug']));
        echo '<meta property="og:url" content="' . e($currentUrl) . '">';
        if (!empty($post['image_url'])) {
            echo '<meta property="og:image" content="' . e($post['image_url']) . '">';
        }
    } else {
        echo '<meta property="og:type" content="website">';
        echo '<meta property="og:url" content="' . e(base_url('index.php')) . '">';
    }

    echo '<meta name="twitter:card" content="summary_large_image">';
    echo '<meta name="twitter:title" content="' . e($post && !empty($post['seo_title']) ? $post['seo_title'] : $title) . '">';
    echo '<meta name="twitter:description" content="' . e($metaDescription) . '">';
    if ($post && !empty($post['image_url'])) {
        echo '<meta name="twitter:image" content="' . e($post['image_url']) . '">';
    }

    echo '<link rel="stylesheet" href="' . e(asset_url('css/style.css')) . '">';
    // Immediate script to apply theme preference and prevent white flash
    echo '<script>(function(){const t=localStorage.getItem("vouds-theme")||"light";document.documentElement.setAttribute("data-theme",t)})();</script>';
    echo '</head><body>';
    if ($post) {
        echo '<div class="scroll-progress-container"><div class="scroll-progress-bar" id="scroll-progress"></div></div>';
    }
    echo '<header class="site-header"><div class="container nav-wrap">';
    render_brand(base_url('index.php'), 'site');
    echo '<nav id="main-nav" class="main-nav"><div class="main-nav-inner">';
    echo '<a class="' . nav_link_class('home') . '" href="' . e(base_url('index.php')) . '">Home</a>';
    foreach ($categories as $cat) {
        echo '<a class="' . nav_link_class('category', (string) $cat['slug']) . '" href="' . e(base_url('index.php?page=category&slug=' . urlencode((string) $cat['slug']))) . '">' . e((string) $cat['name']) . '</a>';
    }
    echo '</div></nav>';
    echo '<div class="nav-actions">';
    
    // Theme toggle button with Sun and Moon SVGs
    echo '<button id="theme-toggle" class="btn theme-toggle-btn" type="button" aria-label="Toggle dark mode">';
    echo '<svg class="theme-icon-light" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
    echo '<svg class="theme-icon-dark" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
    echo '</button>';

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

    $fb = get_setting('social_facebook');
    $tw = get_setting('social_twitter');
    $ig = get_setting('social_instagram');
    $li = get_setting('social_linkedin');

    $email = get_setting('contact_email');
    $phone = get_setting('contact_phone');
    $address = get_setting('contact_address');
    
    $categories = fetch_categories();
    
    echo '</div></main>';
    echo '<footer class="site-footer"><div class="container">';
    echo '<div class="footer-grid">';
    
    // Column 1: Brand & Socials
    echo '<div class="footer-col">';
    echo '<div style="margin-bottom:0.75rem;">';
    render_brand(base_url('index.php'), 'site');
    echo '</div>';
    echo '<p class="muted" style="font-size:0.88rem; margin:0 0 1rem 0; color:rgba(255,255,255,0.7); max-width:280px;">' . e(APP_NAME) . ' brings you clean, modern storytelling with real-time news, interaction, and curated updates.</p>';
    
    if ($fb !== '' || $tw !== '' || $ig !== '' || $li !== '') {
        echo '<div class="footer-socials">';
        if ($fb !== '') {
            echo '<a class="social-icon" href="' . e($fb) . '" target="_blank" aria-label="Facebook" rel="noopener noreferrer"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg></a>';
        }
        if ($tw !== '') {
            echo '<a class="social-icon" href="' . e($tw) . '" target="_blank" aria-label="Twitter" rel="noopener noreferrer"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"></path></svg></a>';
        }
        if ($ig !== '') {
            echo '<a class="social-icon" href="' . e($ig) . '" target="_blank" aria-label="Instagram" rel="noopener noreferrer"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg></a>';
        }
        if ($li !== '') {
            echo '<a class="social-icon" href="' . e($li) . '" target="_blank" aria-label="LinkedIn" rel="noopener noreferrer"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"></path><rect x="2" y="9" width="4" height="12"></rect><circle cx="4" cy="4" r="2"></circle></svg></a>';
        }
        echo '</div>';
    }
    echo '</div>';
    
    // Column 2: Navigation Links
    echo '<div class="footer-col">';
    echo '<h4>Quick Links</h4>';
    echo '<ul class="footer-links">';
    echo '<li><a href="' . e(base_url('index.php')) . '">Home</a></li>';
    echo '<li><a href="' . e(base_url('index.php?page=search')) . '">Search Articles</a></li>';
    foreach (array_slice($categories, 0, 5) as $cat) {
        echo '<li><a href="' . e(base_url('index.php?page=category&slug=' . urlencode((string)$cat['slug']))) . '">' . e((string)$cat['name']) . '</a></li>';
    }
    echo '</ul>';
    echo '</div>';
    
    // Column 3: Contact Us
    echo '<div class="footer-col">';
    echo '<h4>Contact Us</h4>';
    echo '<div class="footer-contact">';
    if ($address !== '') {
        echo '<p style="margin:0;"><strong>Address:</strong><br>' . nl2br(e($address)) . '</p>';
    }
    if ($phone !== '') {
        echo '<p style="margin:0;"><strong>Phone:</strong> ' . e($phone) . '</p>';
    }
    if ($email !== '') {
        echo '<p style="margin:0;"><strong>Email:</strong> <a href="mailto:' . e($email) . '" style="text-decoration:underline;">' . e($email) . '</a></p>';
    }
    if ($address === '' && $phone === '' && $email === '') {
        echo '<p class="muted" style="margin:0; color:rgba(255,255,255,0.5);">No contact details configured.</p>';
    }
    echo '</div>';
    echo '</div>';
    
    echo '</div>'; // end footer-grid
    
    // Copyright Bottom
    echo '<div class="footer-bottom">';
    echo '&copy; ' . date('Y') . ' ' . e(APP_NAME) . '. All rights reserved.';
    echo '</div>';
    
    echo '</div></footer>';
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
    $pendingComments = 0;
    try {
        $pendingComments = (int)(db_fetch_one("SELECT COUNT(*) AS total FROM comments WHERE status = 'pending'")['total'] ?? 0);
    } catch (Exception $e) {}

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">';
    echo '<title>' . e(APP_NAME . ' Admin | ' . $title) . '</title>';
    echo '<link rel="stylesheet" href="' . e(asset_url('css/style.css')) . '">';
    echo '<script>(function(){const t=localStorage.getItem("vouds-theme")||"light";document.documentElement.setAttribute("data-theme",t)})();</script>';
    echo '</head><body class="admin-body"><div class="admin-shell"><aside class="admin-side" id="admin-side">';
    echo '<div class="admin-side-header">';
    render_brand(admin_url('dashboard.php'), 'admin');
    echo '<button class="admin-menu-toggle" type="button" aria-controls="admin-nav" aria-expanded="false">Menu</button>';
    echo '</div>';
    echo '<nav id="admin-nav" class="admin-nav">';
    echo '<a href="' . e(admin_url('dashboard.php')) . '">Dashboard</a>';
    echo '<a href="' . e(admin_url('posts.php')) . '">Posts</a>';
    echo '<a href="' . e(admin_url('categories.php')) . '">Categories</a>';
    
    // New Admin navigation elements
    $badge = $pendingComments > 0 ? ' <span class="badge-count">' . $pendingComments . '</span>' : '';
    echo '<a href="' . e(admin_url('comments.php')) . '">Comments' . $badge . '</a>';
    echo '<a href="' . e(admin_url('subscribers.php')) . '">Subscribers</a>';
    echo '<a href="' . e(admin_url('polls.php')) . '">Polls</a>';
    
    echo '<a href="' . e(admin_url('ads.php')) . '">Ads</a>';
    echo '<a href="' . e(admin_url('settings.php')) . '">Settings</a>';
    echo '<a href="' . e(admin_url('logout.php')) . '">Logout</a>';
    echo '</nav></aside><section class="admin-main"><header class="admin-top"><h1>' . e($title) . '</h1>';
    
    // Theme toggle button for Admin panel
    echo '<button id="theme-toggle" class="btn theme-toggle-btn" type="button" aria-label="Toggle dark mode" style="margin-left:auto;">';
    echo '<svg class="theme-icon-light" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
    echo '<svg class="theme-icon-dark" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
    echo '</button>';

    echo '</header>';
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

// ─────────────────────────────────────────────────────────────────────────────
// NEW HELPER FUNCTIONS FOR UPGRADES
// ─────────────────────────────────────────────────────────────────────────────

// --- POST VIEWS TRACKING ---
function increment_post_views(int $postId): void
{
    if ($postId <= 0) {
        return;
    }

    // 1. Increment total views in posts
    db_execute('UPDATE posts SET views = views + 1 WHERE id = :id', [':id' => $postId]);

    // 2. Log views for today
    $today = date('Y-m-d');
    db_execute(
        'INSERT INTO post_views_daily (post_id, view_date, view_count) 
         VALUES (:post_id, :view_date, 1) 
         ON DUPLICATE KEY UPDATE view_count = view_count + 1',
        [':post_id' => $postId, ':view_date' => $today]
    );
}

// --- COMMENTS HANDLING ---
function fetch_comments_for_post(int $postId): array
{
    $comments = db_fetch_all(
        'SELECT id, parent_id, author_name, content, created_at 
         FROM comments 
         WHERE post_id = :post_id AND status = "approved" 
         ORDER BY created_at ASC',
        [':post_id' => $postId]
    );

    // Build hierarchical tree
    $items = [];
    foreach ($comments as $comment) {
        $comment['replies'] = [];
        $items[$comment['id']] = $comment;
    }

    $result = [];
    foreach ($items as $id => &$item) {
        $parentId = $item['parent_id'] !== null ? (int)$item['parent_id'] : 0;
        if ($parentId === 0) {
            $result[$id] = &$item;
        } else {
            if (isset($items[$parentId])) {
                $items[$parentId]['replies'][] = &$item;
            } else {
                // If the parent is not found or not approved, treat as root
                $result[$id] = &$item;
            }
        }
    }
    unset($item);

    return array_values($result);
}

function create_comment(int $postId, string $name, string $email, string $content, ?int $parentId = null): bool
{
    $name = trim($name);
    $email = trim($email);
    $content = trim($content);

    if ($postId <= 0 || $name === '' || $email === '' || $content === '') {
        return false;
    }

    $parentId = $parentId > 0 ? $parentId : null;

    return db_execute(
        'INSERT INTO comments (post_id, parent_id, author_name, author_email, content, status) 
         VALUES (:post_id, :parent_id, :name, :email, :content, "pending")',
        [
            ':post_id' => $postId,
            ':parent_id' => $parentId,
            ':name' => $name,
            ':email' => $email,
            ':content' => $content
        ]
    );
}

function create_admin_comment_reply(int $postId, int $parentId, string $name, string $email, string $content): bool
{
    $name = trim($name);
    $email = trim($email);
    $content = trim($content);

    if ($postId <= 0 || $parentId <= 0 || $name === '' || $email === '' || $content === '') {
        return false;
    }

    return db_execute(
        'INSERT INTO comments (post_id, parent_id, author_name, author_email, content, status) 
         VALUES (:post_id, :parent_id, :name, :email, :content, "approved")',
        [
            ':post_id' => $postId,
            ':parent_id' => $parentId,
            ':name' => $name,
            ':email' => $email,
            ':content' => $content
        ]
    );
}

function fetch_all_comments_admin(): array
{
    return db_fetch_all(
        'SELECT c.*, p.title AS post_title, p.slug AS post_slug
         FROM comments c
         JOIN posts p ON p.id = c.post_id
         ORDER BY c.created_at DESC'
    );
}

function update_comment_status(int $id, string $status): bool
{
    if (!in_array($status, ['approved', 'pending', 'spam'], true)) {
        return false;
    }

    return db_execute(
        'UPDATE comments SET status = :status WHERE id = :id',
        [':status' => $status, ':id' => $id]
    );
}

function delete_comment(int $id): bool
{
    return db_execute('DELETE FROM comments WHERE id = :id', [':id' => $id]);
}

// --- NEWSLETTER SUBSCRIBERS ---
function add_subscriber(string $email): bool
{
    $email = trim($email);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $existing = db_fetch_one('SELECT id, is_active FROM subscribers WHERE email = :email LIMIT 1', [':email' => $email]);
    if ($existing) {
        if ((int)$existing['is_active'] === 0) {
            return db_execute('UPDATE subscribers SET is_active = 1 WHERE id = :id', [':id' => $existing['id']]);
        }
        return true; 
    }

    return db_execute('INSERT INTO subscribers (email) VALUES (:email)', [':email' => $email]);
}

function fetch_subscribers(): array
{
    return db_fetch_all('SELECT * FROM subscribers ORDER BY created_at DESC');
}

function delete_subscriber(int $id): bool
{
    return db_execute('DELETE FROM subscribers WHERE id = :id', [':id' => $id]);
}

function log_newsletter(string $subject, string $content): bool
{
    return db_execute(
        'INSERT INTO newsletters (subject, content) VALUES (:subject, :content)',
        [':subject' => $subject, ':content' => $content]
    );
}

function fetch_newsletters(): array
{
    return db_fetch_all('SELECT * FROM newsletters ORDER BY sent_at DESC');
}

// --- INTERACTIVE POLLS ---
function fetch_active_poll(): ?array
{
    $poll = db_fetch_one('SELECT * FROM polls WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1');
    if (!$poll) {
        return null;
    }

    $poll['options'] = db_fetch_all(
        'SELECT id, option_text, votes FROM poll_options WHERE poll_id = :poll_id ORDER BY id ASC',
        [':poll_id' => $poll['id']]
    );

    return $poll;
}

function vote_poll_option(int $optionId): bool
{
    if ($optionId <= 0) {
        return false;
    }

    return db_execute('UPDATE poll_options SET votes = votes + 1 WHERE id = :id', [':id' => $optionId]);
}

function fetch_polls_admin(): array
{
    $polls = db_fetch_all('SELECT * FROM polls ORDER BY created_at DESC');
    foreach ($polls as &$poll) {
        $poll['options'] = db_fetch_all(
            'SELECT id, option_text, votes FROM poll_options WHERE poll_id = :poll_id ORDER BY id ASC',
            [':poll_id' => $poll['id']]
        );
        $poll['total_votes'] = array_sum(array_column($poll['options'], 'votes'));
    }
    unset($poll);
    return $polls;
}

function create_poll(string $question, array $options): bool
{
    $question = trim($question);
    if ($question === '' || count($options) < 2) {
        return false;
    }

    // Set other polls to inactive
    db_execute('UPDATE polls SET is_active = 0');

    $ok = db_execute('INSERT INTO polls (question, is_active) VALUES (:question, 1)', [':question' => $question]);
    if (!$ok) {
        return false;
    }

    $pollId = (int)db()->lastInsertId();
    foreach ($options as $opt) {
        $opt = trim($opt);
        if ($opt !== '') {
            db_execute(
                'INSERT INTO poll_options (poll_id, option_text, votes) VALUES (:poll_id, :opt, 0)',
                [':poll_id' => $pollId, ':opt' => $opt]
            );
        }
    }

    return true;
}

function set_active_poll(int $pollId): bool
{
    db_execute('UPDATE polls SET is_active = 0');
    return db_execute('UPDATE polls SET is_active = 1 WHERE id = :id', [':id' => $pollId]);
}

function delete_poll(int $pollId): bool
{
    return db_execute('DELETE FROM polls WHERE id = :id', [':id' => $pollId]);
}

function get_setting(string $key, string $default = ''): string
{
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        try {
            $rows = db_fetch_all('SELECT setting_key, setting_value FROM settings');
            foreach ($rows as $r) {
                $settings[$r['setting_key']] = (string)$r['setting_value'];
            }
        } catch (Exception $e) {
            // Safe fallback during migrations
        }
    }
    return $settings[$key] ?? $default;
}

function set_setting(string $key, string $value): bool
{
    return db_execute(
        'INSERT INTO settings (setting_key, setting_value) 
         VALUES (:key, :value) 
         ON DUPLICATE KEY UPDATE setting_value = :val2',
        [':key' => $key, ':value' => $value, ':val2' => $value]
    );
}

function estimate_read_time(string $content): int
{
    $cleanContent = strip_tags($content);
    $wordCount = count(preg_split('/\s+/u', $cleanContent, -1, PREG_SPLIT_NO_EMPTY));
    $wordsPerMinute = 200;
    return (int) max(1, (int) ceil($wordCount / $wordsPerMinute));
}

function fetch_featured_posts(int $limit = 5, ?int $excludeId = null): array
{
    $params = [];
    $excludeSql = '';
    if ($excludeId !== null && $excludeId > 0) {
        $excludeSql = ' AND p.id != :exclude_id';
        $params[':exclude_id'] = $excludeId;
    }

    return db_fetch_all(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM posts p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.status = "published" AND p.is_featured = 1' . $excludeSql . '
         ORDER BY p.published_at DESC
         LIMIT ' . (int)$limit,
        $params
    );
}

function fetch_latest_posts(int $limit = 5, ?int $excludeId = null): array
{
    $params = [];
    $excludeSql = '';
    if ($excludeId !== null && $excludeId > 0) {
        $excludeSql = ' AND p.id != :exclude_id';
        $params[':exclude_id'] = $excludeId;
    }

    return db_fetch_all(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM posts p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.status = "published"' . $excludeSql . '
         ORDER BY p.published_at DESC
         LIMIT ' . (int)$limit,
        $params
    );
}

