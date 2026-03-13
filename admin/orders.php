<?php
$isAdmin = true;
$pageTitle = 'Quản lý đơn hàng';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();
requireAdmin();

$action = $_GET['action'] ?? 'list';

// Update order status
if ($action === 'update_status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['order_id'] ?? 0);
    $status = sanitize($_POST['status'] ?? '');
    $allowed = ['pending', 'confirmed', 'shipping', 'delivered', 'cancelled'];
    if ($id && in_array($status, $allowed)) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        setFlash('success', 'Cập nhật trạng thái đơn hàng thành công!');
    }
    redirect('orders.php');
}

// View single order
$viewOrder = null;
$orderItems = [];
if ($action === 'view') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $conn->prepare("SELECT o.*, u.name as user_name, u.email FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $viewOrder = $stmt->get_result()->fetch_assoc();
    if ($viewOrder) {
        $iStmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $iStmt->bind_param("i", $id);
        $iStmt->execute();
        $orderItems = $iStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

// List orders
$search = sanitize($_GET['q'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');
$where = ["1=1"];
$params = [];
$types = "";
if ($search) {
    $where[] = "(u.name LIKE ? OR o.id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}
if ($statusFilter) {
    $where[] = "o.status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}
$whereStr = implode(' AND ', $where);
$sql = "SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id=u.id WHERE $whereStr ORDER BY o.created_at DESC";
$stmt = $conn->prepare($sql);
if ($types)
    $stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result();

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
        <?php displayFlash(); ?>

        <?php if ($viewOrder): ?>
            <!-- VIEW ORDER DETAIL -->
            <div class="admin-header">
                <h1 class="admin-page-title">Đơn hàng #
                    <?= str_pad($viewOrder['id'], 6, '0', STR_PAD_LEFT) ?>
                </h1>
                <a href="orders.php" class="btn btn-secondary">← Quay lại</a>
            </div>
            <div style="display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start">
                <div>
                    <div class="data-table-wrap" style="padding:24px;margin-bottom:20px">
                        <h3 style="font-weight:700;margin-bottom:16px">Sản phẩm đã đặt</h3>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Size/Màu</th>
                                    <th>SL</th>
                                    <th>Đơn giá</th>
                                    <th>Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $oi): ?>
                                    <tr>
                                        <td style="font-weight:600">
                                            <?= htmlspecialchars($oi['product_name']) ?>
                                        </td>
                                        <td style="font-size:0.83rem;color:var(--text-muted)">
                                            <?= htmlspecialchars($oi['size'] ?? '') ?> ·
                                            <?= htmlspecialchars($oi['color'] ?? '') ?>
                                        </td>
                                        <td>
                                            <?= $oi['quantity'] ?>
                                        </td>
                                        <td>
                                            <?= formatPrice($oi['price']) ?>
                                        </td>
                                        <td class="text-primary" style="font-weight:600">
                                            <?= formatPrice($oi['price'] * $oi['quantity']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="data-table-wrap" style="padding:24px">
                        <h3 style="font-weight:700;margin-bottom:16px">Thông tin giao hàng</h3>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:0.9rem">
                            <div><span style="color:var(--text-muted)">Khách hàng:</span><br><strong>
                                    <?= htmlspecialchars($viewOrder['full_name']) ?>
                                </strong></div>
                            <div><span style="color:var(--text-muted)">Email:</span><br><strong>
                                    <?= htmlspecialchars($viewOrder['email']) ?>
                                </strong></div>
                            <div><span style="color:var(--text-muted)">Điện thoại:</span><br><strong>
                                    <?= htmlspecialchars($viewOrder['phone']) ?>
                                </strong></div>
                            <div><span style="color:var(--text-muted)">Thanh toán:</span><br><strong>
                                    <?= $viewOrder['payment_method'] === 'cod' ? '💵 COD' : '🏦 Chuyển khoản' ?>
                                </strong></div>
                            <div style="grid-column:span 2"><span style="color:var(--text-muted)">Địa
                                    chỉ:</span><br><strong>
                                    <?= htmlspecialchars($viewOrder['address']) ?>
                                </strong></div>
                            <?php if ($viewOrder['note']): ?>
                                <div style="grid-column:span 2"><span style="color:var(--text-muted)">Ghi chú:</span><br>
                                    <?= htmlspecialchars($viewOrder['note']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <!-- Status Panel -->
                <div class="cart-summary">
                    <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:4px">Trạng thái đơn hàng</div>
                    <span class="badge badge-<?= $statusLabels[$viewOrder['status']][1] ?>"
                        style="font-size:0.9rem;padding:8px 16px;margin-bottom:16px">
                        <?= $statusLabels[$viewOrder['status']][0] ?>
                    </span>
                    <form method="POST" action="orders.php?action=update_status" style="margin-top:12px">
                        <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
                        <div class="form-group">
                            <label class="form-label">Cập nhật trạng thái</label>
                            <select name="status" class="form-control">
                                <?php foreach ($statusLabels as $val => $lab): ?>
                                    <option value="<?= $val ?>" <?= $viewOrder['status'] === $val ? 'selected' : '' ?>>
                                        <?= $lab[0] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Cập nhật</button>
                    </form>
                    <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border)">
                        <div class="cart-summary-row"><span class="label">Tổng tiền hàng</span><span>
                                <?= formatPrice($viewOrder['total_amount']) ?>
                            </span></div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- ORDER LIST -->
            <div class="admin-header">
                <h1 class="admin-page-title">Quản lý đơn hàng</h1>
                <span style="font-size:0.85rem;color:var(--text-muted)">
                    <?= $orders->num_rows ?> đơn hàng
                </span>
            </div>
            <!-- Filters -->
            <form action="orders.php" method="GET" style="display:flex;gap:10px;margin-bottom:24px;flex-wrap:wrap">
                <input type="text" name="q" class="form-control" placeholder="Tìm theo tên/mã đơn..."
                    value="<?= htmlspecialchars($search) ?>" style="max-width:260px">
                <select name="status" class="form-control" style="width:auto" onchange="this.form.submit()">
                    <option value="">Tất cả trạng thái</option>
                    <?php foreach ($statusLabels as $val => $lab): ?>
                        <option value="<?= $val ?>" <?= $statusFilter === $val ? 'selected' : '' ?>>
                            <?= $lab[0] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Tìm</button>
                <?php if ($search || $statusFilter): ?><a href="orders.php" class="btn btn-secondary btn-sm">Xóa lọc</a>
                <?php endif; ?>
            </form>
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Tổng tiền</th>
                            <th>Thanh toán</th>
                            <th>Trạng thái</th>
                            <th>Ngày đặt</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders->num_rows === 0): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;padding:40px;color:var(--text-muted)">Không có đơn hàng
                                    nào</td>
                            </tr>
                        <?php endif; ?>
                        <?php while ($o = $orders->fetch_assoc()):
                            $st = $statusLabels[$o['status']] ?? ['?', 'pending']; ?>
                            <tr>
                                <td><strong>#
                                        <?= str_pad($o['id'], 6, '0', STR_PAD_LEFT) ?>
                                    </strong></td>
                                <td>
                                    <?= htmlspecialchars($o['user_name']) ?>
                                </td>
                                <td class="text-primary" style="font-weight:700">
                                    <?= formatPrice($o['total_amount']) ?>
                                </td>
                                <td style="font-size:0.82rem">
                                    <?= $o['payment_method'] === 'cod' ? '💵 COD' : '🏦 Bank' ?>
                                </td>
                                <td><span class="badge badge-<?= $st[1] ?>">
                                        <?= $st[0] ?>
                                    </span></td>
                                <td style="font-size:0.83rem;color:var(--text-muted)">
                                    <?= date('d/m/Y H:i', strtotime($o['created_at'])) ?>
                                </td>
                                <td>
                                    <a href="orders.php?action=view&id=<?= $o['id'] ?>" class="btn btn-sm btn-secondary">Chi
                                        tiết</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php include '../includes/footer.php'; ?>