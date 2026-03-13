<?php
$pageTitle = 'Cửa hàng';
$currentPage = 'shop.php';
require_once 'config/config.php';
require_once 'config/database.php';
$conn = getConnection();

// Filters
$category = sanitize($_GET['category'] ?? '');
$q = sanitize($_GET['q'] ?? '');
$minPrice = (float) ($_GET['min_price'] ?? 0);
$maxPrice = (float) ($_GET['max_price'] ?? 2000000);
$sort = sanitize($_GET['sort'] ?? 'newest');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Build query
$where = ["p.is_active = 1"];
$params = [];
$types = "";

if ($category) {
    $where[] = "c.slug = ?";
    $params[] = $category;
    $types .= "s";
}
if ($q) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $types .= "ss";
}
if ($minPrice > 0) {
    $where[] = "COALESCE(p.sale_price, p.price) >= ?";
    $params[] = $minPrice;
    $types .= "d";
}
if ($maxPrice < 2000000) {
    $where[] = "COALESCE(p.sale_price, p.price) <= ?";
    $params[] = $maxPrice;
    $types .= "d";
}
if (isset($_GET['sale'])) {
    $where[] = "p.sale_price IS NOT NULL";
}

$whereStr = implode(' AND ', $where);

$orderBy = match ($sort) {
    'price_asc' => "COALESCE(p.sale_price, p.price) ASC",
    'price_desc' => "COALESCE(p.sale_price, p.price) DESC",
    'name_asc' => "p.name ASC",
    default => "p.created_at DESC"
};

// Count
$countSql = "SELECT COUNT(*) as total FROM products p JOIN categories c ON p.category_id=c.id WHERE $whereStr";
$totalProducts = 0;
$totalPages = 1;
$countStmt = $conn->prepare($countSql);
if ($countStmt) {
    if ($types)
        $countStmt->bind_param($types, ...$params);
    $countStmt->execute();
    $totalProducts = $countStmt->get_result()->fetch_assoc()['total'] ?? 0;
    $totalPages = ceil($totalProducts / $perPage) ?: 1;
}

// Products
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug
        FROM products p JOIN categories c ON p.category_id=c.id
        WHERE $whereStr ORDER BY $orderBy LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$products = null;
if ($stmt) {
    $newParams = $params;
    $newParams[] = $perPage;
    $newParams[] = $offset;
    $newTypes = $types . "ii";
    $stmt->bind_param($newTypes, ...$newParams);
    $stmt->execute();
    $products = $stmt->get_result();
}

