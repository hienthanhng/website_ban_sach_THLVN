<?php
/* XỬ LÝ XÁC NHẬN / TỪ CHỐI ĐƠN HÀNG (nhận POST từ donhang-xac-nhan.php) */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('donhang-xac-nhan.php'); }

$ma = layPost('ma');
$hanhDong = layPost('hanhDong');
$don = layChiTietDon($conn, $ma);
if (!$don || !in_array($hanhDong, ['xacnhan', 'tuchoi'], true)) { chuyenHuong('donhang-xac-nhan.php'); }

$ketQua = ['kq' => '', 'loi' => [], 'don' => $don];
if ($don['trangThai'] !== 'cho') {
    $ketQua['kq'] = 'loi';
    $ketQua['loi'][] = 'Đơn hàng không còn ở trạng thái chờ xác nhận.';
} elseif ($hanhDong === 'xacnhan') {
    $ketQua['loi'] = kiemTraDieuKien($don, $sachs);          // tồn kho, thông tin liên hệ
    if (count($ketQua['loi']) === 0) {
        $loiGhi = xacNhanDon($conn, $don['ma'], $nhanVien['ma']);
        if ($loiGhi === null) { $ketQua['kq'] = 'xacnhan'; } else { $ketQua['loi'][] = $loiGhi; }
    }
    if ($ketQua['kq'] === '') { $ketQua['kq'] = 'loi'; }
} else {
    $loiGhi = tuChoiDon($conn, $don['ma'], $nhanVien['ma']);
    if ($loiGhi === null) { $ketQua['kq'] = 'tuchoi'; } else { $ketQua['kq'] = 'loi'; $ketQua['loi'][] = $loiGhi; }
}
luuKetQua('xac_nhan_don', $ketQua);
chuyenHuong('donhang-xac-nhan.php?ma=' . urlencode($ma));
