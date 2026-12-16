<?php
/* XỬ LÝ SỬA SÁCH (nhận POST từ sach-sua.php) -> kiểm tra -> UPDATE bảng Sach -> quay về trang sửa */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('sach-sua.php'); }

$ma = layPost('ma');
if (!layThongTinSach($conn, $ma)) { chuyenHuong('sach-sua.php'); }

$v = [
    'ten'     => layPost('ten'),
    'tacGia'  => layPost('tacGia'),
    'gia'     => layPost('gia'),
    'moTa'    => layPost('moTa'),
    'danhMuc' => layPost('danhMuc'),
    'nxb'     => layPost('nxb'),
    'namXB'   => layPost('namXB'),
    'isbn'    => layPost('isbn'),
];

$loi = kiemTraHopLe($v, false);
$dsDanhMuc = array_map('intval', array_column($danhMucs, 'MaDanhMuc'));
if (!ctype_digit($v['danhMuc']) || !in_array((int)$v['danhMuc'], $dsDanhMuc, true)) {
    $loi[] = 'Vui lòng chọn danh mục hợp lệ.';
}
if ($v['namXB'] !== '' && (!ctype_digit($v['namXB']) || (int)$v['namXB'] < 1900 || (int)$v['namXB'] > (int)date('Y') + 1)) {
    $loi[] = 'Năm xuất bản không hợp lệ.';
}
if (mb_strlen($v['isbn']) > 20) {
    $loi[] = 'ISBN tối đa 20 ký tự.';
}

if (count($loi) === 0) {
    list($anhBia, $loiAnh) = luuAnhBia(isset($_FILES['anhBia']) ? $_FILES['anhBia'] : null);
    if ($loiAnh) {
        $loi[] = $loiAnh;
    } else {
        $v['anhBia'] = $anhBia;
        $loiGhi = capNhatSach($conn, $ma, $v);
        if ($loiGhi !== null) { $loi[] = $loiGhi; }
    }
}
luuKetQua('sua_sach', ['ok' => count($loi) === 0, 'v' => $v, 'loi' => $loi]);
chuyenHuong('sach-sua.php?ma=' . urlencode($ma));
