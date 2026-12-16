CREATE TABLE `settings` (
  `setting_key` VARCHAR(50) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL DEFAULT '',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
);

CREATE TABLE `schema_migrations` (
  `migration` VARCHAR(150) NOT NULL,
  `executed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (migration)
);

CREATE TABLE `User` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `role` INT NOT NULL DEFAULT 1,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_username (username)
);

CREATE TABLE `rate_limits` (
  `rate_limit_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rate_key` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (rate_limit_id),
  KEY idx_rate_limits_key_time (rate_key, created_at)
);

CREATE TABLE `Category` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `thumbnail` VARCHAR(255) NOT NULL DEFAULT '',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_category_slug (slug),
  KEY idx_category_sort (sort_order)
);

CREATE TABLE `Product` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `category_id` INT NOT NULL,
  `code` VARCHAR(20) NULL DEFAULT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `price` DOUBLE NULL DEFAULT NULL,
  `discount` DOUBLE NULL DEFAULT NULL,
  `thumbnail` VARCHAR(255) NOT NULL DEFAULT '',
  `labels` SET('best_seller','new') NOT NULL DEFAULT '',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `short_description` TEXT NOT NULL,
  `specifications` JSON NULL,
  `description` LONGTEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_product_code (code),
  UNIQUE KEY uq_product_slug (slug),
  KEY idx_product_category_sort (category_id, sort_order),
  KEY idx_product_featured (is_featured, sort_order),
  KEY idx_product_sort (sort_order, created_at)
);

CREATE TABLE `Galery` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `product_id` INT NOT NULL,
  `thumbnail` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_galery_product (product_id, sort_order)
);

CREATE TABLE `article_categories` (
  `article_category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (article_category_id),
  UNIQUE KEY uq_article_categories_name (name),
  UNIQUE KEY uq_article_categories_slug (slug)
);

CREATE TABLE `articles` (
  `article_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `article_code` VARCHAR(20) NULL DEFAULT NULL,
  `article_category_id` INT UNSIGNED NOT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `published_date` DATE NULL DEFAULT NULL,
  `image_url` VARCHAR(255) NOT NULL DEFAULT '',
  `summary` TEXT NOT NULL,
  `tags` JSON NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `content` MEDIUMTEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (article_id),
  UNIQUE KEY uq_articles_code (article_code),
  UNIQUE KEY uq_articles_slug (slug),
  KEY idx_articles_category_sort (article_category_id, sort_order),
  KEY idx_articles_published (published_date),
  KEY idx_articles_featured (is_featured, sort_order),
  KEY idx_articles_sort (sort_order, created_at)
);

CREATE TABLE `FeedBack` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NULL DEFAULT NULL,
  `fullname` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL DEFAULT '',
  `phone_number` VARCHAR(255) NOT NULL,
  `subject_name` VARCHAR(255) NOT NULL DEFAULT '',
  `note` TEXT NOT NULL,
  `status` ENUM('new','contacted') NOT NULL DEFAULT 'new',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_feedback_code (code),
  KEY idx_feedback_status (status, created_at),
  KEY idx_feedback_created (created_at)
);

CREATE TABLE `banners` (
  `banner_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL DEFAULT '',
  `image_url` VARCHAR(255) NOT NULL,
  `link_url` VARCHAR(500) NOT NULL DEFAULT '',
  `position` ENUM('slider','side') NOT NULL DEFAULT 'slider',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (banner_id),
  KEY idx_banners_position (position, sort_order)
);

ALTER TABLE `Product` ADD FOREIGN KEY (`category_id`) REFERENCES `Category` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE `Galery` ADD FOREIGN KEY (`product_id`) REFERENCES `Product` (`id`) ON UPDATE CASCADE ON DELETE CASCADE;

ALTER TABLE `articles` ADD FOREIGN KEY (`article_category_id`) REFERENCES `article_categories` (`article_category_id`) ON UPDATE CASCADE ON DELETE RESTRICT;
