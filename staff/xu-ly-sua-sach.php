<?php
/* XỬ LÝ SỬA SÁCH (nhận POST từ sach-sua.php) -> kiểm tra -> UPDATE bảng Sach -> quay về trang sửa */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('sach-sua.php'); }

$ma = layPost('ma');
if (!layThongTinSach($conn, $ma)) { chuyenHuong('sach-sua.php'); }

$v = ['ten' => layPost('ten'), 'tacGia' => layPost('tacGia'), 'gia' => layPost('gia'), 'moTa' => layPost('moTa')];
$loi = kiemTraHopLe($v, false);
if (count($loi) === 0) {
    $loiGhi = capNhatSach($conn, $ma, $v);
    if ($loiGhi !== null) { $loi[] = $loiGhi; }
}
luuKetQua('sua_sach', ['ok' => count($loi) === 0, 'v' => $v, 'loi' => $loi]);
chuyenHuong('sach-sua.php?ma=' . urlencode($ma));
