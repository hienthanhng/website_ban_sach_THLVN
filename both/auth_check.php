<?php
// Kiểm tra đăng nhập và phân quyền. Gọi ở ĐẦU mỗi trang cần bảo vệ.
require_once __DIR__ . "/../db.php";

// Trang cần đăng nhập (giỏ hàng, đơn hàng, hồ sơ...)
function checkSession()
{
    if (empty($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "both/login.php");
        exit();
    }
}

// Trang chỉ dành cho một vai trò. Ví dụ: requireRole(ROLE_ADMIN);
function requireRole($role)
{
    checkSession();
    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        die("Bạn không có quyền truy cập trang này.");
    }
}
