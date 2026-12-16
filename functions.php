<?php
// Các hàm dùng chung. Thêm hàm mới vào cuối file này.

// 125000 -> "125.000 đ"
function dinhDangTien($so)
{
    return number_format((float)$so, 0, ',', '.') . " đ";
}

// Escape dữ liệu trước khi in ra HTML (tránh lỗi XSS)
// (Dùng chung cho cả trang nhân viên - KHÔNG khai báo lại hàm e() ở chỗ khác)
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}


/* ===== Các hàm dùng cho trang nhân viên ===== */

// 320000 -> 320.000đ
function tien($n) { return number_format((int)$n, 0, ',', '.') . 'đ'; }

// Tìm 1 phần tử trong mảng theo khóa 'ma'
function timTheoMa($ds, $ma) {
    foreach ($ds as $x) { if ($x['ma'] === $ma) { return $x; } }
    return null;
}

// Trạng thái tồn kho: [màu badge, chữ]
function trangThaiKho($ton, $nguong) {
    if ($ton == 0) { return ['danger', 'Hết hàng']; }
    if ($ton <= $nguong) { return ['warn', 'Sắp hết']; }
    return ['ok', 'Còn hàng'];
}

// "2026-12-03 14:20:00" -> "03/12/2026"
function dinhDangNgay($datetime)
{
    $t = strtotime((string)$datetime);
    return $t ? date('d/m/Y', $t) : '';
}

// Trạng thái đơn hàng trong CSDL (ENUM) -> mã dùng trong giao diện nhân viên
function trangThaiDonUi($trangThaiDb)
{
    $map = [
        'cho xac nhan' => 'cho',
        'da xac nhan'  => 'daxacnhan',
        'dang giao'    => 'danggiao',
        'hoan thanh'   => 'hoanthanh',
        'da huy'       => 'dahuy',
    ];
    return isset($map[$trangThaiDb]) ? $map[$trangThaiDb] : $trangThaiDb;
}

// Chữ cái đầu của tên: "Nguyễn Lữ Lan Anh" -> "LA" (tối đa 2 chữ cái cuối)
function chuCaiDau($hoTen)
{
    $tu = preg_split('/\s+/u', trim((string)$hoTen), -1, PREG_SPLIT_NO_EMPTY);
    $tu = array_slice($tu, -2);
    $s = '';
    foreach ($tu as $t) { $s .= mb_strtoupper(mb_substr($t, 0, 1)); }
    return $s !== '' ? $s : 'NV';
}

