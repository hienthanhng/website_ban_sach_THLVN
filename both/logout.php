<?php
// Đăng xuất: xóa session rồi quay về trang chủ. Dùng được cho cả link (GET) lẫn form (POST).
require_once __DIR__ . "/../db.php";

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header("Location: " . BASE_URL . "trangchu.php");
exit();