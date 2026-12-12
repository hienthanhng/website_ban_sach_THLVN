<?php
/* XỬ LÝ ẨN SÁCH (nhận POST từ sach-an.php): "xacnhan" -> đổi TrangThai = 'an'; "huy" -> giữ nguyên */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('sach-an.php'); }

$ma = layPost('ma');
$hanhDong = layPost('hanhDong');
$s = layThongTinSach($conn, $ma);
if (!$s || !in_array($hanhDong, ['xacnhan', 'huy'], true)) { chuyenHuong('sach-an.php'); }

if ($hanhDong === 'xacnhan') { anSach($conn, $s['ma']); }
luuKetQua('an_sach', ['kq' => $hanhDong === 'xacnhan' ? 'an' : 'huy', 'ten' => $s['ten']]);
chuyenHuong('sach-an.php?ma=' . urlencode($ma));
