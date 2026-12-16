<?php
require_once(__DIR__ . "/../models/DonHang.php");
require_once(__DIR__ . "/../models/ChiTietDonHang.php");

/** Lớp điều khiển CtrlDatHang (theo báo cáo): donHangModel, chiTietDonHangModel; phương thức datHang(), apDungMaGiamGia().
 *  Nhận thông tin từ giao diện UIDatHang (xacNhanDiaChi, chonHinhThucThanhToan, xacNhanDatHang), kiểm tra rồi lưu đơn.
 *  [Thêm] Ghi chú đơn hàng (tùy chọn, tối đa GHI_CHU_TOI_DA ký tự) và áp dụng mã giảm giá (KhuyenMai).
 *  Chưa làm: theoDoiTrangThai(), huyDon(). */
class CtrlDatHang
{
    const GHI_CHU_TOI_DA = 500;

    // hình thức thanh toán trên giao diện -> giá trị ENUM của cột DonHang.PhuongThucThanhToan
    const PHUONG_THUC = [
        'cod'          => 'thanh toan khi nhan hang',
        'chuyen_khoan' => 'chuyen khoan',
        'vi_dien_tu'   => 'vi dien tu',
    ];

    public $donHangModel;        // đối tượng DonHang
    public $chiTietDonHangModel; // đối tượng ChiTietDonHang
    public $loi = [];            // lỗi của lần xử lý gần nhất, để lớp biên hiển thị
    public $maDonHang = 0;       // mã đơn vừa tạo (0 nếu chưa tạo được)

    private $conn;

