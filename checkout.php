<?php
$pageTitle = 'Thanh toán';
$currentPage = 'checkout.php';
require_once 'config/config.php';
require_once 'config/database.php';
$conn = getConnection();

if (!isLoggedIn()) {
    redirect('login.php');
}
// Admin không có quyền thanh toán
if (isAdmin()) {
    setFlash('error', '⚠️ Tài khoản Admin không thể đặt hàng.');
    redirect('admin/index.php');
}
$uid = $_SESSION['user_id'];

// Get cart
$cartItems = $conn->prepare("
    SELECT c.*, p.name, p.price, p.sale_price, cat.slug as category_slug
    FROM cart c JOIN products p ON c.product_id=p.id JOIN categories cat ON p.category_id=cat.id
    WHERE c.user_id = ?
");
$cartItems->bind_param("i", $uid);
$cartItems->execute();
$items = $cartItems->get_result();
$rows = [];
$total = 0;
while ($r = $items->fetch_assoc()) {
    $r['display_price'] = $r['sale_price'] ?: $r['price'];
    $r['subtotal'] = $r['display_price'] * $r['quantity'];
    $total += $r['subtotal'];
    $rows[] = $r;
}
if (empty($rows)) {
    redirect('cart.php');
}
$shipping = $total >= 500000 ? 0 : 30000;
$grandTotal = $total + $shipping;

// User info for pre-fill
$user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user->bind_param("i", $uid);
$user->execute();
$userInfo = $user->get_result()->fetch_assoc();
$emojis = ['ao-nam' => '👔', 'quan-nam' => '👖', 'ao-nu' => '👗', 'quan-nu' => '🩱', 'phu-kien' => '👜'];

include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="page-header">
    <div class="container">
        <h1 class="page-header-title">Thanh toán</h1>
        <div class="breadcrumb">
            <a href="index.php">Trang chủ</a> <span>›</span>
            <a href="cart.php">Giỏ hàng</a> <span>›</span>
            <span>Thanh toán</span>
        </div>
    </div>
</div>

<section class="section">
    <div class="container">
        <?php displayFlash(); ?>
        <form action="handlers/order_handler.php" method="POST">
            <input type="hidden" name="action" value="place_order">
            <div style="display:grid;grid-template-columns:1fr 400px;gap:32px;align-items:start">

                <!-- Shipping Info -->
                <div>
                    <div class="data-table-wrap" style="padding:28px;margin-bottom:24px">
                        <h3
                            style="font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:700;margin-bottom:24px">
                            📦 Thông tin giao hàng</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Họ và tên *</label>
                                <input type="text" name="full_name" class="form-control" required
                                    placeholder="Nguyễn Văn A" value="<?= htmlspecialchars($userInfo['name'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Số điện thoại *</label>
                                <input type="tel" name="phone" class="form-control" required placeholder="0900 000 000"
                                    value="<?= htmlspecialchars($userInfo['phone'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Địa chỉ giao hàng *</label>
                            <textarea name="address" class="form-control" required rows="3"
                                placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố"><?= htmlspecialchars($userInfo['address'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ghi chú (tùy chọn)</label>
                            <textarea name="note" class="form-control" rows="2"
                                placeholder="Ghi chú thêm cho đơn hàng..."></textarea>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="data-table-wrap" style="padding:28px">
                        <h3
                            style="font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:700;margin-bottom:24px">
                            💳 Phương thức thanh toán</h3>
                        <div style="display:flex;flex-direction:column;gap:12px">
                            <label
                                style="display:flex;align-items:center;gap:14px;padding:16px;background:rgba(200,151,58,0.06);border:1.5px solid rgba(200,151,58,0.3);border-radius:12px;cursor:pointer">
                                <input type="radio" name="payment_method" value="cod" checked
                                    style="accent-color:var(--primary);width:18px;height:18px">
                                <div>
                                    <div style="font-weight:600;margin-bottom:2px">💵 Thanh toán khi nhận hàng (COD)
                                    </div>
                                    <div style="font-size:0.82rem;color:var(--text-muted)">Thanh toán bằng tiền mặt khi
                                        nhận hàng</div>
                                </div>
                            </label>
                            <label
                                style="display:flex;align-items:center;gap:14px;padding:16px;background:var(--dark-3);border:1.5px solid var(--border);border-radius:12px;cursor:pointer">
                                <input type="radio" name="payment_method" value="bank_transfer"
                                    style="accent-color:var(--primary);width:18px;height:18px">
                                <div>
                                    <div style="font-weight:600;margin-bottom:2px">🏦 Chuyển khoản ngân hàng</div>
                                    <div style="font-size:0.82rem;color:var(--text-muted)">MB Bank: 1234567890 - LUXE
                                        FASHION</div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="cart-summary" style="position:sticky;top:88px">
                    <h3
                        style="font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:700;margin-bottom:20px">
                        📋 Đơn hàng của bạn</h3>

                    <?php foreach ($rows as $item):
                        $emoji = $emojis[$item['category_slug']] ?? '🛍️'; ?>
                        <div
                            style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.04)">
                            <div
                                style="width:44px;height:44px;background:var(--dark-3);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0">
                                <?= $emoji ?>
                            </div>
                            <div style="flex:1;min-width:0">
                                <div
                                    style="font-size:0.85rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                    <?= htmlspecialchars($item['name']) ?>
                                </div>
                                <div style="font-size:0.75rem;color:var(--text-muted)">
                                    <?= htmlspecialchars($item['size'] ?? '') ?>
                                    <?= htmlspecialchars($item['color'] ?? '') ?> ×
                                    <?= $item['quantity'] ?>
                                </div>
                            </div>
                            <div class="price-current" style="font-size:0.92rem;flex-shrink:0">
                                <?= formatPrice($item['subtotal']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="cart-summary-row" style="margin-top:12px">
                        <span class="label">Tạm tính</span>
                        <span>
                            <?= formatPrice($total) ?>
                        </span>
                    </div>
                    <div class="cart-summary-row">
                        <span class="label">Phí vận chuyển</span>
                        <span style="color:var(--success)">
                            <?= $shipping === 0 ? 'Miễn phí' : formatPrice($shipping) ?>
                        </span>
                    </div>
                    <div class="cart-summary-row"
                        style="border-top:1px solid var(--border);padding-top:14px;margin-top:8px">
                        <span style="font-weight:700;font-size:1rem">Tổng cộng</span>
                        <span class="cart-summary-total" style="font-size:1.3rem">
                            <?= formatPrice($grandTotal) ?>
                        </span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:20px">
                        ✓ Đặt hàng ngay –
                        <?= formatPrice($grandTotal) ?>
                    </button>
                    <a href="cart.php" class="btn btn-secondary btn-block" style="margin-top:10px">← Quay lại giỏ
                        hàng</a>
                </div>
            </div>
        </form>
    </div>
</section>
<?php include 'includes/footer.php'; ?>