<?php
// handlers/upload_handler.php
// Xử lý upload ảnh sản phẩm qua AJAX
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Không có quyền truy cập']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['image'])) {
    echo json_encode(['success' => false, 'error' => 'Yêu cầu không hợp lệ']);
    exit;
}

$file = $_FILES['image'];
$uploadDir = __DIR__ . '/../assets/images/products/';

// Validate
$allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
$maxSize = 5 * 1024 * 1024; // 5MB

if ($file['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'File quá lớn (vượt giới hạn server)',
        UPLOAD_ERR_FORM_SIZE => 'File quá lớn',
        UPLOAD_ERR_PARTIAL => 'Upload không hoàn chỉnh',
        UPLOAD_ERR_NO_FILE => 'Không có file được chọn',
    ];
    echo json_encode(['success' => false, 'error' => $errors[$file['error']] ?? 'Lỗi upload không xác định']);
    exit;
}

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'error' => 'Chỉ chấp nhận file JPG, PNG, WEBP, GIF']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'error' => 'File quá lớn. Tối đa 5MB']);
    exit;
}

// Tạo thư mục nếu chưa có
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Tạo tên file duy nhất
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$filename = 'product_' . uniqid() . '_' . time() . '.' . $ext;
$filepath = $uploadDir . $filename;

if (move_uploaded_file($file['tmp_name'], $filepath)) {
    // Xóa ảnh cũ nếu có (khi edit sản phẩm)
    if (!empty($_POST['old_image'])) {
        $oldFile = $uploadDir . basename($_POST['old_image']);
        if (file_exists($oldFile) && strpos($oldFile, $uploadDir) === 0) {
            @unlink($oldFile);
        }
    }
    echo json_encode([
        'success' => true,
        'filename' => $filename,
        'url' => '../assets/images/products/' . $filename
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Không thể lưu file. Kiểm tra quyền thư mục.']);
}
