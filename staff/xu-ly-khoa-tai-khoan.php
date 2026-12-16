<?php
/* XỬ LÝ KHÓA / MỞ KHÓA TÀI KHOẢN KHÁCH HÀNG (nhận POST từ khachhang-khoa-tai-khoan.php) */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    chuyenHuong('khachhang-khoa-tai-khoan.php');
}

$hanhDong = layPost('hanhDong');
if ($hanhDong === '') {
    $hanhDong = 'khoa';
}
$maChon    = layPost('kh');
$lyDo      = layPost('lyDo');
$q         = layPost('q');
$trangThai = layPost('trangThai');

$khach = timTheoMa($khachHangs, $maChon);
$loi = [];

if (!in_array($hanhDong, ['khoa', 'mo'], true)) {
    $loi[] = 'Thao tác không hợp lệ.';
} elseif (!$khach) {
    $loi[] = 'Không tìm thấy tài khoản khách hàng cần thao tác.';
} elseif ($hanhDong === 'khoa') {
    if ($khach['khoa']) {
        $loi[] = 'Tài khoản này đã bị khóa trước đó.';
    }
    if (!kiemTraLyDo($lyDo)) {
        $loi[] = 'Bắt buộc phải nhập lý do khóa tài khoản.';
    } elseif (mb_strlen($lyDo) > 500) {
        $loi[] = 'Lý do khóa tối đa 500 ký tự.';
    }
    if (count($loi) === 0) {
        $loiGhi = khoaTaiKhoan($conn, $khach['ma'], $lyDo);
        if ($loiGhi !== null) {
            $loi[] = $loiGhi;
        }
    }
} else { // mở khóa
    if (!$khach['khoa']) {
        $loi[] = 'Tài khoản này đang hoạt động.';
    } else {
        $loiGhi = moKhoaTaiKhoan($conn, $khach['ma']);
        if ($loiGhi !== null) {
            $loi[] = $loiGhi;
        }
    }
}

luuKetQua('khoa_tai_khoan', [
    'ok'       => count($loi) === 0,
    'hanhDong' => $hanhDong,
    'loi'      => $loi,
    'khach'    => $khach,
    'lyDo'     => $lyDo,
    'maChon'   => $maChon,
]);

$thamSo = [];
if ($q !== '') {
    $thamSo['q'] = $q;
}
if ($trangThai !== '') {
    $thamSo['trangThai'] = $trangThai;
}
$duongDan = 'khachhang-khoa-tai-khoan.php' . ($thamSo ? '?' . http_build_query($thamSo) : '');
chuyenHuong($duongDan);
