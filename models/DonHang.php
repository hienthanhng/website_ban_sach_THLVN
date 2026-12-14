<?php
/** Lớp thực thể DonHang (theo biểu đồ lớp thực thể của quản trị viên trong báo cáo).
 *  Ở đây chỉ có các phép thống kê trên bảng DonHang. Không có HTML. */
class DonHang
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // [Thêm] Lưu đơn hàng mới của khách (trạng thái mặc định 'cho xac nhan'), trả về mã đơn.
    // $d: maKhachHang, tenNguoiNhan, soDienThoai, diaChi, phuongThuc (giá trị ENUM), tongTienHang, tienGiam, maKhuyenMai, ghiChu.
    // TongThanhToan do trigger trg_before_insert_donhang tự tính. Lỗi SQL sẽ ném mysqli_sql_exception.
    public function luuDonHang($d)
    {
        $ghiChu      = $d['ghiChu'] === '' ? null : $d['ghiChu'];
        $tienGiam    = (float) ($d['tienGiam'] ?? 0);
        $maKhuyenMai = !empty($d['maKhuyenMai']) ? (int) $d['maKhuyenMai'] : null;
        $stmt = $this->conn->prepare(
            "INSERT INTO DonHang (TenNguoiNhan, SoDienThoaiNhan, DiaChiGiao, PhuongThucThanhToan, TongTienHang, TienGiam, GhiChu, MaKhachHang, MaKhuyenMai)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssddsii", $d['tenNguoiNhan'], $d['soDienThoai'], $d['diaChi'], $d['phuongThuc'],
                          $d['tongTienHang'], $tienGiam, $ghiChu, $d['maKhachHang'], $maKhuyenMai);
        $stmt->execute();
        $ma = $this->conn->insert_id;
        $stmt->close();
        return (int) $ma;
    }

    // [Thêm] Lấy 1 đơn của đúng khách đó (null nếu không có hoặc không phải của khách này)
    public function layDonCuaKhach($maDonHang, $maKhachHang)
    {
        $stmt = $this->conn->prepare(
            "SELECT d.*, k.MaCode
               FROM DonHang d
               LEFT JOIN KhuyenMai k ON k.MaKhuyenMai = d.MaKhuyenMai
              WHERE d.MaDonHang = ? AND d.MaKhachHang = ?"
        );
        $stmt->bind_param("ii", $maDonHang, $maKhachHang);
        $stmt->execute();
        $don = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $don ?: null;
    }

    // Chạy câu SQL có 2 dấu ? (từ ngày, đến ngày), trả về giá trị ở ô đầu tiên
    private function laySo($sql, $tuNgay, $denNgay)
    {
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $tuNgay, $denNgay);
        $stmt->execute();
        $dong = $stmt->get_result()->fetch_row();
        return (float) ($dong[0] ?? 0);
    }

    // Doanh thu = tổng thanh toán của các đơn "hoàn thành" đặt trong khoảng ngày (gồm cả ngày đầu và ngày cuối)
    public function tinhDoanhThu($tuNgay, $denNgay)
    {
        return $this->laySo(
            "SELECT COALESCE(SUM(TongThanhToan), 0) FROM DonHang
              WHERE TrangThai = 'hoan thanh' AND NgayDat >= ? AND NgayDat < DATE_ADD(?, INTERVAL 1 DAY)",
            $tuNgay, $denNgay);
    }

    // Số đơn đặt trong khoảng ngày (mọi trạng thái)
    public function demDonMoi($tuNgay, $denNgay)
    {
        return (int) $this->laySo(
            "SELECT COUNT(*) FROM DonHang WHERE NgayDat >= ? AND NgayDat < DATE_ADD(?, INTERVAL 1 DAY)",
            $tuNgay, $denNgay);
    }

    // Số đơn bị hủy trong số đơn đặt trong khoảng ngày
    public function demDonHuy($tuNgay, $denNgay)
    {
        return (int) $this->laySo(
            "SELECT COUNT(*) FROM DonHang
              WHERE TrangThai = 'da huy' AND NgayDat >= ? AND NgayDat < DATE_ADD(?, INTERVAL 1 DAY)",
            $tuNgay, $denNgay);
    }

    // [Thêm] Doanh thu từng ngày (cho biểu đồ cột). Trả về mảng các ['ngay' => 'Y-m-d', 'tien' => float], ngày cũ trước.
    public function doanhThuTheoNgay($tuNgay, $denNgay)
    {
        $stmt = $this->conn->prepare(
            "SELECT DATE(NgayDat) AS ngay, SUM(TongThanhToan) AS tien FROM DonHang
              WHERE TrangThai = 'hoan thanh' AND NgayDat >= ? AND NgayDat < DATE_ADD(?, INTERVAL 1 DAY)
              GROUP BY DATE(NgayDat) ORDER BY ngay");
        $stmt->bind_param("ss", $tuNgay, $denNgay);
        $stmt->execute();
        $ds = [];
        foreach ($stmt->get_result() as $d) {
            $ds[] = ['ngay' => $d['ngay'], 'tien' => (float) $d['tien']];
        }
        return $ds;
    }
}