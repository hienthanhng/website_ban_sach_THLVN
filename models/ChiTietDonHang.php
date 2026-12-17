<?php
/** Lớp thực thể ChiTietDonHang (theo biểu đồ lớp thực thể trong báo cáo): từng dòng sách của một đơn hàng.
 *  Chỉ làm việc với CSDL, không có HTML. ThanhTien do trigger trg_before_insert_chitietdonhang tự tính. */
class ChiTietDonHang
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Lưu các dòng sách của đơn. $dong: mảng ['MaSach' => int, 'SL' => int, 'GiaBan' => số]. Lỗi SQL sẽ ném mysqli_sql_exception.
    public function luuChiTiet($maDonHang, $dong)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO ChiTietDonHang (MaDonHang, MaSach, SoLuong, DonGia) VALUES (?, ?, ?, ?)");
        foreach ($dong as $d) {
            $ma = (int) $d['MaSach'];
            $sl = (int) $d['SL'];
            $gia = (float) $d['GiaBan'];   // giá tại thời điểm đặt, giữ nguyên khi giá sách đổi sau này
            $stmt->bind_param("iiid", $maDonHang, $ma, $sl, $gia);
            $stmt->execute();
        }
        $stmt->close();
    }
}
