<?php
// =============================================
// DATABASE CONFIGURATION
// =============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'fashion_store');
define('DB_PORT', 3306); // Cổng mặc định MySQL là 3306

function getConnection() {
   
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, 3306);
    if ($conn->connect_error) {
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, 3307);
    }

    if ($conn->connect_error) {
        die('<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>Lỗi kết nối</title>
        <style>body{font-family:sans-serif;background:#0e0e0e;color:#f0f0f0;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}
        .err{background:#1a1a1a;border:1px solid #ef4444;border-radius:12px;padding:32px;max-width:500px;text-align:center;}
        h2{color:#ef4444;margin-bottom:12px;}ul{text-align:left;color:#9ca3af;line-height:2;}
        code{background:#242424;padding:2px 8px;border-radius:4px;font-size:0.85em;}
        .detail{font-size:0.8rem;color:#6b7280;margin-top:12px;}</style></head>
        <body><div class="err">
        <h2>⚠️ Không thể kết nối Database</h2>
        <p>XAMPP và MySQL cần phải đang chạy. Kiểm tra:</p>
        <ul>
            <li>MySQL đã được <strong>Start</strong> trong XAMPP Control Panel</li>
            <li>Database <code>' . DB_NAME . '</code> đã được tạo trong phpMyAdmin</li>
            <li>Import file <code>database/schema.sql</code> vào database</li>
        </ul>
        <p class="detail">Lỗi: ' . htmlspecialchars($conn->connect_error) . '</p>
        </div></body></html>');
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}

/**
 * Thực thi query an toàn, trả về mysqli_result hoặc false
 */
function safeQuery($conn, $sql) {
    $result = $conn->query($sql);
    if ($result === false) {
        // Log lỗi thay vì crash
        error_log("DB Query Error: " . $conn->error . " | SQL: " . $sql);
    }
    return $result;
}
