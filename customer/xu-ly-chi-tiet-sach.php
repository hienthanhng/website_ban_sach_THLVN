<?php
// XỬ LÝ trang chi tiết sách. Tên lớp và phương thức bám theo biểu đồ lớp điều khiển trong báo cáo:
//   CtrlXemSach        : layChiTietSach(), layDanhGia()
//   CtrlQuanLyGioHang  : themSach()
// File này không in HTML. Giao diện nằm ở customer/chi-tiet-sach.php.
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../functions.php";

/** Chỉ sách đang bán và đã được quản trị viên duyệt mới hiển thị cho khách. */
if (!defined('SACH_HIEN_THI')) {
    define('SACH_HIEN_THI', "s.TrangThai = 'dang ban' AND s.TrangThaiDuyet = 'da duyet'");
}
const SO_LUONG_TOI_DA_MOI_LAN = 20;

if (!class_exists('CtrlXemSach')) {
class CtrlXemSach
{
    private mysqli $sachModel;      // bảng Sach
    private mysqli $danhGiaModel;   // bảng DanhGia

    public function __construct(mysqli $conn)
    {
        $this->sachModel    = $conn;
        $this->danhGiaModel = $conn;
    }

    /** Chi tiết một cuốn sách: null nếu không có hoặc chưa được duyệt. */
    public function layChiTietSach(int $maSach): ?array
    {
        $stmt = $this->sachModel->prepare(
            "SELECT s.*, d.TenDanhMuc
               FROM Sach s JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
              WHERE s.MaSach = ? AND " . SACH_HIEN_THI
        );
        $stmt->bind_param("i", $maSach);
        $stmt->execute();
        $sach = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $sach ?: null;
    }

    /** Danh sách đánh giá và bình luận của sách (mới nhất trước). */
    public function layDanhGia(int $maSach): array
    {
        $stmt = $this->danhGiaModel->prepare(
            "SELECT g.SoSao, g.NoiDung, g.NgayDanhGia, k.HoTen
               FROM DanhGia g JOIN KhachHang k ON k.MaKhachHang = g.MaKhachHang
              WHERE g.MaSach = ? ORDER BY g.NgayDanhGia DESC"
        );
        $stmt->bind_param("i", $maSach);
        $stmt->execute();
        $ds = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $ds;
    }

    /** Sao trung bình, tổng lượt và số lượt theo từng mức sao (5 → 1). */
    public function layThongKeDanhGia(array $dsDanhGia): array
    {
        $theoSao = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($dsDanhGia as $g) {
            $theoSao[(int)$g['SoSao']]++;
        }
        $tong = count($dsDanhGia);
        $tb   = $tong ? round(array_sum(array_column($dsDanhGia, 'SoSao')) / $tong, 1) : 0;
        return ['trungBinh' => $tb, 'tong' => $tong, 'theoSao' => $theoSao];
    }

    /** Vài cuốn cùng thể loại để gợi ý. */
    public function laySachLienQuan(int $maSach, int $maDanhMuc, int $soLuong = 4): array
    {
        $stmt = $this->sachModel->prepare(
            "SELECT s.MaSach, s.TenSach, s.TacGia, s.GiaBan, s.AnhBia, s.SoLuongTon FROM Sach s
              WHERE s.MaDanhMuc = ? AND s.MaSach <> ? AND " . SACH_HIEN_THI . " ORDER BY s.NgayTao DESC LIMIT ?"
        );
        $stmt->bind_param("iii", $maDanhMuc, $maSach, $soLuong);
        $stmt->execute();
        $ds = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $ds;
    }
}
}

/** Giỏ hàng lưu tạm trong session: $_SESSION['cart'][MaSach] = số lượng (header đếm theo mảng này). */
class CtrlQuanLyGioHang
{
    private mysqli $sachModel;

    public function __construct(mysqli $conn)
    {
        $this->sachModel = $conn;
    }

    /** Thêm sách vào giỏ. Trả về [thành công, thông báo]. */
    public function themSach(int $maSach, int $soLuong): array
    {
        if (($_SESSION['role'] ?? '') !== ROLE_CUSTOMER) {
            return [false, 'Chỉ khách hàng đã đăng nhập mới thêm được vào giỏ hàng.'];
        }
        if ($soLuong < 1 || $soLuong > SO_LUONG_TOI_DA_MOI_LAN) {
            return [false, 'Số lượng phải từ 1 đến ' . SO_LUONG_TOI_DA_MOI_LAN . '.'];
        }

        $stmt = $this->sachModel->prepare("SELECT s.SoLuongTon FROM Sach s WHERE s.MaSach = ? AND " . SACH_HIEN_THI);
        $stmt->bind_param("i", $maSach);
        $stmt->execute();
        $ton = $stmt->get_result()->fetch_row()[0] ?? null;
        $stmt->close();

        if ($ton === null)   return [false, 'Không tìm thấy sách.'];
        if ((int)$ton <= 0)  return [false, 'Sách đã hết hàng, không thể đặt.'];

        $daCo = (int)($_SESSION['cart'][$maSach] ?? 0);
        if ($daCo + $soLuong > (int)$ton) {
            return [false, 'Trong kho chỉ còn ' . (int)$ton . ' cuốn' . ($daCo ? " (bạn đã có $daCo trong giỏ)" : '') . '.'];
        }

        $_SESSION['cart'][$maSach] = $daCo + $soLuong;
        return [true, 'Đã thêm ' . $soLuong . ' cuốn vào giỏ hàng.'];
    }
}

// ================= CHUẨN BỊ DỮ LIỆU CHO TRANG CHI TIẾT =================
$maSach  = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$ctrlXem = new CtrlXemSach($conn);
$sach    = $maSach ? $ctrlXem->layChiTietSach($maSach) : null;

$thongBao = $_SESSION['thong_bao_gio_hang'] ?? null;   // [thành công?, nội dung], chỉ hiện một lần
unset($_SESSION['thong_bao_gio_hang']);

if ($sach && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $csrf)) {
        $_SESSION['thong_bao_gio_hang'] = [false, 'Phiên làm việc đã hết hạn, vui lòng thử lại.'];
    } else {
        $gioHang = new CtrlQuanLyGioHang($conn);
        $_SESSION['thong_bao_gio_hang'] = $gioHang->themSach($maSach, (int)($_POST['so_luong'] ?? 1));
    }
    header("Location: " . BASE_URL . "customer/chi-tiet-sach.php?id=" . $maSach);   // tránh gửi lại form khi F5
    exit();
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$dsDanhGia = $sach ? $ctrlXem->layDanhGia($maSach) : [];
$thongKe   = $ctrlXem->layThongKeDanhGia($dsDanhGia);
$lienQuan  = $sach ? $ctrlXem->laySachLienQuan($maSach, (int)$sach['MaDanhMuc']) : [];

$daDangNhap = !empty($_SESSION['user_id']);
$laKhachHang = ($_SESSION['role'] ?? '') === ROLE_CUSTOMER;
$tonKho      = $sach ? (int)$sach['SoLuongTon'] : 0;
$conHang     = $tonKho > 0;

if (!$sach) {
    http_response_code(404);
}