    public function __construct($conn)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // để lỗi SQL ném ra mysqli_sql_exception (PHP < 8.1 mặc định không ném)
        $this->conn = $conn;
        $this->donHangModel = new DonHang($conn);
        $this->chiTietDonHangModel = new ChiTietDonHang($conn);
    }

    // Làm sạch ghi chú: bỏ khoảng trắng đầu/cuối, đổi xuống dòng kiểu Windows (\r\n) về \n
    public function chuanHoaGhiChu($ghiChu)
    {
        return trim(str_replace("\r\n", "\n", (string) $ghiChu));
    }

    // Lấy danh sách mã giảm giá đang có hiệu lực để gợi ý cho khách hàng ở trang thanh toán
    public function layMaGiamGiaKhaDung(): array
    {
        $sql = "SELECT k.MaKhuyenMai, k.MaCode, k.LoaiGiam, k.GiaTriGiam, k.DonToiThieu,
                       k.SoLuong, k.NgayKetThuc, k.MaDanhMuc, d.TenDanhMuc,
                       (SELECT COUNT(*) FROM DonHang h
                         WHERE h.MaKhuyenMai = k.MaKhuyenMai AND h.TrangThai <> 'da huy') AS DaDung
                  FROM KhuyenMai k
                  LEFT JOIN DanhMuc d ON d.MaDanhMuc = k.MaDanhMuc
                 WHERE k.TrangThai = 'con hieu luc'
                   AND k.NgayBatDau <= NOW()
                   AND k.NgayKetThuc >= NOW()
                   AND k.SoLuong > (SELECT COUNT(*) FROM DonHang h2
                                     WHERE h2.MaKhuyenMai = k.MaKhuyenMai AND h2.TrangThai <> 'da huy')
                 ORDER BY k.NgayBatDau DESC, k.MaKhuyenMai DESC";
        $rs = $this->conn->query($sql);
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }

    /** Kiểm tra và tính số tiền giảm cho mã code trên danh sách sách ($dong: MaSach, SL, GiaBan, MaDanhMuc).
     *  Trả về ['ok' => true, 'maKhuyenMai' => int, 'maCode' => string, 'tienGiam' => float, ...]
     *  hoặc ['ok' => false, 'loi' => string]. */
    public function apDungMaGiamGia(string $maCode, array $dong, bool $khoaDong = false): array
    {
        $code = strtoupper(trim($maCode));
        if ($code === '') {
            return ['ok' => false, 'loi' => 'Vui lòng nhập mã giảm giá.'];
        }
        if (!$dong) {
            return ['ok' => false, 'loi' => 'Đơn hàng chưa có sách nào.'];
        }

        $sql = "SELECT k.MaKhuyenMai, k.MaCode, k.LoaiGiam, k.GiaTriGiam, k.DonToiThieu,
                       k.SoLuong, k.NgayBatDau, k.NgayKetThuc, k.TrangThai, k.MaDanhMuc,
                       d.TenDanhMuc
                  FROM KhuyenMai k
                  LEFT JOIN DanhMuc d ON d.MaDanhMuc = k.MaDanhMuc
                 WHERE k.MaCode = ?
                 LIMIT 1" . ($khoaDong ? " FOR UPDATE" : "");
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $km = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$km) {
            return ['ok' => false, 'loi' => 'Mã giảm giá "' . $code . '" không tồn tại.'];
        }
        if ($km['TrangThai'] === 'ngung') {
            return ['ok' => false, 'loi' => 'Mã giảm giá "' . $code . '" đã ngừng hoạt động.'];
        }

        $bayGio = time();
        if ($km['TrangThai'] === 'het han' || $bayGio > strtotime($km['NgayKetThuc'])) {
            return ['ok' => false, 'loi' => 'Mã giảm giá "' . $code . '" đã hết hạn sử dụng.'];
        }
        if ($bayGio < strtotime($km['NgayBatDau'])) {
            return ['ok' => false, 'loi' => 'Mã giảm giá "' . $code . '" chưa đến thời gian áp dụng.'];
        }

        $stDem = $this->conn->prepare(
            "SELECT COUNT(*) FROM DonHang WHERE MaKhuyenMai = ? AND TrangThai <> 'da huy'"
        );
        $maKM = (int) $km['MaKhuyenMai'];
        $stDem->bind_param("i", $maKM);
        $stDem->execute();
        $daDung = (int) $stDem->get_result()->fetch_row()[0];
        $stDem->close();

        if ($daDung >= (int) $km['SoLuong']) {
            return ['ok' => false, 'loi' => 'Mã giảm giá "' . $code . '" đã hết lượt sử dụng.'];
        }

        $maDanhMucKM = $km['MaDanhMuc'] !== null ? (int) $km['MaDanhMuc'] : null;
        $tongHang = 0.0;
        $tienApDung = 0.0;
        foreach ($dong as $d) {
            $thanhTien = (float) $d['GiaBan'] * (int) $d['SL'];
            $tongHang += $thanhTien;
            if ($maDanhMucKM === null || (int) ($d['MaDanhMuc'] ?? 0) === $maDanhMucKM) {
                $tienApDung += $thanhTien;
            }
        }

        if ($maDanhMucKM !== null && $tienApDung <= 0) {
            return [
                'ok'  => false,
                'loi' => 'Mã "' . $code . '" chỉ áp dụng cho sách thuộc danh mục "' . ($km['TenDanhMuc'] ?? '') . '".',
            ];
        }

        $donToiThieu = (float) $km['DonToiThieu'];
        if ($tienApDung < $donToiThieu) {
            $phamVi = $maDanhMucKM !== null ? ' (thuộc danh mục "' . ($km['TenDanhMuc'] ?? '') . '")' : '';
            return [
                'ok'  => false,
                'loi' => 'Đơn hàng cần tối thiểu ' . number_format($donToiThieu, 0, ',', '.') . ' đ' . $phamVi . ' để áp dụng mã "' . $code . '".',
            ];
        }

        if ($km['LoaiGiam'] === 'phan tram') {
            $tienGiam = round($tienApDung * ((float) $km['GiaTriGiam'] / 100));
        } else {
            $tienGiam = (float) $km['GiaTriGiam'];
        }
        $tienGiam = max(0.0, min($tienApDung, $tienGiam));

        return [
            'ok'          => true,
            'maKhuyenMai' => $maKM,
            'maCode'      => $km['MaCode'],
            'loaiGiam'    => $km['LoaiGiam'],
            'giaTriGiam'  => (float) $km['GiaTriGiam'],
            'tenDanhMuc'  => $km['TenDanhMuc'],
            'tienGiam'    => $tienGiam,
        ];
    }

    // Kiểm tra thông tin đặt hàng ($tt: ten, sdt, diaChi, phuongThuc, ghiChu). Trả về true nếu hợp lệ, lỗi nằm trong $loi.
    public function kiemTraThongTin($tt)
    {
        $loi = [];
        if ($tt['ten'] === '' || $tt['sdt'] === '' || $tt['diaChi'] === '') {
            $loi[] = 'Vui lòng nhập đầy đủ thông tin nhận hàng.';
        } elseif (!preg_match('/^0[0-9]{9,10}$/', $tt['sdt'])) {
            $loi[] = 'Số điện thoại bắt đầu số 0, gồm 10-11 chữ số.';
        }
        if (mb_strlen($tt['ten']) > 100 || mb_strlen($tt['diaChi']) > 255) {
            $loi[] = 'Họ tên tối đa 100 ký tự, địa chỉ tối đa 255 ký tự.';
        }
        if (!isset(self::PHUONG_THUC[$tt['phuongThuc']])) {
            $loi[] = 'Hình thức thanh toán không hợp lệ.';
        }
        if (mb_strlen($tt['ghiChu']) > self::GHI_CHU_TOI_DA) {
            $loi[] = 'Ghi chú đơn hàng tối đa ' . self::GHI_CHU_TOI_DA . ' ký tự.';
        }
        $this->loi = $loi;
        return !$loi;
    }

    // Tạo đơn hàng: $maKhachHang, $tt (xem kiemTraThongTin + tùy chọn maCode), $dong (các dòng sách: MaSach, SL, GiaBan, MaDanhMuc lấy từ CSDL).
    // Ghi DonHang + ChiTietDonHang trong một transaction. Trả về true nếu lưu được (mã đơn ở $maDonHang).
    public function datHang($maKhachHang, $tt, $dong)
    {
        $this->maDonHang = 0;
        $tt['ghiChu'] = $this->chuanHoaGhiChu($tt['ghiChu'] ?? '');
        $maCode = strtoupper(trim((string) ($tt['maCode'] ?? '')));

        if (!$dong) {
            $this->loi = ['Đơn hàng chưa có sách nào.'];
            return false;
        }
        if (!$this->kiemTraThongTin($tt)) {
            return false;
        }
        $tong = 0;
        foreach ($dong as $d) { $tong += (float) $d['GiaBan'] * (int) $d['SL']; }

        try {
            $this->conn->begin_transaction();

            $tienGiam    = 0.0;
            $maKhuyenMai = null;
            if ($maCode !== '') {
                $kqMa = $this->apDungMaGiamGia($maCode, $dong, true);
                if (!$kqMa['ok']) {
                    $this->conn->rollback();
                    $this->loi = [$kqMa['loi']];
                    return false;
                }
                $tienGiam    = (float) $kqMa['tienGiam'];
                $maKhuyenMai = (int) $kqMa['maKhuyenMai'];
            }

            $ma = $this->donHangModel->luuDonHang([
                'maKhachHang'  => (int) $maKhachHang,
                'tenNguoiNhan' => $tt['ten'],
                'soDienThoai'  => $tt['sdt'],
                'diaChi'       => $tt['diaChi'],
                'phuongThuc'   => self::PHUONG_THUC[$tt['phuongThuc']],
                'tongTienHang' => $tong,
                'tienGiam'     => $tienGiam,
                'maKhuyenMai'  => $maKhuyenMai,
                'ghiChu'       => $tt['ghiChu'],
            ]);
            $this->chiTietDonHangModel->luuChiTiet($ma, $dong);
            $this->conn->commit();
            $this->maDonHang = $ma;
            return true;
        } catch (mysqli_sql_exception $ex) {
            $this->conn->rollback();
            $this->loi = ['Không lưu được đơn hàng, vui lòng thử lại.'];
            return false;
        }
    }

    /** Khách hàng hủy đơn hàng: KHÔNG được hủy khi đơn đã chuyển sang 'dang giao', 'hoan thanh', hoặc 'da huy'.
     *  Chỉ cho hủy khi 'cho xac nhan' hoặc 'da xac nhan' (chưa bàn giao vận chuyển / chưa trừ tồn kho). */
    public function huyDon(int $maKhachHang, int $maDonHang, string $lyDo = ''): array
    {
        if ($maKhachHang <= 0 || $maDonHang <= 0) {
            return [false, 'Thông tin đơn hàng không hợp lệ.'];
        }
        $lyDo = $this->chuanHoaGhiChu($lyDo);
        if (mb_strlen($lyDo) > 300) {
            return [false, 'Lý do hủy tối đa 300 ký tự.'];
        }

        try {
            $this->conn->begin_transaction();

            $st = $this->conn->prepare(
                "SELECT TrangThai, GhiChu FROM DonHang WHERE MaDonHang = ? AND MaKhachHang = ? FOR UPDATE"
            );
            $st->bind_param("ii", $maDonHang, $maKhachHang);
            $st->execute();
            $don = $st->get_result()->fetch_assoc();
            $st->close();

            if (!$don) {
                $this->conn->rollback();
                return [false, 'Không tìm thấy đơn hàng của bạn.'];
            }
            if ($don['TrangThai'] === 'dang giao') {
                $this->conn->rollback();
                return [false, 'Không thể hủy đơn hàng vì đơn đã được chuyển sang trạng thái Đang giao. Sau khi nhận hàng, bạn có thể gửi yêu cầu trả hàng kèm lý do.'];
            }
            if ($don['TrangThai'] === 'hoan thanh') {
                $this->conn->rollback();
                return [false, 'Đơn hàng đã giao thành công, không thể hủy. Bạn có thể gửi yêu cầu đổi/trả hàng kèm lý do.'];
            }
            if ($don['TrangThai'] === 'da huy') {
                $this->conn->rollback();
                return [false, 'Đơn hàng này đã bị hủy trước đó.'];
            }

            $ghiChuMoi = trim((string)($don['GhiChu'] ?? ''));
            if ($lyDo !== '') {
                $dongHuy = '[Khách hủy đơn]: ' . $lyDo;
                $ghiChuMoi = $ghiChuMoi !== '' ? ($ghiChuMoi . "\n" . $dongHuy) : $dongHuy;
            }
            $ghiChuDb = $ghiChuMoi === '' ? null : $ghiChuMoi;

            $stUp = $this->conn->prepare(
                "UPDATE DonHang SET TrangThai = 'da huy', GhiChu = ? WHERE MaDonHang = ? AND MaKhachHang = ?"
            );
            $stUp->bind_param("sii", $ghiChuDb, $maDonHang, $maKhachHang);
            $stUp->execute();
            $stUp->close();

            $this->conn->commit();
            return [true, "Đã hủy đơn hàng #$maDonHang thành công."];
        } catch (Throwable $ex) {
            $this->conn->rollback();
            return [false, 'Không thể hủy đơn hàng lúc này, vui lòng thử lại.'];
        }
    }
}
