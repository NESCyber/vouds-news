<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');

// Determine base URL dynamically or fallback to current host
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$baseUrl = rtrim(base_url(''), '/');
if (strpos($baseUrl, 'http') !== 0) {
    $baseUrl = $scheme . '://' . $host . $baseUrl;
}

// Fetch posts
$posts = db_fetch_all(
    'SELECT slug, updated_at, published_at FROM posts WHERE status = "published" ORDER BY published_at DESC'
);

// Fetch categories
$categories = fetch_categories();

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <!-- Homepage -->
  <url>
    <loc><?= htmlspecialchars($baseUrl . '/index.php') ?></loc>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>
  
  <!-- Search Page -->
  <url>
    <loc><?= htmlspecialchars($baseUrl . '/index.php?page=search') ?></loc>
    <changefreq>monthly</changefreq>
    <priority>0.3</priority>
  </url>

  <!-- Categories -->
  <?php foreach ($categories as $cat): ?>
    <url>
      <loc><?= htmlspecialchars($baseUrl . '/index.php?page=category&amp;slug=' . urlencode((string)$cat['slug'])) ?></loc>
      <changefreq>weekly</changefreq>
      <priority>0.6</priority>
    </url>
  <?php endforeach; ?>

  <!-- Posts -->
  <?php foreach ($posts as $post): 
    $date = !empty($post['updated_at']) ? $post['updated_at'] : $post['published_at'];
    $formattedDate = date('Y-m-d', strtotime((string)$date));
  ?>
    <url>
      <loc><?= htmlspecialchars($baseUrl . '/index.php?page=post&amp;slug=' . urlencode((string)$post['slug'])) ?></loc>
      <lastmod><?= $formattedDate ?></lastmod>
      <changefreq>monthly</changefreq>
      <priority>0.8</priority>
    </url>
  <?php endforeach; ?>
</urlset>
