<?php
$pageTitle = 'Chi tiết sản phẩm';
$currentPage = 'product.php';
require_once 'config/config.php';
require_once 'config/database.php';
$conn = getConnection();

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    redirect('shop.php');
}

$stmt = $conn->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p JOIN categories c ON p.category_id = c.id
    WHERE p.id = ? AND p.is_active = 1");
$product = null;
if ($stmt) {
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
}
if (!$product) {
    redirect('shop.php');
}
$pageTitle = $product['name'];

// Related products
$relatedProducts = null;
$related = $conn->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p JOIN categories c ON p.category_id = c.id
    WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 LIMIT 4");
if ($related) {
    $related->bind_param("ii", $product['category_id'], $id);
    $related->execute();
    $relatedProducts = $related->get_result();
}

$sizes = array_map('trim', explode(',', $product['sizes'] ?? 'S,M,L,XL'));
$colors = array_map('trim', explode(',', $product['colors'] ?? 'Đen,Trắng'));
$discountPct = ($product['sale_price'] && $product['price'] > 0) ? round((1 - $product['sale_price'] / $product['price']) * 100) : 0;
$displayPrice = $product['sale_price'] ?: $product['price'];
$emojis = ['ao-nam' => '👔', 'quan-nam' => '👖', 'ao-nu' => '👗', 'quan-nu' => '🩱', 'phu-kien' => '👜'];
$emoji = $emojis[$product['category_slug']] ?? '🛍️';

include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="page-header">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Trang chủ</a> <span>›</span>
            <a href="shop.php">Cửa hàng</a> <span>›</span>
            <a href="shop.php?category=<?= $product['category_slug'] ?>">
                <?= htmlspecialchars($product['category_name']) ?>
            </a> <span>›</span>
            <span>
                <?= htmlspecialchars($product['name']) ?>
            </span>
        </div>
    </div>
</div>

