CREATE DATABASE IF NOT EXISTS vouds_news CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vouds_news;

CREATE TABLE IF NOT EXISTS admin_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(140) NOT NULL,
  slug VARCHAR(170) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  title VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  excerpt TEXT NULL,
  content LONGTEXT NOT NULL,
  image_url VARCHAR(255) NULL,
  status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
  views INT UNSIGNED DEFAULT 0,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  seo_title VARCHAR(255) NULL DEFAULT NULL,
  seo_description TEXT NULL DEFAULT NULL,
  seo_keywords VARCHAR(255) NULL DEFAULT NULL,
  published_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS ads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  position ENUM('header', 'sidebar', 'popup') NOT NULL DEFAULT 'sidebar',
  image_url VARCHAR(255) NOT NULL,
  link_url VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  start_at DATETIME NULL,
  end_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO admin_users (name, email, password_hash)
SELECT 'Admin', 'admin@vouds.local', '$2y$10$kGnXR8I62NAD0av/JKdAluZgpunYdKAwfDnjG.BHIm8aFGw/B7Cgq'
WHERE NOT EXISTS (
  SELECT 1 FROM admin_users WHERE email = 'admin@vouds.local'
);

INSERT INTO categories (name, slug)
SELECT 'Technology', 'technology' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'technology');
INSERT INTO categories (name, slug)
SELECT 'World', 'world' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'world');
INSERT INTO categories (name, slug)
SELECT 'Environment', 'environment' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'environment');

INSERT INTO posts (category_id, title, slug, excerpt, content, status, published_at)
SELECT c.id, 'Welcome to VOUDS News', 'welcome-to-vouds-news',
       'Your clean minimalist blog is ready.',
       'This starter post confirms your website is running. You can now create and publish posts from the admin panel.',
       'published', NOW()
FROM categories c
WHERE c.slug = 'technology'
  AND NOT EXISTS (SELECT 1 FROM posts WHERE slug = 'welcome-to-vouds-news');

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
