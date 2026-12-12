<?php
/* XỬ LÝ CẬP NHẬT TRẠNG THÁI ĐƠN (nhận POST từ donhang-cap-nhat-trang-thai.php) */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('donhang-cap-nhat-trang-thai.php'); }

$hanhDong = layPost('hanhDong');
$ma = layPost('don');
$ketQua = ['kq' => '', 'ma' => $ma, 'loi' => ''];

if ($hanhDong === 'huy') {
    $ketQua['kq'] = 'huy';
} elseif ($hanhDong === 'luu') {
    if ($ma === '' || layPost('trangThai') !== 'dagiao') {
        $ketQua['kq'] = 'loi';
        $ketQua['loi'] = 'Vui lòng chọn một đơn hàng và trạng thái "Đã giao cho đơn vị vận chuyển".';
    } else {
        $loiGhi = capNhatTrangThai($conn, $ma, $nhanVien['ma']);
        if ($loiGhi === null) { $ketQua['kq'] = 'luu'; } else { $ketQua['kq'] = 'loi'; $ketQua['loi'] = $loiGhi; }
    }
} else {
    chuyenHuong('donhang-cap-nhat-trang-thai.php');
}
luuKetQua('cap_nhat_trang_thai', $ketQua);
chuyenHuong('donhang-cap-nhat-trang-thai.php');
