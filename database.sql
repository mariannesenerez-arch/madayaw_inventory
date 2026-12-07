-- Target database:
-- On Railway: import directly into the default `railway` database (matching MYSQLDATABASE).
-- On XAMPP / local MySQL: create/select `madayaw_inventory` first, then import this file.

-- Remove old tables first, so this file can be imported again
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

CREATE TABLE categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE items (
  item_id INT AUTO_INCREMENT PRIMARY KEY,
  item_name VARCHAR(100) NOT NULL,
  category_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

-- Login: admin / madayaw123
INSERT INTO users (username, password) VALUES ('admin', '$2y$10$yU8hLZNxMXYr2M6i84BvGuG8WVZNHj2KgcStzXZOTYvkMaW7cPwLW');

INSERT INTO categories (category_name) VALUES
('Detergent'), ('Fabric Conditioner'), ('Bleach'), ('Packaging');

-- Sample items
INSERT INTO items (item_name, category_id, quantity, price) VALUES
('Powder Detergent', 1, 20, 12.00),
('Fabric Softener', 2, 4, 8.00),
('Laundry Plastic Bag', 4, 100, 2.50);
