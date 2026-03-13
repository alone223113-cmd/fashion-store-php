<?php
$isAdmin = true;
$pageTitle = 'Quản lý người dùng';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();
requireAdmin();

// Toggle active status
if ($_GET['action'] ?? '' === 'toggle') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id && $id !== (int) $_SESSION['user_id']) {
        $curr = $conn->query("SELECT is_active FROM users WHERE id=$id")->fetch_assoc();
        $newStatus = $curr['is_active'] ? 0 : 1;
        $conn->query("UPDATE users SET is_active=$newStatus WHERE id=$id");
        setFlash('success', $newStatus ? 'Đã mở khóa tài khoản!' : 'Đã khóa tài khoản!');
    }
    redirect('users.php');
}

$search = sanitize($_GET['q'] ?? '');
$sql = $search
    ? "SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) as order_count FROM users u WHERE u.name LIKE ? OR u.email LIKE ? ORDER BY u.created_at DESC"
    : "SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) as order_count FROM users u ORDER BY u.created_at DESC";

$stmt = $conn->prepare($sql);
if ($search) {
    $p = "%$search%";
    $stmt->bind_param("ss", $p, $p);
}
$stmt->execute();
$users = $stmt->get_result();

include '../includes/header.php';
?>
<div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <?php displayFlash(); ?>
        <div class="admin-header">
            <h1 class="admin-page-title">Quản lý người dùng</h1>
            <span style="font-size:0.85rem;color:var(--text-muted)">
                <?= $users->num_rows ?> tài khoản
            </span>
        </div>
        <!-- Search -->
        <form action="users.php" method="GET" style="display:flex;gap:10px;margin-bottom:24px">
            <input type="text" name="q" class="form-control" placeholder="Tìm theo tên hoặc email..."
                value="<?= htmlspecialchars($search) ?>" style="max-width:320px">
            <button type="submit" class="btn btn-primary btn-sm">Tìm</button>
            <?php if ($search): ?><a href="users.php" class="btn btn-secondary btn-sm">Xóa lọc</a>
            <?php endif; ?>
        </form>
        <div class="data-table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Người dùng</th>
                        <th>Email</th>
                        <th>Điện thoại</th>
                        <th>Vai trò</th>
                        <th>Đơn hàng</th>
                        <th>Trạng thái</th>
                        <th>Ngày đăng ký</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users->num_rows === 0): ?>
                        <tr>
                            <td colspan="8" style="text-align:center;padding:40px;color:var(--text-muted)">Không tìm thấy
                                người dùng</td>
                        </tr>
                    <?php endif; ?>
                    <?php while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:12px">
                                    <div
                                        style="width:38px;height:38px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1rem;font-weight:700;color:#000;flex-shrink:0">
                                        <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                    </div>
                                    <span style="font-weight:600">
                                        <?= htmlspecialchars($u['name']) ?>
                                    </span>
                                </div>
                            </td>
                            <td style="font-size:0.88rem;color:var(--text-muted)">
                                <?= htmlspecialchars($u['email']) ?>
                            </td>
                            <td style="font-size:0.88rem">
                                <?= htmlspecialchars($u['phone'] ?: '—') ?>
                            </td>
                            <td><span class="badge badge-<?= $u['role'] ?>">
                                    <?= $u['role'] === 'admin' ? '⚙ Admin' : '👤 Khách' ?>
                                </span></td>
                            <td style="text-align:center;font-weight:600">
                                <?= $u['order_count'] ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= $u['is_active'] ? 'active' : 'inactive' ?>">
                                    <?= $u['is_active'] ? '✓ Hoạt động' : '✗ Đã khóa' ?>
                                </span>
                            </td>
                            <td style="font-size:0.83rem;color:var(--text-muted)">
                                <?= date('d/m/Y', strtotime($u['created_at'])) ?>
                            </td>
                            <td>
                                <?php if ($u['id'] !== (int) $_SESSION['user_id']): ?>
                                    <a href="users.php?action=toggle&id=<?= $u['id'] ?>"
                                        class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?>"
                                        onclick="return confirm('<?= $u['is_active'] ? 'Khóa' : 'Mở khóa' ?> tài khoản này?')">
                                        <?= $u['is_active'] ? '🔒 Khóa' : '🔓 Mở khóa' ?>
                                    </a>
                                <?php else: ?>
                                    <span style="font-size:0.8rem;color:var(--text-muted)">Bạn</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<?php include '../includes/footer.php'; ?>