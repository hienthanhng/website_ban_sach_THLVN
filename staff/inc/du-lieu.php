<?php
/* ============================================================
   LỚP DỮ LIỆU CỦA TRANG NHÂN VIÊN (đọc/ghi CSDL website_ban_sach)
   - Nạp db.php (kết nối $conn), functions.php (hàm dùng chung), kiểm tra quyền nhân viên.
   - Các hàm lay...()   : SELECT, trả về mảng cùng dạng với dữ liệu mẫu cũ ('ma', 'ten', ...).
   - Các hàm ghi (xacNhanDon, themSach, phieuNhap...): trả về null nếu thành công,
     hoặc chuỗi thông báo lỗi nếu thất bại.
   - Mọi câu SQL đều dùng prepared statement.
   Tìm db.php ở thư mục cha: chạy được cả khi file nằm ở gốc dự án lẫn trong staff/.
   ============================================================ */
$gocDuAn = is_file(dirname(__DIR__) . '/db.php') ? dirname(__DIR__) : dirname(__DIR__, 2);
define('GOC_DU_AN', $gocDuAn);

require_once GOC_DU_AN . '/db.php';              // tạo $conn (mysqli) + session
require_once GOC_DU_AN . '/functions.php';
require_once GOC_DU_AN . '/both/auth_check.php';

requireRole(ROLE_STAFF);                         // chỉ nhân viên mới vào được
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // lỗi SQL -> ngoại lệ

// Form POST nào cũng phải có token CSRF (xem csrfField() trong functions.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfKiemTra()) {
    http_response_code(403);
    die('Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang và thử lại.');
}

// Đặt true khi cần xem lỗi SQL chi tiết ngay trên trang (chỉ bật lúc sửa lỗi, không bật khi nộp/triển khai)
if (!defined('STAFF_DEBUG')) { define('STAFF_DEBUG', false); }

$NGUONG = 5;   // tồn kho <= 5 là "sắp hết" (nhóm có thể đổi con số này)

/* ---------- Hàm truy vấn dùng chung ---------- */

