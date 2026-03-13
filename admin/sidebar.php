<?php
// admin/sidebar.php — Admin Navigation Sidebar
$currentFile = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <div class="admin-sidebar-logo">
        LUXE <span style="font-size:0.9rem;font-weight:400;color:var(--text-muted)">Admin</span>
    </div>

    <div class="admin-sidebar-label">Tổng quan</div>
    <a href="index.php" class="admin-nav-link <?= $currentFile === 'index.php' ? 'active' : '' ?>">
        <span>📊</span> Dashboard
    </a>

    <div class="admin-sidebar-label">Quản lý</div>
    <a href="products.php" class="admin-nav-link <?= $currentFile === 'products.php' ? 'active' : '' ?>">
        <span>🛍️</span> Sản phẩm
    </a>
    <a href="categories.php" class="admin-nav-link <?= $currentFile === 'categories.php' ? 'active' : '' ?>">
        <span>📂</span> Danh mục
    </a>
    <a href="orders.php" class="admin-nav-link <?= $currentFile === 'orders.php' ? 'active' : '' ?>">
        <span>📦</span> Đơn hàng
    </a>
    <a href="users.php" class="admin-nav-link <?= $currentFile === 'users.php' ? 'active' : '' ?>">
        <span>👥</span> Người dùng
    </a>
    <a href="reviews.php" class="admin-nav-link <?= $currentFile === 'reviews.php' ? 'active' : '' ?>">
        <span>⭐</span> Đánh giá
    </a>


    <div style="margin-top:auto;padding:16px 8px;border-top:1px solid var(--border)">
        <div style="padding:12px 20px;font-size:0.84rem;color:var(--text-muted);margin-bottom:6px">
            <div style="font-weight:600;color:var(--text);margin-bottom:2px">
                <?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?>
            </div>
            <div style="font-size:0.74rem">Administrator</div>
        </div>
        <a href="../index.php" class="admin-nav-link">
            <span>🏠</span> Xem trang web
        </a>
        <a href="../handlers/auth_handler.php?action=logout" class="admin-nav-link"
            style="color:var(--error) !important;">
            <span>🚪</span> Đăng xuất
        </a>
    </div>
</aside>