USE vouds_news;

-- 1. Add views tracking to posts
ALTER TABLE posts ADD COLUMN IF NOT EXISTS views INT UNSIGNED DEFAULT 0 AFTER status;

-- 2. Daily views log
CREATE TABLE IF NOT EXISTS post_views_daily (
  post_id INT UNSIGNED NOT NULL,
  view_date DATE NOT NULL,
  view_count INT UNSIGNED DEFAULT 1,
  PRIMARY KEY (post_id, view_date),
  CONSTRAINT fk_views_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

-- 3. Comments section
CREATE TABLE IF NOT EXISTS comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  author_name VARCHAR(100) NOT NULL,
  author_email VARCHAR(150) NOT NULL,
  content TEXT NOT NULL,
  status ENUM('pending', 'approved', 'spam') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

-- 4. Newsletter Subscribers
CREATE TABLE IF NOT EXISTS subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Sent Newsletters history
CREATE TABLE IF NOT EXISTS newsletters (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(255) NOT NULL,
  content LONGTEXT NOT NULL,
  sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 6. Interactive Polls
CREATE TABLE IF NOT EXISTS polls (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS poll_options (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  poll_id INT UNSIGNED NOT NULL,
  option_text VARCHAR(255) NOT NULL,
  votes INT UNSIGNED DEFAULT 0,
  CONSTRAINT fk_poll_options_poll FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE
);

-- Insert a default poll if none exists
INSERT INTO polls (id, question, is_active)
SELECT 1, 'What features are you most excited about in this update?', 1
WHERE NOT EXISTS (SELECT 1 FROM polls WHERE id = 1);

INSERT INTO poll_options (poll_id, option_text, votes)
SELECT 1, 'Dark Mode Theme Toggle', 12 WHERE NOT EXISTS (SELECT 1 FROM poll_options WHERE poll_id = 1 AND option_text = 'Dark Mode Theme Toggle');
INSERT INTO poll_options (poll_id, option_text, votes)
SELECT 1, 'Comments & Interaction', 8 WHERE NOT EXISTS (SELECT 1 FROM poll_options WHERE poll_id = 1 AND option_text = 'Comments & Interaction');
INSERT INTO poll_options (poll_id, option_text, votes)
SELECT 1, 'Analytics Dashboard', 15 WHERE NOT EXISTS (SELECT 1 FROM poll_options WHERE poll_id = 1 AND option_text = 'Analytics Dashboard');
INSERT INTO poll_options (poll_id, option_text, votes)
SELECT 1, 'Newsletter Subscription', 5 WHERE NOT EXISTS (SELECT 1 FROM poll_options WHERE poll_id = 1 AND option_text = 'Newsletter Subscription');

-- 7. Add parent_id column for nested comments
ALTER TABLE comments ADD COLUMN IF NOT EXISTS parent_id INT UNSIGNED NULL DEFAULT NULL AFTER post_id;
ALTER TABLE comments ADD CONSTRAINT fk_comments_parent FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE;

-- 8. Add SEO columns to posts table
ALTER TABLE posts ADD COLUMN IF NOT EXISTS seo_title VARCHAR(255) NULL DEFAULT NULL AFTER status;
ALTER TABLE posts ADD COLUMN IF NOT EXISTS seo_description TEXT NULL DEFAULT NULL AFTER seo_title;
ALTER TABLE posts ADD COLUMN IF NOT EXISTS seo_keywords VARCHAR(255) NULL DEFAULT NULL AFTER seo_description;

-- 9. Create settings table for branding and social links
CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 10. Add is_featured column to posts table
ALTER TABLE posts ADD COLUMN IF NOT EXISTS is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER views;
