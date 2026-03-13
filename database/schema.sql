-- =============================================
-- FASHION STORE DATABASE SCHEMA
-- =============================================
CREATE DATABASE IF NOT EXISTS fashion_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fashion_store;

-- =============================================
-- CATEGORIES TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- PRODUCTS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    sale_price DECIMAL(10,2) DEFAULT NULL,
    stock INT DEFAULT 0,
    sizes VARCHAR(255) DEFAULT 'S,M,L,XL',
    colors VARCHAR(255) DEFAULT 'Đen,Trắng,Xám',
    image VARCHAR(255),
    images TEXT,
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- =============================================
-- USERS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- CART TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    size VARCHAR(10),
    color VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- =============================================
-- ORDERS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    note TEXT,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'shipping', 'delivered', 'cancelled') DEFAULT 'pending',
    payment_method ENUM('cod', 'bank_transfer') DEFAULT 'cod',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- =============================================
-- ORDER ITEMS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    product_image VARCHAR(255),
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    size VARCHAR(10),
    color VARCHAR(50),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- =============================================
-- SAMPLE DATA - CATEGORIES
-- =============================================
INSERT INTO categories (name, slug, description, image) VALUES
('Áo Nam', 'ao-nam', 'Các loại áo dành cho nam giới', 'ao-nam.jpg'),
('Quần Nam', 'quan-nam', 'Các loại quần dành cho nam giới', 'quan-nam.jpg'),
('Áo Nữ', 'ao-nu', 'Các loại áo dành cho nữ giới', 'ao-nu.jpg'),
('Quần Nữ', 'quan-nu', 'Các loại quần dành cho nữ giới', 'quan-nu.jpg'),
('Phụ Kiện', 'phu-kien', 'Túi xách, mũ, thắt lưng và phụ kiện thời trang', 'phu-kien.jpg');

