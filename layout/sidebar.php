<?php
// Menu trái. Mỗi mục: [đường dẫn tính từ thư mục gốc project, tên hiển thị]
// Muốn thêm mục mới: thêm một dòng vào mảng của đúng vai trò.
$role       = $_SESSION['role'] ?? '';
$daDangNhap = !empty($_SESSION['user_id']);

if ($role === ROLE_ADMIN) {
    $menu = [
        ['admin/thong-ke.php',            'Thống kê'],
        ['admin/duyet-sach.php',          'Duyệt sách'],
        ['admin/quan-ly-danh-muc.php',    'Quản lý danh mục'],
        ['admin/quan-ly-tai-khoan.php',   'Quản lý tài khoản'],
        ['admin/quan-ly-khuyen-mai.php',  'Quản lý khuyến mãi'],
    ];
} elseif ($role === ROLE_STAFF) {
    $menu = [
        ['staff/don-hang.php', 'Quản lý đơn hàng'],
    ];
} else { // khách ghé thăm hoặc khách hàng
    $menu = [
        ['trangchu.php',         'Trang chủ'],
        ['customer/danh-muc.php', 'Danh mục'],
        ['customer/thong-bao.php', 'Thông báo'],
        ['customer/khuyen-mai.php','Khuyến mãi'],
        ['customer/lien-he.php',  'Liên hệ'],
    ];
    if ($daDangNhap) {
        $menu[] = ['both/thong-bao.php', 'Thông báo'];   // chỉ người đã đăng nhập mới thấy
    }
}

$trangHienTai = $_SERVER['SCRIPT_NAME'];
?>
<aside class="side">
    <?php foreach ($menu as [$duongDan, $ten]): ?>
        <a class="nav-item<?= substr($trangHienTai, -strlen($duongDan)) === $duongDan ? ' active' : '' ?>"
           href="<?= BASE_URL . $duongDan ?>"><?= e($ten) ?></a>
    <?php endforeach; ?>
</aside>
