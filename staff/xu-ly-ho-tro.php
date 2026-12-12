<?php
/* XỬ LÝ HỖ TRỢ VÀ TƯ VẤN (nhận POST từ khachhang-ho-tro-tu-van.php)
   hanhDong = "gui"    -> gửi nội dung tư vấn + sách đề xuất
   hanhDong = "ghinho" -> chưa có sách phù hợp, ghi nhận để phản hồi sau */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('khachhang-ho-tro-tu-van.php'); }

$ma = layPost('ma');
$yc = timTheoMa($hoTros, $ma);
if (!$yc) { chuyenHuong('khachhang-ho-tro-tu-van.php'); }

$hanhDong = layPost('hanhDong');
$noiDung = layPost('noiDung');
$chon = (isset($_POST['sach']) && is_array($_POST['sach'])) ? array_values(array_filter($_POST['sach'], 'is_string')) : [];
$loi = []; $ketQua = '';

if ($hanhDong === 'ghinho') {
    ghiNhanThongTin($conn, $yc['ma'], $nhanVien['ma']);
    $ketQua = 'ghinho';
} elseif ($hanhDong === 'gui') {
    if ($noiDung === '') { $loi[] = 'Vui lòng nhập nội dung tư vấn.'; }
    if (count($chon) === 0) { $loi[] = 'Vui lòng chọn ít nhất một sách đề xuất (hoặc chọn "Chưa tìm thấy sách phù hợp").'; }
    $dsSach = [];
    foreach ($chon as $m) { $sc = timTheoMa($sachs, $m); if ($sc) { $dsSach[] = $sc; } }
    if (count($chon) > 0 && count($dsSach) === 0) { $loi[] = 'Sách đề xuất không hợp lệ.'; }
    if (count($loi) === 0) {
        $loiGhi = guiPhanHoi($conn, $yc['ma'], $nhanVien['ma'], $noiDung, $dsSach);
        if ($loiGhi === null) { $ketQua = 'gui'; } else { $loi[] = $loiGhi; }
    }
} else {
    chuyenHuong('khachhang-ho-tro-tu-van.php');
}
luuKetQua('ho_tro', ['ketQua' => $ketQua, 'loi' => $loi, 'noiDung' => $noiDung, 'chon' => $chon, 'yc' => $yc]);
chuyenHuong('khachhang-ho-tro-tu-van.php?ma=' . urlencode($ma));
