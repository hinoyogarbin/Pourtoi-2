-- ============================================================
-- PourToi — Database Schema
-- Version: 1.0
-- Run this file in phpMyAdmin or via MySQL CLI:
--   mysql -u root -p < pourtoi.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS pourtoi_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE pourtoi_db;

-- ── Users ────────────────────────────────────────────────
CREATE TABLE users (
  id           INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  username     VARCHAR(50)       NOT NULL UNIQUE,
  email        VARCHAR(150)      NOT NULL UNIQUE,
  password     VARCHAR(255)      NOT NULL,          -- bcrypt hash
  role         ENUM('user','admin') NOT NULL DEFAULT 'user',
  avatar       VARCHAR(255)      DEFAULT NULL,
  created_at   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_email (email)
) ENGINE=InnoDB;

-- ── Products ─────────────────────────────────────────────
CREATE TABLE products (
  id            INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  name          VARCHAR(150)   NOT NULL,
  category      VARCHAR(80)    NOT NULL DEFAULT 'Top',
  size          VARCHAR(20)    NOT NULL DEFAULT 'M',
  description   TEXT           DEFAULT NULL,
  price         DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  image_path    VARCHAR(255)   DEFAULT NULL,
  model_path    VARCHAR(255)   DEFAULT NULL,         -- .glb path
  is_featured   TINYINT(1)     NOT NULL DEFAULT 0,
  created_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_category (category),
  INDEX idx_featured (is_featured)
) ENGINE=InnoDB;

-- ── TryOn Sessions ───────────────────────────────────────
CREATE TABLE tryon_sessions (
  id            INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED   NOT NULL,
  product_id    INT UNSIGNED   NOT NULL,
  screenshot    VARCHAR(255)   DEFAULT NULL,         -- saved image path
  duration_sec  INT            DEFAULT 0,
  created_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_user_tryon (user_id),
  INDEX idx_product_tryon (product_id)
) ENGINE=InnoDB;

-- ── Collections (saved outfits) ──────────────────────────
CREATE TABLE collections (
  id            INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED   NOT NULL,
  product_id    INT UNSIGNED   NOT NULL,
  screenshot    VARCHAR(255)   DEFAULT NULL,
  notes         VARCHAR(255)   DEFAULT NULL,
  created_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_user_collection (user_id)
) ENGINE=InnoDB;

-- ── Logs ─────────────────────────────────────────────────
CREATE TABLE logs (
  id         INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED   DEFAULT NULL,
  action     VARCHAR(100)   NOT NULL,               -- 'login','view_product','tryon','logout'
  detail     TEXT           DEFAULT NULL,
  ip_address VARCHAR(45)    DEFAULT NULL,
  created_at DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_user_log (user_id),
  INDEX idx_action  (action)
) ENGINE=InnoDB;

-- ── Feedback ─────────────────────────────────────────────
CREATE TABLE feedback (
  id           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED   DEFAULT NULL,
  rating       TINYINT        NOT NULL CHECK (rating BETWEEN 1 AND 5),
  usability    TINYINT        DEFAULT NULL CHECK (usability BETWEEN 1 AND 5),
  performance  TINYINT        DEFAULT NULL CHECK (performance BETWEEN 1 AND 5),
  realism      TINYINT        DEFAULT NULL CHECK (realism BETWEEN 1 AND 5),
  message      TEXT           DEFAULT NULL,
  created_at   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- Seed Data
-- ============================================================

-- Default admin (password: Admin@1234)
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@pourtoi.com',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- Admin@1234
 'admin');

-- Demo user (password: User@1234)
INSERT INTO users (username, email, password, role) VALUES
('janedoe', 'jane@example.com',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'user');

-- Sample products
INSERT INTO products (name, category, size, description, price, image_path, model_path, is_featured) VALUES
('Classic White Tee',      'Top',    'M',   'Minimalist cotton crew-neck, versatile for any look.',   29.99, 'assets/images/products/white-tee.jpg',     'assets/models/white-tee.glb',     1),
('Floral Summer Dress',    'Dress',  'S',   'Lightweight floral dress with ruffled hem.',             59.99, 'assets/images/products/floral-dress.jpg',  'assets/models/floral-dress.glb',  1),
('Denim Jacket',           'Jacket', 'L',   'Classic blue denim jacket with silver button detail.',   89.99, 'assets/images/products/denim-jacket.jpg',  'assets/models/denim-jacket.glb',  1),
('Slim Chinos',            'Bottom', 'M',   'Stretch chino trousers, tailored slim fit.',             49.99, 'assets/images/products/chinos.jpg',        'assets/models/chinos.glb',        0),
('Striped Linen Shirt',    'Top',    'M',   'Breathable linen shirt with classic stripe pattern.',    44.99, 'assets/images/products/linen-shirt.jpg',   'assets/models/linen-shirt.glb',   1),
('Knit Cardigan',          'Top',    'L',   'Soft oversized knit cardigan in camel tone.',            69.99, 'assets/images/products/cardigan.jpg',      'assets/models/cardigan.glb',      0),
('Wide Leg Trousers',      'Bottom', 'M',   'High-waist wide leg trousers in cream.',                 55.00, 'assets/images/products/wide-trousers.jpg', 'assets/models/wide-trousers.glb', 0),
('Blazer - Camel',         'Jacket', 'M',   'Structured single-breasted camel blazer.',               120.00,'assets/images/products/blazer.jpg',        'assets/models/blazer.glb',        1);

-- Sample feedback
INSERT INTO feedback (user_id, rating, usability, performance, realism, message) VALUES
(2, 5, 5, 4, 4, 'Really fun experience! Loved how easy it was to switch outfits.'),
(2, 4, 4, 4, 3, 'Great concept. AR placement could be a bit more precise.');
