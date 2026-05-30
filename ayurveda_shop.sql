-- ===================================================
-- KAVINDHA OSU SALA – Ayurvedic Shop Database
-- ===================================================

CREATE DATABASE IF NOT EXISTS ayurveda_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ayurveda_shop;

-- ─── Users ───
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  phone VARCHAR(20),
  password VARCHAR(255) NOT NULL,
  profile_image VARCHAR(255),
  is_active TINYINT(1) DEFAULT 1,
  email_verified TINYINT(1) DEFAULT 0,
  reset_token VARCHAR(255),
  reset_expires DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ─── Admins ───
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('super_admin','admin','manager') DEFAULT 'admin',
  is_active TINYINT(1) DEFAULT 1,
  last_login DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ─── Categories ───
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  description TEXT,
  image VARCHAR(255),
  icon VARCHAR(50),
  is_active TINYINT(1) DEFAULT 1,
  sort_order INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ─── Products ───
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT,
  name VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  description TEXT,
  ingredients TEXT,
  benefits TEXT,
  usage_instructions TEXT,
  price DECIMAL(10,2) NOT NULL,
  sale_price DECIMAL(10,2),
  image VARCHAR(255),
  images JSON,
  sku VARCHAR(80) UNIQUE,
  stock_qty INT DEFAULT 0,
  min_stock_alert INT DEFAULT 10,
  weight VARCHAR(50),
  unit VARCHAR(30),
  is_featured TINYINT(1) DEFAULT 0,
  is_bestseller TINYINT(1) DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1,
  badge ENUM('new','sale','hot','organic','') DEFAULT '',
  avg_rating DECIMAL(3,2) DEFAULT 0,
  total_reviews INT DEFAULT 0,
  total_sold INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- ─── Inventory ───
