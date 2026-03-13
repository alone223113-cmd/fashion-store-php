<?php
$isAdmin = true;
$pageTitle = 'Quản lý sản phẩm';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();
requireAdmin();

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$msg = '';

// ============================================================
// HANDLE FORM SUBMISSIONS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add' || $action === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        $catId = (int) ($_POST['category_id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $salePrice = !empty($_POST['sale_price']) ? (float) $_POST['sale_price'] : null;
        $stock = (int) ($_POST['stock'] ?? 0);
        $sizes = sanitize($_POST['sizes'] ?? 'S,M,L,XL');
        $colors = sanitize($_POST['colors'] ?? 'Đen,Trắng');
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $slug = makeSlug($name);
        // Lấy tên ảnh từ hidden input (đã upload qua AJAX)
        $image = sanitize($_POST['image_filename'] ?? '');

        // Unique slug
        $slugCheck = $conn->prepare("SELECT id FROM products WHERE slug = ? AND id != ?");
        $slugCheck->bind_param("si", $slug, $id);
        $slugCheck->execute();
        if ($slugCheck->get_result()->num_rows > 0) {
            $slug .= '-' . time();
        }

        if ($id) {
            // Giữ ảnh cũ nếu không upload ảnh mới
            if (empty($image)) {
                $stmt = $conn->prepare("UPDATE products SET category_id=?, name=?, slug=?, description=?, price=?, sale_price=?, stock=?, sizes=?, colors=?, is_featured=? WHERE id=?");
                $stmt->bind_param("isssddissii", $catId, $name, $slug, $description, $price, $salePrice, $stock, $sizes, $colors, $isFeatured, $id);
            } else {
                $stmt = $conn->prepare("UPDATE products SET category_id=?, name=?, slug=?, description=?, price=?, sale_price=?, stock=?, sizes=?, colors=?, is_featured=?, image=? WHERE id=?");
                $stmt->bind_param("isssddissisi", $catId, $name, $slug, $description, $price, $salePrice, $stock, $sizes, $colors, $isFeatured, $image, $id);
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, sizes, colors, is_featured, image) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("isssddissis", $catId, $name, $slug, $description, $price, $salePrice, $stock, $sizes, $colors, $isFeatured, $image);
        }
        if ($stmt->execute()) {
            setFlash('success', $id ? 'Cập nhật sản phẩm thành công!' : 'Thêm sản phẩm thành công!');
        } else {
            setFlash('error', 'Lỗi: ' . $conn->error);
        }
        redirect('products.php');
    }
}

// Handle delete
if ($action === 'delete') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id) {
        // Xóa order_items liên quan trước (để tránh FK constraint)
        $del1 = $conn->prepare("DELETE FROM order_items WHERE product_id = ?");
        $del1->bind_param("i", $id);
        $del1->execute();

        // Xóa sản phẩm
        $del2 = $conn->prepare("DELETE FROM products WHERE id = ?");
        $del2->bind_param("i", $id);
        if ($del2->execute()) {
            setFlash('success', 'Đã xóa sản phẩm thành công!');
        } else {
            setFlash('error', 'Lỗi: ' . $conn->error);
        }
    }
    redirect('products.php');
}

// Fetch product for edit
$editProduct = null;
if ($action === 'edit') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editProduct = $stmt->get_result()->fetch_assoc();
}

// Fetch all categories
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

