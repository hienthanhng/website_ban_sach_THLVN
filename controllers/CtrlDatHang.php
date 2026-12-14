<?php
require_once(__DIR__ . "/../models/DonHang.php");
require_once(__DIR__ . "/../models/ChiTietDonHang.php");

/** Lớp điều khiển CtrlDatHang (theo báo cáo): donHangModel, chiTietDonHangModel; phương thức datHang().
 *  Nhận thông tin từ giao diện UIDatHang (xacNhanDiaChi, chonHinhThucThanhToan, xacNhanDatHang), kiểm tra rồi lưu đơn.
 *  [Thêm] Ghi chú đơn hàng (tùy chọn, tối đa GHI_CHU_TOI_DA ký tự) được kiểm tra và lưu vào DonHang.GhiChu.
 *  Chưa làm: apDungMaGiamGia(), theoDoiTrangThai(), huyDon(). */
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

    // Tạo đơn hàng: $maKhachHang, $tt (xem kiemTraThongTin), $dong (các dòng sách: MaSach, SL, GiaBan lấy từ CSDL).
    // Ghi DonHang + ChiTietDonHang trong một transaction. Trả về true nếu lưu được (mã đơn ở $maDonHang).
    public function datHang($maKhachHang, $tt, $dong)
    {
        $this->maDonHang = 0;
        $tt['ghiChu'] = $this->chuanHoaGhiChu($tt['ghiChu'] ?? '');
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
            $ma = $this->donHangModel->luuDonHang([
                'maKhachHang'  => (int) $maKhachHang,
                'tenNguoiNhan' => $tt['ten'],
                'soDienThoai'  => $tt['sdt'],
                'diaChi'       => $tt['diaChi'],
                'phuongThuc'   => self::PHUONG_THUC[$tt['phuongThuc']],
                'tongTienHang' => $tong,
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
}
