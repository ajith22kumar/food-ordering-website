-- =====================================================================
-- FOOD ORDERING WEBSITE - COMPLETE DATABASE SCHEMA
-- Database: MySQL 8.0+
-- File: food_ordering.sql
-- Description: Full normalized schema with sample data for a
--              food ordering platform (users + admin panel).
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

DROP DATABASE IF EXISTS food_ordering;
CREATE DATABASE food_ordering CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE food_ordering;

-- =====================================================================
-- TABLE: users
-- Stores registered customer accounts.
-- =====================================================================
CREATE TABLE users (
    user_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(100)        NOT NULL,
    email           VARCHAR(150)        NOT NULL,
    phone           VARCHAR(20)         DEFAULT NULL,
    password_hash   VARCHAR(255)        NOT NULL,
    profile_image   VARCHAR(255)        DEFAULT NULL,
    is_verified     TINYINT(1)          NOT NULL DEFAULT 0,
    status          ENUM('active','blocked') NOT NULL DEFAULT 'active',
    remember_token  VARCHAR(255)        DEFAULT NULL,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP
                                         ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    INDEX idx_users_status (status)
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: admins
-- Stores admin panel accounts (separate from regular users).
-- =====================================================================
CREATE TABLE admins (
    admin_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(100)        NOT NULL,
    email           VARCHAR(150)        NOT NULL,
    password_hash   VARCHAR(255)        NOT NULL,
    role            ENUM('super_admin','manager','support') NOT NULL DEFAULT 'manager',
    profile_image   VARCHAR(255)        DEFAULT NULL,
    status          ENUM('active','disabled') NOT NULL DEFAULT 'active',
    last_login_at   TIMESTAMP           NULL DEFAULT NULL,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: categories
-- Food categories (e.g. Pizza, Burgers, Desserts).
-- =====================================================================
CREATE TABLE categories (
    category_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(80)         NOT NULL,
    slug            VARCHAR(100)        NOT NULL,
    description     TEXT                DEFAULT NULL,
    image           VARCHAR(255)        DEFAULT NULL,
    is_active       TINYINT(1)          NOT NULL DEFAULT 1,
    sort_order      INT UNSIGNED        NOT NULL DEFAULT 0,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_categories_slug (slug),
    INDEX idx_categories_active (is_active)
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: foods
-- Core menu items.
-- =====================================================================
CREATE TABLE foods (
    food_id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id       INT UNSIGNED        NOT NULL,
    name              VARCHAR(150)        NOT NULL,
    slug              VARCHAR(180)        NOT NULL,
    description       TEXT                DEFAULT NULL,
    price             DECIMAL(10,2)       NOT NULL,
    discount_percent  DECIMAL(5,2)        NOT NULL DEFAULT 0.00,
    rating_avg        DECIMAL(3,2)        NOT NULL DEFAULT 0.00,
    rating_count      INT UNSIGNED        NOT NULL DEFAULT 0,
    stock_quantity    INT UNSIGNED        NOT NULL DEFAULT 0,
    prep_time_minutes SMALLINT UNSIGNED   NOT NULL DEFAULT 15,
    calories          SMALLINT UNSIGNED   DEFAULT NULL,
    ingredients       TEXT                DEFAULT NULL,
    food_type         ENUM('veg','non_veg','vegan','egg') NOT NULL DEFAULT 'veg',
    is_active         TINYINT(1)          NOT NULL DEFAULT 1,
    is_featured       TINYINT(1)          NOT NULL DEFAULT 0,
    created_at        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP
                                           ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_foods_slug (slug),
    INDEX idx_foods_category (category_id),
    INDEX idx_foods_active (is_active),
    INDEX idx_foods_type (food_type),
    INDEX idx_foods_featured (is_featured),
    FULLTEXT INDEX ft_foods_search (name, description, ingredients),
    CONSTRAINT fk_foods_category FOREIGN KEY (category_id)
        REFERENCES categories(category_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_foods_price CHECK (price >= 0),
    CONSTRAINT chk_foods_discount CHECK (discount_percent BETWEEN 0 AND 100)
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: food_images
-- Multiple images per food item (gallery).
-- =====================================================================
CREATE TABLE food_images (
    image_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    food_id         INT UNSIGNED        NOT NULL,
    image_path      VARCHAR(255)        NOT NULL,
    is_primary      TINYINT(1)          NOT NULL DEFAULT 0,
    sort_order      INT UNSIGNED        NOT NULL DEFAULT 0,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_food_images_food (food_id),
    CONSTRAINT fk_food_images_food FOREIGN KEY (food_id)
        REFERENCES foods(food_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: addresses
-- Saved delivery addresses per user.
-- =====================================================================
CREATE TABLE addresses (
    address_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED        NOT NULL,
    label           VARCHAR(50)         NOT NULL DEFAULT 'Home',
    recipient_name  VARCHAR(100)        NOT NULL,
    phone           VARCHAR(20)         NOT NULL,
    address_line1   VARCHAR(255)        NOT NULL,
    address_line2   VARCHAR(255)        DEFAULT NULL,
    city            VARCHAR(100)        NOT NULL,
    state           VARCHAR(100)        NOT NULL,
    postal_code     VARCHAR(20)         NOT NULL,
    country         VARCHAR(100)        NOT NULL DEFAULT 'India',
    latitude        DECIMAL(10,7)       DEFAULT NULL,
    longitude       DECIMAL(10,7)       DEFAULT NULL,
    is_default      TINYINT(1)          NOT NULL DEFAULT 0,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_addresses_user (user_id),
    CONSTRAINT fk_addresses_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: carts
-- One active cart per user.
-- =====================================================================
CREATE TABLE carts (
    cart_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED        NOT NULL,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP
                                         ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_carts_user (user_id),
    CONSTRAINT fk_carts_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: cart_items
-- Line items inside a cart.
-- =====================================================================
CREATE TABLE cart_items (
    cart_item_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id         INT UNSIGNED        NOT NULL,
    food_id         INT UNSIGNED        NOT NULL,
    quantity        SMALLINT UNSIGNED   NOT NULL DEFAULT 1,
    unit_price      DECIMAL(10,2)       NOT NULL,
    special_request VARCHAR(255)        DEFAULT NULL,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart_food (cart_id, food_id),
    INDEX idx_cart_items_cart (cart_id),
    CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id)
        REFERENCES carts(cart_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cart_items_food FOREIGN KEY (food_id)
        REFERENCES foods(food_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_cart_items_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: coupons
-- Discount coupons.
-- =====================================================================
CREATE TABLE coupons (
    coupon_id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code                VARCHAR(40)         NOT NULL,
    description         VARCHAR(255)        DEFAULT NULL,
    discount_type       ENUM('percent','flat') NOT NULL DEFAULT 'percent',
    discount_value      DECIMAL(10,2)       NOT NULL,
    min_order_amount    DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    max_discount_amount DECIMAL(10,2)       DEFAULT NULL,
    usage_limit         INT UNSIGNED        DEFAULT NULL,
    used_count          INT UNSIGNED        NOT NULL DEFAULT 0,
    valid_from          DATETIME            NOT NULL,
    valid_until         DATETIME            NOT NULL,
    is_active           TINYINT(1)          NOT NULL DEFAULT 1,
    created_at          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_coupons_code (code),
    INDEX idx_coupons_active (is_active)
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: delivery_partners
-- Delivery riders/agents.
-- =====================================================================
CREATE TABLE delivery_partners (
    partner_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(100)        NOT NULL,
    phone           VARCHAR(20)         NOT NULL,
    email           VARCHAR(150)        DEFAULT NULL,
    vehicle_number  VARCHAR(30)         DEFAULT NULL,
    status          ENUM('available','busy','offline') NOT NULL DEFAULT 'offline',
    rating_avg      DECIMAL(3,2)        NOT NULL DEFAULT 0.00,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_delivery_phone (phone)
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: orders
-- Customer orders.
-- =====================================================================
CREATE TABLE orders (
    order_id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number        VARCHAR(30)         NOT NULL,
    user_id             INT UNSIGNED        NOT NULL,
    address_id          INT UNSIGNED        NOT NULL,
    coupon_id           INT UNSIGNED        DEFAULT NULL,
    partner_id          INT UNSIGNED        DEFAULT NULL,
    subtotal            DECIMAL(10,2)       NOT NULL,
    discount_amount     DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    delivery_fee        DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    tax_amount          DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    total_amount        DECIMAL(10,2)       NOT NULL,
    order_status        ENUM('pending','confirmed','preparing','out_for_delivery',
                              'delivered','cancelled') NOT NULL DEFAULT 'pending',
    payment_method      ENUM('cod','razorpay','stripe') NOT NULL DEFAULT 'cod',
    payment_status      ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    special_instructions VARCHAR(255)       DEFAULT NULL,
    placed_at           TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    delivered_at        TIMESTAMP           NULL DEFAULT NULL,
    UNIQUE KEY uq_orders_number (order_number),
    INDEX idx_orders_user (user_id),
    INDEX idx_orders_status (order_status),
    INDEX idx_orders_placed_at (placed_at),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_orders_address FOREIGN KEY (address_id)
        REFERENCES addresses(address_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_orders_coupon FOREIGN KEY (coupon_id)
        REFERENCES coupons(coupon_id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_orders_partner FOREIGN KEY (partner_id)
        REFERENCES delivery_partners(partner_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: order_items
-- Line items within an order (snapshot of food at order time).
-- =====================================================================
CREATE TABLE order_items (
    order_item_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        INT UNSIGNED        NOT NULL,
    food_id         INT UNSIGNED        NOT NULL,
    food_name       VARCHAR(150)        NOT NULL,
    quantity        SMALLINT UNSIGNED   NOT NULL,
    unit_price      DECIMAL(10,2)       NOT NULL,
    line_total      DECIMAL(10,2)       NOT NULL,
    INDEX idx_order_items_order (order_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
        REFERENCES orders(order_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_order_items_food FOREIGN KEY (food_id)
        REFERENCES foods(food_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_order_items_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: payments
-- Payment transaction records linked to orders.
-- =====================================================================
CREATE TABLE payments (
    payment_id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id            INT UNSIGNED        NOT NULL,
    gateway             ENUM('razorpay','stripe','cod') NOT NULL,
    transaction_ref     VARCHAR(150)        DEFAULT NULL,
    amount              DECIMAL(10,2)       NOT NULL,
    currency            VARCHAR(10)         NOT NULL DEFAULT 'INR',
    status              ENUM('initiated','success','failed','refunded') NOT NULL DEFAULT 'initiated',
    gateway_response    TEXT                DEFAULT NULL,
    created_at          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payments_txn (transaction_ref),
    INDEX idx_payments_order (order_id),
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id)
        REFERENCES orders(order_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: reviews
-- User reviews/ratings for food items.
-- =====================================================================
CREATE TABLE reviews (
    review_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    food_id         INT UNSIGNED        NOT NULL,
    user_id         INT UNSIGNED        NOT NULL,
    order_id        INT UNSIGNED        DEFAULT NULL,
    rating          TINYINT UNSIGNED    NOT NULL,
    comment         TEXT                DEFAULT NULL,
    is_approved     TINYINT(1)          NOT NULL DEFAULT 1,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_user_food_order (food_id, user_id, order_id),
    INDEX idx_reviews_food (food_id),
    INDEX idx_reviews_approved (is_approved),
    CONSTRAINT fk_reviews_food FOREIGN KEY (food_id)
        REFERENCES foods(food_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_order FOREIGN KEY (order_id)
        REFERENCES orders(order_id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: wishlist
-- Saved/favorited food items per user.
-- =====================================================================
CREATE TABLE wishlist (
    wishlist_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED        NOT NULL,
    food_id         INT UNSIGNED        NOT NULL,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wishlist_user_food (user_id, food_id),
    INDEX idx_wishlist_user (user_id),
    CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_wishlist_food FOREIGN KEY (food_id)
        REFERENCES foods(food_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- TABLE: notifications
-- In-app notifications for users (order updates, promos, etc).
-- =====================================================================
CREATE TABLE notifications (
    notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED        NOT NULL,
    title           VARCHAR(150)        NOT NULL,
    message         TEXT                NOT NULL,
    type            ENUM('order','promo','system') NOT NULL DEFAULT 'system',
    is_read         TINYINT(1)          NOT NULL DEFAULT 0,
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notifications_user (user_id),
    INDEX idx_notifications_read (is_read),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- SAMPLE DATA
-- =====================================================================

-- Admins
-- Plaintext for ALL sample passwords below: "Admin@123" / "User@123"
-- Hash generated with PHP password_hash() using PASSWORD_BCRYPT.
INSERT INTO admins (full_name, email, password_hash, role) VALUES
('Super Admin', 'admin@foodordering.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin'),
('Ravi Kumar', 'manager@foodordering.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager');

-- Users
INSERT INTO users (full_name, email, phone, password_hash, is_verified) VALUES
('Aisha Sharma', 'aisha@example.com', '9876543210', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 1),
('Rohan Mehta', 'rohan@example.com', '9876543211', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 1),
('Priya Singh', 'priya@example.com', '9876543212', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 1);

-- Categories
INSERT INTO categories (name, slug, description, image, sort_order) VALUES
('Pizza', 'pizza', 'Wood-fired and classic pizzas', 'category-pizza.jpg', 1),
('Burgers', 'burgers', 'Juicy grilled and crispy burgers', 'category-burgers.jpg', 2),
('Indian Curries', 'indian-curries', 'Authentic Indian curry dishes', 'category-curries.jpg', 3),
('Chinese', 'chinese', 'Noodles, rice and Indo-Chinese favorites', 'category-chinese.jpg', 4),
('Desserts', 'desserts', 'Sweet treats and desserts', 'category-desserts.jpg', 5),
('Beverages', 'beverages', 'Cold drinks, shakes and juices', 'category-beverages.jpg', 6);

-- Foods
INSERT INTO foods (category_id, name, slug, description, price, discount_percent, rating_avg, rating_count, stock_quantity, prep_time_minutes, calories, ingredients, food_type, is_featured) VALUES
(1, 'Margherita Pizza', 'margherita-pizza', 'Classic delight with mozzarella cheese and fresh basil.', 299.00, 10.00, 4.50, 120, 50, 20, 850, 'Mozzarella, Tomato Sauce, Basil, Olive Oil', 'veg', 1),
(1, 'Pepperoni Pizza', 'pepperoni-pizza', 'Loaded with spicy pepperoni and extra cheese.', 399.00, 0.00, 4.60, 95, 40, 22, 1020, 'Pepperoni, Mozzarella, Tomato Sauce', 'non_veg', 1),
(2, 'Classic Cheese Burger', 'classic-cheese-burger', 'Grilled beef patty with cheddar cheese and fresh veggies.', 199.00, 5.00, 4.30, 200, 80, 15, 650, 'Beef Patty, Cheddar, Lettuce, Tomato, Bun', 'non_veg', 1),
(2, 'Veggie Burger', 'veggie-burger', 'Crispy veggie patty with tangy sauces.', 149.00, 0.00, 4.10, 75, 60, 15, 480, 'Veg Patty, Lettuce, Tomato, Bun', 'veg', 0),
(3, 'Butter Chicken', 'butter-chicken', 'Creamy tomato-based curry with tender chicken.', 349.00, 0.00, 4.70, 310, 35, 30, 720, 'Chicken, Butter, Cream, Tomato, Spices', 'non_veg', 1),
(3, 'Paneer Tikka Masala', 'paneer-tikka-masala', 'Grilled paneer cubes in rich masala gravy.', 299.00, 8.00, 4.40, 180, 45, 25, 610, 'Paneer, Onion, Capsicum, Spices', 'veg', 0),
(4, 'Veg Hakka Noodles', 'veg-hakka-noodles', 'Stir-fried noodles with fresh vegetables.', 179.00, 0.00, 4.20, 140, 70, 18, 540, 'Noodles, Cabbage, Carrot, Soy Sauce', 'veg', 0),
(4, 'Chilli Chicken', 'chilli-chicken', 'Spicy Indo-Chinese style chicken stir fry.', 269.00, 0.00, 4.50, 160, 50, 20, 590, 'Chicken, Bell Pepper, Soy Sauce, Chilli', 'non_veg', 0),
(5, 'Chocolate Brownie', 'chocolate-brownie', 'Warm fudgy brownie with chocolate sauce.', 129.00, 0.00, 4.80, 210, 90, 10, 420, 'Chocolate, Butter, Flour, Sugar', 'veg', 1),
(5, 'Gulab Jamun', 'gulab-jamun', 'Soft milk dumplings soaked in sugar syrup.', 99.00, 0.00, 4.60, 175, 100, 10, 380, 'Milk Powder, Sugar Syrup, Cardamom', 'veg', 0),
(6, 'Cold Coffee', 'cold-coffee', 'Chilled creamy coffee blended with ice cream.', 119.00, 0.00, 4.30, 130, 120, 5, 220, 'Coffee, Milk, Ice Cream, Sugar', 'veg', 0),
(6, 'Fresh Lime Soda', 'fresh-lime-soda', 'Refreshing lime soda, sweet or salted.', 79.00, 0.00, 4.00, 90, 150, 5, 90, 'Lime, Soda, Sugar, Mint', 'vegan', 0);

-- Food Images
INSERT INTO food_images (food_id, image_path, is_primary, sort_order) VALUES
(1, 'foods/margherita-pizza-1.jpg', 1, 1),
(2, 'foods/pepperoni-pizza-1.jpg', 1, 1),
(3, 'foods/classic-cheese-burger-1.jpg', 1, 1),
(4, 'foods/veggie-burger-1.jpg', 1, 1),
(5, 'foods/butter-chicken-1.jpg', 1, 1),
(6, 'foods/paneer-tikka-masala-1.jpg', 1, 1),
(7, 'foods/veg-hakka-noodles-1.jpg', 1, 1),
(8, 'foods/chilli-chicken-1.jpg', 1, 1),
(9, 'foods/chocolate-brownie-1.jpg', 1, 1),
(10, 'foods/gulab-jamun-1.jpg', 1, 1),
(11, 'foods/cold-coffee-1.jpg', 1, 1),
(12, 'foods/fresh-lime-soda-1.jpg', 1, 1);

-- Addresses
INSERT INTO addresses (user_id, label, recipient_name, phone, address_line1, address_line2, city, state, postal_code, is_default) VALUES
(1, 'Home', 'Aisha Sharma', '9876543210', '12 MG Road', 'Near City Mall', 'Bengaluru', 'Karnataka', '560001', 1),
(2, 'Home', 'Rohan Mehta', '9876543211', '45 Park Street', NULL, 'Kolkata', 'West Bengal', '700016', 1),
(3, 'Office', 'Priya Singh', '9876543212', '7th Floor, Tech Tower', 'Cyber Hub', 'Gurugram', 'Haryana', '122002', 1);

-- Coupons
INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount, max_discount_amount, usage_limit, valid_from, valid_until) VALUES
('WELCOME50', 'Flat 50 off on your first order', 'flat', 50.00, 200.00, 50.00, 500, '2026-01-01 00:00:00', '2026-12-31 23:59:59'),
('SAVE20', '20% off up to 100', 'percent', 20.00, 300.00, 100.00, 1000, '2026-01-01 00:00:00', '2026-12-31 23:59:59');

-- Delivery Partners
INSERT INTO delivery_partners (full_name, phone, email, vehicle_number, status, rating_avg) VALUES
('Sandeep Yadav', '9000011111', 'sandeep.delivery@example.com', 'KA01AB1234', 'available', 4.70),
('Manoj Patil', '9000022222', 'manoj.delivery@example.com', 'KA02CD5678', 'available', 4.50);

-- Sample Order (Aisha orders a pizza + brownie, paid via COD)
INSERT INTO orders (order_number, user_id, address_id, coupon_id, partner_id, subtotal, discount_amount, delivery_fee, tax_amount, total_amount, order_status, payment_method, payment_status) VALUES
('ORD20260601001', 1, 1, 1, 1, 428.00, 50.00, 30.00, 21.40, 429.40, 'delivered', 'cod', 'paid');

INSERT INTO order_items (order_id, food_id, food_name, quantity, unit_price, line_total) VALUES
(1, 1, 'Margherita Pizza', 1, 299.00, 299.00),
(1, 9, 'Chocolate Brownie', 1, 129.00, 129.00);

-- Sample Payment
INSERT INTO payments (order_id, gateway, transaction_ref, amount, currency, status) VALUES
(1, 'cod', 'COD-ORD20260601001', 429.40, 'INR', 'success');

-- Sample Reviews
INSERT INTO reviews (food_id, user_id, order_id, rating, comment) VALUES
(1, 1, 1, 5, 'Loved the fresh basil and cheese balance!'),
(9, 1, 1, 5, 'Best brownie I have had in a while.');

-- Sample Wishlist
INSERT INTO wishlist (user_id, food_id) VALUES
(1, 5),
(2, 2);

-- Sample Notifications
INSERT INTO notifications (user_id, title, message, type, is_read) VALUES
(1, 'Order Delivered', 'Your order ORD20260601001 has been delivered. Enjoy your meal!', 'order', 1),
(1, 'Weekend Offer', 'Use code SAVE20 to get 20% off this weekend.', 'promo', 0);

-- =====================================================================
-- END OF SCHEMA
-- =====================================================================
