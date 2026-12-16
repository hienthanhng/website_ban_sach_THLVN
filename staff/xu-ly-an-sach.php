<?php
/* XỬ LÝ ẨN / HIỆN SÁCH (nhận POST từ sach-an.php) */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('sach-an.php'); }

$ma = layPost('ma');
$hanhDong = layPost('hanhDong');
$s = layThongTinSach($conn, $ma);
if (!$s || !in_array($hanhDong, ['xacnhan', 'hien', 'huy'], true)) { chuyenHuong('sach-an.php'); }

if ($hanhDong === 'xacnhan') {
    anSach($conn, $s['ma']);
    $kq = 'an';
} elseif ($hanhDong === 'hien') {
    hienSach($conn, $s['ma']);
    $kq = 'hien';
} else {
    $kq = 'huy';
}
luuKetQua('an_sach', ['kq' => $kq, 'ten' => $s['ten']]);
chuyenHuong('sach-an.php?ma=' . urlencode($ma));
