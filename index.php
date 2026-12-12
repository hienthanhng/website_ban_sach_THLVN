<?php
// Trang gốc: chỉ điều hướng.
//  - Chưa đăng nhập  -> trangchu.php (trang chủ khách ghé thăm)
//  - Đã đăng nhập    -> trang chính theo vai trò
require_once __DIR__ . "/db.php";

if (empty($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "trangchu.php");
    exit();
}

switch ($_SESSION['role'] ?? '') {
    case ROLE_ADMIN: header("Location: " . BASE_URL . "admin/thong-ke.php"); break;
    case ROLE_STAFF: header("Location: " . BASE_URL . "staff/trang-chu.php"); break;
    default:         header("Location: " . BASE_URL . "trangchu.php");       break;
}
exit();
