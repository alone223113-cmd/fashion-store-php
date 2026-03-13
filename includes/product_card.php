<?php
// includes/product_card.php — reusable product card component
// Expects: $p (product row with category_name, category_slug), $prefix
$prefix = isset($isAdmin) ? '../' : '';
$discountPct = ($p['sale_price'] && $p['price'] > 0) ? round((1 - $p['sale_price'] / $p['price']) * 100) : 0;
$displayPrice = $p['sale_price'] ? $p['sale_price'] : $p['price'];
$emojis = ['ao-nam' => '👔', 'quan-nam' => '👖', 'ao-nu' => '👗', 'quan-nu' => '🩱', 'phu-kien' => '👜'];
$emoji = $emojis[$p['category_slug'] ?? ''] ?? '🛍️';
?>
<div class="product-card">
    <div class="product-image-wrap">
        <?php if ($p['is_featured']): ?>
            <span class="product-badge">Hot</span>
        <?php endif; ?>
        <?php if ($p['sale_price']): ?>
            <span class="product-badge sale" style="top:<?= $p['is_featured'] ? '40px' : '12px' ?>">-
                <?= $discountPct ?>%
            </span>
        <?php endif; ?>
        <div class="product-img-placeholder">
            <?php if (!empty($p['image']) && file_exists(__DIR__ . '/../assets/images/products/' . $p['image'])): ?>
                <img src="<?= $prefix ?>assets/images/products/<?= htmlspecialchars($p['image']) ?>"
                    alt="<?= htmlspecialchars($p['name']) ?>"
                    style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0;border-radius:0">
            <?php else: ?>
                <?= $emoji ?>
            <?php endif; ?>
        </div>
        <div class="product-actions">
            <a href="<?= $prefix ?>product.php?id=<?= $p['id'] ?>" class="product-action-btn" title="Xem chi tiết">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
            </a>
            <a href="<?= $prefix ?>product.php?id=<?= $p['id'] ?>" class="product-action-btn" title="Yêu thích">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path
                        d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
                </svg>
            </a>
        </div>
    </div>
    <div class="product-info">
        <div class="product-category">
            <?= htmlspecialchars($p['category_name']) ?>
        </div>
        <div class="product-name">
            <a href="<?= $prefix ?>product.php?id=<?= $p['id'] ?>">
                <?= htmlspecialchars($p['name']) ?>
            </a>
        </div>
        <div class="product-price">
            <span class="price-current">
                <?= formatPrice($displayPrice) ?>
            </span>
            <?php if ($p['sale_price']): ?>
                <span class="price-original">
                    <?= formatPrice($p['price']) ?>
                </span>
                <span class="price-discount">-
                    <?= $discountPct ?>%
                </span>
            <?php endif; ?>
        </div>
    </div>
    <div class="product-card-footer">
        <?php if (!isAdmin()): ?>
            <form action="<?= $prefix ?>handlers/cart_handler.php" method="POST">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                <button type="submit" class="btn-add-cart">+ Thêm vào giỏ</button>
            </form>
        <?php else: ?>
            <a href="<?= $prefix ?>product.php?id=<?= $p['id'] ?>" class="btn-add-cart"
                style="text-align:center;text-decoration:none;display:block">Xem chi tiết</a>
        <?php endif; ?>
    </div>
</div>