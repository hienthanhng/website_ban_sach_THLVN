<?php
/* XỬ LÝ YÊU CẦU ĐỔI TRẢ (nhận POST từ khachhang-xu-ly-doi-tra.php)
   Đồng ý (có thể kèm "nhận lại hàng" để cộng lại kho) hoặc từ chối (bắt buộc có lý do). */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('khachhang-xu-ly-doi-tra.php'); }

$ma = layPost('ma');
$yc = layYeuCau($conn, $ma);
if (!$yc) { chuyenHuong('khachhang-xu-ly-doi-tra.php'); }

$quyetDinh = layPost('quyetDinh');
$nhanHang = isset($_POST['nhanHang']);
$lyDoTc = layPost('lyDoTuChoi');
$loi = []; $ketQua = '';

if ($quyetDinh === 'dongy') {
    $loiGhi = dongYDoiTra($conn, $yc['ma'], $nhanVien['ma'], $nhanHang);
    if ($loiGhi === null) { $ketQua = 'dongy'; } else { $loi[] = $loiGhi; }
} elseif ($quyetDinh === 'tuchoi') {
    if ($lyDoTc === '') {
        $loi[] = 'Vui lòng nhập lý do từ chối.';
    } else {
        $loiGhi = tuChoiDoiTra($conn, $yc['ma'], $nhanVien['ma'], $lyDoTc);
        if ($loiGhi === null) { $ketQua = 'tuchoi'; } else { $loi[] = $loiGhi; }
    }
} else {
    $loi[] = 'Vui lòng chọn "Đồng ý" hoặc "Từ chối".';
}
luuKetQua('doi_tra', ['ketQua' => $ketQua, 'loi' => $loi, 'nhanHang' => $nhanHang, 'lyDoTc' => $lyDoTc, 'yc' => $yc]);
chuyenHuong('khachhang-xu-ly-doi-tra.php?ma=' . urlencode($ma));
