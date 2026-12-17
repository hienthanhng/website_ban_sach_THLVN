<?php
// Kết nối CSDL + cấu hình chung. File nào cũng nạp file này đầu tiên.

// >>> SỬA CHO KHỚP CSDL HIỆN CÓ CỦA NHÓM (không đổi cấu trúc CSDL) <<<
$host   = "localhost";
$user   = "root";
$pass   = "";
$dbname = "website_ban_sach";   
$port   = 3306;

// Tên thư mục project trên localhost, ví dụ http://localhost/webbansach/
if (!defined('BASE_URL')) {
    define('BASE_URL', '/THLVN_NHOM4/');
}

// Giá trị cột VaiTro trong bảng TaiKhoan (phải khớp ENUM trong database/website_ban_sach.sql)
define('ROLE_ADMIN',    'quan tri vien');
define('ROLE_STAFF',    'nhan vien');
define('ROLE_CUSTOMER', 'khach hang');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("Lỗi kết nối CSDL: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");