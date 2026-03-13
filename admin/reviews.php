<?php
$isAdmin = true;
$pageTitle = 'Quản lý đánh giá';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();
requireAdmin();

// Tự tạo bảng nếu chưa có (an toàn)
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

$search      = sanitize($_GET['q'] ?? '');
$filterRating = (int)($_GET['rating'] ?? 0);
$filterStatus = $_GET['status'] ?? '';

$where  = ['1=1'];
$params = [];
$types  = '';

if ($search) {
    $where[]  = '(p.name LIKE ? OR u.name LIKE ? OR r.comment LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types   .= 'sss';
}
if ($filterRating >= 1 && $filterRating <= 5) {
    $where[]  = 'r.rating = ?';
    $params[] = $filterRating;
    $types   .= 'i';
}
if ($filterStatus === 'approved') {
    $where[] = 'r.is_approved = 1';
} elseif ($filterStatus === 'hidden') {
    $where[] = 'r.is_approved = 0';
}

$whereStr = implode(' AND ', $where);
$sql = "SELECT r.*, p.name AS product_name, p.id AS pid, u.name AS user_name
        FROM reviews r
        JOIN products p ON r.product_id = p.id
        JOIN users u    ON r.user_id    = u.id
        WHERE $whereStr
        ORDER BY r.created_at DESC";
$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$reviews = $stmt->get_result();

include '../includes/header.php';
?>
<div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <?php displayFlash(); ?>

        <div class="admin-header">
            <h1 class="admin-page-title">⭐ Quản lý đánh giá</h1>
            <span style="font-size:0.85rem;color:var(--text-muted)"><?= $reviews->num_rows ?> đánh giá</span>
        </div>

        <!-- Filters -->
        <form action="reviews.php" method="GET" style="display:flex;gap:10px;margin-bottom:24px;flex-wrap:wrap;align-items:center">
            <input type="text" name="q" class="form-control" placeholder="Tìm sản phẩm, người dùng..."
                value="<?= htmlspecialchars($search) ?>" style="max-width:240px">
            <select name="rating" class="form-control" style="width:auto" onchange="this.form.submit()">
                <option value="">Tất cả số sao</option>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>" <?= $filterRating === $i ? 'selected' : '' ?>>
                        <?= str_repeat('★', $i) . str_repeat('☆', 5 - $i) ?>
                    </option>
                <?php endfor; ?>
            </select>
            <select name="status" class="form-control" style="width:auto" onchange="this.form.submit()">
                <option value="">Tất cả trạng thái</option>
                <option value="approved" <?= $filterStatus === 'approved' ? 'selected' : '' ?>>Đang hiển thị</option>
                <option value="hidden"   <?= $filterStatus === 'hidden'   ? 'selected' : '' ?>>Đang ẩn</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Tìm</button>
            <?php if ($search || $filterRating || $filterStatus): ?>
                <a href="reviews.php" class="btn btn-secondary btn-sm">Xóa lọc</a>
            <?php endif; ?>
        </form>

        <div class="data-table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Khách hàng</th>
                        <th style="text-align:center">Sao</th>
                        <th>Nhận xét</th>
                        <th>Ngày</th>
                        <th style="text-align:center">Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($reviews->num_rows === 0): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;padding:40px;color:var(--text-muted)">Chưa có đánh giá nào</td>
                        </tr>
                    <?php endif; ?>
                    <?php while ($r = $reviews->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <a href="../product.php?id=<?= $r['pid'] ?>"
                                   style="color:var(--primary);font-weight:600;font-size:0.88rem"
                                   target="_blank">
                                    <?= htmlspecialchars($r['product_name']) ?>
                                </a>
                            </td>
                            <td style="font-size:0.88rem"><?= htmlspecialchars($r['user_name']) ?></td>
                            <td style="text-align:center;font-size:1rem;color:#f59e0b;letter-spacing:1px">
                                <?= str_repeat('★', $r['rating']) ?><span style="color:var(--border)"><?= str_repeat('★', 5 - $r['rating']) ?></span>
                            </td>
                            <td style="font-size:0.85rem;max-width:280px;color:var(--text-muted)">
                                <?= $r['comment'] ? htmlspecialchars(mb_substr($r['comment'], 0, 100)) . (mb_strlen($r['comment']) > 100 ? '…' : '') : '<em>Không có nhận xét</em>' ?>
                            </td>
                            <td style="font-size:0.8rem;color:var(--text-muted);white-space:nowrap">
                                <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?>
                            </td>
                            <td style="text-align:center">
                                <?php if ($r['is_approved']): ?>
                                    <span class="badge badge-delivered" style="font-size:0.75rem">Hiển thị</span>
                                <?php else: ?>
                                    <span class="badge badge-cancelled" style="font-size:0.75rem">Đang ẩn</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <a href="../handlers/review_handler.php?action=toggle_approve&id=<?= $r['id'] ?>"
                                       class="btn btn-sm btn-secondary"
                                       onclick="return confirm('<?= $r['is_approved'] ? 'Ẩn' : 'Hiện' ?> đánh giá này?')">
                                        <?= $r['is_approved'] ? '🙈 Ẩn' : '👁 Hiện' ?>
                                    </a>
                                    <a href="../handlers/review_handler.php?action=delete&id=<?= $r['id'] ?>"
                                       class="btn btn-sm"
                                       style="background:rgba(239,68,68,0.1);color:var(--error);border:1px solid rgba(239,68,68,0.2)"
                                       onclick="return confirm('Xóa vĩnh viễn đánh giá này?')">
                                        🗑 Xóa
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<?php include '../includes/footer.php'; ?>
