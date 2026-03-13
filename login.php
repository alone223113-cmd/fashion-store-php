<?php
$pageTitle = 'Đăng nhập';
require_once 'config/config.php';
if (isLoggedIn())
    redirect('index.php');
include 'includes/header.php';
?>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <?= SITE_NAME ?>
        </div>
        <div class="auth-title">Chào mừng trở lại!</div>
        <div class="auth-subtitle">Đăng nhập để tiếp tục mua sắm</div>

        <?php displayFlash(); ?>

        <form action="handlers/auth_handler.php" method="POST">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required placeholder="email@example.com"
                    autocomplete="email">
            </div>
            <div class="form-group">
                <label class="form-label">Mật khẩu</label>
                <input type="password" name="password" class="form-control" required placeholder="••••••••"
                    autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">Đăng nhập</button>
            <div style="text-align:right;margin-top:10px">
                <a href="forgot_password.php" style="font-size:0.85rem;color:var(--text-muted)">Quên mật khẩu?</a>
            </div>
        </form>

        <div style="text-align:center;margin-top:20px;font-size:0.9rem;color:var(--text-muted)">
            Chưa có tài khoản? <a href="register.php" style="color:var(--primary);font-weight:600">Đăng ký ngay</a>
        </div>



    </div>
</div>
</body>

</html>