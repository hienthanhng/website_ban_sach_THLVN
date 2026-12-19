<?php
/* XỬ LÝ LẬP / HỦY PHIẾU XUẤT KHO (nhận POST từ kho-lap-phieu-xuat.php) */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('kho-lap-phieu-xuat.php'); }

$hanhDong = layPost('hanhDong');

/* --- 1. HỦY PHIẾU XUẤT KHO --- */
if ($hanhDong === 'huy_phieu') {
    $maPhieuRaw = ltrim(layPost('maPhieu'), '#');
    $ngayHuy    = layPost('ngayHuy');
    $lyDoHuy    = layPost('lyDoHuy');
    $ketQuaHuy  = [];

    $loiHuy = huyPhieuKho(
        $conn,
        ctype_digit($maPhieuRaw) ? (int)$maPhieuRaw : 0,
        'xuat kho',
        $nhanVien['ma'],
        $nhanVien['ten'],
        $ngayHuy,
        $lyDoHuy,
        $ketQuaHuy
    );

    luuKetQua('huy_phieu_xuat', [
        'ok'      => $loiHuy === null,
        'loi'     => $loiHuy ?? '',
        'maPhieu' => $maPhieuRaw,
        'ngayHuy' => $ngayHuy,
        'lyDoHuy' => $lyDoHuy,
        'chiTiet' => $ketQuaHuy,
    ]);
    chuyenHuong('kho-lap-phieu-xuat.php');
}

/* --- 2. LẬP PHIẾU XUẤT KHO --- */
$loi = []; $dong = []; $dongForm = [];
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

// Kiểm tra tổng cộng nếu cùng một sách được chọn nhiều dòng
if (count($loi) === 0) {
    foreach (gopDong($dong) as $maSach => $tongSl) {
        $s = timTheoMa($sachs, (string)$maSach);
        if (!$s || !kiemTraTonKho($s, $tongSl)) {
            $loi[] = 'Không đủ số lượng tồn kho: "' . ($s ? $s['ten'] : $maSach) . '" chỉ còn ' . ($s ? $s['ton'] : 0) . ' cuốn (tổng xuất ' . $tongSl . ').';
        }
    }
}

$rows = [];
$maPhieuMoi = 0;
if (count($loi) === 0) {
    foreach (gopDong($dong) as $maSach => $sl) {
        $s = timTheoMa($sachs, (string)$maSach);
        $rows[] = ['ten' => $s['ten'], 'sl' => $sl, 'truoc' => $s['ton'], 'sau' => $s['ton'] - $sl];
    }
    $loiGhi = guiPhieuXuat($conn, $nhanVien['ma'], $lyDo, $dong, $ngay !== '' ? $ngay : null, $maPhieuMoi);
    if ($loiGhi !== null) { $loi[] = $loiGhi; }
}

luuKetQua('phieu_xuat', [
    'ok'       => count($loi) === 0,
    'maPhieu'  => $maPhieuMoi,
    'lyDo'     => $lyDo,
    'loi'      => $loi,
    'rows'     => $rows,
    'dongForm' => $dongForm,
]);
chuyenHuong('kho-lap-phieu-xuat.php');
