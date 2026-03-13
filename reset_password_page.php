<?php
// reset_password_page.php
$pageTitle = 'Đặt lại mật khẩu';
require_once 'config/config.php';
require_once 'config/database.php';
$conn = getConnection();

if (isLoggedIn())
    redirect('index.php');

$token = sanitize($_GET['token'] ?? '');
$valid = false;
$tokenRow = null;

if ($token) {
    // Create table if not exists
    $conn->query("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $tokenRow = $stmt->get_result()->fetch_assoc();
    $valid = (bool) $tokenRow;
}

include 'includes/header.php';
?>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <?= SITE_NAME ?>
        </div>

        <?php if (!$token || !$valid): ?>
            <div class="auth-title">Link không hợp lệ</div>
            <div class="auth-subtitle" style="color:var(--error)">
                Link đặt lại mật khẩu không hợp lệ hoặc đã hết hạn (15 phút).
            </div>
            <a href="forgot_password.php" class="btn btn-primary btn-block btn-lg" style="margin-top:20px">
                Yêu cầu link mới
            </a>
        <?php else: ?>
            <div class="auth-title">Đặt lại mật khẩu</div>
            <div class="auth-subtitle">Nhập mật khẩu mới cho <strong>
                    <?= htmlspecialchars($tokenRow['email']) ?>
                </strong></div>

            <?php displayFlash(); ?>

            <form action="handlers/auth_handler.php" method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <div class="form-group">
                    <label class="form-label">Mật khẩu mới *</label>
                    <input type="password" name="password" class="form-control" required placeholder="Tối thiểu 6 ký tự"
                        minlength="6">
                </div>
                <div class="form-group">
                    <label class="form-label">Xác nhận mật khẩu *</label>
                    <input type="password" name="confirm_password" class="form-control" required
                        placeholder="Nhập lại mật khẩu mới">
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">
                    ✓ Đặt lại mật khẩu
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>

</html>