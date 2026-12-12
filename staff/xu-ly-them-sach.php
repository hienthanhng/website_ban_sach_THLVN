<?php
/* ============================================================
   XỬ LÝ THÊM SÁCH (chỉ nhận POST từ form sach-them.php)
   Các bước: kiểm tra dữ liệu -> lưu ảnh bìa -> INSERT vào bảng Sach
   (trạng thái "chờ duyệt") -> lưu kết quả vào session -> quay về sach-them.php.
   File du-lieu.php đã kiểm tra đăng nhập nhân viên và token CSRF.
   ============================================================ */
require_once __DIR__ . '/inc/du-lieu.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('sach-them.php'); }

// 1. Lấy dữ liệu từ form
$v = ['ten' => '', 'tacGia' => '', 'gia' => '', 'moTa' => '', 'danhMuc' => ''];
foreach ($v as $k => $_) {
    $v[$k] = layPost($k);
}

// 2. Kiểm tra hợp lệ
$loi = kiemTraHopLe($v);   // tên, tác giả, giá, mô tả (functions.php)
$dsDanhMuc = array_map('intval', array_column($danhMucs, 'MaDanhMuc'));
if (!ctype_digit($v['danhMuc']) || !in_array((int)$v['danhMuc'], $dsDanhMuc, true)) {
    $loi[] = 'Vui lòng chọn danh mục cho sách.';
}

// 3. Lưu ảnh bìa (nếu có) rồi ghi vào CSDL
if (count($loi) === 0) {
    list($anhBia, $loiAnh) = luuAnhBia(isset($_FILES['anhBia']) ? $_FILES['anhBia'] : null);
    if ($loiAnh) {
        $loi[] = $loiAnh;
    } else {
        $loiGhi = guiThongTinSach($conn, $v, $v['danhMuc'], $anhBia);
        if ($loiGhi !== null) { $loi[] = $loiGhi; }
    }
}

// 4. Báo kết quả cho trang form (mỗi kết quả chỉ hiện một lần)
luuKetQua('them_sach', ['ok' => count($loi) === 0, 'v' => $v, 'loi' => $loi]);
chuyenHuong('sach-them.php');
