<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ============================================================
// LOGIN
// ============================================================
if ($action === 'login') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        setFlash('error', 'Vui lòng điền đầy đủ thông tin');
        redirect('../login.php');
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role'] = $user['role'];

        setFlash('success', 'Đăng nhập thành công! Chào mừng ' . $user['name']);

        // Admin → trang quản lý, Khách hàng → trang chủ (hoặc redirect đã lưu)
        if ($user['role'] === 'admin') {
            redirect('../admin/index.php');
        }

        $redirect = $_SESSION['redirect_after_login'] ?? '../index.php';
        unset($_SESSION['redirect_after_login']);
        redirect($redirect);
    } else {
        setFlash('error', 'Email hoặc mật khẩu không chính xác');
        redirect('../login.php');
    }
}

// ============================================================
// REGISTER
// ============================================================
if ($action === 'register') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$name || !$email || !$password) {
        setFlash('error', 'Vui lòng điền đầy đủ thông tin bắt buộc');
        redirect('../register.php');
    }

    if (strlen($password) < 6) {
        setFlash('error', 'Mật khẩu phải có ít nhất 6 ký tự');
        redirect('../register.php');
    }

    if ($password !== $confirm) {
        setFlash('error', 'Mật khẩu xác nhận không khớp');
        redirect('../register.php');
    }

    // Check email exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        setFlash('error', 'Email này đã được đăng ký. Vui lòng sử dụng email khác');
        redirect('../register.php');
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $insert = $conn->prepare("INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)");
    $insert->bind_param("ssss", $name, $email, $hashed, $phone);

    if ($insert->execute()) {
        $uid = $conn->insert_id;
        $_SESSION['user_id'] = $uid;
        $_SESSION['user_name'] = $name;
        $_SESSION['role'] = 'customer';
        setFlash('success', 'Đăng ký thành công! Chào mừng ' . $name . ' đến với ' . SITE_NAME);
        redirect('../index.php');
    } else {
        setFlash('error', 'Đã xảy ra lỗi. Vui lòng thử lại');
        redirect('../register.php');
    }
}

// ============================================================
// LOGOUT
// ============================================================
if ($action === 'logout') {
    session_destroy();
    redirect('../index.php');
}

// ============================================================
// FORGOT PASSWORD — tạo token & hiển thị link
// ============================================================
if ($action === 'forgot_password') {
    $email = sanitize($_POST['email'] ?? '');
    if (!$email) {
        setFlash('error', 'Vui lòng nhập email');
        redirect('../forgot_password.php');
    }

    // Ensure table exists
    $conn->query("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(255) NOT NULL,
        token VARCHAR(64) NOT NULL UNIQUE, expires_at DATETIME NOT NULL,
        used TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Check email exists (don't reveal if it doesn't)
    $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND is_active = 1 AND role = 'customer'");
    $check->bind_param("s", $email);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;

    if ($exists) {
        // Xóa token cũ của email này
        $del = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $del->bind_param("s", $email);
        $del->execute();

        // Tạo token mới, hết hạn sau 15 phút
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 15 * 60);
        $ins = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?,?,?)");
        $ins->bind_param("sss", $email, $token, $expires);
        $ins->execute();

        // Hiển thị link trực tiếp (không có email server)
        $link = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']
            . dirname($_SERVER['REQUEST_URI'], 2) . '/reset_password_page.php?token=' . $token;

        $_SESSION['reset_link'] = $link;
        $_SESSION['reset_email'] = $email;
    }

    // Luôn redirect về forgot_password.php (bảo mật — không lộ email có tồn tại không)
    redirect('../forgot_password.php');
}

// ============================================================
// RESET PASSWORD — đặt mật khẩu mới với token
// ============================================================
if ($action === 'reset_password') {
    $token = sanitize($_POST['token'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$token)
        redirect('../forgot_password.php');

    if (strlen($password) < 6) {
        setFlash('error', 'Mật khẩu phải có ít nhất 6 ký tự');
        redirect('../reset_password_page.php?token=' . urlencode($token));
    }
    if ($password !== $confirm) {
        setFlash('error', 'Mật khẩu xác nhận không khớp');
        redirect('../reset_password_page.php?token=' . urlencode($token));
    }

    // Kiểm tra token
    $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        setFlash('error', 'Link không hợp lệ hoặc đã hết hạn');
        redirect('../forgot_password.php');
    }

    // Cập nhật mật khẩu
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $upd = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
    $upd->bind_param("ss", $hash, $row['email']);
    $upd->execute();

    // Đánh dấu token đã dùng
    $mark = $conn->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
    $mark->bind_param("s", $token);
    $mark->execute();

    setFlash('success', '✅ Mật khẩu đã được đặt lại thành công! Vui lòng đăng nhập.');
    redirect('../login.php');
}

redirect('../index.php');
