<?php
$pageTitle = 'Đăng ký';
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
        <div class="auth-title">Tạo tài khoản mới</div>
        <div class="auth-subtitle">Tham gia cộng đồng thời trang
            <?= SITE_NAME ?>
        </div>

        <?php displayFlash(); ?>

        <form action="handlers/auth_handler.php" method="POST">
            <input type="hidden" name="action" value="register">
            <div class="form-group">
                <label class="form-label">Họ và tên *</label>
                <input type="text" name="name" class="form-control" required placeholder="Nguyễn Văn A">
            </div>
            <div class="form-group">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-control" required placeholder="email@example.com">
            </div>
            <div class="form-group">
                <label class="form-label">Số điện thoại</label>
                <input type="tel" name="phone" class="form-control" placeholder="0900 000 000">
            </div>
            <div class="form-group">
                <label class="form-label">Mật khẩu *</label>
                <input type="password" name="password" class="form-control" required placeholder="Tối thiểu 6 ký tự"
                    minlength="6">
            </div>
            <div class="form-group">
                <label class="form-label">Xác nhận mật khẩu *</label>
                <input type="password" name="confirm_password" class="form-control" required
                    placeholder="Nhập lại mật khẩu">
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">Đăng ký</button>
        </form>

        <div style="text-align:center;margin-top:20px;font-size:0.9rem;color:var(--text-muted)">
            Đã có tài khoản? <a href="login.php" style="color:var(--primary);font-weight:600">Đăng nhập</a>
        </div>
    </div>
</div>
</body>

</html>