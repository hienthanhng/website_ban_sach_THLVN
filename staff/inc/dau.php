<?php
/* ĐẦU TRANG + MENU TRÁI dùng chung. Mỗi trang đặt $tieuDe và $moTa trước khi require file này. */
require_once __DIR__ . '/du-lieu.php';

$trangHienTai = basename($_SERVER['PHP_SELF']);

// Menu: tên nhóm => [tên chức năng => tên file].
$menu = [
    'Quản lý sách' => [
        'Thêm sách mới' => 'sach-them.php', 'Sửa thông tin sách' => 'sach-sua.php',
        'Ẩn sách' => 'sach-an.php', 'Tìm sách nội bộ' => 'sach-tim.php',
    ],
    'Quản lý kho' => [
        'Xem tồn kho' => 'kho-xem-ton-kho.php', 'Lập phiếu nhập' => 'kho-lap-phieu-nhap.php',
        'Lập phiếu xuất' => 'kho-lap-phieu-xuat.php', 'Lập phiếu kiểm kê' => 'kho-lap-phieu-kiem-ke.php',
    ],
    'Quản lý đơn hàng' => [
        'Xác nhận đơn hàng' => 'donhang-xac-nhan.php', 'Cập nhật trạng thái đơn hàng' => 'donhang-cap-nhat-trang-thai.php',
        'Xem đơn hàng đã xác nhận' => 'donhang-da-xac-nhan.php',
    ],
    'Chăm sóc khách hàng' => [
        'Tra cứu khách hàng' => 'khachhang-tra-cuu.php', 'Khóa tài khoản khách hàng' => 'khachhang-khoa-tai-khoan.php',
        'Xử lý đổi trả' => 'khachhang-xu-ly-doi-tra.php', 'Hỗ trợ và tư vấn' => 'khachhang-ho-tro-tu-van.php',
    ],
];
$tieuDe = isset($tieuDe) ? $tieuDe : 'Trang chủ nhân viên';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tieuDe) ?> - Nhà sách trực tuyến</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Noto+Serif:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/staff.css">
    <link rel="stylesheet" href="../css/staff-extra.css">
    <link rel="stylesheet" href="../css/staff.exam.css" media="print">
</head>
<body>
<div class="app">

    <header>
        <a class="logo" href="trang-chu.php"><b>NHÓM 4</b><small>Nhà sách trực tuyến</small></a>
        <form class="search" action="sach-tim.php" method="get">
            <select name="loai">
                <option>Tất cả</option><option>Sách</option><option>Đơn hàng</option><option>Khách hàng</option>
            </select>
            <input type="text" name="q" value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>" placeholder="Tìm sách theo tên, tác giả hoặc mã sách...">
            <button type="submit">Tìm</button>
        </form>
        <div class="actions">
            <button class="bell" type="button" title="Thông báo">🔔<?php if ($soViecCanXuLy > 0): ?><em><?= (int)$soViecCanXuLy ?></em><?php endif; ?></button>
            <div class="user">
                <span class="avatar"><?= e($nhanVien['chuCai']) ?></span>
                <div><b><?= e($nhanVien['ten']) ?></b><small><?= e($nhanVien['vaiTro']) ?></small></div>
            </div>
            <a class="btn" href="<?= e(BASE_URL) ?>both/logout.php">Đăng xuất</a>
        </div>
    </header>

    <aside>
        <nav>
            <a class="<?= $trangHienTai === 'trang-chu.php' ? 'active' : '' ?>" href="trang-chu.php">Trang chủ</a>
            <?php foreach ($menu as $nhom => $chucNang): ?>
                <details <?= in_array($trangHienTai, $chucNang, true) ? 'open' : '' ?>>
                    <summary><?= e($nhom) ?></summary>
                    <div class="sub">
                        <?php foreach ($chucNang as $ten => $href): ?>
                            <a class="<?= $href === $trangHienTai ? 'active' : '' ?>" href="<?= e($href) ?>"><?= e($ten) ?></a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main>
<?php if (!$nhanVien['coHoSo']): ?>
        <div class="alert error">Tài khoản đang đăng nhập chưa có hồ sơ trong bảng <b>NhanVien</b> (MaNhanVien = <?= (int)$nhanVien['ma'] ?>), nên không thể lập phiếu hay xử lý đơn. Hãy thêm hồ sơ nhân viên cho tài khoản này hoặc đăng nhập tài khoản nhân viên khác.</div>
<?php endif; ?>
        <?php if (empty($khongTieuDe)): ?>
            <div class="page-title">
                <h1><?= e($tieuDe) ?></h1>
                <?php if (!empty($moTa)): ?><p><?= e($moTa) ?></p><?php endif; ?>
            </div>
        <?php endif; ?>