// Categories for sidebar
$cats = $conn->query("SELECT c.*, COUNT(p.id) as product_count
    FROM categories c LEFT JOIN products p ON c.id = p.category_id AND p.is_active=1
    GROUP BY c.id ORDER BY c.id") ?: false;

// Current category name
$currentCatName = '';
if ($category) {
    $catRes = $conn->query("SELECT name FROM categories WHERE slug = '" . $conn->real_escape_string($category) . "'");
    $catRow = $catRes ? $catRes->fetch_assoc() : null;
    $currentCatName = $catRow['name'] ?? '';
}

include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="page-header">
    <div class="container">
        <h1 class="page-header-title">
            <?= $q ? "Kết quả tìm kiếm: \"" . htmlspecialchars($q) . "\"" : ($currentCatName ?: 'Tất cả sản phẩm') ?>
        </h1>
        <div class="breadcrumb">
            <a href="index.php">Trang chủ</a> <span>›</span>
            <span>Cửa hàng</span>
            <?php if ($currentCatName): ?><span>›</span><span>
                    <?= htmlspecialchars($currentCatName) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
</div>

<section class="section">
    <div class="container">
        <?php displayFlash(); ?>
        <div class="shop-layout">

            <!-- Sidebar -->
            <aside class="shop-sidebar">
                <!-- Categories -->
                <div class="sidebar-section">
                    <div class="sidebar-title">Danh mục</div>
                    <div>
                        <a href="shop.php<?= $q ? '?q=' . urlencode($q) : '' ?>"
                            class="sidebar-category-link <?= !$category ? 'active' : '' ?>">
                            <span>Tất cả</span>
                            <span class="sidebar-category-count">
                                <?= $totalProducts ?>
                            </span>
                        </a>
                        <?php if ($cats):
                            while ($cat = $cats->fetch_assoc()): ?>
                                <a href="shop.php?category=<?= $cat['slug'] ?><?= $q ? '&q=' . urlencode($q) : '' ?>"
                                    class="sidebar-category-link <?= $category === $cat['slug'] ? 'active' : '' ?>">
                                    <span>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </span>
                                    <span class="sidebar-category-count">
                                        <?= $cat['product_count'] ?>
                                    </span>
                                </a>
                            <?php endwhile; endif; ?>
                    </div>
                </div>

                <!-- Price Range -->
                <div class="sidebar-section">
                    <div class="sidebar-title">Khoảng giá</div>
                    <form action="shop.php" method="GET" id="price-filter">
                        <?php if ($category): ?><input type="hidden" name="category"
                                value="<?= htmlspecialchars($category) ?>">
                        <?php endif; ?>
                        <?php if ($q): ?><input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
                        <?php endif; ?>
                        <div style="display:flex;flex-direction:column;gap:10px">
                            <div style="display:flex;gap:8px">
                                <input type="number" name="min_price" class="form-control" placeholder="Từ"
                                    value="<?= $minPrice > 0 ? $minPrice : '' ?>"
                                    style="font-size:0.82rem;padding:8px 10px">
                                <input type="number" name="max_price" class="form-control" placeholder="Đến"
                                    value="<?= $maxPrice < 2000000 ? $maxPrice : '' ?>"
                                    style="font-size:0.82rem;padding:8px 10px">
                            </div>
                            <button type="submit" class="btn btn-secondary btn-sm" style="width:100%">Áp dụng</button>
                        </div>
                    </form>
                </div>

                <!-- Sale filter -->
                <div class="sidebar-section">
                    <div class="sidebar-title">Bộ lọc</div>
                    <a href="shop.php?sale=1<?= $category ? '&category=' . $category : '' ?>"
                        class="sidebar-category-link <?= isset($_GET['sale']) ? 'active' : '' ?>">
                        <span>🔥 Đang giảm giá</span>
                    </a>
                </div>
            </aside>

            <!-- Products -->
            <div>
                <!-- Toolbar -->
                <div
                    style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px">
                    <div style="font-size:0.9rem;color:var(--text-muted)">
                        Hiển thị <strong style="color:var(--text)">
                            <?= $totalProducts ?>
                        </strong> sản phẩm
                    </div>
                    <form action="shop.php" method="GET" style="display:flex;align-items:center;gap:8px">
                        <?php if ($category): ?><input type="hidden" name="category"
                                value="<?= htmlspecialchars($category) ?>">
                        <?php endif; ?>
                        <?php if ($q): ?><input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
                        <?php endif; ?>
                        <label style="font-size:0.85rem;color:var(--text-muted)">Sắp xếp:</label>
                        <select name="sort" class="form-control"
                            style="width:auto;padding:8px 32px 8px 12px;font-size:0.85rem"
                            onchange="this.form.submit()">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá tăng dần</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá giảm dần
                            </option>
                            <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên A-Z</option>
                        </select>
                    </form>
                </div>

                <?php if (!$products || $products->num_rows === 0): ?>
                    <div class="empty-state">
                        <span class="empty-state-icon">🔍</span>
                        <div class="empty-state-title">Không tìm thấy sản phẩm</div>
                        <p class="empty-state-desc">Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm</p>
                        <a href="shop.php" class="btn btn-primary">Xem tất cả sản phẩm</a>
                    </div>
                <?php else: ?>
                    <div class="product-grid">
                        <?php while ($p = $products->fetch_assoc()): ?>
                            <?php include 'includes/product_card.php'; ?>
                        <?php endwhile; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>"
                                    class="page-item">‹</a>
                            <?php endif; ?>
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
                                    class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            <?php if ($page < $totalPages): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>"
                                    class="page-item">›</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>