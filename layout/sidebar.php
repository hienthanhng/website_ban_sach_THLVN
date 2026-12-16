<?php
// Menu trái dùng chung cho cả 3 vai trò (Khách hàng / Khách vãng lai, Nhân viên, Quản trị viên).
$role       = $_SESSION['role'] ?? '';
$daDangNhap = !empty($_SESSION['user_id']);
$trangHienTai = $_SERVER['SCRIPT_NAME'] ?? '';

$laTrang = function (string $duongDan) use ($trangHienTai): bool {
    return substr($trangHienTai, -strlen($duongDan)) === $duongDan;
};
?>
<aside class="side">
<?php if ($role === ROLE_ADMIN):
    $menu = [
        ['admin/thong-ke.php',           'Thống kê'],
        ['admin/duyet-sach.php',         'Duyệt sách'],
        ['admin/quan-ly-danh-muc.php',   'Quản lý danh mục'],
        ['admin/quan-ly-tai-khoan.php',  'Quản lý tài khoản'],
        ['admin/quan-ly-khuyen-mai.php', 'Quản lý khuyến mãi'],
        ['admin/tim-kiem.php',           'Tìm kiếm nội bộ'],
    ];
    foreach ($menu as [$duongDan, $ten]): ?>
        <a class="nav-item<?= $laTrang($duongDan) ? ' active' : '' ?>"
           href="<?= BASE_URL . $duongDan ?>"><?= e($ten) ?></a>
    <?php endforeach; ?>

<?php elseif ($role === ROLE_STAFF):
    $nhomMenu = [
        'Quản lý sách' => [
            ['staff/sach-them.php', 'Thêm sách mới'],
            ['staff/sach-sua.php',  'Sửa thông tin sách'],
            ['staff/sach-an.php',   'Ẩn / hiện sách'],
            ['staff/sach-tim.php',  'Tìm kiếm nội bộ'],
        ],
        'Quản lý kho' => [
            ['staff/kho-xem-ton-kho.php',      'Xem tồn kho'],
            ['staff/kho-lap-phieu-nhap.php',   'Lập phiếu nhập'],
            ['staff/kho-lap-phieu-xuat.php',   'Lập phiếu xuất'],
            ['staff/kho-lap-phieu-kiem-ke.php','Lập phiếu kiểm kê'],
        ],
        'Quản lý đơn hàng' => [
            ['staff/donhang-xac-nhan.php',           'Xác nhận đơn hàng'],
            ['staff/donhang-cap-nhat-trang-thai.php','Cập nhật trạng thái đơn'],
            ['staff/donhang-da-xac-nhan.php',        'Xem đơn đã xác nhận'],
        ],
        'Chăm sóc khách hàng' => [
            ['staff/khachhang-tra-cuu.php',         'Tra cứu khách hàng'],
            ['staff/khachhang-khoa-tai-khoan.php',  'Khóa / mở khóa tài khoản'],
            ['staff/khachhang-xu-ly-doi-tra.php',   'Xử lý đổi trả'],
            ['staff/khachhang-ho-tro-tu-van.php',   'Hỗ trợ và tư vấn'],
        ],
    ];
?>
    <a class="nav-item<?= $laTrang('staff/trang-chu.php') ? ' active' : '' ?>"
       href="<?= BASE_URL ?>staff/trang-chu.php">Trang chủ</a>
    <a class="nav-item<?= $laTrang('staff/thong-bao.php') ? ' active' : '' ?>"
       href="<?= BASE_URL ?>staff/thong-bao.php">Thông báo</a>
    <?php foreach ($nhomMenu as $nhom => $mucCon):
        $coDangMo = false;
        foreach ($mucCon as [$duongDan]) {
            if ($laTrang($duongDan)) {
                $coDangMo = true;
                break;
            }
        }
    ?>
        <details class="side-group"<?= $coDangMo ? ' open' : '' ?>>
            <summary><?= e($nhom) ?></summary>
            <div class="side-sub">
                <?php foreach ($mucCon as [$duongDan, $ten]): ?>
                    <a class="nav-item<?= $laTrang($duongDan) ? ' active' : '' ?>"
                       href="<?= BASE_URL . $duongDan ?>"><?= e($ten) ?></a>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endforeach; ?>

<?php else: // Khách ghé thăm hoặc khách hàng
    $menu = [
        ['trangchu.php',           'Trang chủ'],
        ['customer/danh-muc.php',  'Danh mục'],
        ['customer/khuyen-mai.php','Khuyến mãi'],
        ['customer/lien-he.php',   'Liên hệ'],
    ];
    if ($daDangNhap && $role === ROLE_CUSTOMER) {
        $menu[] = ['customer/thong-bao.php', 'Thông báo'];
        $menu[] = ['customer/don-hang.php', 'Đơn hàng'];
    }
    foreach ($menu as [$duongDan, $ten]): ?>
        <a class="nav-item<?= $laTrang($duongDan) ? ' active' : '' ?>"
           href="<?= BASE_URL . $duongDan ?>"><?= e($ten) ?></a>
    <?php endforeach; ?>
<?php endif; ?>
</aside>