// Search / list products
$search = sanitize($_GET['q'] ?? '');
$catFilter = (int) ($_GET['cat'] ?? 0);
$where = ["p.is_active = 1"];
$params = [];
$types = "";
if ($search) {
    $where[] = "p.name LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}
if ($catFilter) {
    $where[] = "p.category_id = ?";
    $params[] = $catFilter;
    $types .= "i";
}
$whereStr = "WHERE " . implode(' AND ', $where);
$sql = "SELECT p.*, c.name as cat_name FROM products p JOIN categories c ON p.category_id=c.id $whereStr ORDER BY p.created_at DESC";
$stmt = $conn->prepare($sql);
if ($types)
    $stmt->bind_param($types, ...$params);
$stmt->execute();
$products = $stmt->get_result();

$emojis = ['ao-nam' => '👔', 'quan-nam' => '👖', 'ao-nu' => '👗', 'quan-nu' => '🩱', 'phu-kien' => '👜'];

include '../includes/header.php';
?>
<div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    <main class="admin-content">
        <?php displayFlash(); ?>

        <?php if ($action === 'add' || $action === 'edit'): ?>
            <!-- ADD / EDIT FORM -->
            <div class="admin-header">
                <h1 class="admin-page-title">
                    <?= $action === 'edit' ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới' ?>
                </h1>
                <a href="products.php" class="btn btn-secondary">← Quay lại</a>
            </div>
            <div class="data-table-wrap" style="padding:32px;max-width:800px">
                <form method="POST"
                    action="products.php?action=<?= $action ?><?= $editProduct ? '&id=' . $editProduct['id'] : '' ?>">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editProduct): ?><input type="hidden" name="id" value="<?= $editProduct['id'] ?>">
                    <?php endif; ?>
                    <div class="form-row">
                        <div class="form-group" style="grid-column:span 2">
                            <label class="form-label">Tên sản phẩm *</label>
                            <input type="text" name="name" class="form-control" required
                                value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>" placeholder="Áo thun nam basic">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Danh mục *</label>
                            <select name="category_id" class="form-control" required>
                                <option value="">Chọn danh mục</option>
                                <?php $categories->data_seek(0);
                                while ($cat = $categories->fetch_assoc()): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($editProduct['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Số lượng tồn kho</label>
                            <input type="number" name="stock" class="form-control" value="<?= $editProduct['stock'] ?? 0 ?>"
                                min="0">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Giá gốc (đ) *</label>
                            <input type="number" name="price" class="form-control" required
                                value="<?= $editProduct['price'] ?? '' ?>" min="0" step="1000" placeholder="350000">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Giá khuyến mãi (đ)</label>
                            <input type="number" name="sale_price" class="form-control"
                                value="<?= $editProduct['sale_price'] ?? '' ?>" min="0" step="1000"
                                placeholder="Để trống nếu không giảm giá">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Các size (phân cách bằng dấu phẩy)</label>
                            <input type="text" name="sizes" class="form-control"
                                value="<?= htmlspecialchars($editProduct['sizes'] ?? 'S,M,L,XL') ?>" placeholder="S,M,L,XL">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Màu sắc (phân cách bằng dấu phẩy)</label>
                            <input type="text" name="colors" class="form-control"
                                value="<?= htmlspecialchars($editProduct['colors'] ?? 'Đen,Trắng') ?>"
                                placeholder="Đen,Trắng,Xám">
                        </div>

                        <!-- ====== ẢNH SẢN PHẨM ====== -->
                        <div class="form-group" style="grid-column:span 2">
                            <label class="form-label">Hình ảnh sản phẩm</label>
                            <input type="hidden" name="image_filename" id="image_filename"
                                value="<?= htmlspecialchars($editProduct['image'] ?? '') ?>">

                            <?php if (!empty($editProduct['image'])): ?>
                                <div id="current-image-wrap"
                                    style="margin-bottom:12px;display:flex;align-items:center;gap:12px">
                                    <img src="../assets/images/products/<?= htmlspecialchars($editProduct['image']) ?>"
                                        style="width:80px;height:80px;object-fit:cover;border-radius:10px;border:1px solid var(--border)"
                                        onerror="this.style.display='none'">
                                    <div>
                                        <div style="font-size:0.85rem;color:var(--text-muted);margin-bottom:6px">Ảnh hiện tại
                                        </div>
                                        <button type="button" onclick="removeCurrentImage()"
                                            style="font-size:0.8rem;color:var(--error);background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);padding:4px 12px;border-radius:6px;cursor:pointer">
                                            ✕ Xóa ảnh
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div id="upload-area" onclick="document.getElementById('image-file').click()"
                                style="border:2px dashed var(--border);border-radius:12px;padding:32px;text-align:center;cursor:pointer;transition:border-color 0.2s;background:var(--dark-3)">
                                <input type="file" id="image-file" accept="image/*" style="display:none">
                                <div id="upload-placeholder">
                                    <div style="font-size:2.5rem;margin-bottom:10px">📷</div>
                                    <div style="font-weight:600;margin-bottom:4px">Click hoặc kéo thả ảnh vào đây</div>
                                    <div style="font-size:0.82rem;color:var(--text-muted)">JPG, PNG, WEBP • Tối đa 5MB</div>
                                </div>
                                <div id="upload-preview" style="display:none">
                                    <img id="preview-img" style="max-height:200px;border-radius:10px;margin-bottom:8px">
                                    <div id="preview-name" style="font-size:0.82rem;color:var(--text-muted)"></div>
                                    <button type="button" id="remove-new-img"
                                        style="margin-top:8px;font-size:0.8rem;color:var(--error);background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);padding:4px 12px;border-radius:6px;cursor:pointer">
                                        ✕ Chọn ảnh khác
                                    </button>
                                </div>
                            </div>
                            <div id="upload-status" style="margin-top:8px;font-size:0.84rem"></div>
                        </div>
                        <!-- ====== END ẢNH SẢN PHẨM ====== -->

                        <div class="form-group" style="grid-column:span 2">
                            <label class="form-label">Mô tả sản phẩm</label>
                            <textarea name="description" class="form-control" rows="4"
                                placeholder="Mô tả chi tiết về sản phẩm..."><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer;margin-bottom:24px">
                        <input type="checkbox" name="is_featured" <?= ($editProduct['is_featured'] ?? 0) ? 'checked' : '' ?>
                            style="accent-color:var(--primary);width:18px;height:18px">
                        <span style="font-weight:600">Sản phẩm nổi bật (hiển thị trên trang chủ)</span>
                    </label>
                    <div style="display:flex;gap:12px">
                        <button type="submit" class="btn btn-primary btn-lg" id="submit-btn">
                            <?= $action === 'edit' ? '✓ Lưu thay đổi' : '+ Thêm sản phẩm' ?>
                        </button>
                        <a href="products.php" class="btn btn-secondary btn-lg">Hủy</a>
                    </div>
                </form>
            </div>

            <script>
                (function () {
                    const uploadArea = document.getElementById('upload-area');
                    const fileInput = document.getElementById('image-file');
                    const placeholder = document.getElementById('upload-placeholder');
                    const preview = document.getElementById('upload-preview');
                    const previewImg = document.getElementById('preview-img');
                    const previewName = document.getElementById('preview-name');
                    const statusEl = document.getElementById('upload-status');
                    const hiddenInput = document.getElementById('image_filename');
                    const submitBtn = document.getElementById('submit-btn');
                    const originalFn = hiddenInput.value;

                    // Hover effect
                    uploadArea.addEventListener('dragover', e => { e.preventDefault(); uploadArea.style.borderColor = 'var(--primary)'; uploadArea.style.background = 'rgba(200,151,58,0.05)'; });
                    uploadArea.addEventListener('dragleave', () => { uploadArea.style.borderColor = 'var(--border)'; uploadArea.style.background = 'var(--dark-3)'; });
                    uploadArea.addEventListener('drop', e => {
                        e.preventDefault();
                        uploadArea.style.borderColor = 'var(--border)';
                        uploadArea.style.background = 'var(--dark-3)';
                        if (e.dataTransfer.files[0]) handleFile(e.dataTransfer.files[0]);
                    });
                    fileInput.addEventListener('change', () => { if (fileInput.files[0]) handleFile(fileInput.files[0]); });

                    document.getElementById('remove-new-img').addEventListener('click', e => {
                        e.stopPropagation();
                        placeholder.style.display = '';
                        preview.style.display = 'none';
                        fileInput.value = '';
                        hiddenInput.value = originalFn;
                        statusEl.textContent = '';
                    });

                    function handleFile(file) {
                        if (!file.type.startsWith('image/')) {
                            statusEl.innerHTML = '<span style="color:var(--error)">⚠ Chỉ chấp nhận file ảnh (JPG, PNG, WEBP)</span>';
                            return;
                        }
                        if (file.size > 5 * 1024 * 1024) {
                            statusEl.innerHTML = '<span style="color:var(--error)">⚠ File quá lớn. Tối đa 5MB</span>';
                            return;
                        }
                        // Preview ngay
                        const reader = new FileReader();
                        reader.onload = e => { previewImg.src = e.target.result; };
                        reader.readAsDataURL(file);
                        previewName.textContent = file.name + ' (' + (file.size / 1024).toFixed(0) + ' KB)';
                        placeholder.style.display = 'none';
                        preview.style.display = '';

                        // Upload AJAX
                        statusEl.innerHTML = '<span style="color:var(--primary)">⏳ Đang tải lên...</span>';
                        submitBtn.disabled = true;

                        const fd = new FormData();
                        fd.append('image', file);
                        if (originalFn) fd.append('old_image', originalFn);

                        fetch('../handlers/upload_handler.php', { method: 'POST', body: fd })
                            .then(r => r.json())
                            .then(data => {
                                if (data.success) {
                                    hiddenInput.value = data.filename;
                                    statusEl.innerHTML = '<span style="color:var(--success)">✓ Tải ảnh thành công!</span>';
                                } else {
                                    statusEl.innerHTML = '<span style="color:var(--error)">⚠ ' + data.error + '</span>';
                                    placeholder.style.display = '';
                                    preview.style.display = 'none';
                                }
                                submitBtn.disabled = false;
                            })
                            .catch(() => {
                                statusEl.innerHTML = '<span style="color:var(--error)">⚠ Lỗi kết nối khi upload</span>';
                                submitBtn.disabled = false;
                            });
                    }

                    window.removeCurrentImage = function () {
                        document.getElementById('current-image-wrap').style.display = 'none';
                        hiddenInput.value = '';
                    };
                })();
            </script>


        <?php else: ?>
            <!-- PRODUCT LIST -->
            <div class="admin-header">
                <h1 class="admin-page-title">Quản lý sản phẩm</h1>
                <a href="products.php?action=add" class="btn btn-primary">+ Thêm sản phẩm</a>
            </div>
            <div class="data-table-wrap">
                <div class="data-table-header" style="flex-wrap:wrap;gap:12px">
                    <form action="products.php" method="GET" style="display:flex;gap:8px;flex:1">
                        <input type="text" name="q" class="form-control" placeholder="Tìm sản phẩm..."
                            value="<?= htmlspecialchars($search) ?>" style="max-width:280px">
                        <select name="cat" class="form-control" style="width:auto" onchange="this.form.submit()">
                            <option value="">Tất cả danh mục</option>
                            <?php $categories->data_seek(0);
                            while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>" <?= $catFilter === $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Tìm</button>
                        <?php if ($search || $catFilter): ?><a href="products.php" class="btn btn-secondary btn-sm">Xóa
                                lọc</a>
                        <?php endif; ?>
                    </form>
                    <span style="font-size:0.85rem;color:var(--text-muted)">
                        <?= $products->num_rows ?> sản phẩm
                    </span>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th>Danh mục</th>
                            <th>Giá</th>
                            <th>Kho</th>
                            <th>Nổi bật</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($products->num_rows === 0): ?>
                            <tr>
                                <td colspan="6" style="text-align:center;padding:40px;color:var(--text-muted)">Không tìm thấy
                                    sản phẩm</td>
                            </tr>
                        <?php endif; ?>
                        <?php while ($p = $products->fetch_assoc()):
                            $catSlug = $conn->query("SELECT slug FROM categories WHERE id={$p['category_id']}")->fetch_assoc()['slug'] ?? '';
                            $emoji = $emojis[$catSlug] ?? '🛍️';
                            ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px">
                                        <div
                                            style="width:44px;height:44px;background:var(--dark-3);border-radius:10px;overflow:hidden;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0">
                                            <?php if (!empty($p['image']) && file_exists(__DIR__ . '/../assets/images/products/' . $p['image'])): ?>
                                                <img src="../assets/images/products/<?= htmlspecialchars($p['image']) ?>"
                                                    style="width:100%;height:100%;object-fit:cover" alt="">
                                            <?php else: ?>
                                                <?= $emoji ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div style="font-weight:600;margin-bottom:2px">
                                                <?= htmlspecialchars($p['name']) ?>
                                            </div>
                                            <div style="font-size:0.76rem;color:var(--text-muted)">ID:
                                                <?= $p['id'] ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?= htmlspecialchars($p['cat_name']) ?>
                                </td>
                                <td>
                                    <div class="text-primary" style="font-weight:700">
                                        <?= formatPrice($p['sale_price'] ?: $p['price']) ?>
                                    </div>
                                    <?php if ($p['sale_price']): ?>
                                        <div style="font-size:0.75rem;color:var(--text-muted);text-decoration:line-through">
                                            <?= formatPrice($p['price']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="<?= $p['stock'] < 5 ? 'color:var(--error)' : '' ?>;font-weight:600">
                                        <?= $p['stock'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($p['is_featured']): ?>
                                        <span class="badge badge-active">⭐ Hot</span>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);font-size:0.82rem">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display:flex;gap:8px">
                                        <a href="products.php?action=edit&id=<?= $p['id'] ?>"
                                            class="btn btn-sm btn-secondary">Sửa</a>
                                        <button type="button" class="btn btn-sm btn-danger"
                                            onclick="if(confirm('Xóa sản phẩm \'<?= addslashes(htmlspecialchars($p['name'])) ?>\'?')) { window.location.href='products.php?action=delete&id=<?= $p['id'] ?>'; }">
                                            Xóa
                                        </button>
                                    </div>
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