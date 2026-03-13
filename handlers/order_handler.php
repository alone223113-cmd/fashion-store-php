<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

if (!isLoggedIn()) {
    redirect('../login.php');
}
$uid = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

// ============================================================
// PLACE ORDER
// ============================================================
if ($action === 'place_order') {
    $fullName = sanitize($_POST['full_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $note = sanitize($_POST['note'] ?? '');
    $paymentMethod = in_array($_POST['payment_method'] ?? '', ['cod', 'bank_transfer']) ? $_POST['payment_method'] : 'cod';

    if (!$fullName || !$phone || !$address) {
        setFlash('error', 'Vui lòng điền đầy đủ thông tin giao hàng');
        redirect('../checkout.php');
    }

    // Get cart items
    $cartStmt = $conn->prepare("
        SELECT c.*, p.name, p.price, p.sale_price, p.stock, cat.slug as cat_slug
        FROM cart c JOIN products p ON c.product_id = p.id
        JOIN categories cat ON p.category_id = cat.id
        WHERE c.user_id = ?
    ");
    $cartStmt->bind_param("i", $uid);
    $cartStmt->execute();
    $cartItems = $cartStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (empty($cartItems)) {
        setFlash('error', 'Giỏ hàng trống');
        redirect('../cart.php');
    }

    // Calculate total
    $total = 0;
    foreach ($cartItems as $item) {
        $price = $item['sale_price'] ?: $item['price'];
        $total += $price * $item['quantity'];
    }
    $shipping = $total >= 500000 ? 0 : 30000;
    $grandTotal = $total + $shipping;

    // Begin transaction
    $conn->begin_transaction();
    try {
        // Insert order
        $orderStmt = $conn->prepare("INSERT INTO orders (user_id, full_name, phone, address, note, total_amount, payment_method) VALUES (?,?,?,?,?,?,?)");
        $orderStmt->bind_param("issssds", $uid, $fullName, $phone, $address, $note, $grandTotal, $paymentMethod);
        $orderStmt->execute();
        $orderId = $conn->insert_id;

        // Insert order items
        foreach ($cartItems as $item) {
            $price = $item['sale_price'] ?: $item['price'];
            $size = $item['size'] ?? '';
            $color = $item['color'] ?? '';
            $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price, size, color) VALUES (?,?,?,?,?,?,?)");
            $itemStmt->bind_param("iisidss", $orderId, $item['product_id'], $item['name'], $item['quantity'], $price, $size, $color);
            $itemStmt->execute();
        }

        // Clear cart
        $clearStmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $clearStmt->bind_param("i", $uid);
        $clearStmt->execute();

        $conn->commit();
        setFlash('success', 'Đặt hàng thành công! Mã đơn hàng #' . str_pad($orderId, 6, '0', STR_PAD_LEFT) . '. Cảm ơn bạn đã mua sắm tại ' . SITE_NAME . '!');
        redirect('../orders.php');

    } catch (Exception $e) {
        $conn->rollback();
        setFlash('error', 'Đã xảy ra lỗi khi đặt hàng. Vui lòng thử lại.');
        redirect('../checkout.php');
    }
}

redirect('../index.php');
