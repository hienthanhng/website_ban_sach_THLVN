<?php
/* XỬ LÝ LẬP PHIẾU XUẤT KHO (nhận POST từ kho-lap-phieu-xuat.php) -> PhieuKho + ChiTietPhieuKho (trigger trừ tồn kho) */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('kho-lap-phieu-xuat.php'); }

$loi = []; $dong = []; $dongForm = [];   // $dongForm: các dòng người dùng đã nhập, để hiện lại khi có lỗi
$lyDo = layPost('lyDo');
$ngay = layPost('ngay');
if (!in_array($lyDo, ['Sách hỏng', 'Sách thất lạc', 'Trả nhà xuất bản'], true)) { $loi[] = 'Vui lòng chọn lý do xuất kho.'; $lyDo = ''; }
if ($ngay !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) { $loi[] = 'Ngày xuất không hợp lệ.'; }
$dsSach = (isset($_POST['sach']) && is_array($_POST['sach'])) ? $_POST['sach'] : [];
$dsSl   = (isset($_POST['sl']) && is_array($_POST['sl'])) ? $_POST['sl'] : [];
foreach ($dsSach as $i => $ma) {
    $sl = isset($dsSl[$i]) && is_string($dsSl[$i]) ? trim($dsSl[$i]) : '';
    if (!is_string($ma)) { continue; }
    $dongForm[] = ['ma' => $ma, 'sl' => $sl];
    if ($ma === '' && $sl === '') { continue; }
    if ($ma === '') { $loi[] = 'Dòng ' . ($i + 1) . ': chưa chọn sách.'; continue; }
    if (!ctype_digit($sl) || (int)$sl <= 0) { $loi[] = 'Dòng ' . ($i + 1) . ': số lượng xuất phải là số nguyên lớn hơn 0.'; continue; }
    $s = timTheoMa($sachs, $ma);
    if (!$s) { $loi[] = 'Dòng ' . ($i + 1) . ': sách không tồn tại.'; continue; }
    if (!kiemTraTonKho($s, $sl)) { $loi[] = 'Không đủ số lượng tồn kho: "' . $s['ten'] . '" chỉ còn ' . $s['ton'] . ' cuốn (bạn xuất ' . (int)$sl . ').'; continue; }
    $dong[] = ['ma' => $ma, 'sl' => (int)$sl];
}
if (count($dong) === 0 && count($loi) === 0) { $loi[] = 'Phiếu xuất cần ít nhất một dòng sách.'; }

$rows = [];
if (count($loi) === 0) {
    foreach ($dong as $d) {
        $s = timTheoMa($sachs, $d['ma']);
        $rows[] = ['ten' => $s['ten'], 'sl' => $d['sl'], 'truoc' => $s['ton'], 'sau' => $s['ton'] - $d['sl']];
    }
    $loiGhi = guiPhieuXuat($conn, $nhanVien['ma'], $lyDo, $dong, $ngay !== '' ? $ngay : null);
    if ($loiGhi !== null) { $loi[] = $loiGhi; }
}
luuKetQua('phieu_xuat', ['ok' => count($loi) === 0, 'lyDo' => $lyDo, 'loi' => $loi, 'rows' => $rows, 'dongForm' => $dongForm]);
chuyenHuong('kho-lap-phieu-xuat.php');