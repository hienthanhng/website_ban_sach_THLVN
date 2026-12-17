<?php
// Xử lý đăng ký, lưu theo vai trò:
//   khách hàng    -> TaiKhoan + KhachHang
//   nhân viên     -> TaiKhoan + NhanVien   (chỉ quản trị viên tạo được)
//   quản trị viên -> TaiKhoan              (chỉ quản trị viên tạo được)
require_once __DIR__ . "/../db.php";

// Để lỗi CSDL ném exception, nhờ đó rollback được trên mọi phiên bản PHP
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function chuyenTrang(string $duongDan): void
{
    header("Location: " . BASE_URL . $duongDan);
    exit();
}

function layChuoi(string $ten): string
{
    return is_string($_POST[$ten] ?? null) ? $_POST[$ten] : '';
}

function baoLoi(array $loi, array $duLieu): void
{
    $_SESSION['loi_dang_ky']     = $loi;
    $_SESSION['du_lieu_dang_ky'] = $duLieu;
    chuyenTrang("both/signup.php");
}

$laAdmin = ($_SESSION['role'] ?? '') === ROLE_ADMIN;

if (!empty($_SESSION['user_id']) && !$laAdmin) {
    chuyenTrang("index.php");
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    chuyenTrang("both/signup.php");
}

$duLieu = [
    'fullname' => trim(layChuoi('fullname')),
    'username' => trim(layChuoi('username')),
    'email'    => trim(layChuoi('email')),
    'phone'    => trim(layChuoi('phone')),
    'address'  => trim(layChuoi('address')),
    'role'       => layChuoi('role'),
    'start_date' => layChuoi('start_date'),
];
// Người ngoài gửi kèm "role" cũng bị bỏ qua: chỉ admin được chọn vai trò
$vaiTro = $laAdmin ? $duLieu['role'] : ROLE_CUSTOMER;
$matKhau = layChuoi('password');
$nhapLai = layChuoi('confirm');

if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], layChuoi('csrf'))) {
    baoLoi(['Phiên làm việc đã hết hạn, vui lòng thử lại.'], $duLieu);
}

// ---- Kiểm tra dữ liệu ----
$loi = [];
if ($duLieu['fullname'] === '' || mb_strlen($duLieu['fullname']) > 100) {
    $loi[] = 'Họ tên không được để trống và tối đa 100 ký tự.';
}
if (!preg_match('/^[A-Za-z0-9_]{4,50}$/D', $duLieu['username'])) {
    $loi[] = 'Tên đăng nhập dài 4-50 ký tự, chỉ gồm chữ không dấu, số và dấu _.';
}
if (!filter_var($duLieu['email'], FILTER_VALIDATE_EMAIL) || strlen($duLieu['email']) > 100) {
    $loi[] = 'Email không hợp lệ.';
}
if ($duLieu['phone'] !== '' && !preg_match('/^0[0-9]{9}$/D', $duLieu['phone'])) {
    $loi[] = 'Số điện thoại gồm 10 chữ số, bắt đầu bằng 0.';
}
if (mb_strlen($duLieu['address']) > 255) {
    $loi[] = 'Địa chỉ tối đa 255 ký tự.';
}
if (strlen($matKhau) < 6 || strlen($matKhau) > 72) {
    $loi[] = 'Mật khẩu dài từ 6 đến 72 ký tự.';
}
if ($matKhau !== $nhapLai) {
    $loi[] = 'Mật khẩu nhập lại không khớp.';
}

if (!in_array($vaiTro, [ROLE_CUSTOMER, ROLE_STAFF, ROLE_ADMIN], true)) {
    $loi[] = 'Vai trò không hợp lệ.';
}
$ngayVaoLam = date('Y-m-d');
if ($vaiTro === ROLE_STAFF && $duLieu['start_date'] !== '') {
    $d = DateTime::createFromFormat('!Y-m-d', $duLieu['start_date']);
    if (!$d || $d->format('Y-m-d') !== $duLieu['start_date']) {
        $loi[] = 'Ngày vào làm không hợp lệ.';
    } else {
        $ngayVaoLam = $duLieu['start_date'];
    }
}

// ---- Kiểm tra trùng ----
if (!$loi) {
    $stmt = $conn->prepare("SELECT TenDangNhap, Email FROM TaiKhoan WHERE TenDangNhap = ? OR Email = ?");
    $stmt->bind_param("ss", $duLieu['username'], $duLieu['email']);
    $stmt->execute();
    $rs = $stmt->get_result();
    while ($r = $rs->fetch_assoc()) {
        if (strcasecmp($r['TenDangNhap'], $duLieu['username']) === 0) $loi[] = 'Tên đăng nhập đã tồn tại.';
        if (strcasecmp($r['Email'], $duLieu['email']) === 0)          $loi[] = 'Email đã được sử dụng.';
    }
    $stmt->close();
}
if ($loi) {
    baoLoi($loi, $duLieu);
}

// ---- Lưu vào CSDL: các bảng phải cùng thành công, lỗi thì hủy hết ----
$hash   = password_hash($matKhau, PASSWORD_DEFAULT);
$sdt    = $duLieu['phone'] !== '' ? $duLieu['phone'] : null;
$diaChi = $duLieu['address'] !== '' ? $duLieu['address'] : null;

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare("INSERT INTO TaiKhoan (TenDangNhap, MatKhau, Email, VaiTro) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $duLieu['username'], $hash, $duLieu['email'], $vaiTro);
    $stmt->execute();
    $maMoi = $conn->insert_id;
    $stmt->close();

    if ($vaiTro === ROLE_CUSTOMER) {
        $stmt = $conn->prepare("INSERT INTO KhachHang (MaKhachHang, HoTen, SoDienThoai, DiaChi) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $maMoi, $duLieu['fullname'], $sdt, $diaChi);
        $stmt->execute();
        $stmt->close();
    } elseif ($vaiTro === ROLE_STAFF) {
        $stmt = $conn->prepare("INSERT INTO NhanVien (MaNhanVien, HoTen, SoDienThoai, NgayVaoLam) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $maMoi, $duLieu['fullname'], $sdt, $ngayVaoLam);
        $stmt->execute();
        $stmt->close();
    }
    // Quản trị viên: CSDL không có bảng riêng, chỉ lưu TaiKhoan

    $conn->commit();
} catch (mysqli_sql_exception $ex) {
    $conn->rollback();
    error_log($ex->getMessage());
    $thongBao = $ex->getCode() === 1062   // trùng khóa UNIQUE
        ? 'Tên đăng nhập hoặc email đã tồn tại.'
        : 'Không đăng ký được, vui lòng thử lại sau.';
    baoLoi([$thongBao], $duLieu);
}

// Admin tạo hộ: giữ nguyên phiên của admin, quay lại form
if ($laAdmin) {
    $_SESSION['thanh_cong_dang_ky'] = 'Đã tạo tài khoản "' . $duLieu['username'] . '".';
    chuyenTrang("both/signup.php");
}

// ---- Khách tự đăng ký: đăng nhập luôn ----
session_regenerate_id(true);
unset($_SESSION['csrf']);
$_SESSION['user_id']  = (int) $maMoi;
$_SESSION['username'] = $duLieu['username'];
$_SESSION['fullname'] = $duLieu['fullname'];
$_SESSION['role']     = $vaiTro;

chuyenTrang("trangchu.php");