CREATE TABLE IF NOT EXISTS inventory (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  qty_change INT NOT NULL,
  type ENUM('purchase','sale','return','adjustment') DEFAULT 'adjustment',
  note VARCHAR(255),
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ─── Cart ───
CREATE TABLE IF NOT EXISTS cart (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  session_id VARCHAR(128),
  product_id INT NOT NULL,
  qty INT DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ─── Wishlist ───
CREATE TABLE IF NOT EXISTS wishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_wishlist (user_id, product_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ─── Addresses ───
CREATE TABLE IF NOT EXISTS addresses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  label VARCHAR(50) DEFAULT 'Home',
  full_name VARCHAR(120),
  phone VARCHAR(20),
  address_line1 VARCHAR(255),
  address_line2 VARCHAR(255),
  city VARCHAR(100),
  state VARCHAR(100),
  postal_code VARCHAR(20),
  country VARCHAR(80) DEFAULT 'Sri Lanka',
  is_default TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ─── Coupons ───
CREATE TABLE IF NOT EXISTS coupons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  type ENUM('percent','fixed') DEFAULT 'percent',
  value DECIMAL(10,2) NOT NULL,
  min_order DECIMAL(10,2) DEFAULT 0,
  max_uses INT DEFAULT 100,
  used_count INT DEFAULT 0,
  expires_at DATE,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ─── Orders ───
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(40) UNIQUE NOT NULL,
  user_id INT,
  guest_email VARCHAR(180),
  billing_name VARCHAR(120),
  billing_email VARCHAR(180),
  billing_phone VARCHAR(20),
  billing_address TEXT,
  billing_city VARCHAR(100),
  billing_state VARCHAR(100),
  billing_postal VARCHAR(20),
  billing_country VARCHAR(80) DEFAULT 'Sri Lanka',
  shipping_same TINYINT(1) DEFAULT 1,
  shipping_address TEXT,
  subtotal DECIMAL(10,2) NOT NULL,
  shipping_fee DECIMAL(10,2) DEFAULT 0,
  discount DECIMAL(10,2) DEFAULT 0,
  tax DECIMAL(10,2) DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  coupon_code VARCHAR(50),
  payment_method ENUM('cod','card','paypal','bank') DEFAULT 'cod',
  payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
  status ENUM('pending','processing','shipped','delivered','cancelled','returned') DEFAULT 'pending',
  tracking_number VARCHAR(100),
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ─── Order Items ───
CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT,
  product_name VARCHAR(200) NOT NULL,
  product_image VARCHAR(255),
  qty INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  total_price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- ─── Payments ───
CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method ENUM('cod','card','paypal','bank') NOT NULL,
  transaction_id VARCHAR(150),
  status ENUM('pending','success','failed') DEFAULT 'pending',
  gateway_response TEXT,
  paid_at DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- ─── Reviews ───
CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT,
  reviewer_name VARCHAR(100),
  reviewer_email VARCHAR(180),
  rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  title VARCHAR(200),
  body TEXT,
  is_verified TINYINT(1) DEFAULT 0,
  is_approved TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ─── Banners ───
CREATE TABLE IF NOT EXISTS banners (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200),
  subtitle VARCHAR(300),
  image VARCHAR(255),
  link VARCHAR(255),
  position ENUM('hero','promo','sidebar') DEFAULT 'promo',
  sort_order INT DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ─── Contact Messages ───
CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL,
  phone VARCHAR(20),
  subject VARCHAR(200),
  message TEXT NOT NULL,
  is_read TINYINT(1) DEFAULT 0,
  replied_at DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ─── Newsletter Subscribers ───
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(180) NOT NULL UNIQUE,
  is_active TINYINT(1) DEFAULT 1,
  subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ─── Settings ───
CREATE TABLE IF NOT EXISTS settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `key` VARCHAR(100) NOT NULL UNIQUE,
  `value` TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ===================================================
-- SEED DATA
-- ===================================================

-- Default Admin
INSERT INTO admins (name, email, password, role) VALUES
('Admin Kavindha', 'admin@kavindha.lk', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

-- Categories
INSERT INTO categories (name, slug, icon, description) VALUES
('Herbal Oils', 'herbal-oils', '🫙', 'Pure cold-pressed Ayurvedic herbal oils for body and hair'),
('Herbal Powders', 'herbal-powders', '🌿', 'Natural ground herbs and spice powders'),
('Ayurvedic Medicines', 'ayurvedic-medicines', '💊', 'Traditional formulations for health and wellness'),
('Herbal Teas', 'herbal-teas', '🍵', 'Soothing and healing herbal tea blends'),
('Wellness Products', 'wellness-products', '🧘', 'Holistic products for mind and body wellness'),
('Skin Care', 'skin-care', '✨', 'Natural skincare powered by Ayurvedic botanicals');

-- Products
INSERT INTO products (category_id, name, slug, description, ingredients, benefits, usage_instructions, price, sale_price, sku, stock_qty, is_featured, is_bestseller, badge, avg_rating, total_reviews) VALUES
(1, 'Neem & Coconut Herbal Oil', 'neem-coconut-herbal-oil', 'Traditional cold-pressed blend of neem and virgin coconut oil, infused with 12 Ayurvedic herbs.', 'Virgin Coconut Oil, Neem Extract, Amla, Brahmi, Bhringraj, Curry Leaves', 'Promotes hair growth, Reduces dandruff, Nourishes scalp, Prevents premature greying', 'Apply generously to scalp and hair. Massage gently for 5-10 minutes. Leave for 1-2 hours or overnight. Wash with mild shampoo.', 1850.00, 1499.00, 'KOS-OIL-001', 48, 1, 1, 'sale', 4.80, 124),
(1, 'Sesame & Turmeric Body Oil', 'sesame-turmeric-body-oil', 'Warm and healing sesame oil infused with turmeric and ashwagandha root.', 'Cold-Pressed Sesame Oil, Turmeric, Ashwagandha Root, Shatavari', 'Relieves joint pain, Improves circulation, Deeply nourishes skin, Reduces inflammation', 'Warm oil slightly. Massage entire body before bathing. Leave for 20-30 minutes.', 1650.00, NULL, 'KOS-OIL-002', 35, 1, 0, 'new', 4.60, 87),
(2, 'Triphala Powder', 'triphala-powder', 'Pure and authentic Triphala – the king of Ayurvedic formulations.', 'Amalaki (Emblica officinalis), Bibhitaki (Terminalia bellerica), Haritaki (Terminalia chebula)', 'Digestive health, Detoxification, Immunity boost, Anti-aging, Eye health', 'Mix 1 teaspoon in warm water. Drink before bedtime.', 850.00, NULL, 'KOS-PWD-001', 120, 1, 1, 'hot', 4.90, 203),
(2, 'Ashwagandha Root Powder', 'ashwagandha-root-powder', 'Premium grade Ashwagandha root powder. The ancient adaptogen for modern stress relief.', '100% Pure Withania somnifera root', 'Reduces stress & anxiety, Increases stamina, Supports thyroid, Improves sleep quality', 'Mix 1 teaspoon in warm milk with honey. Consume daily in the morning or before bed.', 1200.00, 980.00, 'KOS-PWD-002', 85, 1, 1, 'sale', 4.75, 156),
(3, 'Chyawanprash Premium', 'chyawanprash-premium', 'Classical Ayurvedic formulation with 40+ herbs. The ultimate immune booster.', 'Amla, Ashwagandha, Brahmi, Pippali, Ghee, Sesame Oil, Honey, 40+ Ayurvedic herbs', 'Boosts immunity, Increases energy, Improves lung health, Anti-aging, Enhances memory', 'Adults: 1-2 teaspoons daily with warm milk. Children: half teaspoon with milk.', 2200.00, NULL, 'KOS-MED-001', 60, 1, 1, 'hot', 4.85, 312),
(4, 'Tulsi Ginger Wellness Tea', 'tulsi-ginger-wellness-tea', 'A sacred blend of Holy Basil, fresh ginger, and cardamom.', 'Organic Tulsi Leaves, Dried Ginger, Cardamom, Cinnamon, Black Pepper', 'Relieves cold & flu, Boosts immunity, Improves digestion, Reduces stress, Detoxifies', 'Steep 1 teaspoon in hot water for 5 minutes. Add honey to taste. Drink 2-3 cups daily.', 680.00, 549.00, 'KOS-TEA-001', 200, 1, 1, 'sale', 4.70, 189),
(5, 'Pancha Karma Detox Kit', 'pancha-karma-detox-kit', 'Complete 7-day Ayurvedic detox program with herbal powders, oils, and teas.', 'Triphala, Trikatu, Guggul, Neem, Herbal Ghee, Detox Tea Blend', 'Full body detox, Improves metabolism, Clears toxins, Restores dosha balance', 'Follow the enclosed 7-day guide.', 4500.00, 3800.00, 'KOS-WEL-001', 25, 1, 0, 'new', 4.65, 78),
(6, 'Kumkumadi Brightening Serum', 'kumkumadi-brightening-serum', '24 herbs in pure sesame oil for a luminous complexion.', 'Saffron, Sandalwood, Vetiver, Lotus, Sesame Oil, 21 more Ayurvedic botanicals', 'Brightens complexion, Reduces pigmentation, Anti-aging, Hydrates deeply, Evens skin tone', 'Apply 2-3 drops on clean face. Massage gently. Use nightly.', 3200.00, 2650.00, 'KOS-SKN-001', 40, 1, 1, 'sale', 4.88, 234),
(1, 'Brahmi Hair Growth Oil', 'brahmi-hair-growth-oil', 'Potent Brahmi-infused oil for accelerating hair growth and strengthening roots.', 'Brahmi, Bhringraj, Amla, Hibiscus, Coconut Oil', 'Accelerates hair growth, Strengthens roots, Prevents hair fall, Improves texture', 'Apply to scalp, massage for 10 minutes, leave for minimum 2 hours or overnight.', 1450.00, NULL, 'KOS-OIL-003', 55, 0, 1, 'organic', 4.72, 98),
(6, 'Rose & Sandalwood Face Pack', 'rose-sandalwood-face-pack', 'Luxurious clay-based face pack with rose petals and sandalwood.', 'Kaolin Clay, Rose Petal Powder, Sandalwood Powder, Multani Mitti, Turmeric', 'Deep cleanses pores, Brightens skin, Reduces oiliness, Anti-bacterial, Cooling effect', 'Mix with rose water. Apply on face. Leave 15-20 minutes. Rinse with cool water.', 750.00, NULL, 'KOS-SKN-002', 90, 0, 0, 'new', 4.55, 67),
(4, 'Moringa & Mint Detox Tea', 'moringa-mint-detox-tea', 'Superfood Moringa leaves blended with cooling mint and licorice root.', 'Moringa Leaf, Spearmint, Licorice Root, Lemon Grass, Fennel Seeds', 'Liver detox, Anti-inflammatory, Rich in nutrients, Aids weight management, Freshens breath', 'Steep 1 teaspoon for 5-7 minutes. Enjoy 2-3 cups daily.', 580.00, 499.00, 'KOS-TEA-002', 150, 0, 0, 'sale', 4.60, 112),
(3, 'Arjuna Heart Tonic', 'arjuna-heart-tonic', 'Pure Arjuna bark extract – the Ayurvedic cardioprotective herb.', 'Terminalia arjuna bark extract, Brahmi, Shankhpushpi', 'Supports heart function, Healthy blood pressure, Reduces stress on heart, Antioxidant rich', 'Take 1-2 tablets twice daily with water after meals.', 1800.00, NULL, 'KOS-MED-002', 70, 0, 0, 'organic', 4.78, 145);

-- Coupons
INSERT INTO coupons (code, type, value, min_order, max_uses) VALUES
('AYUR10', 'percent', 10.00, 500.00, 500),
('HEAL20', 'percent', 20.00, 2000.00, 200),
('FIRST15', 'percent', 15.00, 1000.00, 1000),
('FLAT200', 'fixed', 200.00, 1500.00, 300);

-- Settings
INSERT INTO settings (`key`, `value`) VALUES
('site_name', 'Kavindha Osu Sala'),
('site_email', 'info@kavindha.lk'),
('site_phone', '+94 77 123 4567'),
('site_address', '45/B, Peradeniya Road, Kandy, Sri Lanka'),
('currency', 'LKR'),
('free_shipping_min', '5000'),
('shipping_fee', '350'),
('tax_rate', '0'),
('facebook_url', 'https://facebook.com/kavindhaosusala'),
('instagram_url', 'https://instagram.com/kavindhaosusala'),
('whatsapp', '+94771234567');

-- Sample Reviews
INSERT INTO reviews (product_id, reviewer_name, reviewer_email, rating, title, body, is_verified, is_approved) VALUES
(3, 'Nimali Perera', 'nimali@email.com', 5, 'Best Triphala I have used!', 'Been using this for 3 months and my digestion has completely transformed.', 1, 1),
(5, 'Roshan Fernando', 'roshan@email.com', 5, 'Excellent Chyawanprash', 'My whole family uses this now. Better immunity over winter.', 1, 1),
(1, 'Dilani Wickrama', 'dilani@email.com', 4, 'Good hair oil', 'My hair fall has reduced significantly after using this.', 1, 1),
(8, 'Chamari Silva', 'chamari@email.com', 5, 'Kumkumadi serum is amazing!', 'My skin has visibly brightened in just 2 weeks.', 1, 1);

-- Your Login User
INSERT INTO users (name, email, phone, password, is_active, email_verified) VALUES
('Saman Kumara', 'user@test.com', '0771234567', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1),
('Kavindha', 'selvankavindaselvan@gmail.com', '0771234567', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1);

-- Indexes
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_featured ON products(is_featured);
CREATE INDEX idx_products_active ON products(is_active);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_order_items_order ON order_items(order_id);
CREATE INDEX idx_reviews_product ON reviews(product_id, is_approved);
CREATE INDEX idx_cart_user ON cart(user_id);
CREATE INDEX idx_wishlist_user ON wishlist(user_id);