/* ===== CSRF cho form POST của nhân viên ===== */
function csrfToken()
{
    if (empty($_SESSION['csrf_staff'])) { $_SESSION['csrf_staff'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf_staff'];
}
function csrfField()
{
    return '<input type="hidden" name="csrf_staff" value="' . e(csrfToken()) . '">';
}
function csrfKiemTra()
{
    $gui = isset($_POST['csrf_staff']) && is_string($_POST['csrf_staff']) ? $_POST['csrf_staff'] : '';
    return $gui !== '' && !empty($_SESSION['csrf_staff']) && hash_equals($_SESSION['csrf_staff'], $gui);
}

/* ===== Hàm xử lý theo biểu đồ lớp điều khiển trong báo cáo (không đụng CSDL) ===== */

// CtrlTimsach::timsach(tuKhoa) - tìm theo tên, tác giả hoặc mã sách
function timsach($sachs, $tuKhoa)
{
    $tuKhoa = trim((string)$tuKhoa);
    $kq = [];
    if ($tuKhoa === '') { return $kq; }
    foreach ($sachs as $b) {
        if (mb_stripos($b['ten'], $tuKhoa) !== false || mb_stripos($b['tacGia'], $tuKhoa) !== false || mb_stripos($b['ma'], $tuKhoa) !== false) { $kq[] = $b; }
    }
    return $kq;
}

// CtrlXemTonKho::locTonKho(trangThai) - 'het' | 'sap' | 'tat-ca'
function locTonKho($sachs, $trangThai, $nguong)
{
    return array_filter($sachs, function ($s) use ($trangThai, $nguong) {
        if ($trangThai === 'het') { return $s['ton'] == 0; }
        if ($trangThai === 'sap') { return $s['ton'] > 0 && $s['ton'] <= $nguong; }
        return true;
    });
}

// CtrlXemDonDaXacNhan::timDonDaXacNhan(boLoc) - lọc theo mã đơn hoặc tên khách
function timDonDaXacNhan($donHangs, $boLoc)
{
    $boLoc = trim((string)$boLoc);
    return array_values(array_filter($donHangs, function ($d) use ($boLoc) {
        if ($d['trangThai'] !== 'daxacnhan') { return false; }
        return $boLoc === '' || mb_stripos($d['ma'], $boLoc) !== false || mb_stripos($d['khach'], $boLoc) !== false;
    }));
}

// CtrlTraCuuKhachHang::traCuuKhachHang(tuKhoa) - theo tên hoặc số điện thoại
function traCuuKhachHang($khachHangs, $tuKhoa)
{
    $tuKhoa = trim((string)$tuKhoa);
    $kq = [];
    if ($tuKhoa === '') { return $kq; }
    foreach ($khachHangs as $k) {
        if (mb_stripos($k['ten'], $tuKhoa) !== false || strpos($k['sdt'], $tuKhoa) !== false) { $kq[] = $k; }
    }
    return $kq;
}

// CtrlXacNhanDon::kiemTraDieuKien() - trả về mảng lý do không đủ điều kiện (rỗng = đủ điều kiện)
function kiemTraDieuKien($don, $sachs)
{
    $lyDo = [];
    foreach ($don['items'] as $it) {
        $s = timTheoMa($sachs, $it['ma']);
        if (!$s || $s['ton'] < $it['sl']) {
            $lyDo[] = 'Sách "' . ($s ? $s['ten'] : $it['ma']) . '" không đủ tồn kho (cần ' . $it['sl'] . ', còn ' . ($s ? $s['ton'] : 0) . ').';
        }
    }
    if (trim($don['sdt']) === '' || trim($don['diaChi']) === '') { $lyDo[] = 'Thiếu thông tin liên hệ của khách hàng.'; }
    return $lyDo;
}

// CtrlThemSach / CtrlSuaSach::kiemTraHopLe() - trả về mảng lỗi. $v: ten, tacGia, gia, moTa
function kiemTraHopLe($v, $batBuocMoTa = true)
{
    $loi = [];
    if ($v['ten'] === '')    { $loi[] = 'Vui lòng nhập tên sách.'; }
    if ($v['tacGia'] === '') { $loi[] = 'Vui lòng nhập tác giả.'; }
    if (!ctype_digit($v['gia']) || (int)$v['gia'] <= 0) { $loi[] = 'Giá bán phải là số nguyên lớn hơn 0 (đơn vị: đồng).'; }
    if ($batBuocMoTa && $v['moTa'] === '') { $loi[] = 'Vui lòng nhập mô tả sách.'; }
    return $loi;
}

// CtrlKhoaTaiKhoan::kiemTraLyDo() - bắt buộc có lý do khóa
function kiemTraLyDo($lyDo)
{
    return trim((string)$lyDo) !== '';
}

// CtrlLapPhieuXuat::kiemTraTonKho() - số xuất không vượt tồn kho
function kiemTraTonKho($sach, $soLuongXuat)
{
    return $sach && (int)$soLuongXuat <= (int)$sach['ton'];
}

// CtrlLapPhieuKiemKe::tinhChenhLech() - [maSach => thực tế - hệ thống]
function tinhChenhLech($sachs, $thuc)
{
    $cl = [];
    foreach ($sachs as $s) { $cl[$s['ma']] = (isset($thuc[$s['ma']]) ? $thuc[$s['ma']] : 0) - $s['ton']; }
    return $cl;
}

/* ===== Hỗ trợ cho các file xu-ly-*.php (xử lý POST rồi chuyển hướng) ===== */

// Lấy 1 giá trị chuỗi từ $_POST (đã trim), không có thì trả về ''
function layPost($khoa)
{
    return (isset($_POST[$khoa]) && is_string($_POST[$khoa])) ? trim($_POST[$khoa]) : '';
}

// Chuyển hướng rồi dừng
function chuyenHuong($url)
{
    header('Location: ' . $url);
    exit();
}

// File xu-ly-*.php lưu kết quả vào session, trang hiển thị đọc ra đúng 1 lần
function luuKetQua($khoa, $duLieu)
{
    $_SESSION['kq_' . $khoa] = $duLieu;
}
function layKetQua($khoa)
{
    $k = 'kq_' . $khoa;
    $r = isset($_SESSION[$k]) ? $_SESSION[$k] : null;
    unset($_SESSION[$k]);
    return $r;
}

// ---------- Dùng cho các trang quản trị (form POST) ----------

// Token chống CSRF: in vào mỗi form bằng csrfField(), kiểm tra bằng csrfHopLe().
// csrfField() và csrfHopLe() phải dùng CÙNG MỘT token (session 'csrf_staff', ô 'csrf_staff') - xem khối CSRF phía trên.
// (Trước đây csrfHopLe() so với $_SESSION['csrf'] đã bị xóa khi đăng nhập -> so '' với '' nên luôn "hợp lệ".)
function csrfTokenAdmin() { return csrfToken(); }
function csrfFieldAdmin() { return csrfField(); }
function csrfHopLe()
{
    return csrfKiemTra();
}

// Thông báo 1 lần sau khi xử lý form (loai: 'ok' hoặc 'loi')
function datThongBao($loai, $noiDung)
{
    $_SESSION['flash'] = [$loai, $noiDung];
}
function layThongBao()
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// Quay về trang hiện tại (kiểu POST -> Redirect -> GET, tránh gửi lại form khi F5)
function quayLai($query = '')
{
    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?') . ($query ? '?' . $query : ''));
    exit();
}


function thongTinCuaHang()
{
    return [
        'ten'    => 'Nhà sách trực tuyến - Nhóm 4',
        'diaChi' => '170 An Dương Vương, TP. Quy Nhơn, Gia Lai',
        'sdt'    => '0256 123 4567',
        'email'  => 'lienhe@nhasachqnu.vn',
        'gioLam' => 'Thứ 2 - Thứ 7: 8:00 - 21:00 · Chủ nhật: 8:00 - 17:00',
    ];
}

// Kiểm tra tài khoản đang giữ session có còn tồn tại & hoạt động trong CSDL không.
// Nếu đã bị khóa giữa phiên -> xóa phiên ngay, ghi thông báo lỗi đăng nhập, trả về false.
function kiemTraTaiKhoanHoatDong($conn)
{
    if (empty($_SESSION['user_id'])) {
        return false;
    }
    $maTK = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT TrangThai, LyDoKhoa FROM TaiKhoan WHERE MaTaiKhoan = ? LIMIT 1");
    $stmt->bind_param("i", $maTK);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row && $row['TrangThai'] === 'hoat dong') {
        return true;
    }

    $lyDo = $row && trim((string)$row['LyDoKhoa']) !== '' ? ' Lý do: ' . $row['LyDoKhoa'] : '';
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['loi_dang_nhap'] = 'Tài khoản của bạn đã bị khóa hoặc không còn hoạt động.' . $lyDo;
    return false;
}

// Lưu $_SESSION['cart'] xuống bảng GioHang + ChiTietGioHang cho khách hàng
function luuGioHangVaoCSDL($conn, $maKhachHang)
{
    $maKhachHang = (int) $maKhachHang;
    if ($maKhachHang <= 0) {
        return;
    }
    $gio = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];

    try {
        $st = $conn->prepare("SELECT MaGioHang FROM GioHang WHERE MaKhachHang = ? LIMIT 1");
        $st->bind_param("i", $maKhachHang);
        $st->execute();
        $r = $st->get_result()->fetch_assoc();
        $st->close();

        if (!$r) {
            if (!$gio) {
                return;
            }
            $stIns = $conn->prepare("INSERT INTO GioHang (MaKhachHang) VALUES (?)");
            $stIns->bind_param("i", $maKhachHang);
            $stIns->execute();
            $maGioHang = (int) $conn->insert_id;
            $stIns->close();
        } else {
            $maGioHang = (int) $r['MaGioHang'];
        }

        $stDel = $conn->prepare("DELETE FROM ChiTietGioHang WHERE MaGioHang = ?");
        $stDel->bind_param("i", $maGioHang);
        $stDel->execute();
        $stDel->close();

        if ($gio) {
            $stSach = $conn->prepare("SELECT MaSach FROM Sach WHERE MaSach = ? AND TrangThai = 'dang ban' AND TrangThaiDuyet = 'da duyet'");
            $stInsCT = $conn->prepare("INSERT INTO ChiTietGioHang (MaGioHang, MaSach, SoLuong) VALUES (?, ?, ?)");
            foreach ($gio as $maSach => $sl) {
                $maSach = (int) $maSach;
                $sl     = (int) $sl;
                if ($maSach <= 0 || $sl <= 0) {
                    continue;
                }
                $stSach->bind_param("i", $maSach);
                $stSach->execute();
                if ($stSach->get_result()->num_rows > 0) {
                    $stInsCT->bind_param("iii", $maGioHang, $maSach, $sl);
                    $stInsCT->execute();
                }
            }
            $stSach->close();
            $stInsCT->close();
        }
    } catch (Throwable $ex) {
        error_log('[cart_sync] ' . $ex->getMessage());
    }
}

