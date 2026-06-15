<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Access denied. This script can only be run from the command line.');
}

require_once __DIR__ . '/../backend/bootstrap.php';

echo "Starting database migrations...\n";

try {
    $pdo = db();

    // 1. Safe ALTER TABLE for posts views column
    $stmt = $pdo->query("SHOW COLUMNS FROM posts LIKE 'views'");
    $hasViews = $stmt->fetch() !== false;
    
    if (!$hasViews) {
        $pdo->exec("ALTER TABLE posts ADD COLUMN views INT UNSIGNED DEFAULT 0 AFTER status");
        echo "Successfully added 'views' column to posts table.\n";
    } else {
        echo "'views' column already exists in posts table.\n";
    }

    // 2. Create post_views_daily table
    $pdo->exec("CREATE TABLE IF NOT EXISTS post_views_daily (
      post_id INT UNSIGNED NOT NULL,
      view_date DATE NOT NULL,
      view_count INT UNSIGNED DEFAULT 1,
      PRIMARY KEY (post_id, view_date),
      CONSTRAINT fk_views_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
    )");
    echo "Table 'post_views_daily' verified.\n";

    // 3. Create comments table
    $pdo->exec("CREATE TABLE IF NOT EXISTS comments (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      post_id INT UNSIGNED NOT NULL,
      author_name VARCHAR(100) NOT NULL,
      author_email VARCHAR(150) NOT NULL,
      content TEXT NOT NULL,
      status ENUM('pending', 'approved', 'spam') NOT NULL DEFAULT 'pending',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
    )");
    echo "Table 'comments' verified.\n";

    // 4. Create subscribers table
    $pdo->exec("CREATE TABLE IF NOT EXISTS subscribers (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      email VARCHAR(190) NOT NULL UNIQUE,
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Table 'subscribers' verified.\n";

    // 5. Create newsletters table
    $pdo->exec("CREATE TABLE IF NOT EXISTS newsletters (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      subject VARCHAR(255) NOT NULL,
      content LONGTEXT NOT NULL,
      sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Table 'newsletters' verified.\n";

    // 6. Create polls table
    $pdo->exec("CREATE TABLE IF NOT EXISTS polls (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      question VARCHAR(255) NOT NULL,
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Table 'polls' verified.\n";

    // 7. Create poll_options table
    $pdo->exec("CREATE TABLE IF NOT EXISTS poll_options (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      poll_id INT UNSIGNED NOT NULL,
      option_text VARCHAR(255) NOT NULL,
      votes INT UNSIGNED DEFAULT 0,
      CONSTRAINT fk_poll_options_poll FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE
    )");
    echo "Table 'poll_options' verified.\n";

    // 8. Insert sample active poll
    $stmt = $pdo->query("SELECT COUNT(*) FROM polls");
    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO polls (id, question, is_active) VALUES (1, 'Which feature are you most excited about in this update?', 1)");
        $pdo->exec("INSERT INTO poll_options (poll_id, option_text, votes) VALUES 
            (1, 'Dark Mode Theme Toggle', 12),
            (1, 'Comments & Interaction', 8),
            (1, 'Analytics Dashboard', 15),
            (1, 'Newsletter Subscription', 5)
        ");
        echo "Inserted default active poll and choices.\n";
    }

    // 9. Comments parent_id column and foreign key
    $stmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'parent_id'");
    $hasParentId = $stmt->fetch() !== false;
    if (!$hasParentId) {
        $pdo->exec("ALTER TABLE comments ADD COLUMN parent_id INT UNSIGNED NULL DEFAULT NULL AFTER post_id");
        $pdo->exec("ALTER TABLE comments ADD CONSTRAINT fk_comments_parent FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE");
        echo "Successfully added 'parent_id' column and constraint to comments table.\n";
    } else {
        echo "'parent_id' column already exists in comments table.\n";
    }

    // 10. Posts SEO fields
    $stmt = $pdo->query("SHOW COLUMNS FROM posts LIKE 'seo_title'");
    $hasSeoTitle = $stmt->fetch() !== false;
    if (!$hasSeoTitle) {
        $pdo->exec("ALTER TABLE posts ADD COLUMN seo_title VARCHAR(255) NULL DEFAULT NULL AFTER status");
        $pdo->exec("ALTER TABLE posts ADD COLUMN seo_description TEXT NULL DEFAULT NULL AFTER seo_title");
        $pdo->exec("ALTER TABLE posts ADD COLUMN seo_keywords VARCHAR(255) NULL DEFAULT NULL AFTER seo_description");
        echo "Successfully added SEO columns to posts table.\n";
    } else {
        echo "SEO columns already exist in posts table.\n";
    }

    // 11. Create settings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
      setting_key VARCHAR(100) PRIMARY KEY,
      setting_value TEXT NULL,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    echo "Table 'settings' verified.\n";

    // 12. Add is_featured column to posts table
    $stmt = $pdo->query("SHOW COLUMNS FROM posts LIKE 'is_featured'");
    $hasFeatured = $stmt->fetch() !== false;
    if (!$hasFeatured) {
        $pdo->exec("ALTER TABLE posts ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER views");
        echo "Successfully added 'is_featured' column to posts table.\n";
    } else {
        echo "'is_featured' column already exists in posts table.\n";
    }

    echo "Migrations completed successfully!\n";

} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
