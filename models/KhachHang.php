<?php
/** Lớp thực thể KhachHang (theo biểu đồ lớp thực thể của quản trị viên trong báo cáo).
 *  Ở đây chỉ có phép thống kê khách mới. Không có HTML. */
class KhachHang
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Số khách hàng đăng ký tài khoản trong khoảng ngày (gồm cả ngày đầu và ngày cuối)
    public function demKhachMoi($tuNgay, $denNgay)
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM TaiKhoan
              WHERE VaiTro = 'khach hang' AND NgayTao >= ? AND NgayTao < DATE_ADD(?, INTERVAL 1 DAY)");
        $stmt->bind_param("ss", $tuNgay, $denNgay);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_row()[0];
    }
}