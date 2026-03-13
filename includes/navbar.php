<?php
// includes/navbar.php
// Expects: $conn, $cartCount, $currentPage (string for active link)
$prefix = isset($isAdmin) ? '../' : '';
$navLinks = [
    'index.php' => 'Trang chủ',
    'shop.php' => 'Cửa hàng',
];
?>
<nav class="navbar">
    <div class="navbar-inner">
        <a href="<?= $prefix ?>index.php" class="navbar-logo">
            <?= SITE_NAME ?>
        </a>

        <div class="navbar-links">
            <?php foreach ($navLinks as $href => $label): ?>
                <a href="<?= $prefix . $href ?>"
                    class="<?= (isset($currentPage) && $currentPage === $href) ? 'active' : '' ?>">
                    <?= $label ?>
                </a>
            <?php endforeach; ?>
            <?php if (isAdmin()): ?>
                <a href="<?= $prefix ?>admin/index.php" style="color: var(--primary);">⚙ Admin</a>
            <?php endif; ?>
        </div>

        <!-- Search -->
        <form class="nav-search" action="<?= $prefix ?>shop.php" method="GET">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                style="color:var(--text-muted);flex-shrink:0">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input type="text" name="q" placeholder="Tìm kiếm sản phẩm..."
                value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
        </form>

        <div class="navbar-actions">
            <?php if (!isAdmin()): ?>
                <a href="<?= $prefix ?>cart.php" class="nav-cart-btn" title="Giỏ hàng">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" />
                        <line x1="3" y1="6" x2="21" y2="6" />
                        <path d="M16 10a4 4 0 01-8 0" />
                    </svg>
                    <?php if ($cartCount > 0): ?>
                        <span class="cart-badge" id="cart-badge">
                            <?= $cartCount ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>


            <!-- User -->
            <?php if (isLoggedIn()): ?>
                <div class="nav-user-dropdown">
                    <div class="nav-user-btn">
                        <div class="nav-avatar">
                            <?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)) ?>
                        </div>
                        <span>
                            <?= htmlspecialchars(explode(' ', $_SESSION['user_name'] ?? 'User')[0]) ?>
                        </span>
                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5"
                            viewBox="0 0 24 24">
                            <polyline points="6,9 12,15 18,9" />
                        </svg>
                    </div>
                    <div class="dropdown-menu">
                        <?php if (!isAdmin()): ?>
                            <a href="<?= $prefix ?>orders.php">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2" />
                                    <rect x="9" y="3" width="6" height="4" rx="1" />
                                </svg>
                                Đơn hàng của tôi
                            </a>
                        <?php endif; ?>
                        <?php if (isAdmin()): ?>
                            <div class="dropdown-divider"></div>
                            <a href="<?= $prefix ?>admin/index.php">
                                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path d="M12 20h9" />
                                    <path d="M16.5 3.5l4 4L7 21H3v-4L16.5 3.5z" />
                                </svg>
                                Quản trị
                            </a>
                        <?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <a href="<?= $prefix ?>handlers/auth_handler.php?action=logout"
                            style="color: var(--error) !important;">
                            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4" />
                                <polyline points="16,17 21,12 16,7" />
                                <line x1="21" y1="12" x2="9" y2="12" />
                            </svg>
                            Đăng xuất
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= $prefix ?>login.php" class="btn-nav-login">Đăng nhập</a>
            <?php endif; ?>
        </div>
    </div>
</nav>