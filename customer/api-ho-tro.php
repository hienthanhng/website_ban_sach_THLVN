<?php
// API JSON cho khung chat tư vấn & hỗ trợ khách hàng (bảng YeuCauHoTro).
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../functions.php";

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id']) || !kiemTraTaiKhoanHoatDong($conn) || ($_SESSION['role'] ?? '') !== ROLE_CUSTOMER) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'loi' => 'Vui lòng đăng nhập bằng tài khoản khách hàng để sử dụng chat hỗ trợ.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$maKH = (int) $_SESSION['user_id'];

$layTinNhan = function () use ($conn, $maKH): array {
    $st = $conn->prepare(
        "SELECT y.MaYeuCauHoTro, y.TieuDe, y.NoiDung, y.NgayTao, y.TrangThai,
                y.PhanHoi, y.NgayPhanHoi, y.MaSach,
                n.HoTen AS TenNhanVien, s.TenSach
           FROM YeuCauHoTro y
           LEFT JOIN NhanVien n ON n.MaNhanVien = y.MaNhanVien
           LEFT JOIN Sach s     ON s.MaSach     = y.MaSach
          WHERE y.MaKhachHang = ?
          ORDER BY y.NgayTao ASC, y.MaYeuCauHoTro ASC"
    );
    $st->bind_param("i", $maKH);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    return $rows;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gui = $_POST['csrf_staff'] ?? '';
    if (!is_string($gui) || $gui === '' || empty($_SESSION['csrf_staff']) || !hash_equals($_SESSION['csrf_staff'], $gui)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'loi' => 'Phiên làm việc không hợp lệ, vui lòng tải lại trang.'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $noiDung = trim((string)($_POST['noi_dung'] ?? ''));
    $tieuDe  = trim((string)($_POST['tieu_de'] ?? ''));

    if ($noiDung === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'loi' => 'Vui lòng nhập nội dung tin nhắn.'], JSON_UNESCAPED_UNICODE);
        exit();
    }
    if (mb_strlen($noiDung) > 1000) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'loi' => 'Tin nhắn tối đa 1000 ký tự.'], JSON_UNESCAPED_UNICODE);
        exit();
    }
    if ($tieuDe === '') {
        $tieuDe = mb_strlen($noiDung) > 60 ? mb_substr($noiDung, 0, 57) . '...' : $noiDung;
    } elseif (mb_strlen($tieuDe) > 200) {
        $tieuDe = mb_substr($tieuDe, 0, 200);
    }

    $stIns = $conn->prepare("INSERT INTO YeuCauHoTro (TieuDe, NoiDung, MaKhachHang) VALUES (?, ?, ?)");
    $stIns->bind_param("ssi", $tieuDe, $noiDung, $maKH);
    $stIns->execute();
    $stIns->close();

    echo json_encode(['ok' => true, 'messages' => $layTinNhan()], JSON_UNESCAPED_UNICODE);
    exit();
}

echo json_encode(['ok' => true, 'messages' => $layTinNhan()], JSON_UNESCAPED_UNICODE);
