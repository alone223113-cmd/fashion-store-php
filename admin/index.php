<?php
$isAdmin = true;
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();
requireAdmin();

// Stats
$getVal = function ($conn, $sql) {
    $r = $conn->query($sql);
    return $r ? ($r->fetch_assoc()['v'] ?? 0) : 0;
};
$totalRevenue = $getVal($conn, "SELECT COALESCE(SUM(total_amount),0) as v FROM orders WHERE status != 'cancelled'");
$totalOrders = $getVal($conn, "SELECT COUNT(*) as v FROM orders");
$totalProducts = $getVal($conn, "SELECT COUNT(*) as v FROM products WHERE is_active=1");
$totalUsers = $getVal($conn, "SELECT COUNT(*) as v FROM users WHERE role='customer'");
$pendingOrders = $getVal($conn, "SELECT COUNT(*) as v FROM orders WHERE status='pending'");

// Recent orders
$recentOrders = $conn->query("SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 10") ?: false;

$statusLabels = [
    'pending' => ['Chờ xác nhận', 'pending'],
    'confirmed' => ['Đã xác nhận', 'confirmed'],
    'shipping' => ['Đang giao', 'shipping'],
    'delivered' => ['Đã giao', 'delivered'],
    'cancelled' => ['Đã huỷ', 'cancelled'],
];

include '../includes/header.php';
?>
<div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <div class="admin-header">
            <h1 class="admin-page-title">Dashboard</h1>
            <div style="font-size:0.85rem;color:var(--text-muted)">📅
                <?= date('d/m/Y H:i') ?>
            </div>
        </div>

        <?php displayFlash(); ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-value">
                    <?= number_format($totalRevenue / 1000000, 1) ?>M
                </div>
                <div class="stat-label">Doanh thu (đ)</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-value">
                    <?= $totalOrders ?>
                </div>
                <div class="stat-label">Tổng đơn hàng</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(239,68,68,0.12)">⏳</div>
                <div class="stat-value" style="color:var(--warning)">
                    <?= $pendingOrders ?>
                </div>
                <div class="stat-label">Chờ xác nhận</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🛍️</div>
                <div class="stat-value">
                    <?= $totalProducts ?>
                </div>
                <div class="stat-label">Sản phẩm</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-value">
                    <?= $totalUsers ?>
                </div>
                <div class="stat-label">Khách hàng</div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="data-table-wrap">
            <div class="data-table-header">
                <h3 style="font-weight:700">Đơn hàng gần đây</h3>
                <a href="orders.php" class="btn btn-sm btn-outline">Xem tất cả</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Số tiền</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái</th>
                        <th>Ngày đặt</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentOrders):
                        while ($order = $recentOrders->fetch_assoc()):
                            $st = $statusLabels[$order['status']] ?? ['?', 'pending']; ?>
                            <tr>
                                <td><strong>#
                                        <?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>
                                    </strong></td>
                                <td>
                                    <?= htmlspecialchars($order['user_name']) ?>
                                </td>
                                <td class="text-primary" style="font-weight:700">
                                    <?= formatPrice($order['total_amount']) ?>
                                </td>
                                <td><span style="font-size:0.82rem">
                                        <?= $order['payment_method'] === 'cod' ? '💵 COD' : '🏦 Chuyển khoản' ?>
                                    </span></td>
                                <td><span class="badge badge-<?= $st[1] ?>">
                                        <?= $st[0] ?>
                                    </span></td>
                                <td style="font-size:0.85rem;color:var(--text-muted)">
                                    <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                                </td>
                                <td>
                                    <a href="orders.php?action=view&id=<?= $order['id'] ?>" class="btn btn-sm btn-secondary">Chi
                                        tiết</a>
                                </td>
                            </tr>
                        <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<?php include '../includes/footer.php'; ?>