<?php
/* XỬ LÝ LẬP PHIẾU NHẬP KHO (nhận POST từ kho-lap-phieu-nhap.php) -> PhieuKho + ChiTietPhieuKho (trigger cộng tồn kho) */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('kho-lap-phieu-nhap.php'); }

$loi = []; $dong = [];
$ncc  = layPost('ncc');
$ngay = layPost('ngay');
if ($ncc === '') { $loi[] = 'Vui lòng nhập nhà cung cấp.'; }
if ($ngay !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) {
    $loi[] = 'Ngày nhập không hợp lệ.';
}

$dsSach = (isset($_POST['sach']) && is_array($_POST['sach'])) ? $_POST['sach'] : [];
$dsSl   = (isset($_POST['sl']) && is_array($_POST['sl'])) ? $_POST['sl'] : [];
$dsDg   = (isset($_POST['dg']) && is_array($_POST['dg'])) ? $_POST['dg'] : [];

foreach ($dsSach as $i => $ma) {
    $sl = isset($dsSl[$i]) && is_string($dsSl[$i]) ? trim($dsSl[$i]) : '';
    $dg = isset($dsDg[$i]) && is_string($dsDg[$i]) ? trim($dsDg[$i]) : '';
    if (!is_string($ma)) { continue; }
    if ($ma === '' && $sl === '') { continue; }
    if ($ma === '') { $loi[] = 'Dòng ' . ($i + 1) . ': chưa chọn sách.'; continue; }
    if (!timTheoMa($sachs, $ma)) { $loi[] = 'Dòng ' . ($i + 1) . ': sách không tồn tại.'; continue; }
    if (!ctype_digit($sl) || (int)$sl <= 0) { $loi[] = 'Dòng ' . ($i + 1) . ': số lượng nhập phải là số nguyên lớn hơn 0.'; continue; }
    $donGia = null;
    if ($dg !== '') {
        if (!is_numeric($dg) || (float)$dg < 0) {
            $loi[] = 'Dòng ' . ($i + 1) . ': đơn giá nhập phải là số không âm.';
            continue;
        }
        $donGia = (float)$dg;
    }
    $dong[] = ['ma' => $ma, 'sl' => (int)$sl, 'donGia' => $donGia];
}
if (count($dong) === 0 && count($loi) === 0) { $loi[] = 'Phiếu nhập cần ít nhất một dòng sách.'; }

$dongForm = [];
foreach ($dsSach as $i => $m) {
    if (!is_string($m)) { continue; }
    $dongForm[] = [
        'ma' => $m,
        'sl' => (isset($dsSl[$i]) && is_string($dsSl[$i])) ? $dsSl[$i] : '',
        'dg' => (isset($dsDg[$i]) && is_string($dsDg[$i])) ? $dsDg[$i] : '',
    ];
}
$rows = [];
if (count($loi) === 0) {
    foreach ($dong as $d) {
        $s = timTheoMa($sachs, $d['ma']);
        $rows[] = ['ten' => $s['ten'], 'sl' => $d['sl'], 'truoc' => $s['ton'], 'sau' => $s['ton'] + $d['sl']];
    }
    $loiGhi = guiPhieuNhap($conn, $nhanVien['ma'], $ncc, $dong, $ngay !== '' ? $ngay : null);
    if ($loiGhi !== null) { $loi[] = $loiGhi; }
}
luuKetQua('phieu_nhap', ['ok' => count($loi) === 0, 'ncc' => $ncc, 'loi' => $loi, 'rows' => $rows, 'dongForm' => $dongForm]);
chuyenHuong('kho-lap-phieu-nhap.php');
