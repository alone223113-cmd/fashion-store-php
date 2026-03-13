<?php
// forgot_password.php
$pageTitle = 'Quên mật khẩu';
require_once 'config/config.php';
if (isLoggedIn()) redirect('index.php');
include 'includes/header.php';

$resetLink  = $_SESSION['reset_link'] ?? null;
$resetEmail = $_SESSION['reset_email'] ?? null;
unset($_SESSION['reset_link'], $_SESSION['reset_email']);
?>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo"><?= SITE_NAME ?></div>

        <?php if ($resetLink): ?>
            <!-- Hiển thị link reset (thay thế cho email) -->
            <div class="auth-title" style="color:var(--success)">✅ Link đã tạo!</div>
            <div class="auth-subtitle" style="margin-bottom:16px">
                Link đặt lại mật khẩu cho <strong><?= htmlspecialchars($resetEmail) ?></strong>:
            </div>
            <div style="padding:14px;background:rgba(74,222,128,0.08);border:1px solid rgba(74,222,128,0.25);border-radius:12px;word-break:break-all;font-size:0.8rem;margin-bottom:16px">
                <a href="<?= htmlspecialchars($resetLink) ?>" style="color:var(--primary)">
                    <?= htmlspecialchars($resetLink) ?>
                </a>
            </div>
            <p style="font-size:0.82rem;color:var(--text-muted);margin-bottom:20px">
                ⏱ Link hết hạn sau <strong>15 phút</strong>
            </p>
            <a href="<?= htmlspecialchars($resetLink) ?>" class="btn btn-primary btn-block btn-lg">
                → Đặt lại mật khẩu ngay
            </a>

        <?php else: ?>
            <div class="auth-title">Quên mật khẩu?</div>
            <div class="auth-subtitle">Nhập email tài khoản — hệ thống sẽ tạo link đặt lại mật khẩu</div>

            <?php displayFlash(); ?>

            <form action="handlers/auth_handler.php" method="POST">
                <input type="hidden" name="action" value="forgot_password">
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required
                        placeholder="email@example.com" autocomplete="email">
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">
                    Tạo link đặt lại mật khẩu
                </button>
            </form>
        <?php endif; ?>

        <div style="text-align:center;margin-top:20px;font-size:0.9rem;color:var(--text-muted)">
            Nhớ mật khẩu rồi? <a href="login.php" style="color:var(--primary);font-weight:600">Đăng nhập</a>
        </div>
    </div>
</div>
</body>
</html>