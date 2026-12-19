<?php
/* XỬ LÝ LẬP / HỦY PHIẾU NHẬP KHO (nhận POST từ kho-lap-phieu-nhap.php) */
require_once __DIR__ . '/inc/du-lieu.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { chuyenHuong('kho-lap-phieu-nhap.php'); }

$hanhDong = layPost('hanhDong');

/* --- 1. HỦY PHIẾU NHẬP KHO --- */
if ($hanhDong === 'huy_phieu') {
    $maPhieuRaw = ltrim(layPost('maPhieu'), '#');
    $ngayHuy    = layPost('ngayHuy');
    $lyDoHuy    = layPost('lyDoHuy');
    $ketQuaHuy  = [];

    $loiHuy = huyPhieuKho(
        $conn,
        ctype_digit($maPhieuRaw) ? (int)$maPhieuRaw : 0,
        'nhap kho',
        $nhanVien['ma'],
        $nhanVien['ten'],
        $ngayHuy,
        $lyDoHuy,
        $ketQuaHuy
    );

    luuKetQua('huy_phieu_nhap', [
        'ok'      => $loiHuy === null,
        'loi'     => $loiHuy ?? '',
        'maPhieu' => $maPhieuRaw,
        'ngayHuy' => $ngayHuy,
        'lyDoHuy' => $lyDoHuy,
        'chiTiet' => $ketQuaHuy,
    ]);
    chuyenHuong('kho-lap-phieu-nhap.php');
}

/* --- 2. ĐỌC DỮ LIỆU PHIẾU NHẬP --- */
$ncc       = layPost('ncc');
$ngay      = layPost('ngay');
$dsSach    = (isset($_POST['sach']) && is_array($_POST['sach'])) ? $_POST['sach'] : [];
$dsSl      = (isset($_POST['sl']) && is_array($_POST['sl'])) ? $_POST['sl'] : [];
$dsDg      = (isset($_POST['dg']) && is_array($_POST['dg'])) ? $_POST['dg'] : [];

$dongForm = [];
foreach ($dsSach as $i => $m) {
    if (!is_string($m)) { continue; }
    $dongForm[] = [
        'ma' => $m,
        'sl' => (isset($dsSl[$i]) && is_string($dsSl[$i])) ? $dsSl[$i] : '',
        'dg' => (isset($dsDg[$i]) && is_string($dsDg[$i])) ? $dsDg[$i] : '',
    ];
}

/* Quay lại chỉnh sửa từ bước xác nhận giá */
if ($hanhDong === 'quay_lai') {
    luuKetQua('phieu_nhap', [
        'buoc'     => 'nhap',
        'ok'       => false,
        'ncc'      => $ncc,
        'ngay'     => $ngay,
        'loi'      => [],
        'dongForm' => $dongForm,
    ]);
    chuyenHuong('kho-lap-phieu-nhap.php');
}

/* --- 3. KIỂM TRA DỮ LIỆU LẬP PHIẾU NHẬP --- */
$loi  = [];
$dong = [];
if ($ncc === '') { $loi[] = 'Vui lòng nhập nhà cung cấp.'; }
if ($ngay !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) {
    $loi[] = 'Ngày nhập không hợp lệ.';
}

