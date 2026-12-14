<?php
/* XỬ LÝ LẬP PHIẾU NHẬP KHO (nhận POST từ kho-lap-phieu-nhap.php) -> PhieuKho + ChiTietPhieuKho (trigger cộng tồn kho) */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('kho-lap-phieu-nhap.php'); }

$loi = []; $dong = [];
$ncc = layPost('ncc');
if ($ncc === '') { $loi[] = 'Vui lòng nhập nhà cung cấp.'; }
$dsSach = (isset($_POST['sach']) && is_array($_POST['sach'])) ? $_POST['sach'] : [];
$dsSl   = (isset($_POST['sl']) && is_array($_POST['sl'])) ? $_POST['sl'] : [];
foreach ($dsSach as $i => $ma) {
    $sl = isset($dsSl[$i]) && is_string($dsSl[$i]) ? trim($dsSl[$i]) : '';
    if (!is_string($ma)) { continue; }
    if ($ma === '' && $sl === '') { continue; }
    if ($ma === '') { $loi[] = 'Dòng ' . ($i + 1) . ': chưa chọn sách.'; continue; }
    if (!timTheoMa($sachs, $ma)) { $loi[] = 'Dòng ' . ($i + 1) . ': sách không tồn tại.'; continue; }
    if (!ctype_digit($sl) || (int)$sl <= 0) { $loi[] = 'Dòng ' . ($i + 1) . ': số lượng nhập phải là số nguyên lớn hơn 0.'; continue; }
    $dong[] = ['ma' => $ma, 'sl' => (int)$sl];
}
if (count($dong) === 0 && count($loi) === 0) { $loi[] = 'Phiếu nhập cần ít nhất một dòng sách.'; }

$dongForm = [];
foreach ($dsSach as $i => $m) {   // giữ lại các dòng đã nhập để hiện lại khi có lỗi
    if (!is_string($m)) { continue; }
    $dongForm[] = ['ma' => $m, 'sl' => (isset($dsSl[$i]) && is_string($dsSl[$i])) ? $dsSl[$i] : ''];
}
$rows = [];
if (count($loi) === 0) {
    foreach ($dong as $d) {   // ghi lại tồn trước/sau để hiển thị
        $s = timTheoMa($sachs, $d['ma']);
        $rows[] = ['ten' => $s['ten'], 'sl' => $d['sl'], 'truoc' => $s['ton'], 'sau' => $s['ton'] + $d['sl']];
    }
    $loiGhi = guiPhieuNhap($conn, $nhanVien['ma'], $ncc, $dong);
    if ($loiGhi !== null) { $loi[] = $loiGhi; }
}
luuKetQua('phieu_nhap', ['ok' => count($loi) === 0, 'ncc' => $ncc, 'loi' => $loi, 'rows' => $rows, 'dongForm' => $dongForm]);
chuyenHuong('kho-lap-phieu-nhap.php');