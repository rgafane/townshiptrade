-- TownshipTrade Database Schema
-- Run this file in phpMyAdmin or MySQL CLI: mysql -u root -p < database.sql


-- ─────────────────────────────────────────
-- USERS TABLE (buyers, sellers, admins)
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('buyer','seller','admin','superadmin') DEFAULT 'buyer',
    province VARCHAR(50),
    township VARCHAR(100),
    id_verified TINYINT(1) DEFAULT 0,
    profile_pic VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- CATEGORIES TABLE
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    icon VARCHAR(50),
    description TEXT,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- PRODUCTS TABLE
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    quantity INT DEFAULT 1,
    condition_type ENUM('new','used','refurbished') DEFAULT 'new',
    image VARCHAR(255) DEFAULT NULL,
    province VARCHAR(50),
    township VARCHAR(100),
    status ENUM('pending','active','sold','rejected','suspended') DEFAULT 'pending',
    views INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- ORDERS TABLE
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    buyer_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending','confirmed','shipped','delivered','cancelled','disputed') DEFAULT 'pending',
    delivery_address TEXT,
    payment_method ENUM('eft','wallet','cod','escrow') DEFAULT 'escrow',
    payment_status ENUM('unpaid','paid','refunded') DEFAULT 'unpaid',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- ADMIN AUDIT LOG
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50),
    target_id INT,
    details TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- SEED DATA
-- ─────────────────────────────────────────

-- Superadmin (password: Admin@1234)
INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES
('Super Admin', 'admin@townshiptrade.co.za', '0110000001',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.ucrm3a.ue', 'superadmin', 1);

-- Regular admin (password: Admin@1234)
INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES
('Nandi Dlamini', 'nandi@townshiptrade.co.za', '0110000002',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.ucrm3a.ue', 'admin', 1);

-- Sample seller
INSERT INTO users (full_name, email, phone, password_hash, role, province, township, is_active) VALUES
('Thabo Mokoena', 'thabo@email.com', '0721234567',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.ucrm3a.ue', 'seller', 'Gauteng', 'Soweto', 1);

-- Sample buyer
INSERT INTO users (full_name, email, phone, password_hash, role, province, township, is_active) VALUES
('Lerato Sithole', 'lerato@email.com', '0731234567',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.ucrm3a.ue', 'buyer', 'Gauteng', 'Alexandra', 1);

-- Categories (school supplies focus)
INSERT INTO categories (name, slug, icon, description) VALUES
('Stationery', 'stationery', '✏️', 'Pens, pencils, rulers and writing tools'),
('Books & Workbooks', 'books', '📚', 'Textbooks, exercise books, dictionaries'),
('School Bags', 'bags', '🎒', 'Backpacks, satchels and lunch bags'),
('Art & Craft', 'art', '🎨', 'Crayons, paint, craft supplies'),
('Maths & Science', 'maths', '📐', 'Calculators, geometry sets, lab tools'),
('Uniforms & Clothing', 'uniforms', '👕', 'School uniforms, shoes, sports kit');

-- Sample products
INSERT INTO products (seller_id, category_id, title, description, price, quantity, condition_type, province, township, status) VALUES
(3, 1, 'Croxley A4 Exercise Books (Pack of 10)', 'Brand new sealed pack of 10 A4 72-page exercise books, ideal for primary school learners.', 45.00, 20, 'new', 'Gauteng', 'Soweto', 'active'),
(3, 2, 'Grade 4-6 Maths Textbook Bundle', 'Set of 3 Maths textbooks for Grades 4, 5 and 6. Good condition, no missing pages.', 120.00, 5, 'used', 'Gauteng', 'Soweto', 'active'),
(3, 5, 'Scientific Calculator Casio fx-82ZA', 'Approved for all South African school exams. Barely used, comes with cover.', 180.00, 3, 'used', 'Gauteng', 'Soweto', 'active'),
(3, 3, 'Smiggle School Backpack - Blue', 'Large compartment backpack with padded straps. Suitable for Grades 1-7.', 250.00, 2, 'new', 'Gauteng', 'Soweto', 'pending');
