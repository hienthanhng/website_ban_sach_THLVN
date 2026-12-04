<?php
require_once("../db.php");  //nạp db.php (có sẵn session_start)

// Chỉ chấp nhận khi bấm nút "Đăng xuất" (POST), gõ thẳng địa chỉ thì quay về trang chủ
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "trangchu.php");
    exit();
}

$_SESSION = [];  // xóa hết dữ liệu đăng nhập (user_id, fullname, role...)

//Xóa luôn cookie phiên trên trình duyệt
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy(); //hủy phiên

header("Location: " . BASE_URL . "trangchu.php");  //Về trang chủ
exit();