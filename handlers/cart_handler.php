<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

if (!isLoggedIn()) {
    setFlash('info', 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng');
    redirect('../login.php');
}

// Admin không được phép mua hàng
if (isAdmin()) {
    setFlash('error', '⚠️ Tài khoản Admin không thể mua hàng. Vui lòng đăng nhập bằng tài khoản khách hàng.');
    redirect('../shop.php');
}

$uid = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$redirectUrl = $_POST['redirect'] ?? $_GET['redirect'] ?? '../cart.php';
// Ensure redirect is relative to root
if (!str_starts_with($redirectUrl, '../') && !str_starts_with($redirectUrl, '/')) {
    $redirectUrl = '../' . $redirectUrl;
}

// ============================================================
// ADD TO CART
// ============================================================
if ($action === 'add') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $qty = max(1, (int) ($_POST['quantity'] ?? 1));
    $size = sanitize($_POST['size'] ?? '');
    $color = sanitize($_POST['color'] ?? '');

    if (!$productId) {
        redirect($redirectUrl);
    }

    // Check product exists
    $prod = $conn->prepare("SELECT id, stock FROM products WHERE id = ? AND is_active = 1");
    $prod->bind_param("i", $productId);
    $prod->execute();
    $product = $prod->get_result()->fetch_assoc();
    if (!$product) {
        redirect($redirectUrl);
    }

    // Check if already in cart (same product, size, color)
    $existing = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND size = ? AND color = ?");
    $existing->bind_param("iiss", $uid, $productId, $size, $color);
    $existing->execute();
    $cartRow = $existing->get_result()->fetch_assoc();

    if ($cartRow) {
        $newQty = min($cartRow['quantity'] + $qty, $product['stock']);
        $update = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $update->bind_param("ii", $newQty, $cartRow['id']);
        $update->execute();
    } else {
        $insert = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity, size, color) VALUES (?,?,?,?,?)");
        $insert->bind_param("iiiss", $uid, $productId, $qty, $size, $color);
        $insert->execute();
    }

    setFlash('success', 'Đã thêm sản phẩm vào giỏ hàng!');
    redirect($redirectUrl);
}

// ============================================================
// UPDATE QUANTITY
// ============================================================
if ($action === 'update') {
    $cartId = (int) ($_POST['cart_id'] ?? 0);
    $qty = max(1, (int) ($_POST['quantity'] ?? 1));

    if ($cartId) {
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $qty, $cartId, $uid);
        $stmt->execute();
    }
    redirect('../cart.php');
}

// ============================================================
// REMOVE ITEM
// ============================================================
if ($action === 'remove') {
    $cartId = (int) ($_GET['cart_id'] ?? 0);
    if ($cartId) {
        $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cartId, $uid);
        $stmt->execute();
        setFlash('success', 'Đã xóa sản phẩm khỏi giỏ hàng');
    }
    redirect('../cart.php');
}

// ============================================================
// CLEAR CART
// ============================================================
if ($action === 'clear') {
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    setFlash('info', 'Đã xóa toàn bộ giỏ hàng');
    redirect('../cart.php');
}

redirect('../cart.php');
