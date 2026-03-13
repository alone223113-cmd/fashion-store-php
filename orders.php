<?php
$pageTitle = 'Đơn hàng của tôi';
$currentPage = 'orders.php';
require_once 'config/config.php';
require_once 'config/database.php';
$conn = getConnection();
requireLogin();
$uid = $_SESSION['user_id'];

$orders = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orders->bind_param("i", $uid);
$orders->execute();
$orderList = $orders->get_result();

$statusLabels = [
    'pending' => ['Chờ xác nhận', 'pending'],
    'confirmed' => ['Đã xác nhận', 'confirmed'],
    'shipping' => ['Đang giao', 'shipping'],
    'delivered' => ['Đã giao', 'delivered'],
    'cancelled' => ['Đã huỷ', 'cancelled'],
];

include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="page-header">
    <div class="container">
        <h1 class="page-header-title">Đơn hàng của tôi</h1>
        <div class="breadcrumb">
            <a href="index.php">Trang chủ</a> <span>›</span>
            <span>Đơn hàng</span>
        </div>
    </div>
</div>

<section class="section">
    <div class="container" style="max-width:960px">
        <?php displayFlash(); ?>
        <?php if ($orderList->num_rows === 0): ?>
            <div class="empty-state">
                <span class="empty-state-icon">📦</span>
                <div class="empty-state-title">Chưa có đơn hàng nào</div>
                <p class="empty-state-desc">Bạn chưa đặt hàng lần nào. Bắt đầu mua sắm ngay!</p>
                <a href="shop.php" class="btn btn-primary">Mua sắm ngay</a>
            </div>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:20px">
                <?php while ($order = $orderList->fetch_assoc()):
                    $status = $statusLabels[$order['status']] ?? ['Không xác định', 'pending'];
                    // Get order items
                    $orderItems = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
                    $orderItems->bind_param("i", $order['id']);
                    $orderItems->execute();
                    $itemsList = $orderItems->get_result();
                    $itemsArr = $itemsList->fetch_all(MYSQLI_ASSOC);
                    ?>
                    <div class="data-table-wrap" style="padding:24px">
                        <div
                            style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid var(--border)">
                            <div>
                                <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:4px">Mã đơn hàng</div>
                                <div style="font-weight:700;font-size:1.05rem">#
                                    <?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>
                                </div>
                            </div>
                            <div>
                                <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:4px">Ngày đặt</div>
                                <div style="font-weight:600">
                                    <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                                </div>
                            </div>
                            <div>
                                <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:4px">Tổng tiền</div>
                                <div class="text-primary" style="font-weight:700;font-size:1.1rem">
                                    <?= formatPrice($order['total_amount']) ?>
                                </div>
                            </div>
                            <div>
                                <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:4px">Trạng thái</div>
                                <span class="badge badge-<?= $status[1] ?>">
                                    <?= $status[0] ?>
                                </span>
                            </div>
                        </div>

                        <!-- Items list -->
                        <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px">
                            <?php foreach ($itemsArr as $item): ?>
                                <div
                                    style="display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:0.9rem">
                                    <div style="display:flex;align-items:center;gap:10px">
                                        <div
                                            style="width:36px;height:36px;background:var(--dark-3);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1.2rem">
                                            📦</div>
                                        <div>
                                            <span style="font-weight:600">
                                                <?= htmlspecialchars($item['product_name']) ?>
                                            </span>
                                            <span style="color:var(--text-muted)"> ×
                                                <?= $item['quantity'] ?>
                                            </span>
                                            <?php if ($item['size'] || $item['color']): ?>
                                                <div style="font-size:0.78rem;color:var(--text-muted)">
                                                    <?= htmlspecialchars($item['size'] ?? '') ?> ·
                                                    <?= htmlspecialchars($item['color'] ?? '') ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="text-primary" style="font-weight:600;white-space:nowrap">
                                        <?= formatPrice($item['price'] * $item['quantity']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Shipping address -->
                        <div
                            style="background:var(--dark-3);border-radius:10px;padding:14px;font-size:0.85rem;color:var(--text-muted)">
                            <strong style="color:var(--text)">📍 Địa chỉ giao hàng:</strong>
                            <?= htmlspecialchars($order['full_name']) ?> ·
                            <?= htmlspecialchars($order['phone']) ?> ·
                            <?= htmlspecialchars($order['address']) ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php include 'includes/footer.php'; ?>