<section class="section">
    <div class="container">
        <?php displayFlash(); ?>
        <div class="product-detail-grid">
            <!-- Image -->
            <div>
                <div class="product-gallery-main">
                    <?php if (!empty($product['image']) && file_exists(__DIR__ . '/assets/images/products/' . $product['image'])): ?>
                        <img src="assets/images/products/<?= htmlspecialchars($product['image']) ?>"
                            alt="<?= htmlspecialchars($product['name']) ?>"
                            style="width:100%;height:100%;object-fit:cover;border-radius:var(--radius-lg)">
                    <?php else: ?>
                        <div class="placeholder">
                            <?= $emoji ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Info -->
            <div>
                <div class="product-category"
                    style="margin-bottom:8px;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.08em;color:var(--primary)">
                    <?= htmlspecialchars($product['category_name']) ?>
                </div>
                <h1
                    style="font-family:'Playfair Display',serif;font-size:2rem;font-weight:700;margin-bottom:16px;line-height:1.2">
                    <?= htmlspecialchars($product['name']) ?>
                </h1>

                <!-- Price -->
                <div class="product-price" style="margin-bottom:24px;align-items:baseline;gap:12px">
                    <span class="price-current" style="font-size:1.8rem">
                        <?= formatPrice($displayPrice) ?>
                    </span>
                    <?php if ($product['sale_price']): ?>
                        <span class="price-original" style="font-size:1.1rem">
                            <?= formatPrice($product['price']) ?>
                        </span>
                        <span class="price-discount" style="font-size:0.85rem;padding:4px 12px">Giảm
                            <?= $discountPct ?>%
                        </span>
                    <?php endif; ?>
                </div>

                <p style="color:var(--text-muted);line-height:1.8;margin-bottom:28px;font-size:0.95rem">
                    <?= nl2br(htmlspecialchars($product['description'])) ?>
                </p>

                <?php if (isAdmin()): ?>
                    <div
                        style="margin-top:20px;padding:16px;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2);border-radius:12px;color:var(--text-muted);font-size:0.9rem">
                        ⚠️ Tài khoản Admin không thể mua hàng. <a href="handlers/auth_handler.php?action=logout"
                            style="color:var(--primary)">Đăng xuất</a> và đăng nhập bằng tài khoản khách hàng để mua sắm.
                    </div>
                <?php else: ?>
                    <form action="handlers/cart_handler.php" method="POST">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= $id ?>">
                        <input type="hidden" name="redirect" value="product.php?id=<?= $id ?>">

                        <!-- Size -->
                        <?php if ($product['sizes']): ?>
                            <div class="form-group">
                                <label class="form-label">Size</label>
                                <div class="size-options" id="size-options">
                                    <?php foreach ($sizes as $size): ?>
                                        <label class="size-option" data-value="<?= htmlspecialchars($size) ?>">
                                            <?= htmlspecialchars($size) ?>
                                        </label>
                                    <?php endforeach; ?>
                                    <input type="hidden" name="size" id="selected-size">
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Color -->
                        <?php if ($product['colors']): ?>
                            <div class="form-group">
                                <label class="form-label">Màu sắc</label>
                                <div class="color-options" id="color-options">
                                    <?php foreach ($colors as $color): ?>
                                        <label class="color-option" data-value="<?= htmlspecialchars($color) ?>">
                                            <?= htmlspecialchars($color) ?>
                                        </label>
                                    <?php endforeach; ?>
                                    <input type="hidden" name="color" id="selected-color">
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Qty -->
                        <div class="form-group">
                            <label class="form-label">Số lượng</label>
                            <div class="qty-control">
                                <button type="button" class="qty-btn" onclick="changeQty(-1)">−</button>
                                <input type="number" name="quantity" id="qty" class="qty-input" value="1" min="1"
                                    max="<?= $product['stock'] ?>">
                                <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
                            </div>
                            <div style="font-size:0.8rem;color:var(--text-muted);margin-top:6px">Còn
                                <?= $product['stock'] ?> sản phẩm
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div style="display:flex;gap:12px;margin-top:28px">
                            <button type="submit" class="btn btn-primary btn-lg" style="flex:1">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" />
                                    <line x1="3" y1="6" x2="21" y2="6" />
                                    <path d="M16 10a4 4 0 01-8 0" />
                                </svg>
                                Thêm vào giỏ hàng
                            </button>
                            <a href="cart.php" class="btn btn-outline btn-lg">Giỏ hàng</a>
                        </div>
                    </form>
                <?php endif; // isAdmin check ?>

                <!-- Meta info -->
                <div style="margin-top:32px;padding-top:24px;border-top:1px solid var(--border)">
                    <div style="display:flex;flex-direction:column;gap:10px;font-size:0.88rem;color:var(--text-muted)">
                        <div><strong style="color:var(--text)">🏷️ Danh mục:</strong>
                            <?= htmlspecialchars($product['category_name']) ?>
                        </div>
                        <div><strong style="color:var(--text)">📦 Tình trạng:</strong>
                            <?= $product['stock'] > 0 ? '<span style="color:var(--success)">Còn hàng</span>' : '<span style="color:var(--error)">Hết hàng</span>' ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================ -->
        <!-- ĐÁNH GIÁ SẢN PHẨM -->
        <!-- ============================================================ -->
        <?php
        // Tạo bảng reviews nếu chưa tồn tại
        $conn->query("CREATE TABLE IF NOT EXISTS reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL, user_id INT NOT NULL, order_id INT NOT NULL,
            rating TINYINT(1) NOT NULL, comment TEXT, is_approved TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_user_product (user_id, product_id),
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        )");

        // Lấy tất cả reviews được duyệt của sản phẩm này
        $rvStmt = $conn->prepare("
            SELECT r.*, u.name AS user_name
            FROM reviews r JOIN users u ON r.user_id = u.id
            WHERE r.product_id = ? AND r.is_approved = 1
            ORDER BY r.created_at DESC
        ");
        $rvStmt->bind_param("i", $id);
        $rvStmt->execute();
        $reviewsResult = $rvStmt->get_result();
        $totalReviews  = $reviewsResult->num_rows;

        // Tính điểm TB
        $avgStmt = $conn->prepare("SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE product_id = ? AND is_approved = 1");
        $avgStmt->bind_param("i", $id);
        $avgStmt->execute();
        $avgRow     = $avgStmt->get_result()->fetch_assoc();
        $avgRating  = round($avgRow['avg_r'] ?? 0, 1);

        // Kiểm tra user đã review chưa
        $canReview      = false;
        $alreadyReviewed= false;
        if (isLoggedIn() && !isAdmin()) {
            $uid = $_SESSION['user_id'];
            // Đã review chưa?
            $chkRv = $conn->prepare("SELECT id FROM reviews WHERE user_id = ? AND product_id = ?");
            $chkRv->bind_param("ii", $uid, $id);
            $chkRv->execute();
            $alreadyReviewed = $chkRv->get_result()->num_rows > 0;

            // Đã mua và đơn delivered chưa?
            if (!$alreadyReviewed) {
                $chkBuy = $conn->prepare("
                    SELECT oi.id FROM order_items oi
                    JOIN orders o ON oi.order_id = o.id
                    WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'delivered'
                    LIMIT 1
                ");
                $chkBuy->bind_param("ii", $uid, $id);
                $chkBuy->execute();
                $canReview = $chkBuy->get_result()->num_rows > 0;
            }
        }
        ?>

        <div style="margin-top:64px">
            <!-- Header đánh giá -->
            <div class="section-header">
                <div class="section-badge">Nhận xét</div>
                <h2 class="section-title">Đánh giá sản phẩm</h2>
            </div>

            <!-- Tổng quan điểm đánh giá -->
            <?php if ($totalReviews > 0): ?>
            <div style="display:flex;align-items:center;gap:24px;padding:20px 24px;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);margin-bottom:28px">
                <div style="text-align:center;min-width:80px">
                    <div style="font-size:2.8rem;font-weight:800;color:var(--primary);line-height:1"><?= $avgRating ?></div>
                    <div style="font-size:1.1rem;color:#f59e0b;margin:4px 0"><?= str_repeat('★', round($avgRating)) ?><span style="color:var(--border)"><?= str_repeat('★', 5 - round($avgRating)) ?></span></div>
                    <div style="font-size:0.78rem;color:var(--text-muted)"><?= $totalReviews ?> đánh giá</div>
                </div>
                <div style="flex:1;display:flex;flex-direction:column;gap:5px">
                    <?php for ($s = 5; $s >= 1; $s--):
                        $cntS = $conn->query("SELECT COUNT(*) FROM reviews WHERE product_id=$id AND rating=$s AND is_approved=1")->fetch_row()[0];
                        $pct  = $totalReviews > 0 ? round($cntS / $totalReviews * 100) : 0;
                    ?>
                    <div style="display:flex;align-items:center;gap:8px;font-size:0.8rem">
                        <span style="color:#f59e0b;width:55px"><?= $s ?> ★</span>
                        <div style="flex:1;height:8px;background:var(--border);border-radius:4px;overflow:hidden">
                            <div style="width:<?= $pct ?>%;height:100%;background:#f59e0b;border-radius:4px"></div>
                        </div>
                        <span style="color:var(--text-muted);width:30px;text-align:right"><?= $cntS ?></span>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Form viết đánh giá -->
            <?php if ($canReview): ?>
            <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;margin-bottom:28px">
                <h3 style="font-weight:700;margin-bottom:16px;font-size:1rem">✏️ Viết đánh giá của bạn</h3>
                <form action="handlers/review_handler.php" method="POST">
                    <input type="hidden" name="action" value="submit">
                    <input type="hidden" name="product_id" value="<?= $id ?>">

                    <!-- Chọn sao -->
                    <div class="form-group">
                        <label class="form-label">Đánh giá của bạn <span style="color:var(--error)">*</span></label>
                        <div class="star-rating" id="star-rating" style="display:flex;gap:6px;font-size:2rem;cursor:pointer;user-select:none">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                            <span class="star" data-value="<?= $s ?>" style="color:var(--border);transition:color 0.15s">★</span>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="rating-value" required>
                        <div id="rating-text" style="font-size:0.8rem;color:var(--text-muted);margin-top:6px">Nhấp để chọn số sao</div>
                    </div>

                    <!-- Nhận xét -->
                    <div class="form-group">
                        <label class="form-label">Nhận xét (tuỳ chọn)</label>
                        <textarea name="comment" class="form-control" rows="4"
                            placeholder="Chia sẻ trải nghiệm của bạn về sản phẩm này..."
                            style="resize:vertical"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" id="submit-review-btn" disabled>
                        ⭐ Gửi đánh giá
                    </button>
                </form>
            </div>
            <?php elseif ($alreadyReviewed): ?>
            <div style="padding:16px 20px;background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.2);border-radius:var(--radius-lg);margin-bottom:28px;font-size:0.9rem;color:var(--success)">
                ✅ Bạn đã đánh giá sản phẩm này rồi.
            </div>
            <?php elseif (isLoggedIn() && !isAdmin()): ?>
            <div style="padding:16px 20px;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);margin-bottom:28px;font-size:0.9rem;color:var(--text-muted)">
                💡 Chỉ khách hàng đã mua và nhận được hàng mới có thể đánh giá sản phẩm.
            </div>
            <?php elseif (!isLoggedIn()): ?>
            <div style="padding:16px 20px;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);margin-bottom:28px;font-size:0.9rem;color:var(--text-muted)">
                👤 <a href="login.php" style="color:var(--primary);font-weight:600">Đăng nhập</a> để đánh giá sản phẩm.
            </div>
            <?php endif; ?>

            <!-- Danh sách reviews -->
            <?php if ($totalReviews === 0): ?>
            <div style="text-align:center;padding:48px 0;color:var(--text-muted)">
                <div style="font-size:2.5rem;margin-bottom:12px">💬</div>
                <div style="font-weight:600;margin-bottom:6px">Chưa có đánh giá nào</div>
                <div style="font-size:0.85rem">Hãy là người đầu tiên đánh giá sản phẩm này!</div>
            </div>
            <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:16px">
                <?php while ($rv = $reviewsResult->fetch_assoc()):
                    $initial = mb_strtoupper(mb_substr($rv['user_name'], 0, 1));
                ?>
                <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px">
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
                        <!-- Avatar ký tự đầu -->
                        <div style="width:40px;height:40px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1rem;flex-shrink:0">
                            <?= $initial ?>
                        </div>
                        <div>
                            <div style="font-weight:600;font-size:0.9rem"><?= htmlspecialchars($rv['user_name']) ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted)"><?= date('d/m/Y', strtotime($rv['created_at'])) ?></div>
                        </div>
                        <div style="margin-left:auto;font-size:1.1rem;color:#f59e0b;letter-spacing:1px">
                            <?= str_repeat('★', $rv['rating']) ?><span style="color:var(--border)"><?= str_repeat('★', 5 - $rv['rating']) ?></span>
                        </div>
                    </div>
                    <?php if ($rv['comment']): ?>
                    <p style="font-size:0.88rem;color:var(--text-muted);line-height:1.7;margin:0">
                        <?= nl2br(htmlspecialchars($rv['comment'])) ?>
                    </p>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Related -->
        <?php if ($relatedProducts && $relatedProducts->num_rows > 0): ?>
            <div style="margin-top:64px">
                <div class="section-header">
                    <div class="section-badge">Gợi ý</div>
                    <h2 class="section-title">Sản phẩm liên quan</h2>
                </div>
                <div class="product-grid">
                    <?php while ($p = $relatedProducts->fetch_assoc()): ?>
                        <?php include 'includes/product_card.php'; ?>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
    function changeQty(delta) {
        const input = document.getElementById('qty');
        const newVal = Math.max(1, Math.min(parseInt(input.max) || 99, parseInt(input.value) + delta));
        input.value = newVal;
    }
    // Size selection
    document.querySelectorAll('#size-options .size-option').forEach(el => {
        el.addEventListener('click', () => {
            document.querySelectorAll('#size-options .size-option').forEach(e => e.classList.remove('selected'));
            el.classList.add('selected');
            document.getElementById('selected-size').value = el.dataset.value;
        });
    });
    // Color selection
    document.querySelectorAll('#color-options .color-option').forEach(el => {
        el.addEventListener('click', () => {
            document.querySelectorAll('#color-options .color-option').forEach(e => e.classList.remove('selected'));
            el.classList.add('selected');
            document.getElementById('selected-color').value = el.dataset.value;
        });
    });

    // ⭐ Star Rating
    const ratingLabels = ['', 'Rất tệ', 'Tệ', 'Bình thường', 'Tốt', 'Xuất sắc'];
    const stars = document.querySelectorAll('#star-rating .star');
    const ratingInput = document.getElementById('rating-value');
    const ratingText  = document.getElementById('rating-text');
    const submitBtn   = document.getElementById('submit-review-btn');

    function highlightStars(n) {
        stars.forEach((s, i) => {
            s.style.color = i < n ? '#f59e0b' : 'var(--border)';
        });
    }

    stars.forEach(star => {
        star.addEventListener('mouseover', () => highlightStars(+star.dataset.value));
        star.addEventListener('mouseout',  () => highlightStars(+(ratingInput?.value || 0)));
        star.addEventListener('click', () => {
            const v = +star.dataset.value;
            ratingInput.value = v;
            highlightStars(v);
            if (ratingText) ratingText.textContent = ratingLabels[v] || '';
            if (submitBtn) submitBtn.disabled = false;
        });
    });
</script>

<?php include 'includes/footer.php'; ?>