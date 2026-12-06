<?php
// XỬ LÝ trang chủ khách hàng. Tên lớp và phương thức bám theo biểu đồ lớp điều khiển trong báo cáo:
//   CtrlXemSach         : layDanhSachSach(), layChiTietSach(), layDanhGia()
//   CtrlTimKiemLocSach  : timKiemSach(), locSach()
// File này chỉ lấy và chuẩn bị dữ liệu, không in HTML. Giao diện nằm ở trangchu.php.
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../functions.php";

/** Điều kiện chung: chỉ sách đang bán và đã được quản trị viên duyệt. */
const SACH_HIEN_THI = "s.TrangThai = 'dang ban' AND s.TrangThaiDuyet = 'da duyet'";

/** Số sách trên mỗi trang. */
const SO_SACH_MOI_TRANG = 12;

class CtrlXemSach
{
    private mysqli $sachModel;      // bảng Sach
    private mysqli $danhGiaModel;   // bảng DanhGia

    public function __construct(mysqli $conn)
    {
        $this->sachModel    = $conn;
        $this->danhGiaModel = $conn;
    }

    /** Danh sách sách mới nhất (dùng khi không tìm kiếm, không lọc). */
    public function layDanhSachSach(int $trang = 1, int $soLuong = SO_SACH_MOI_TRANG): array
    {
        $tim = new CtrlTimKiemLocSach($this->sachModel);
        return $tim->locSach([], $trang, $soLuong);
    }

    /** Chi tiết một cuốn sách (null nếu không có hoặc chưa được duyệt). */
    public function layChiTietSach(int $maSach): ?array
    {
        $sql = "SELECT s.*, d.TenDanhMuc
                  FROM Sach s JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
                 WHERE s.MaSach = ? AND " . SACH_HIEN_THI;
        $stmt = $this->sachModel->prepare($sql);
        $stmt->bind_param("i", $maSach);
        $stmt->execute();
        $sach = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $sach ?: null;
    }

    /** Đánh giá của một cuốn sách (mới nhất trước). */
    public function layDanhGia(int $maSach): array
    {
        $sql = "SELECT g.SoSao, g.NoiDung, g.NgayDanhGia, k.HoTen
                  FROM DanhGia g JOIN KhachHang k ON k.MaKhachHang = g.MaKhachHang
                 WHERE g.MaSach = ? ORDER BY g.NgayDanhGia DESC";
        $stmt = $this->danhGiaModel->prepare($sql);
        $stmt->bind_param("i", $maSach);
        $stmt->execute();
        $ds = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $ds;
    }

    /** Sao trung bình và số lượt đánh giá của nhiều sách, dạng [MaSach => [sao, luot]]. */
    public function laySaoTrungBinh(array $dsMaSach): array
    {
        if (!$dsMaSach) return [];
        $ds  = array_map('intval', $dsMaSach);
        $in  = implode(',', array_fill(0, count($ds), '?'));
        $stmt = $this->danhGiaModel->prepare(
            "SELECT MaSach, AVG(SoSao) AS sao, COUNT(*) AS luot FROM DanhGia
              WHERE MaSach IN ($in) GROUP BY MaSach"
        );
        $stmt->bind_param(str_repeat('i', count($ds)), ...$ds);
        $stmt->execute();
        $kq = [];
        foreach ($stmt->get_result() as $r) {
            $kq[(int)$r['MaSach']] = ['sao' => round((float)$r['sao'], 1), 'luot' => (int)$r['luot']];
        }
        $stmt->close();
        return $kq;
    }
}

class CtrlTimKiemLocSach
{
    private mysqli $sachModel;       // bảng Sach
    private mysqli $danhMucModel;    // bảng DanhMuc

    /** Các kiểu sắp xếp cho phép (khóa -> ORDER BY). Không lấy trực tiếp từ người dùng. */
    public const SAP_XEP = [
        'moi'      => ['Mới nhất',        's.NgayTao DESC, s.MaSach DESC'],
        'gia_tang' => ['Giá tăng dần',    's.GiaBan ASC'],
        'gia_giam' => ['Giá giảm dần',    's.GiaBan DESC'],
        'ten'      => ['Tên A → Z',       's.TenSach ASC'],
    ];

    public function __construct(mysqli $conn)
    {
        $this->sachModel    = $conn;
        $this->danhMucModel = $conn;
    }

    /** Tìm sách theo từ khóa (tên sách, tác giả hoặc ISBN). */
    public function timKiemSach(string $tuKhoa, int $trang = 1, int $soLuong = SO_SACH_MOI_TRANG): array
    {
        return $this->locSach(['q' => $tuKhoa], $trang, $soLuong);
    }