-- =============================================
-- SAMPLE DATA - PRODUCTS
-- =============================================
INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, sizes, colors, image, is_featured) VALUES
-- Áo Nam (category_id = 1)
(1, 'Áo Thun Nam Basic Oversize', 'ao-thun-nam-basic-oversize', 'Áo thun nam form oversize rộng thoáng mát, chất liệu cotton 100% cao cấp, không xù lông. Phù hợp mặc đi chơi, đi học.', 299000, 229000, 50, 'S,M,L,XL,XXL', 'Đen,Trắng,Xám,Be', 'product-1.jpg', 1),
(1, 'Áo Polo Nam Slimfit', 'ao-polo-nam-slimfit', 'Áo polo nam form slimfit sang trọng, phù hợp đi làm và sự kiện. Chất liệu cotton pique cao cấp, thấm hút mồ hôi tốt.', 450000, 380000, 35, 'S,M,L,XL', 'Navy,Trắng,Đen,Xanh lá', 'product-2.jpg', 1),
(1, 'Áo Sơ Mi Nam Sọc Caro', 'ao-so-mi-nam-soc-caro', 'Áo sơ mi nam họa tiết caro phong cách, chất liệu vải mịn, thoáng khí. Form regular fit dễ phối đồ.', 520000, NULL, 30, 'S,M,L,XL', 'Đen-Trắng,Xanh-Trắng,Đỏ-Trắng', 'product-3.jpg', 0),
(1, 'Áo Khoác Bomber Nam', 'ao-khoac-bomber-nam', 'Áo khoác bomber nam phong cách streetwear, chất liệu dù cao cấp, có lót bông nhẹ giữ ấm tốt.', 750000, 620000, 20, 'M,L,XL,XXL', 'Đen,Xanh navy,Olive', 'product-4.jpg', 1),
-- Quần Nam (category_id = 2)
(2, 'Quần Jean Nam Slimfit', 'quan-jean-nam-slimfit', 'Quần jean nam form slimfit chuẩn, wash nhẹ tạo độ vintage. Chất liệu denim co giãn 4 chiều thoải mái.', 650000, 520000, 40, '28,29,30,31,32,33,34', 'Xanh đậm,Xanh nhạt,Đen', 'product-5.jpg', 1),
(2, 'Quần Kaki Nam Regular Fit', 'quan-kaki-nam-regular-fit', 'Quần kaki nam form regular fit lịch lãm, phù hợp đi làm và sự kiện. Chất liệu kaki cotton cao cấp.', 550000, NULL, 45, '28,29,30,31,32,33,34', 'Be,Đen,Navy,Olive', 'product-6.jpg', 0),
(2, 'Quần Short Thể Thao Nam', 'quan-short-the-thao-nam', 'Quần short thể thao nam chất liệu thun lạnh thoáng mát, phù hợp tập gym, đá bóng hoặc mặc ở nhà.', 280000, 220000, 60, 'S,M,L,XL,XXL', 'Đen,Xám,Navy,Đỏ', 'product-7.jpg', 0),
-- Áo Nữ (category_id = 3)
(3, 'Áo Thun Nữ Crop Top', 'ao-thun-nu-crop-top', 'Áo thun nữ crop top basic siêu cute, form ôm vừa vặn khoe eo thon. Chất liệu cotton mịn, không nhăn.', 250000, 199000, 55, 'XS,S,M,L', 'Đen,Trắng,Hồng,Tím lavender', 'product-8.jpg', 1),
(3, 'Áo Sơ Mi Nữ Linen', 'ao-so-mi-nu-linen', 'Áo sơ mi nữ chất linen cao cấp, mát mẻ và thấm hút mồ hôi. Dáng sơ mi oversized trendy.', 480000, 390000, 30, 'XS,S,M,L,XL', 'Trắng,Be,Xanh nhạt,Hồng', 'product-9.jpg', 1),
(3, 'Áo Len Nữ Cardigan', 'ao-len-nu-cardigan', 'Áo len nữ cardigan dáng dài ấm áp, phù hợp mùa đông và thu. Chất liệu len mềm, không ngứa.', 680000, NULL, 25, 'S,M,L,XL', 'Kem,Nâu,Xanh pastel,Hồng nude', 'product-10.jpg', 0),
(3, 'Áo Blazer Nữ', 'ao-blazer-nu', 'Áo blazer nữ sang trọng, lịch sự. Phù hợp đi làm, phỏng vấn hoặc sự kiện. Form slimfit tôn dáng.', 920000, 750000, 15, 'XS,S,M,L', 'Đen,Kem,Xám,Navy', 'product-11.jpg', 1),
-- Quần Nữ (category_id = 4)
(4, 'Quần Jean Nữ Skinny', 'quan-jean-nu-skinny', 'Quần jean nữ skinny ôm chân, tôn dáng hoàn hảo. Chất denim co giãn thoải mái, màu wash vintage.', 580000, 450000, 40, '26,27,28,29,30,31', 'Xanh đậm,Xanh nhạt,Đen', 'product-12.jpg', 1),
(4, 'Chân Váy Midi Nữ', 'chan-vay-midi-nu', 'Chân váy midi nữ thanh lịch, phù hợp đi làm và dạo phố. Chất liệu vải dệt cao cấp, rũ đẹp.', 420000, NULL, 35, 'XS,S,M,L', 'Đen,Be,Nâu,Kem', 'product-13.jpg', 0),
(4, 'Quần Culotte Nữ', 'quan-culotte-nu', 'Quần culotte nữ lưng cao freesize thoải mái, bay bổng. Chất liệu vải thô mềm mịn, không nhăn.', 380000, 310000, 45, 'S,M,L', 'Đen,Trắng,Be,Nâu nhạt', 'product-14.jpg', 0),
(4, 'Quần Tây Nữ Ống Rộng', 'quan-tay-nu-ong-rong', 'Quần tây nữ ống rộng lưng cao, sang chảnh và năng động. Phù hợp đi làm, cafe hoặc dạo phố.', 490000, 420000, 30, 'XS,S,M,L', 'Đen,Trắng,Kem,Navy', 'product-15.jpg', 1),
-- Phụ Kiện (category_id = 5)
(5, 'Túi Tote Canvas', 'tui-tote-canvas', 'Túi tote canvas chất lượng cao, thick và bền. Nhiều màu sắc đa dạng, phù hợp đi học và đi chơi.', 180000, 149000, 80, NULL, 'Trắng,Đen,Beige', 'product-16.jpg', 0),
(5, 'Mũ Bucket Unisex', 'mu-bucket-unisex', 'Mũ bucket unisex trendy, che nắng tốt. Chất liệu cotton mềm nhẹ, có thể giặt máy.', 220000, NULL, 50, 'Free size', 'Đen,Trắng,Be,Olive', 'product-17.jpg', 1),
(5, 'Thắt Lưng Da Nam Nữ', 'that-lung-da-nam-nu', 'Thắt lưng da PU cao cấp, khóa kim loại sang trọng. Phù hợp phối với quần jean và quần tây.', 320000, 270000, 40, '90cm,95cm,100cm,105cm', 'Đen,Nâu', 'product-18.jpg', 0),
(5, 'Túi Xách Nữ Mini', 'tui-xach-nu-mini', 'Túi xách nữ mini đáng yêu, chất da PU cao cấp mềm mịn. Có thể đeo vai hoặc cầm tay.', 450000, 380000, 30, NULL, 'Đen,Trắng,Be,Hồng', 'product-19.jpg', 1),
(5, 'Kính Mát Unisex UV400', 'kinh-mat-unisex-uv400', 'Kính mát unisex chống tia UV400, tròng kính chống chói. Thiết kế thời thượng phù hợp nhiều khuôn mặt.', 290000, 240000, 65, NULL, 'Đen,Nâu tortoiseshell,Vàng gold', 'product-20.jpg', 0);

-- =============================================
-- SAMPLE DATA - ADMIN USER
-- =============================================
-- Tạo tài khoản admin thủ công trong phpMyAdmin hoặc chạy:
-- INSERT INTO users (name, email, password, phone, address, role)
-- VALUES ('Admin', 'your@email.com', '<bcrypt_hash>', '', '', 'admin');
-- Dùng tools/reset_password.php để tạo hash từ mật khẩu bạn muốn.

-- =============================================
-- PASSWORD RESET TOKENS
-- =============================================
-- =============================================
-- REVIEWS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    user_id     INT NOT NULL,
    order_id    INT NOT NULL,
    rating      TINYINT(1) NOT NULL,
    comment     TEXT,
    is_approved TINYINT(1) DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_product (user_id, product_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE
);

-- =============================================
-- PASSWORD RESET TOKENS
-- =============================================
CREATE TABLE IF NOT EXISTS password_resets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(255) NOT NULL,
    token       VARCHAR(64) NOT NULL UNIQUE,
    expires_at  DATETIME NOT NULL,
    used        TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    INDEX idx_email (email)
);
