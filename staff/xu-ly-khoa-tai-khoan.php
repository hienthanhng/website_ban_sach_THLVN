<?php
/* XỬ LÝ KHÓA TÀI KHOẢN KHÁCH HÀNG (nhận POST từ khachhang-khoa-tai-khoan.php) - bắt buộc có lý do */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('khachhang-khoa-tai-khoan.php'); }

$maChon = layPost('kh');
$lyDo = layPost('lyDo');
$khach = timTheoMa($khachHangs, $maChon);
$loi = [];
if (!$khach) { $loi[] = 'Vui lòng chọn tài khoản khách hàng cần khóa.'; }
elseif ($khach['khoa']) { $loi[] = 'Tài khoản này đã bị khóa trước đó.'; }
if (!kiemTraLyDo($lyDo)) { $loi[] = 'Bắt buộc phải nhập lý do khóa tài khoản.'; }
if (count($loi) === 0) {
    $loiGhi = khoaTaiKhoan($conn, $khach['ma'], $lyDo);
    if ($loiGhi !== null) { $loi[] = $loiGhi; }
}
luuKetQua('khoa_tai_khoan', ['ok' => count($loi) === 0, 'loi' => $loi, 'khach' => $khach, 'lyDo' => $lyDo, 'maChon' => $maChon]);
chuyenHuong('khachhang-khoa-tai-khoan.php');
