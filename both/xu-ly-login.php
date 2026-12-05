<?php
// Xử lý đăng nhập: kiểm tra tài khoản, tạo session, chuyển trang theo vai trò.
require_once __DIR__ . "/../db.php";

function chuyenTrang(string $duongDan): void
{
    header("Location: " . BASE_URL . $duongDan);
    exit();
}

function chuyenTheoVaiTro(string $vaiTro): void
{
    switch ($vaiTro) {
        case ROLE_ADMIN: chuyenTrang("admin/thong-ke.php");
        case ROLE_STAFF: chuyenTrang("staff/trang-chu.php");
        default:         chuyenTrang("trangchu.php");
    }
}

function baoLoi(string $thongBao, string $tenDangNhap = ''): void
{
    $_SESSION['loi_dang_nhap'] = $thongBao;
    $_SESSION['ten_dang_nhap'] = $tenDangNhap;
    chuyenTrang("both/login.php");
}

if (!empty($_SESSION['user_id'])) {
    chuyenTheoVaiTro($_SESSION['role'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    chuyenTrang("both/login.php");
}

$tenDangNhap = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
$matKhau     = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
$csrf        = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';

if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $csrf)) {
    baoLoi('Phiên làm việc đã hết hạn, vui lòng thử lại.', $tenDangNhap);
}
if ($tenDangNhap === '' || $matKhau === '') {
    baoLoi('Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.', $tenDangNhap);
}

// Prepared statement để chống SQL injection
$stmt = $conn->prepare(
    "SELECT t.MaTaiKhoan, t.TenDangNhap, t.MatKhau, t.VaiTro, t.TrangThai,
            COALESCE(n.HoTen, k.HoTen, t.TenDangNhap) AS HoTen
       FROM TaiKhoan t
       LEFT JOIN NhanVien n  ON n.MaNhanVien  = t.MaTaiKhoan
       LEFT JOIN KhachHang k ON k.MaKhachHang = t.MaTaiKhoan
      WHERE t.TenDangNhap = ?"
);
$stmt->bind_param("s", $tenDangNhap);
$stmt->execute();
$taiKhoan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$taiKhoan || !password_verify($matKhau, $taiKhoan['MatKhau'])) {
    baoLoi('Sai tên đăng nhập hoặc mật khẩu.', $tenDangNhap);
}
if ($taiKhoan['TrangThai'] !== 'hoat dong') {
    baoLoi('Tài khoản của bạn đã bị khóa.', $tenDangNhap);
}

session_regenerate_id(true);   // chống chiếm phiên (session fixation)
unset($_SESSION['csrf']);
$_SESSION['user_id']  = (int) $taiKhoan['MaTaiKhoan'];
$_SESSION['username'] = $taiKhoan['TenDangNhap'];
$_SESSION['fullname'] = $taiKhoan['HoTen'];
$_SESSION['role']     = $taiKhoan['VaiTro'];

chuyenTheoVaiTro($taiKhoan['VaiTro']);