<?php
$pageTitle = 'Giỏ hàng';
$currentPage = 'cart.php';
require_once 'config/config.php';
require_once 'config/database.php';
$conn = getConnection();

// If not logged in, redirect to login
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'cart.php';
    setFlash('info', 'Vui lòng đăng nhập để xem giỏ hàng');
    redirect('login.php');
}
// Admin không có giỏ hàng
if (isAdmin()) {
    setFlash('error', '⚠️ Tài khoản Admin không thể mua hàng. Vui lòng sử dụng tài khoản khách hàng.');
    redirect('admin/index.php');
}

$uid = $_SESSION['user_id'];

// Fetch cart items
$cartItems = $conn->prepare("
    SELECT c.*, p.name, p.price, p.sale_price, p.stock, p.colors, c.id as cart_id,
           cat.slug as category_slug
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN categories cat ON p.category_id = cat.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$cartItems->bind_param("i", $uid);
$cartItems->execute();
$items = $cartItems->get_result();

// Calculate total
$total = 0;
$rows = [];
while ($row = $items->fetch_assoc()) {
    $price = $row['sale_price'] ?: $row['price'];
    $row['display_price'] = $price;
    $row['subtotal'] = $price * $row['quantity'];
    $total += $row['subtotal'];
    $rows[] = $row;
}

$emojis = ['ao-nam' => '👔', 'quan-nam' => '👖', 'ao-nu' => '👗', 'quan-nu' => '🩱', 'phu-kien' => '👜'];

include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="page-header">
    <div class="container">
        <h1 class="page-header-title">Giỏ hàng</h1>
        <div class="breadcrumb">
            <a href="index.php">Trang chủ</a> <span>›</span>
            <span>Giỏ hàng</span>
        </div>
    </div>
</div>

<section class="section">
    <div class="container">
        <?php displayFlash(); ?>
        <?php if (empty($rows)): ?>
            <div class="empty-state">
                <span class="empty-state-icon">🛒</span>
                <div class="empty-state-title">Giỏ hàng trống</div>
                <p class="empty-state-desc">Bạn chưa có sản phẩm nào trong giỏ hàng</p>
                <a href="shop.php" class="btn btn-primary">Tiếp tục mua sắm</a>
            </div>
        <?php else: ?>
            <div style="display:grid;grid-template-columns:1fr 360px;gap:32px;align-items:start">
                <!-- Cart Items -->
                <div>
                    <div class="data-table-wrap">
                        <div class="data-table-header">
                            <span style="font-weight:700">
                                <?= count($rows) ?> sản phẩm trong giỏ
                            </span>
                            <a href="handlers/cart_handler.php?action=clear" class="btn btn-sm"
                                style="color:var(--error);font-size:0.82rem;background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2)">Xóa
                                tất cả</a>
                        </div>
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Size/Màu</th>
                                    <th>Đơn giá</th>
                                    <th>Số lượng</th>
                                    <th>Thành tiền</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $item):
                                    $emoji = $emojis[$item['category_slug']] ?? '🛍️';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="cart-product">
                                                <div class="cart-product-img">
                                                    <?= $emoji ?>
                                                </div>
                                                <div>
                                                    <a href="product.php?id=<?= $item['product_id'] ?>"
                                                        style="font-weight:600;font-size:0.92rem;line-height:1.4">
                                                        <?= htmlspecialchars($item['name']) ?>
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="font-size:0.85rem;color:var(--text-muted)">
                                            <?= htmlspecialchars($item['size'] ?? '-') ?><br>
                                            <?= htmlspecialchars($item['color'] ?? '-') ?>
                                        </td>
                                        <td><span class="price-current">
                                                <?= formatPrice($item['display_price']) ?>
                                            </span></td>
                                        <td>
                                            <form action="handlers/cart_handler.php" method="POST" class="qty-form">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                                <input type="hidden" name="redirect" value="cart.php">
                                                <div class="qty-control">
                                                    <button type="button" class="qty-btn"
                                                        onclick="changeCartQty(this, -1)">−</button>
                                                    <input type="number" name="quantity" class="qty-input cart-qty"
                                                        value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>"
                                                        data-price="<?= $item['display_price'] ?>">
                                                    <button type="button" class="qty-btn"
                                                        onclick="changeCartQty(this, 1)">+</button>
                                                </div>
                                            </form>
                                        </td>
                                        <td>
                                            <span class="price-current subtotal" data-cart-id="<?= $item['cart_id'] ?>">
                                                <?= formatPrice($item['subtotal']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="handlers/cart_handler.php?action=remove&cart_id=<?= $item['cart_id'] ?>"
                                                onclick="return confirm('Xóa sản phẩm này?')"
                                                style="color:var(--error);font-size:1.2rem;padding:4px 8px;display:inline-flex">×</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="display:flex;gap:12px;margin-top:20px">
                        <a href="shop.php" class="btn btn-secondary">← Tiếp tục mua sắm</a>
                        <button onclick="updateAllQty()" class="btn btn-outline">Cập nhật giỏ hàng</button>
                    </div>
                </div>

                <!-- Summary -->
                <div class="cart-summary">
                    <h3 style="font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:700;margin-bottom:20px">Tóm
                        tắt đơn hàng</h3>
                    <div class="cart-summary-row">
                        <span class="label">Tạm tính</span>
                        <span id="cart-total-display">
                            <?= formatPrice($total) ?>
                        </span>
                    </div>
                    <div class="cart-summary-row">
                        <span class="label">Phí vận chuyển</span>
                        <span style="color:var(--success)">
                            <?= $total >= 500000 ? 'Miễn phí' : formatPrice(30000) ?>
                        </span>
                    </div>
                    <div class="cart-summary-row"
                        style="border-top:1px solid var(--border);margin-top:8px;padding-top:14px">
                        <span style="font-weight:700">Tổng cộng</span>
                        <span class="cart-summary-total">
                            <?= formatPrice($total >= 500000 ? $total : $total + 30000) ?>
                        </span>
                    </div>
                    <div
                        style="margin-top:8px;padding:12px;background:rgba(200,151,58,0.06);border:1px dashed rgba(200,151,58,0.3);border-radius:10px;font-size:0.82rem;color:var(--text-muted)">
                        🚚 Miễn phí vận chuyển cho đơn từ 500.000đ
                    </div>
                    <a href="checkout.php" class="btn btn-primary btn-block btn-lg" style="margin-top:20px">
                        Tiến hành thanh toán →
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
    function changeCartQty(btn, delta) {
        const input = btn.parentElement.querySelector('.cart-qty');
        const maxVal = parseInt(input.max) || 99;
        const newVal = Math.max(1, Math.min(maxVal, parseInt(input.value) + delta));
        input.value = newVal;
    }

    function updateAllQty() {
        document.querySelectorAll('.qty-form').forEach(form => form.submit());
    }
</script>

<?php include 'includes/footer.php'; ?>