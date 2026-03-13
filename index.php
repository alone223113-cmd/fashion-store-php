<?php
$pageTitle = 'Trang chủ';
$currentPage = 'index.php';
require_once 'config/config.php';
require_once 'config/database.php';
$conn = getConnection();

// Fetch featured products
$featured = $conn->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p JOIN categories c ON p.category_id = c.id
    WHERE p.is_featured = 1 AND p.is_active = 1
    ORDER BY p.created_at DESC LIMIT 8
") ?: false;

// Fetch all categories
$categories = $conn->query("SELECT * FROM categories ORDER BY id") ?: false;

// Fetch new products
$newProducts = $conn->query("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = 1 ORDER BY p.created_at DESC LIMIT 8
") ?: false;

// Category icons
$catIcons = ['ao-nam' => '👔', 'quan-nam' => '👖', 'ao-nu' => '👗', 'quan-nu' => '🩱', 'phu-kien' => '👜'];

include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- ==================== HERO ==================== -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="hero-dots"></div>
    <div class="container">
        <div class="hero-content">
            <div class="hero-badge">
                <span>✦</span> Bộ sưu tập mới 2026
            </div>
            <h1 class="hero-title">
                Định nghĩa lại <span>Phong Cách</span> của bạn
            </h1>
            <p class="hero-desc">
                Khám phá những thiết kế thời trang đẳng cấp, từ trang phục hàng ngày đến outfit đặc biệt. Phong cách của
                bạn, cá tính của bạn.
            </p>
            <div class="hero-actions">
                <a href="shop.php" class="btn btn-primary btn-lg">
                    Mua sắm ngay
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5"
                        viewBox="0 0 24 24">
                        <line x1="5" y1="12" x2="19" y2="12" />
                        <polyline points="12,5 19,12 12,19" />
                    </svg>
                </a>
                <a href="shop.php?sale=1" class="btn btn-outline btn-lg">Xem sale</a>
            </div>
            <div class="hero-stats">
                <div>
                    <div class="hero-stat-value">500+</div>
                    <div class="hero-stat-label">Sản phẩm</div>
                </div>
                <div>
                    <div class="hero-stat-value">10K+</div>
                    <div class="hero-stat-label">Khách hàng</div>
                </div>
                <div>
                    <div class="hero-stat-value">5★</div>
                    <div class="hero-stat-label">Đánh giá</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== CATEGORIES ==================== -->
<section class="section-sm"
    style="background: var(--dark-2); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border);">
    <div class="container">
        <div class="section-header" style="margin-bottom:28px">
            <div class="section-badge">Khám phá</div>
            <h2 class="section-title">Danh mục nổi bật</h2>
        </div>
        <div class="category-grid" style="grid-template-columns: repeat(5, 1fr)">
            <?php if ($categories):
                while ($cat = $categories->fetch_assoc()): ?>
                    <a href="shop.php?category=<?= $cat['slug'] ?>" class="category-card">
                        <div class="category-icon">
                            <?= $catIcons[$cat['slug']] ?? '🛍️' ?>
                        </div>
                        <span class="category-name">
                            <?= htmlspecialchars($cat['name']) ?>
                        </span>
                    </a>
                <?php endwhile; endif; ?>
        </div>
    </div>
</section>

<!-- ==================== FEATURED PRODUCTS ==================== -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-badge">Nổi bật</div>
            <h2 class="section-title">Sản phẩm được yêu thích</h2>
            <p class="section-subtitle">Những thiết kế được khách hàng lựa chọn nhiều nhất</p>
        </div>
        <div class="product-grid">
            <?php if ($featured):
                while ($p = $featured->fetch_assoc()): ?>
                    <?php include 'includes/product_card.php'; ?>
                <?php endwhile; endif; ?>
        </div>
        <div style="text-align:center; margin-top:40px">
            <a href="shop.php" class="btn btn-outline btn-lg">Xem tất cả sản phẩm</a>
        </div>
    </div>
</section>

<!-- ==================== PROMO BANNER ==================== -->
<section class="section-sm"
    style="background: linear-gradient(135deg, #1a1208 0%, #0e0e0e 100%); border-top:1px solid var(--border); border-bottom:1px solid var(--border);">
    <div class="container">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px">
            <div
                style="background:rgba(200,151,58,0.08); border:1px solid rgba(200,151,58,0.2); border-radius:20px; padding:36px; display:flex; align-items:center; gap:24px; overflow:hidden; position:relative;">
                <div
                    style="font-size:5rem; position:absolute; right:24px; opacity:0.2; top:50%; transform:translateY(-50%)">
                    👔</div>
                <div>
                    <div
                        style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; color:var(--primary); margin-bottom:8px">
                        Bộ sưu tập mùa mới</div>
                    <h3
                        style="font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700; margin-bottom:12px">
                        Thời trang Nam<br>Phong cách mới</h3>
                    <a href="shop.php?category=ao-nam" class="btn btn-primary btn-sm">Khám phá ngay</a>
                </div>
            </div>
            <div
                style="background:rgba(200,151,58,0.05); border:1px solid rgba(200,151,58,0.15); border-radius:20px; padding:36px; display:flex; align-items:center; gap:24px; overflow:hidden; position:relative;">
                <div
                    style="font-size:5rem; position:absolute; right:24px; opacity:0.2; top:50%; transform:translateY(-50%)">
                    👗</div>
                <div>
                    <div
                        style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; color:var(--primary); margin-bottom:8px">
                        Sale đến 30%</div>
                    <h3
                        style="font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700; margin-bottom:12px">
                        Thời trang Nữ<br>Duyên dáng hơn</h3>
                    <a href="shop.php?category=ao-nu" class="btn btn-primary btn-sm">Mua sắm ngay</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== NEW PRODUCTS ==================== -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-badge">Mới nhất</div>
            <h2 class="section-title">Hàng mới về</h2>
            <p class="section-subtitle">Cập nhật xu hướng thời trang mới nhất</p>
        </div>
        <div class="product-grid">
            <?php if ($newProducts):
                while ($p = $newProducts->fetch_assoc()): ?>
                    <?php include 'includes/product_card.php'; ?>
                <?php endwhile; endif; ?>
        </div>
    </div>
</section>

<!-- ==================== FEATURES ==================== -->
<section class="section-sm" style="background:var(--dark-2); border-top:1px solid var(--border)">
    <div class="container">
        <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:24px">
            <?php
            $features = [
                ['🚚', 'Miễn phí vận chuyển', 'Cho đơn hàng từ 500.000đ'],
                ['🔄', 'Đổi trả dễ dàng', 'Trong vòng 30 ngày'],
                ['🔒', 'Thanh toán an toàn', 'Bảo mật thông tin 100%'],
                ['💬', 'Hỗ trợ 24/7', 'Đội ngũ tư vấn tận tình'],
            ];
            foreach ($features as $f): ?>
                <div style="text-align:center; padding:28px 16px">
                    <div style="font-size:2.5rem; margin-bottom:14px">
                        <?= $f[0] ?>
                    </div>
                    <div style="font-weight:700; font-size:0.95rem; margin-bottom:6px">
                        <?= $f[1] ?>
                    </div>
                    <div style="color:var(--text-muted); font-size:0.84rem">
                        <?= $f[2] ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>