// SELECT -> mảng các dòng
function truyVan($conn, $sql, $types = '', $params = [])
{
    $stmt = $conn->prepare($sql);
    if ($types !== '') { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $kq = $stmt->get_result();
    $rows = $kq ? $kq->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

// INSERT/UPDATE/DELETE -> số dòng bị ảnh hưởng
function thucThi($conn, $sql, $types = '', $params = [])
{
    $stmt = $conn->prepare($sql);
    if ($types !== '') { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $n = $stmt->affected_rows;
    $stmt->close();
    return $n;
}

// Chạy $viec trong 1 transaction. $viec trả về null (thành công) hoặc chuỗi lỗi (rollback).
function trongGiaoDich($conn, callable $viec)
{
    $conn->begin_transaction();
    try {
        $loi = $viec();
        if ($loi !== null) { $conn->rollback(); return $loi; }
        $conn->commit();
        return null;
    } catch (Throwable $ex) {
        $conn->rollback();
        error_log('[staff] ' . $ex->getMessage());
        return 'Lỗi hệ thống khi lưu dữ liệu, vui lòng thử lại.' . (STAFF_DEBUG ? ' [' . $ex->getMessage() . ']' : '');
    }
}

/* ---------- ĐỌC DỮ LIỆU ---------- */

function layNhanVien($conn)
{
    $r = truyVan($conn, "SELECT HoTen FROM NhanVien WHERE MaNhanVien = ?", 'i', [(int)$_SESSION['user_id']]);
    $ten = $r ? $r[0]['HoTen'] : (isset($_SESSION['fullname']) ? $_SESSION['fullname'] : 'Nhân viên');
    // coHoSo = false: tài khoản có vai trò nhân viên nhưng chưa có dòng trong bảng NhanVien
    return ['ma' => (int)$_SESSION['user_id'], 'ten' => $ten, 'vaiTro' => 'Nhân viên', 'chuCai' => chuCaiDau($ten), 'coHoSo' => (bool)$r];
}

function layDanhsachSach($conn)
{
    $out = [];
    $rows = truyVan($conn, "SELECT MaSach, TenSach, TacGia, NhaXuatBan, NamXuatBan, ISBN, GiaBan, SoLuongTon, MoTa, AnhBia, TrangThai, TrangThaiDuyet, MaDanhMuc
                              FROM Sach ORDER BY MaSach");
    foreach ($rows as $r) {
        $out[] = [
            'ma' => (string)$r['MaSach'], 'ten' => $r['TenSach'], 'tacGia' => (string)$r['TacGia'],
            'nxb' => (string)$r['NhaXuatBan'], 'namXB' => $r['NamXuatBan'] !== null ? (string)$r['NamXuatBan'] : '',
            'isbn' => (string)$r['ISBN'], 'anhBia' => (string)$r['AnhBia'],
            'maDanhMuc' => (string)$r['MaDanhMuc'],
            'gia' => (int)$r['GiaBan'], 'ton' => (int)$r['SoLuongTon'], 'moTa' => (string)$r['MoTa'],
            'trangThai' => $r['TrangThai'], 'duyet' => $r['TrangThaiDuyet'],
        ];
    }
    return $out;
}

function layDanhMucs($conn)
{
    return truyVan($conn, "SELECT MaDanhMuc, TenDanhMuc FROM DanhMuc ORDER BY TenDanhMuc");
}

function layDonHangs($conn)
{
    $out = [];
    $rows = truyVan($conn, "SELECT d.MaDonHang, d.NgayDat, d.TrangThai, d.SoDienThoaiNhan, d.DiaChiGiao,
                                   d.MaKhachHang, k.HoTen
                              FROM DonHang d JOIN KhachHang k ON k.MaKhachHang = d.MaKhachHang
                             ORDER BY d.NgayDat DESC, d.MaDonHang DESC");
    foreach ($rows as $r) {
        $out[$r['MaDonHang']] = [
            'ma' => (string)$r['MaDonHang'], 'khach' => $r['HoTen'], 'maKhach' => (string)$r['MaKhachHang'],
            'sdt' => (string)$r['SoDienThoaiNhan'], 'diaChi' => (string)$r['DiaChiGiao'],
            'ngay' => dinhDangNgay($r['NgayDat']), 'trangThai' => trangThaiDonUi($r['TrangThai']), 'items' => [],
        ];
    }
    foreach (truyVan($conn, "SELECT MaDonHang, MaSach, SoLuong, DonGia FROM ChiTietDonHang ORDER BY MaSach") as $c) {
        if (isset($out[$c['MaDonHang']])) {
            $out[$c['MaDonHang']]['items'][] = ['ma' => (string)$c['MaSach'], 'sl' => (int)$c['SoLuong'], 'gia' => (int)$c['DonGia']];
        }
    }
    return array_values($out);
}

function layKhachHangs($conn)
{
    $out = [];
    $rows = truyVan($conn, "SELECT k.MaKhachHang, k.HoTen, k.SoDienThoai, t.TenDangNhap, t.Email, t.TrangThai, t.LyDoKhoa
                              FROM KhachHang k JOIN TaiKhoan t ON t.MaTaiKhoan = k.MaKhachHang
                             ORDER BY k.MaKhachHang");
    foreach ($rows as $r) {
        $out[] = [
            'ma' => (string)$r['MaKhachHang'], 'ten' => $r['HoTen'], 'tenDangNhap' => $r['TenDangNhap'],
            'sdt' => (string)$r['SoDienThoai'], 'email' => $r['Email'],
            'khoa' => ($r['TrangThai'] === 'bi khoa'), 'lyDoKhoa' => (string)$r['LyDoKhoa'],
        ];
    }
    return $out;
}

// Yêu cầu đổi/trả đang chờ duyệt
function layDoiTras($conn)
{
    $out = [];
    $rows = truyVan($conn, "SELECT y.MaYeuCauDoiTra, y.MaDonHang, y.LoaiYeuCau, y.LyDo, y.NgayTao, k.HoTen
                              FROM YeuCauDoiTra y
                              JOIN DonHang d ON d.MaDonHang = y.MaDonHang
                              JOIN KhachHang k ON k.MaKhachHang = d.MaKhachHang
                             WHERE y.TrangThai = 'cho duyet' ORDER BY y.NgayTao DESC");
    foreach ($rows as $r) {
        $out[$r['MaYeuCauDoiTra']] = [
            'ma' => (string)$r['MaYeuCauDoiTra'], 'donHang' => (string)$r['MaDonHang'], 'khach' => $r['HoTen'],
            'ngay' => dinhDangNgay($r['NgayTao']), 'lyDo' => $r['LyDo'],
            'loai' => ($r['LoaiYeuCau'] === 'doi hang' ? 'Đổi hàng' : 'Trả hàng'),
            'sach' => '', 'sl' => 0,
        ];
    }
    $ten = [];
    foreach (truyVan($conn, "SELECT c.MaYeuCauDoiTra, c.SoLuong, s.TenSach
                               FROM ChiTietYeuCauDoiTra c JOIN Sach s ON s.MaSach = c.MaSach") as $c) {
        if (!isset($out[$c['MaYeuCauDoiTra']])) { continue; }
        $ten[$c['MaYeuCauDoiTra']][] = $c['TenSach'];
        $out[$c['MaYeuCauDoiTra']]['sl'] += (int)$c['SoLuong'];
    }
    foreach ($ten as $id => $ds) { $out[$id]['sach'] = implode(', ', $ds); }
    return array_values($out);
}

// Yêu cầu hỗ trợ chưa phản hồi
function layHoTros($conn)
{
    $out = [];
    $rows = truyVan($conn, "SELECT y.MaYeuCauHoTro, y.MaKhachHang, y.TieuDe, y.NoiDung, y.NgayTao, k.HoTen
                              FROM YeuCauHoTro y JOIN KhachHang k ON k.MaKhachHang = y.MaKhachHang
                             WHERE y.TrangThai IN ('moi', 'dang xu ly') ORDER BY y.NgayTao DESC");
    foreach ($rows as $r) {
        $out[] = ['ma' => (string)$r['MaYeuCauHoTro'], 'maKhach' => (string)$r['MaKhachHang'], 'khach' => $r['HoTen'],
                  'tieuDe' => $r['TieuDe'], 'ngay' => dinhDangNgay($r['NgayTao']), 'noiDung' => $r['NoiDung']];
    }
    return $out;
}

// CtrlSuaSach::layThongTinSach(maSach)
function layThongTinSach($conn, $maSach)
{
    return timTheoMa(layDanhsachSach($conn), (string)$maSach);
}

// CtrlXemTonKho::layTonKho() - danh sách sách kèm tồn kho (không tính sách đã ẩn)
function layTonKho($conn)
{
    return array_values(array_filter(layDanhsachSach($conn), function ($s) { return $s['trangThai'] !== 'an'; }));
}

// CtrlXacNhanDon / CtrlXemDonDaXacNhan::layChiTietDon(maDon)
function layChiTietDon($conn, $maDon)
{
    return timTheoMa(layDonHangs($conn), (string)$maDon);
}

// CtrlXuLyDoiTra::layYeuCau(maYC)
function layYeuCau($conn, $maYC)
{
    return timTheoMa(layDoiTras($conn), (string)$maYC);
}

// Tổng tiền hàng của đơn (tổng DonGia x SoLuong các dòng chi tiết)
function tongDon($don, $sachs = null)
{
    $t = 0;
    foreach ($don['items'] as $it) { $t += $it['gia'] * $it['sl']; }
    return $t;
}

// Nạp (hoặc nạp lại sau khi ghi) toàn bộ dữ liệu vào biến toàn cục cho các trang dùng
function napDuLieu($conn)
{
    global $nhanVien, $sachs, $donHangs, $khachHangs, $doiTras, $hoTros, $danhMucs, $soViecCanXuLy, $NGUONG;
    $nhanVien   = layNhanVien($conn);
    $sachs      = layDanhsachSach($conn);
    $donHangs   = layDonHangs($conn);
    $khachHangs = layKhachHangs($conn);
    $doiTras    = layDoiTras($conn);
    $hoTros     = layHoTros($conn);
    $danhMucs   = layDanhMucs($conn);
    $soViecCanXuLy = count(array_filter($donHangs, function ($d) { return $d['trangThai'] === 'cho'; }))
                   + count(array_filter($sachs, function ($s) use ($NGUONG) { return $s['trangThai'] !== 'an' && $s['ton'] <= $NGUONG; }))
                   + count($doiTras) + count($hoTros);
}
napDuLieu($conn);

// Các phiếu kho/đơn hàng ghi MaNhanVien (khóa ngoại tới NhanVien) nên tài khoản phải có hồ sơ nhân viên
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$nhanVien['coHoSo']) {
    http_response_code(403);
    die('Tài khoản đang đăng nhập có vai trò nhân viên nhưng chưa có hồ sơ trong bảng NhanVien (MaNhanVien = ' . (int)$_SESSION['user_id'] . '). Hãy thêm hồ sơ nhân viên cho tài khoản này hoặc đăng nhập bằng tài khoản nhân viên khác.');
}

/* ---------- GHI DỮ LIỆU ---------- */

// Gộp các dòng trùng sách: [['ma'=>'1','sl'=>2], ['ma'=>'1','sl'=>3]] -> [1 => 5]
function gopDong($dong)
{
    $g = [];
    foreach ($dong as $d) { $m = (int)$d['ma']; $g[$m] = (isset($g[$m]) ? $g[$m] : 0) + (int)$d['sl']; }
    return $g;
}

// --- Đơn hàng ---
function xacNhanDon($conn, $maDon, $maNV)
{
    return trongGiaoDich($conn, function () use ($conn, $maDon, $maNV) {
        $d = truyVan($conn, "SELECT TrangThai FROM DonHang WHERE MaDonHang = ? FOR UPDATE", 'i', [(int)$maDon]);
        if (!$d || $d[0]['TrangThai'] !== 'cho xac nhan') { return 'Đơn hàng không còn ở trạng thái chờ xác nhận.'; }
        // kiểm tra lại tồn kho (có khóa dòng) trước khi xác nhận
        $thieu = truyVan($conn, "SELECT s.TenSach, s.SoLuongTon, c.SoLuong FROM ChiTietDonHang c
                                   JOIN Sach s ON s.MaSach = c.MaSach
                                  WHERE c.MaDonHang = ? AND s.SoLuongTon < c.SoLuong FOR UPDATE", 'i', [(int)$maDon]);
        if ($thieu) { return 'Sách "' . $thieu[0]['TenSach'] . '" không đủ tồn kho.'; }
        thucThi($conn, "UPDATE DonHang SET TrangThai = 'da xac nhan', MaNhanVien = ? WHERE MaDonHang = ?", 'ii', [$maNV, (int)$maDon]);
        return null;
    });
}

function tuChoiDon($conn, $maDon, $maNV)
{
    $n = thucThi($conn, "UPDATE DonHang SET TrangThai = 'da huy', MaNhanVien = ?
                          WHERE MaDonHang = ? AND TrangThai = 'cho xac nhan'", 'ii', [$maNV, (int)$maDon]);
    return $n === 1 ? null : 'Đơn hàng không còn ở trạng thái chờ xác nhận.';
}

// Đơn đã xác nhận -> "Đã giao cho đơn vị vận chuyển": lập phiếu xuất kho, trigger tự trừ tồn kho
function capNhatTrangThai($conn, $maDon, $maNV)
{
    return trongGiaoDich($conn, function () use ($conn, $maDon, $maNV) {
        $n = thucThi($conn, "UPDATE DonHang SET TrangThai = 'dang giao' WHERE MaDonHang = ? AND TrangThai = 'da xac nhan'", 'i', [(int)$maDon]);
        if ($n !== 1) { return 'Đơn hàng không ở trạng thái "Đã xác nhận".'; }
        thucThi($conn, "INSERT INTO PhieuKho (LoaiPhieu, LyDo, MaNhanVien, MaDonHang)
                        VALUES ('xuat kho', 'Giao hàng cho đơn vị vận chuyển', ?, ?)", 'ii', [$maNV, (int)$maDon]);
        $maPhieu = $conn->insert_id;
        thucThi($conn, "INSERT INTO ChiTietPhieuKho (MaPhieu, MaSach, SoLuong, DonGia)
                        SELECT ?, MaSach, SoLuong, DonGia FROM ChiTietDonHang WHERE MaDonHang = ?", 'ii', [$maPhieu, (int)$maDon]);
        return null;
    });
}

// --- Sách ---
function luuAnhBia($file)
{
    // trả về [đường dẫn lưu trong CSDL | null, lỗi | null]
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) { return [null, null]; }
    if ($file['error'] !== UPLOAD_ERR_OK) { return [null, 'Tải ảnh bìa lên không thành công.']; }
    if ($file['size'] > 2 * 1024 * 1024) { return [null, 'Ảnh bìa không được quá 2MB.']; }
    $duoi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($duoi, ['jpg', 'jpeg', 'png', 'webp'], true) || @getimagesize($file['tmp_name']) === false) {
        return [null, 'Ảnh bìa chỉ nhận định dạng JPG, PNG hoặc WEBP hợp lệ.'];
    }
    $thuMuc = GOC_DU_AN . '/uploads/books';
    if (!is_dir($thuMuc) && !mkdir($thuMuc, 0775, true)) { return [null, 'Không tạo được thư mục lưu ảnh.']; }
    $ten = bin2hex(random_bytes(8)) . '.' . $duoi;
    if (!move_uploaded_file($file['tmp_name'], $thuMuc . '/' . $ten)) { return [null, 'Không lưu được ảnh bìa.']; }
    return ['uploads/books/' . $ten, null];
}

// Sách mới luôn ở trạng thái "chờ duyệt" để quản trị viên duyệt
function guiThongTinSach($conn, $v, $maDanhMuc, $anhBia)
{
    try {
        thucThi($conn, "INSERT INTO Sach (TenSach, TacGia, GiaBan, SoLuongTon, MoTa, AnhBia, TrangThai, TrangThaiDuyet, MaDanhMuc)
                        VALUES (?, ?, ?, 0, ?, ?, 'dang ban', 'cho duyet', ?)",
                'ssissi', [$v['ten'], $v['tacGia'], (int)$v['gia'], $v['moTa'], $anhBia, (int)$maDanhMuc]);
        return null;
    } catch (Throwable $ex) {
        error_log('[staff] ' . $ex->getMessage());
        return 'Không lưu được sách, vui lòng thử lại.';
    }
}

function capNhatSach($conn, $maSach, $v)
{
    $nxb    = ($v['nxb'] ?? '') !== '' ? $v['nxb'] : null;
    $namXB  = ($v['namXB'] ?? '') !== '' ? (int)$v['namXB'] : null;
    $isbn   = ($v['isbn'] ?? '') !== '' ? $v['isbn'] : null;
    $maDM   = !empty($v['danhMuc']) ? (int)$v['danhMuc'] : null;
    $anhBia = $v['anhBia'] ?? null;

    try {
        if ($anhBia !== null && $maDM !== null) {
            thucThi($conn, "UPDATE Sach SET TenSach = ?, TacGia = ?, GiaBan = ?, MoTa = ?, NhaXuatBan = ?, NamXuatBan = ?, ISBN = ?, MaDanhMuc = ?, AnhBia = ? WHERE MaSach = ?",
                    'ssissisisi', [$v['ten'], $v['tacGia'], (int)$v['gia'], $v['moTa'], $nxb, $namXB, $isbn, $maDM, $anhBia, (int)$maSach]);
        } elseif ($maDM !== null) {
            thucThi($conn, "UPDATE Sach SET TenSach = ?, TacGia = ?, GiaBan = ?, MoTa = ?, NhaXuatBan = ?, NamXuatBan = ?, ISBN = ?, MaDanhMuc = ? WHERE MaSach = ?",
                    'ssissisii', [$v['ten'], $v['tacGia'], (int)$v['gia'], $v['moTa'], $nxb, $namXB, $isbn, $maDM, (int)$maSach]);
        } else {
            thucThi($conn, "UPDATE Sach SET TenSach = ?, TacGia = ?, GiaBan = ?, MoTa = ? WHERE MaSach = ?",
                    'ssisi', [$v['ten'], $v['tacGia'], (int)$v['gia'], $v['moTa'], (int)$maSach]);
        }
        return null;
    } catch (Throwable $ex) {
        return ($conn->errno === 1062 || $ex->getCode() === 1062)
            ? 'Mã ISBN này đã thuộc về một cuốn sách khác.'
            : 'Không cập nhật được thông tin sách, vui lòng thử lại.';
    }
}

function anSach($conn, $maSach)
{
    thucThi($conn, "UPDATE Sach SET TrangThai = 'an' WHERE MaSach = ?", 'i', [(int)$maSach]);
    return null;
}

function hienSach($conn, $maSach)
{
    thucThi($conn, "UPDATE Sach SET TrangThai = 'dang ban' WHERE MaSach = ?", 'i', [(int)$maSach]);
    return null;
}

// --- Kho (bảng PhieuKho + ChiTietPhieuKho; trigger trong CSDL tự cập nhật Sach.SoLuongTon) ---
function guiPhieuNhap($conn, $maNV, $nhaCungCap, $dong, $ngay = null, &$maPhieuMoi = 0)
{
    $maPhieuMoi = 0;
    return trongGiaoDich($conn, function () use ($conn, $maNV, $nhaCungCap, $dong, $ngay, &$maPhieuMoi) {
        $gop = [];
        foreach ($dong as $d) {
            $m  = (int)$d['ma'];
            $sl = (int)$d['sl'];
            $dg = isset($d['donGia']) && $d['donGia'] !== null ? (float)$d['donGia'] : 0.0;
            if (!isset($gop[$m])) {
                $gop[$m] = ['sl' => 0, 'thanhTien' => 0.0, 'donGia' => $dg];
            }
            $gop[$m]['sl'] += $sl;
            $gop[$m]['thanhTien'] += $sl * $dg;
        }

        $tongTien = 0.0;
        foreach ($gop as $m => &$ct) {
            $ct['donGia'] = $ct['sl'] > 0 ? round($ct['thanhTien'] / $ct['sl'], 2) : 0.0;
            $tongTien += $ct['thanhTien'];
        }
        unset($ct);

        $ngayLap = ($ngay && preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) ? ($ngay . ' ' . date('H:i:s')) : date('Y-m-d H:i:s');

        thucThi($conn, "INSERT INTO PhieuKho (LoaiPhieu, NgayLap, NhaCungCap, TongTien, MaNhanVien) VALUES ('nhap kho', ?, ?, ?, ?)",
                'ssdi', [$ngayLap, $nhaCungCap, $tongTien, $maNV]);
        $maPhieu = (int)$conn->insert_id;
        foreach ($gop as $maSach => $ct) {
            thucThi($conn, "INSERT INTO ChiTietPhieuKho (MaPhieu, MaSach, SoLuong, DonGia) VALUES (?, ?, ?, ?)",
                    'iiid', [$maPhieu, $maSach, $ct['sl'], $ct['donGia']]);
        }
        $maPhieuMoi = $maPhieu;
        return null;
    });
}

function guiPhieuXuat($conn, $maNV, $lyDo, $dong, $ngay = null, &$maPhieuMoi = 0)
{
    $maPhieuMoi = 0;
    return trongGiaoDich($conn, function () use ($conn, $maNV, $lyDo, $dong, $ngay, &$maPhieuMoi) {
        $gop = gopDong($dong);
        foreach ($gop as $maSach => $sl) {   // khóa dòng + kiểm tra lại tồn kho
            $s = truyVan($conn, "SELECT TenSach, SoLuongTon FROM Sach WHERE MaSach = ? FOR UPDATE", 'i', [$maSach]);
            if (!$s) { return 'Không tìm thấy sách đã chọn.'; }
            if ($sl > (int)$s[0]['SoLuongTon']) { return 'Không đủ số lượng tồn kho: "' . $s[0]['TenSach'] . '" chỉ còn ' . $s[0]['SoLuongTon'] . ' cuốn.'; }
        }
        $ngayLap = ($ngay && preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) ? ($ngay . ' ' . date('H:i:s')) : date('Y-m-d H:i:s');
        thucThi($conn, "INSERT INTO PhieuKho (LoaiPhieu, NgayLap, LyDo, MaNhanVien) VALUES ('xuat kho', ?, ?, ?)", 'ssi', [$ngayLap, $lyDo, $maNV]);
        $maPhieu = (int)$conn->insert_id;
        foreach ($gop as $maSach => $sl) {
            thucThi($conn, "INSERT INTO ChiTietPhieuKho (MaPhieu, MaSach, SoLuong) VALUES (?, ?, ?)", 'iii', [$maPhieu, $maSach, $sl]);
        }
        $maPhieuMoi = $maPhieu;
        return null;
    });
}

// Hủy phiếu nhập / xuất kho theo MaPhieu (lưu trạng thái & lý do hủy vào PhieuKho.GhiChu, hoàn tác tồn kho).
// Trả về null nếu thành công, hoặc chuỗi thông báo lỗi nếu thất bại.
function huyPhieuKho($conn, $maPhieu, $loaiMongMuon, $maNV, $tenNV, $ngayHuy, $lyDoHuy, &$ketQuaHuy = [])
{
    $maPhieu  = (int)$maPhieu;
    $lyDoHuy  = trim((string)$lyDoHuy);
    $ketQuaHuy = [];

    if ($maPhieu <= 0) {
        return 'Vui lòng nhập mã phiếu hợp lệ (số nguyên dương).';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$ngayHuy)) {
        return 'Ngày hủy phiếu không hợp lệ.';
    }
    if ($lyDoHuy === '') {
        return 'Bắt buộc phải nhập lý do hủy phiếu.';
    }
    if (mb_strlen($lyDoHuy) > 500) {
        return 'Lý do hủy tối đa 500 ký tự.';
    }

    return trongGiaoDich($conn, function () use ($conn, $maPhieu, $loaiMongMuon, $maNV, $tenNV, $ngayHuy, $lyDoHuy, &$ketQuaHuy) {
        $rows = truyVan(
            $conn,
            "SELECT MaPhieu, LoaiPhieu, NgayLap, NhaCungCap, LyDo, TongTien, GhiChu, MaDonHang
               FROM PhieuKho WHERE MaPhieu = ? FOR UPDATE",
            'i',
            [$maPhieu]
        );
        if (!$rows) {
            return 'Không tìm thấy phiếu kho có mã #' . $maPhieu . '.';
        }
        $phieu = $rows[0];
        if ($phieu['LoaiPhieu'] !== $loaiMongMuon) {
            $tenLoai = [
                'nhap kho' => 'phiếu nhập kho',
                'xuat kho' => 'phiếu xuất kho',
                'kiem ke'  => 'phiếu kiểm kê',
            ][$phieu['LoaiPhieu']] ?? $phieu['LoaiPhieu'];
            return 'Phiếu #' . $maPhieu . ' là ' . $tenLoai . ', không thể hủy tại trang này.';
        }
        if (!empty($phieu['MaDonHang'])) {
            return 'Phiếu xuất #' . $maPhieu . ' thuộc đơn hàng #' . (int)$phieu['MaDonHang'] . ', không thể hủy trực tiếp tại kho.';
        }
        if (strpos((string)$phieu['GhiChu'], '[DA HUY]') !== false) {
            return 'Phiếu #' . $maPhieu . ' đã được hủy trước đó.';
        }

        $chiTiet = truyVan(
            $conn,
            "SELECT c.MaSach, c.SoLuong, c.DonGia, s.TenSach, s.SoLuongTon
               FROM ChiTietPhieuKho c
               JOIN Sach s ON s.MaSach = c.MaSach
              WHERE c.MaPhieu = ?
              ORDER BY c.MaSach ASC
              FOR UPDATE",
            'i',
            [$maPhieu]
        );
        if (!$chiTiet) {
            return 'Phiếu #' . $maPhieu . ' không có chi tiết sách để hoàn tác.';
        }

        // Kiểm tra tồn kho trước khi hoàn tác phiếu nhập (trừ lại số lượng đã nhập)
        if ($loaiMongMuon === 'nhap kho') {
            foreach ($chiTiet as $ct) {
                $tonHienTai = (int)$ct['SoLuongTon'];
                $slPhieu    = (int)$ct['SoLuong'];
                if ($tonHienTai < $slPhieu) {
                    return 'Không đủ tồn kho để hủy phiếu nhập #' . $maPhieu . ': sách "' . $ct['TenSach']
                         . '" hiện chỉ còn ' . $tonHienTai . ' cuốn (cần trừ lại ' . $slPhieu . ' cuốn). Thao tác hủy đã bị hủy bỏ.';
                }
            }
        }

        $hoanTacRows = [];
        foreach ($chiTiet as $ct) {
            $maSach     = (int)$ct['MaSach'];
            $slPhieu    = (int)$ct['SoLuong'];
            $tonTruoc   = (int)$ct['SoLuongTon'];
            if ($loaiMongMuon === 'nhap kho') {
                $tonSau = $tonTruoc - $slPhieu;
                thucThi($conn, "UPDATE Sach SET SoLuongTon = SoLuongTon - ? WHERE MaSach = ?", 'ii', [$slPhieu, $maSach]);
            } else {
                $tonSau = $tonTruoc + $slPhieu;
                thucThi($conn, "UPDATE Sach SET SoLuongTon = SoLuongTon + ? WHERE MaSach = ?", 'ii', [$slPhieu, $maSach]);
            }
            $hoanTacRows[] = [
                'ten'       => $ct['TenSach'],
                'sl'        => $slPhieu,
                'truoc'     => $tonTruoc,
                'sau'       => $tonSau,
                'thanhTien' => $slPhieu * (float)($ct['DonGia'] ?? 0),
            ];
        }

        $dauHuy = '[DA HUY] Ngày hủy: ' . date('d/m/Y', strtotime($ngayHuy))
                . ' | NV: ' . $tenNV . ' (#' . (int)$maNV . ')'
                . ' | Lý do: ' . $lyDoHuy;
        $ghiChuCu  = trim((string)($phieu['GhiChu'] ?? ''));
        $ghiChuMoi = $ghiChuCu !== '' ? ($ghiChuCu . "\n" . $dauHuy) : $dauHuy;
        thucThi($conn, "UPDATE PhieuKho SET GhiChu = ? WHERE MaPhieu = ?", 'si', [$ghiChuMoi, $maPhieu]);

        $ketQuaHuy = [
            'maPhieu' => $maPhieu,
            'ngayHuy' => $ngayHuy,
            'lyDoHuy' => $lyDoHuy,
            'rows'    => $hoanTacRows,
            'tongTien'=> (float)($phieu['TongTien'] ?? 0),
        ];
        return null;
    });
}

// Danh sách phiếu kho gần đây để nhân viên tiện tra cứu mã phiếu
function layPhieuKhoGanDay($conn, $loaiPhieu, $gioiHan = 15)
{
    return truyVan(
        $conn,
        "SELECT p.MaPhieu, p.NgayLap, p.NhaCungCap, p.LyDo, p.TongTien, p.GhiChu, p.MaDonHang,
                n.HoTen AS TenNhanVien,
                (SELECT SUM(c.SoLuong) FROM ChiTietPhieuKho c WHERE c.MaPhieu = p.MaPhieu) AS TongSL
           FROM PhieuKho p
           LEFT JOIN NhanVien n ON n.MaNhanVien = p.MaNhanVien
          WHERE p.LoaiPhieu = ?
          ORDER BY p.MaPhieu DESC
          LIMIT ?",
        'si',
        [$loaiPhieu, (int)$gioiHan]
    );
}

// $thuc: [maSach => soLuongThucTe]
function luuKiemKe($conn, $maNV, $thuc)
{
    return trongGiaoDich($conn, function () use ($conn, $maNV, $thuc) {
        thucThi($conn, "INSERT INTO PhieuKho (LoaiPhieu, MaNhanVien) VALUES ('kiem ke', ?)", 'i', [$maNV]);
        $maPhieu = $conn->insert_id;
        foreach ($thuc as $maSach => $tt) {
            $s = truyVan($conn, "SELECT SoLuongTon FROM Sach WHERE MaSach = ? FOR UPDATE", 'i', [(int)$maSach]);
            if (!$s) { continue; }
            $ht = (int)$s[0]['SoLuongTon'];
            thucThi($conn, "INSERT INTO ChiTietPhieuKho (MaPhieu, MaSach, SoLuongHeThong, SoLuongThucTe, ChenhLech)
                            VALUES (?, ?, ?, ?, ?)", 'iiiii', [$maPhieu, (int)$maSach, $ht, (int)$tt, (int)$tt - $ht]);
        }
        return null;
    });
}

// --- Khách hàng ---
function khoaTaiKhoan($conn, $maKhach, $lyDo)
{
    $n = thucThi($conn, "UPDATE TaiKhoan SET TrangThai = 'bi khoa', LyDoKhoa = ?
                          WHERE MaTaiKhoan = ? AND VaiTro = 'khach hang' AND TrangThai = 'hoat dong'", 'si', [$lyDo, (int)$maKhach]);
    return $n === 1 ? null : 'Không khóa được tài khoản (đã bị khóa hoặc không tồn tại).';
}

function moKhoaTaiKhoan($conn, $maKhach)
{
    $n = thucThi($conn, "UPDATE TaiKhoan SET TrangThai = 'hoat dong', LyDoKhoa = NULL
                          WHERE MaTaiKhoan = ? AND VaiTro = 'khach hang' AND TrangThai = 'bi khoa'", 'i', [(int)$maKhach]);
    return $n === 1 ? null : 'Không mở khóa được tài khoản (đang hoạt động hoặc không tồn tại).';
}

// Xử lý chung cho dongYDoiTra / tuChoiDoiTra
function xuLyYeuCauDoiTra($conn, $maYC, $maNV, $dongY, $nhanHang, $lyDoTuChoi)
{
    return trongGiaoDich($conn, function () use ($conn, $maYC, $maNV, $dongY, $nhanHang, $lyDoTuChoi) {
        $y = truyVan($conn, "SELECT TrangThai, LoaiYeuCau, MaDonHang FROM YeuCauDoiTra WHERE MaYeuCauDoiTra = ? FOR UPDATE", 'i', [(int)$maYC]);
        if (!$y || $y[0]['TrangThai'] !== 'cho duyet') { return 'Yêu cầu này đã được xử lý.'; }
        if ($dongY) {
            thucThi($conn, "UPDATE YeuCauDoiTra SET TrangThai = 'chap nhan', NgayXuLy = NOW(), MaNhanVien = ?, CongLaiKho = ?
                             WHERE MaYeuCauDoiTra = ?", 'iii', [$maNV, $nhanHang ? 1 : 0, (int)$maYC]);
            if ($nhanHang) {   // nhận lại hàng -> cộng lại tồn kho
                thucThi($conn, "UPDATE Sach s JOIN ChiTietYeuCauDoiTra c ON c.MaSach = s.MaSach
                                   SET s.SoLuongTon = s.SoLuongTon + c.SoLuong
                                 WHERE c.MaYeuCauDoiTra = ?", 'i', [(int)$maYC]);
            }
            if ($y[0]['LoaiYeuCau'] === 'tra hang') {
                thucThi($conn, "UPDATE DonHang SET TrangThaiThanhToan = 'da hoan tien'
                                 WHERE MaDonHang = ? AND TrangThaiThanhToan = 'da thanh toan'", 'i', [(int)$y[0]['MaDonHang']]);
            }
        } else {
            thucThi($conn, "UPDATE YeuCauDoiTra SET TrangThai = 'tu choi', NgayXuLy = NOW(), MaNhanVien = ?, GhiChuXuLy = ?
                             WHERE MaYeuCauDoiTra = ?", 'isi', [$maNV, $lyDoTuChoi, (int)$maYC]);
        }
        return null;
    });
}

// CtrlXuLyDoiTra::dongYDoiTra(maYC)
function dongYDoiTra($conn, $maYC, $maNV, $nhanHang)
{
    return xuLyYeuCauDoiTra($conn, $maYC, $maNV, true, $nhanHang, '');
}

// CtrlXuLyDoiTra::tuChoiDoiTra(maYC, lyDo)
function tuChoiDoiTra($conn, $maYC, $maNV, $lyDo)
{
    return xuLyYeuCauDoiTra($conn, $maYC, $maNV, false, false, $lyDo);
}

// --- Hỗ trợ & tư vấn ---
// $dsSach: danh sách sách đề xuất (các phần tử của $sachs)
function guiPhanHoi($conn, $maYeuCau, $maNV, $noiDung, $dsSach)
{
    $phanHoi = $noiDung;
    if ($dsSach) {
        $phanHoi .= "\n\nSách đề xuất:";
        foreach ($dsSach as $s) { $phanHoi .= "\n- " . $s['ten'] . ' – ' . $s['tacGia']; }
    }
    $maSach = $dsSach ? (int)$dsSach[0]['ma'] : null;
    $n = thucThi($conn, "UPDATE YeuCauHoTro SET PhanHoi = ?, NgayPhanHoi = NOW(), TrangThai = 'da phan hoi', MaNhanVien = ?, MaSach = ?
                          WHERE MaYeuCauHoTro = ? AND TrangThai IN ('moi', 'dang xu ly')", 'siii', [$phanHoi, $maNV, $maSach, (int)$maYeuCau]);
    return $n === 1 ? null : 'Yêu cầu này đã được phản hồi.';
}

// Chưa có sách phù hợp: chuyển sang "đang xử lý" để phản hồi sau
function ghiNhanThongTin($conn, $maYeuCau, $maNV)
{
    thucThi($conn, "UPDATE YeuCauHoTro SET TrangThai = 'dang xu ly', MaNhanVien = ?
                     WHERE MaYeuCauHoTro = ? AND TrangThai IN ('moi', 'dang xu ly')", 'ii', [$maNV, (int)$maYeuCau]);
    return null;
}