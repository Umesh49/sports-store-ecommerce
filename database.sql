DROP DATABASE IF EXISTS sports_store;
CREATE DATABASE sports_store;
USE sports_store;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS wishlist;
DROP TABLE IF EXISTS addresses;
DROP TABLE IF EXISTS product_options;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    date_of_birth DATE,
    is_admin BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sku VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    cost_price DECIMAL(10, 2),
    stock INT DEFAULT 0,
    status VARCHAR(50) DEFAULT 'In stock',
    brand VARCHAR(100),
    size VARCHAR(100),
    description TEXT,
    image_url VARCHAR(500),
    features TEXT,
    weight VARCHAR(50),
    drop_value VARCHAR(50),
    sizing_guide TEXT,
    delivery_info TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE product_options (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    option_type VARCHAR(50) NOT NULL,
    option_value VARCHAR(100) NOT NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status VARCHAR(50) DEFAULT 'Processing',
    shipping_method VARCHAR(50),
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    selected_size VARCHAR(50),
    selected_color VARCHAR(50),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE addresses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    label VARCHAR(50),
    address TEXT NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE wishlist (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
);

CREATE TABLE contact_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(50) DEFAULT 'New',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample users
INSERT INTO users (email, password, first_name, last_name, phone, date_of_birth, is_admin, created_at)
VALUES 
('admin@sportsstore.co.uk', 'admin123', 'Fiona', 'MacDonald', '+44 131 555 0101', '1985-02-15', TRUE, CURRENT_TIMESTAMP),
('jamie.stewart@example.co.uk', 'jamie123', 'Jamie', 'Stewart', '+44 141 555 0198', '1992-07-08', FALSE, CURRENT_TIMESTAMP);

-- Insert sample address
INSERT INTO addresses (user_id, label, address, is_default, created_at)
VALUES 
(2, 'Home', '25 Rose Street, Edinburgh EH2 2PR, Scotland, UK', TRUE, CURRENT_TIMESTAMP);

-- Insert sample products
INSERT INTO products (sku, name, category, price, cost_price, stock, brand, size, description, image_url, features, created_at)
VALUES
('SKU008', 'Velocity Run Shoe', 'Running', 89.99, 55.00, 30, 'Nike', 'M', 'High-performance running shoes available in sizes 6–12.', 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=400&h=300&fit=crop&q=80', 'Breathable mesh upper|Cushioned midsole|Durable rubber outsole', CURRENT_TIMESTAMP),
('SKU009', 'GripX Football', 'Football', 24.99, 15.00, 50, 'Adidas', 'M', 'Official size 5 football for training and matches.', 'https://images.unsplash.com/photo-1579952363873-27f3bade9f55?w=400&h=300&fit=crop&q=80', 'Official size 5|Durable construction|All-weather performance', CURRENT_TIMESTAMP),
('SKU010', 'Performance Tee', 'Apparel', 25.00, 12.00, 70, 'Puma', 'L', 'Comfortable sports tee available in XS–XXL.', 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=400&h=300&fit=crop&q=80', 'Moisture-wicking fabric|Lightweight design|Available in multiple colors', CURRENT_TIMESTAMP),
('SKU011', 'SpeedRunner 2', 'Running', 99.00, 65.00, 40, 'Nike', 'L', 'Advanced running shoes for peak performance, sizes 6–12.', 'https://images.unsplash.com/photo-1460353581641-37baddab0fa2?w=400&h=300&fit=crop&q=80', 'Advanced cushioning|Lightweight construction|Enhanced traction', CURRENT_TIMESTAMP),
('SKU012', 'Gym Gloves', 'Accessories', 18.00, 8.00, 80, 'Under Armour', 'S', 'Comfortable gym gloves available in sizes S–L.', 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?w=400&h=300&fit=crop&q=80', 'Padded palm protection|Breathable material|Adjustable wrist strap', CURRENT_TIMESTAMP),
('SKU013', 'Training Shorts', 'Apparel', 29.00, 18.00, 60, 'Adidas', 'M', 'Lightweight training shorts in sizes S–XL.', 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?w=400&h=300&fit=crop&q=80', 'Quick-dry fabric|Elastic waistband|Side pockets', CURRENT_TIMESTAMP),
('SKU014', 'Tennis Racket Pro', 'Tennis', 129.00, 90.00, 20, 'Puma', 'XL', 'Professional 300g tennis racket for precision and control.', 'https://images.unsplash.com/photo-1622279457486-62dcc4a431d6?w=400&h=300&fit=crop&q=80', 'Carbon fiber frame|Large sweet spot|Professional grip', CURRENT_TIMESTAMP),
('SKU015', 'Yoga Mat Premium', 'Fitness', 39.00, 22.00, 35, 'Nike', 'M', '6mm thick premium yoga mat for optimal comfort.', 'https://images.unsplash.com/photo-1544367567-0f2fcb009e0b?w=400&h=300&fit=crop&q=80', 'Non-slip surface|6mm thickness|Eco-friendly material', CURRENT_TIMESTAMP),
('SKU016', 'Water Bottle Pro', 'Accessories', 19.99, 10.00, 100, 'Under Armour', 'S', '750ml durable water bottle, perfect for workouts.', 'https://images.unsplash.com/photo-1523294587484-bae6cc870010?w=400&h=300&fit=crop&q=80', 'BPA-free plastic|Leak-proof cap|Easy grip design', CURRENT_TIMESTAMP),
('SKU017', 'Training Hoodie', 'Apparel', 49.99, 28.00, 45, 'Nike', 'XL', 'Warm training hoodie for outdoor workouts in XS–XXL.', 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?w=400&h=300&fit=crop&q=80', 'Fleece-lined interior|Kangaroo pocket|Adjustable hood', CURRENT_TIMESTAMP),
('SKU018', 'Running Socks Pack', 'Accessories', 12.99, 6.00, 120, 'Adidas', 'M', 'High-quality running socks in pack of 3.', 'https://images.unsplash.com/photo-1576566588028-4147f3842f27?w=400&h=300&fit=crop&q=80', 'Moisture-wicking|Cushioned sole|Pack of 3 pairs', CURRENT_TIMESTAMP),
('SKU019', 'Dumbbell Set', 'Fitness', 79.99, 45.00, 25, 'Puma', 'M', 'Professional dumbbell set with stand.', 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?w=400&h=300&fit=crop&q=80', 'Multiple weight options|Ergonomic grip|Includes storage stand', CURRENT_TIMESTAMP);

-- Insert product options for products
INSERT INTO product_options (product_id, option_type, option_value) VALUES
-- Velocity Run Shoe sizes
(1, 'size', '6'),
(1, 'size', '7'),
(1, 'size', '8'),
(1, 'size', '9'),
(1, 'size', '10'),
(1, 'size', '11'),
(1, 'size', '12'),
(1, 'color', 'Black'),
(1, 'color', 'White'),
(1, 'color', 'Blue'),

-- Performance Tee sizes and colors
(3, 'size', 'XS'),
(3, 'size', 'S'),
(3, 'size', 'M'),
(3, 'size', 'L'),
(3, 'size', 'XL'),
(3, 'size', 'XXL'),
(3, 'color', 'Black'),
(3, 'color', 'White'),
(3, 'color', 'Red'),
(3, 'color', 'Blue'),

-- Training Shorts sizes
(6, 'size', 'S'),
(6, 'size', 'M'),
(6, 'size', 'L'),
(6, 'size', 'XL'),
(6, 'color', 'Black'),
(6, 'color', 'Navy'),

-- Training Hoodie sizes and colors
(10, 'size', 'XS'),
(10, 'size', 'S'),
(10, 'size', 'M'),
(10, 'size', 'L'),
(10, 'size', 'XL'),
(10, 'size', 'XXL'),
(10, 'color', 'Black'),
(10, 'color', 'Grey'),
(10, 'color', 'Navy');

-- Insert contact messages
INSERT INTO contact_messages (name, email, phone, subject, message, created_at)
VALUES
('Sophie MacLeod', 'sophie.macleod@example.co.uk', '+44 131 555 0210', 'Stock Availability', 'Will the Nike Air Zoom trainers be restocked in size 9?', CURRENT_TIMESTAMP),
('Euan Fraser', 'euan.fraser@example.co.uk', '+44 141 555 0187', 'Product Query', 'Does the Puma hoodie come in green?', CURRENT_TIMESTAMP);