    /**
     * Lọc sách theo tiêu chí; có thể kết hợp với từ khóa.
     * $tieuChi: q, the_loai, tac_gia, nxb, gia_tu, gia_den, sap_xep
     * Trả về ['sach' => [...], 'tong' => số sách khớp, 'trang' => ..., 'tongTrang' => ...]
     */
    public function locSach(array $tieuChi, int $trang = 1, int $soLuong = SO_SACH_MOI_TRANG): array
    {
        $dieuKien = [SACH_HIEN_THI];
        $kieu     = '';
        $giaTri   = [];

        $q = trim((string)($tieuChi['q'] ?? ''));
        if ($q !== '') {
            $dieuKien[] = "(s.TenSach LIKE ? OR s.TacGia LIKE ? OR s.ISBN LIKE ?)";
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $kieu .= 'sss'; array_push($giaTri, $like, $like, $like);
        }
        if (($tieuChi['the_loai'] ?? 0) > 0) {
            $dieuKien[] = "s.MaDanhMuc = ?";
            $kieu .= 'i'; $giaTri[] = (int)$tieuChi['the_loai'];
        }
        if (($tieuChi['tac_gia'] ?? '') !== '') {
            $dieuKien[] = "s.TacGia = ?";
            $kieu .= 's'; $giaTri[] = (string)$tieuChi['tac_gia'];
        }
        if (($tieuChi['nxb'] ?? '') !== '') {
            $dieuKien[] = "s.NhaXuatBan = ?";
            $kieu .= 's'; $giaTri[] = (string)$tieuChi['nxb'];
        }
        if (($tieuChi['gia_tu'] ?? null) !== null && $tieuChi['gia_tu'] !== '') {
            $dieuKien[] = "s.GiaBan >= ?";
            $kieu .= 'd'; $giaTri[] = (float)$tieuChi['gia_tu'];
        }
        if (($tieuChi['gia_den'] ?? null) !== null && $tieuChi['gia_den'] !== '') {
            $dieuKien[] = "s.GiaBan <= ?";
            $kieu .= 'd'; $giaTri[] = (float)$tieuChi['gia_den'];
        }

        $where   = implode(' AND ', $dieuKien);
        $khoaXep = array_key_exists($tieuChi['sap_xep'] ?? '', self::SAP_XEP) ? $tieuChi['sap_xep'] : 'moi';
        $orderBy = self::SAP_XEP[$khoaXep][1];

        // Đếm tổng để chia trang
        $stmt = $this->sachModel->prepare("SELECT COUNT(*) FROM Sach s WHERE $where");
        if ($kieu !== '') $stmt->bind_param($kieu, ...$giaTri);
        $stmt->execute();
        $tong = (int)$stmt->get_result()->fetch_row()[0];
        $stmt->close();

        $tongTrang = max(1, (int)ceil($tong / $soLuong));
        $trang     = min(max(1, $trang), $tongTrang);
        $batDau    = ($trang - 1) * $soLuong;

        $stmt = $this->sachModel->prepare(
            "SELECT s.MaSach, s.TenSach, s.TacGia, s.GiaBan, s.AnhBia, s.SoLuongTon
               FROM Sach s WHERE $where ORDER BY $orderBy LIMIT ? OFFSET ?"
        );
        $stmt->bind_param($kieu . 'ii', ...array_merge($giaTri, [$soLuong, $batDau]));
        $stmt->execute();
        $sach = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return ['sach' => $sach, 'tong' => $tong, 'trang' => $trang, 'tongTrang' => $tongTrang];
    }

    /** Dữ liệu cho các ô chọn trong bộ lọc: thể loại, tác giả, nhà xuất bản. */
    public function layTuyChonLoc(): array
    {
        $theLoai = $this->danhMucModel
            ->query("SELECT MaDanhMuc, TenDanhMuc FROM DanhMuc WHERE TrangThai = 'hien thi' ORDER BY TenDanhMuc")
            ->fetch_all(MYSQLI_ASSOC);

        $cot = function (string $tenCot): array {
            $rs = $this->sachModel->query(
                "SELECT DISTINCT s.$tenCot AS v FROM Sach s
                  WHERE " . SACH_HIEN_THI . " AND s.$tenCot IS NOT NULL AND s.$tenCot <> '' ORDER BY s.$tenCot"
            );
            return array_column($rs->fetch_all(MYSQLI_ASSOC), 'v');
        };

        return ['theLoai' => $theLoai, 'tacGia' => $cot('TacGia'), 'nxb' => $cot('NhaXuatBan')];
    }
}

// ================= CHUẨN BỊ DỮ LIỆU CHO TRANG CHỦ =================
$layChuoi = fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$laSo     = fn(string $k): string => preg_match('/^\d{1,12}$/', $layChuoi($k)) ? $layChuoi($k) : '';

$tieuChi = [
    'q'        => $layChuoi('q'),
    'the_loai' => (int)$laSo('the_loai'),
    'tac_gia'  => $layChuoi('tac_gia'),
    'nxb'      => $layChuoi('nxb'),
    'gia_tu'   => $laSo('gia_tu'),
    'gia_den'  => $laSo('gia_den'),
    'sap_xep'  => $layChuoi('sap_xep'),
];
$trang = max(1, (int)$laSo('trang'));

$ctrlXem = new CtrlXemSach($conn);
$ctrlLoc = new CtrlTimKiemLocSach($conn);

$dangLoc = $tieuChi['q'] !== '' || $tieuChi['the_loai'] > 0 || $tieuChi['tac_gia'] !== ''
        || $tieuChi['nxb'] !== '' || $tieuChi['gia_tu'] !== '' || $tieuChi['gia_den'] !== '';

// Có lọc, tìm kiếm hoặc đổi cách sắp xếp -> locSach(); không thì lấy danh sách mặc định
$ketQua = ($dangLoc || $tieuChi['sap_xep'] !== '')
        ? $ctrlLoc->locSach($tieuChi, $trang)
        : $ctrlXem->layDanhSachSach($trang);
$dsSach   = $ketQua['sach'];
$tuyChon  = $ctrlLoc->layTuyChonLoc();
$saoSach  = $ctrlXem->laySaoTrungBinh(array_column($dsSach, 'MaSach'));

/** Tạo URL giữ nguyên bộ lọc, chỉ đổi số trang. */
function urlTrang(int $trang): string
{
    $tham = $_GET;
    $tham['trang'] = $trang;
    return '?' . http_build_query($tham);
}

/** Có trang chi tiết thì trả về link, chưa có thì trả về null để không tạo link chết. */
function urlChiTietSach(int $maSach): ?string
{
    return is_file(__DIR__ . '/chi-tiet-sach.php') ? BASE_URL . 'customer/chi-tiet-sach.php?id=' . $maSach : null;
}