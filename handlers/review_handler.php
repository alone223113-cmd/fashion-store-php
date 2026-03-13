<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ============================================================
// SUBMIT REVIEW — Khách hàng gửi đánh giá
// ============================================================
if ($action === 'submit') {
    if (!isLoggedIn() || isAdmin()) {
        setFlash('error', 'Bạn cần đăng nhập để đánh giá sản phẩm.');
        redirect('../login.php');
    }

    $product_id = (int)($_POST['product_id'] ?? 0);
    $rating     = (int)($_POST['rating'] ?? 0);
    $comment    = sanitize($_POST['comment'] ?? '');
    $redirect   = '../product.php?id=' . $product_id;

    if (!$product_id || $rating < 1 || $rating > 5) {
        setFlash('error', 'Dữ liệu không hợp lệ.');
        redirect($redirect);
    }

    $user_id = $_SESSION['user_id'];

    // Kiểm tra đã đánh giá chưa
    $check = $conn->prepare("SELECT id FROM reviews WHERE user_id = ? AND product_id = ?");
    $check->bind_param("ii", $user_id, $product_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        setFlash('error', 'Bạn đã đánh giá sản phẩm này rồi.');
        redirect($redirect);
    }

    // Kiểm tra đã mua và đơn đã giao chưa
    $bought = $conn->prepare("
        SELECT oi.id FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'delivered'
        LIMIT 1
    ");
    $bought->bind_param("ii", $user_id, $product_id);
    $bought->execute();
    $boughtRow = $bought->get_result()->fetch_assoc();

    if (!$boughtRow) {
        setFlash('error', 'Bạn cần mua và nhận được sản phẩm này mới có thể đánh giá.');
        redirect($redirect);
    }

    // Lấy order_id liên quan
    $orderStmt = $conn->prepare("
        SELECT o.id FROM orders o
        JOIN order_items oi ON oi.order_id = o.id
        WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'delivered'
        LIMIT 1
    ");
    $orderStmt->bind_param("ii", $user_id, $product_id);
    $orderStmt->execute();
    $order_id = $orderStmt->get_result()->fetch_assoc()['id'];

    // Tạo bảng nếu chưa có (an toàn)
    $conn->query("CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL, user_id INT NOT NULL, order_id INT NOT NULL,
        rating TINYINT(1) NOT NULL, comment TEXT, is_approved TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_user_product (user_id, product_id),
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    )");

    $ins = $conn->prepare("INSERT INTO reviews (product_id, user_id, order_id, rating, comment) VALUES (?,?,?,?,?)");
    $ins->bind_param("iiiis", $product_id, $user_id, $order_id, $rating, $comment);

    if ($ins->execute()) {
        setFlash('success', '⭐ Cảm ơn bạn đã đánh giá sản phẩm!');
    } else {
        setFlash('error', 'Đã xảy ra lỗi. Vui lòng thử lại.');
    }
    redirect($redirect);
}

// ============================================================
// TOGGLE APPROVE — Admin ẩn/hiện review
// ============================================================
if ($action === 'toggle_approve') {
    requireAdmin();
    $id = (int)($_GET['id'] ?? 0);
    if ($id) {
        $conn->prepare("UPDATE reviews SET is_approved = 1 - is_approved WHERE id = ?")->execute() ;
        $stmt = $conn->prepare("UPDATE reviews SET is_approved = 1 - is_approved WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    redirect('../admin/reviews.php');
}

// ============================================================
// DELETE — Admin xóa review
// ============================================================
if ($action === 'delete') {
    requireAdmin();
    $id = (int)($_GET['id'] ?? 0);
    if ($id) {
        $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        setFlash('success', 'Đã xóa đánh giá.');
    }
    redirect('../admin/reviews.php');
}

redirect('../index.php');