// Nạp giỏ hàng từ CSDL vào $_SESSION['cart'] khi khách hàng đăng nhập
function dongBoGioHangTuCSDL($conn, $maKhachHang)
{
    $maKhachHang = (int) $maKhachHang;
    if ($maKhachHang <= 0) {
        return;
    }
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    try {
        $st = $conn->prepare(
            "SELECT ct.MaSach, ct.SoLuong, s.SoLuongTon
               FROM GioHang g
               JOIN ChiTietGioHang ct ON ct.MaGioHang = g.MaGioHang
               JOIN Sach s ON s.MaSach = ct.MaSach
              WHERE g.MaKhachHang = ?
                AND s.TrangThai = 'dang ban'
                AND s.TrangThaiDuyet = 'da duyet'
                AND s.SoLuongTon > 0"
        );
        $st->bind_param("i", $maKhachHang);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();

        foreach ($rows as $r) {
            $ma = (int) $r['MaSach'];
            $sl = min((int) $r['SoLuong'], (int) $r['SoLuongTon']);
            if ($sl > 0) {
                $_SESSION['cart'][$ma] = max((int) ($_SESSION['cart'][$ma] ?? 0), $sl);
            }
        }
        luuGioHangVaoCSDL($conn, $maKhachHang);
    } catch (Throwable $ex) {
        error_log('[cart_load] ' . $ex->getMessage());
    }
}