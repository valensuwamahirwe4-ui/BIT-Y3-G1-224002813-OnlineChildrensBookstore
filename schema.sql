-- Online Children's Bookstore: schema (MySQL 8+ / MariaDB 10.5+)
-- Third normal form: every non-key attribute depends on the key, the whole key, and nothing but the key.
-- Note: orders.total and order_items.unit_price are deliberate price SNAPSHOTS so that
-- later price changes in `books` never rewrite history of past orders.

CREATE DATABASE IF NOT EXISTS bookstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bookstore;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  user_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(30)  NOT NULL,
  email         VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE books (
  book_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title     VARCHAR(150) NOT NULL,
  author    VARCHAR(100) NOT NULL,
  age_group ENUM('10-14','15-19','20-24','25+') NOT NULL,
  price     DECIMAL(10,2) NOT NULL,
  stock     INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (book_id),
  KEY idx_books_title (title),
  KEY idx_books_age (age_group),
  CONSTRAINT chk_books_price CHECK (price > 0)
) ENGINE=InnoDB;

CREATE TABLE orders (
  order_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NOT NULL,
  order_date  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total       DECIMAL(12,2) NOT NULL,
  status      ENUM('pending','paid','shipped','cancelled') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (order_id),
  KEY idx_orders_customer (customer_id),
  KEY idx_orders_status (status),
  CONSTRAINT fk_orders_user FOREIGN KEY (customer_id) REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE order_items (
  item_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id   INT UNSIGNED NOT NULL,
  book_id    INT UNSIGNED NOT NULL,
  quantity   INT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (item_id),
  UNIQUE KEY uq_order_book (order_id, book_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders (order_id) ON DELETE CASCADE,
  CONSTRAINT fk_items_book  FOREIGN KEY (book_id)  REFERENCES books (book_id)  ON DELETE RESTRICT,
  CONSTRAINT chk_items_qty CHECK (quantity > 0)
) ENGINE=InnoDB;
