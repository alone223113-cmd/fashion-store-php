<?php
// admin/categories.php — Quản lý danh mục
$pageTitle = 'Quản lý danh mục';
$isAdmin = true;
require_once '../config/config.php';
require_once '../config/database.php';
requireAdmin();
$conn = getConnection();

$action = $_GET['action'] ?? 'list';

// =============================================
// XÓA (GET) — giống users.php
// =============================================
if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    if ($id) {
        $check = $conn->prepare("SELECT COUNT(*) as cnt FROM products WHERE category_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        $cnt = $check->get_result()->fetch_assoc()['cnt'];
        if ($cnt > 0) {
            setFlash('error', "Không thể xóa: danh mục còn $cnt sản phẩm. Hãy chuyển sản phẩm sang danh mục khác trước.");
        } else {
            $del = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $del->bind_param("i", $id);
            $del->execute();
            setFlash('success', 'Đã xóa danh mục!');
        }
    }
    redirect('categories.php');
}

// =============================================
// XỬ LÝ FORM POST (Thêm / Sửa)
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'add' || $postAction === 'edit') {
        $name = sanitize($_POST['name'] ?? '');
        $slug = makeSlug($name);
        $desc = sanitize($_POST['description'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);

        if (!$name) {
            setFlash('error', 'Vui lòng nhập tên danh mục');
        } elseif ($postAction === 'edit' && $id) {
            $ck = $conn->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
            $ck->bind_param("si", $slug, $id);
            $ck->execute();
            if ($ck->get_result()->num_rows > 0)
                $slug .= '-' . $id;

            $stmt = $conn->prepare("UPDATE categories SET name=?, slug=?, description=? WHERE id=?");
            $stmt->bind_param("sssi", $name, $slug, $desc, $id);
            $stmt->execute();
            setFlash('success', 'Đã cập nhật danh mục!');
        } else {
            $ck = $conn->prepare("SELECT id FROM categories WHERE slug = ?");
            $ck->bind_param("s", $slug);
            $ck->execute();
            if ($ck->get_result()->num_rows > 0)
                $slug .= '-' . time();

            $stmt = $conn->prepare("INSERT INTO categories (name, slug, description) VALUES (?,?,?)");
            $stmt->bind_param("sss", $name, $slug, $desc);
            $stmt->execute();
            setFlash('success', 'Đã thêm danh mục mới!');
        }
        redirect('categories.php');
    }
}

// Lấy data cho edit
$editCat = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->bind_param("i", $_GET['id']);
    $stmt->execute();
    $editCat = $stmt->get_result()->fetch_assoc();
    if (!$editCat) {
        setFlash('error', 'Không tìm thấy danh mục');
        redirect('categories.php');
    }
}

// Danh sách danh mục kèm số sản phẩm
$cats = $conn->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name
");

include '../includes/header.php';
?>
<div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <?php displayFlash(); ?>

        <?php if ($action === 'add' || $action === 'edit'): ?>
            <!-- FORM THÊM/SỬA -->
            <div class="admin-header">
                <h1 class="admin-page-title"><?= $action === 'edit' ? 'Sửa danh mục' : 'Thêm danh mục mới' ?></h1>
                <a href="categories.php" class="btn btn-secondary">← Quay lại</a>
            </div>
            <div class="data-table-wrap" style="padding:32px;max-width:600px">
                <form method="POST" action="categories.php">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editCat): ?>
                        <input type="hidden" name="id" value="<?= $editCat['id'] ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label class="form-label">Tên danh mục *</label>
                        <input type="text" name="name" class="form-control" required
                            value="<?= htmlspecialchars($editCat['name'] ?? '') ?>" placeholder="VD: Áo nam, Phụ kiện...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mô tả</label>
                        <textarea name="description" class="form-control" rows="3"
                            placeholder="Mô tả ngắn về danh mục..."><?= htmlspecialchars($editCat['description'] ?? '') ?></textarea>
                    </div>
                    <div style="display:flex;gap:12px;margin-top:8px">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <?= $action === 'edit' ? '✓ Lưu thay đổi' : '+ Thêm danh mục' ?>
                        </button>
                        <a href="categories.php" class="btn btn-secondary btn-lg">Hủy</a>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <!-- DANH SÁCH -->
            <div class="admin-header">
                <h1 class="admin-page-title">Quản lý danh mục</h1>
                <a href="categories.php?action=add" class="btn btn-primary">+ Thêm danh mục</a>
            </div>
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tên danh mục</th>
                            <th>Slug</th>
                            <th>Mô tả</th>
                            <th style="text-align:center">Số SP</th>
                            <th style="text-align:center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($cats && $cats->num_rows > 0):
                            while ($cat = $cats->fetch_assoc()): ?>
                                <tr>
                                    <td style="color:var(--text-muted);font-size:0.82rem">#<?= $cat['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                                    <td><code
                                            style="font-size:0.78rem;color:var(--primary)"><?= htmlspecialchars($cat['slug']) ?></code>
                                    </td>
                                    <td style="color:var(--text-muted);font-size:0.85rem;max-width:200px">
                                        <?= htmlspecialchars(mb_substr($cat['description'] ?? '', 0, 60)) ?>            <?= mb_strlen($cat['description'] ?? '') > 60 ? '...' : '' ?>
                                    </td>
                                    <td style="text-align:center">
                                        <a href="../shop.php?category=<?= $cat['slug'] ?>" target="_blank"
                                            style="color:var(--primary);font-weight:600"><?= $cat['product_count'] ?> SP</a>
                                    </td>
                                    <td style="text-align:center">
                                        <div style="display:flex;gap:8px;justify-content:center">
                                            <a href="categories.php?action=edit&id=<?= $cat['id'] ?>" class="btn btn-secondary"
                                                style="font-size:0.8rem;padding:6px 14px">✏️ Sửa</a>
                                            <a href="categories.php?action=delete&id=<?= $cat['id'] ?>" class="btn"
                                                style="font-size:0.8rem;padding:6px 14px;background:rgba(239,68,68,0.15);color:var(--error);border:1px solid rgba(239,68,68,0.25);text-decoration:none"
                                                onclick="return confirm('Xóa danh mục \" <?= addslashes($cat['name']) ?>\"?\nHành
                                                động này không thể hoàn tác!')">
                                                🗑 Xóa
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; else: ?>
                            <tr>
                                <td colspan="6" style="text-align:center;color:var(--text-muted);padding:40px">Chưa có danh mục
                                    nào</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php include '../includes/footer.php'; ?>