foreach ($dsSach as $i => $ma) {
    $sl = isset($dsSl[$i]) && is_string($dsSl[$i]) ? trim($dsSl[$i]) : '';
    $dg = isset($dsDg[$i]) && is_string($dsDg[$i]) ? trim($dsDg[$i]) : '';
    if (!is_string($ma)) { continue; }
    if ($ma === '' && $sl === '' && $dg === '') { continue; }
    if ($ma === '') { $loi[] = 'Dòng ' . ($i + 1) . ': chưa chọn sách.'; continue; }
    if (!timTheoMa($sachs, $ma)) { $loi[] = 'Dòng ' . ($i + 1) . ': sách không tồn tại.'; continue; }
    if (!ctype_digit($sl) || (int)$sl <= 0) { $loi[] = 'Dòng ' . ($i + 1) . ': số lượng nhập phải là số nguyên lớn hơn 0.'; continue; }
    if ($dg === '' || !is_numeric($dg) || (float)$dg <= 0) {
        $loi[] = 'Dòng ' . ($i + 1) . ': vui lòng nhập đơn giá nhập lớn hơn 0.';
        continue;
    }
    $dong[] = ['ma' => $ma, 'sl' => (int)$sl, 'donGia' => (float)$dg];
}
if (count($dong) === 0 && count($loi) === 0) { $loi[] = 'Phiếu nhập cần ít nhất một dòng sách.'; }

/* --- 4. KIỂM TRA CHÊNH LỆCH VỚI GIÁ SÁCH TRONG CSDL (nếu chưa xác nhận lại) --- */
$daXacNhanGia = layPost('xacNhanGia') === '1';
if (count($loi) === 0 && !$daXacNhanGia) {
    $canhBaoGia = [];
    foreach ($dong as $d) {
        $s = timTheoMa($sachs, (string)$d['ma']);
        if (!$s) { continue; }
        $giaDb   = (float)$s['gia'];
        $giaNhap = (float)$d['donGia'];
        if (abs($giaNhap - $giaDb) > 0.001) {
            $canhBaoGia[] = [
                'ten'     => $s['ten'],
                'sl'      => $d['sl'],
                'giaDb'   => $giaDb,
                'giaNhap' => $giaNhap,
            ];
        }
    }
    if ($canhBaoGia) {
        luuKetQua('phieu_nhap', [
            'buoc'       => 'xac_nhan_gia',
            'ok'         => false,
            'ncc'        => $ncc,
            'ngay'       => $ngay,
            'loi'        => [],
            'canhBaoGia' => $canhBaoGia,
            'dongForm'   => $dongForm,
        ]);
        chuyenHuong('kho-lap-phieu-nhap.php');
    }
}

/* --- 5. LƯU PHIẾU NHẬP VÀO CSDL --- */
$rows = [];
$tongTienPhieu = 0.0;
$maPhieuMoi = 0;

if (count($loi) === 0) {
    $gopHienThi = [];
    foreach ($dong as $d) {
        $m = (string)$d['ma'];
        if (!isset($gopHienThi[$m])) {
            $gopHienThi[$m] = ['sl' => 0, 'thanhTien' => 0.0];
        }
        $gopHienThi[$m]['sl'] += $d['sl'];
        $gopHienThi[$m]['thanhTien'] += $d['sl'] * $d['donGia'];
    }
    foreach ($gopHienThi as $m => $info) {
        $s = timTheoMa($sachs, (string)$m);
        if (!$s) { continue; }
        $tongTienPhieu += $info['thanhTien'];
        $rows[] = [
            'ten'       => $s['ten'],
            'sl'        => $info['sl'],
            'truoc'     => $s['ton'],
            'sau'       => $s['ton'] + $info['sl'],
            'thanhTien' => $info['thanhTien'],
        ];
    }

    $loiGhi = guiPhieuNhap($conn, $nhanVien['ma'], $ncc, $dong, $ngay !== '' ? $ngay : null, $maPhieuMoi);
    if ($loiGhi !== null) { $loi[] = $loiGhi; }
}

luuKetQua('phieu_nhap', [
    'buoc'          => count($loi) === 0 ? 'xong' : 'nhap',
    'ok'            => count($loi) === 0,
    'maPhieu'       => $maPhieuMoi,
    'ncc'           => $ncc,
    'ngay'          => $ngay,
    'loi'           => $loi,
    'rows'          => $rows,
    'tongTienPhieu' => $tongTienPhieu,
    'dongForm'      => $dongForm,
]);
chuyenHuong('kho-lap-phieu-nhap.php');
