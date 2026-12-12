<?php
/* XỬ LÝ LẬP PHIẾU KIỂM KÊ (nhận POST từ kho-lap-phieu-kiem-ke.php)
   hanhDong = "tinh"    -> kiểm tra số liệu, chuyển sang bước xem chênh lệch
   hanhDong = "xacnhan" -> kiểm tra lại, lưu phiếu kiểm kê (trigger cập nhật tồn kho) */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('kho-lap-phieu-kiem-ke.php'); }

$hanhDong = layPost('hanhDong');
if (!in_array($hanhDong, ['tinh', 'xacnhan'], true)) { chuyenHuong('kho-lap-phieu-kiem-ke.php'); }

$tt = (isset($_POST['tt']) && is_array($_POST['tt'])) ? $_POST['tt'] : [];
$loi = []; $thuc = []; $nhapLai = [];
foreach ($sachs as $s) {
    $v = (isset($tt[$s['ma']]) && is_string($tt[$s['ma']])) ? trim($tt[$s['ma']]) : '';
    $nhapLai[$s['ma']] = $v;
    if ($v === '' || !ctype_digit($v)) {
        $loi[] = 'Số lượng thực tế của "' . $s['ten'] . '" không hợp lệ (phải là số nguyên ≥ 0).';
    } else {
        $thuc[$s['ma']] = (int)$v;
    }
}

$buoc = 'nhap';
if (count($loi) === 0) {
    $buoc = 'xem';
    if ($hanhDong === 'xacnhan') {
        $loiGhi = luuKiemKe($conn, $nhanVien['ma'], $thuc);
        if ($loiGhi === null) { $buoc = 'xong'; } else { $loi[] = $loiGhi; }
    }
}
luuKetQua('kiem_ke', ['buoc' => $buoc, 'loi' => $loi, 'thuc' => $thuc, 'tt' => $nhapLai]);
chuyenHuong('kho-lap-phieu-kiem-ke.php');
