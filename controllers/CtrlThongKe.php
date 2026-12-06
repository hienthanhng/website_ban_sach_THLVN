<?php
require_once(__DIR__ . "/../models/DonHang.php");
require_once(__DIR__ . "/../models/KhachHang.php");
require_once(__DIR__ . "/../models/Sach.php");

/** Lớp điều khiển CtrlThongKe (theo báo cáo): kiểm tra khoảng ngày rồi lấy số liệu từ các lớp thực thể. */
class CtrlThongKe
{
    public $donHangModel, $khachHangModel, $sachModel;
    public $loi = '';   // câu báo lỗi của lần kiểm tra gần nhất

    public function __construct($conn)
    {
        $this->donHangModel   = new DonHang($conn);
        $this->khachHangModel = new KhachHang($conn);
        $this->sachModel      = new Sach($conn);
    }

    // Khoảng ngày hợp lệ: cả hai ngày đúng dạng YYYY-MM-DD (và có thật) và "từ ngày" không sau "đến ngày".
    public function kiemTraKhoangNgay($tuNgay, $denNgay)
    {
        $this->loi = '';
        if (!$this->laNgay($tuNgay) || !$this->laNgay($denNgay)) {
            $this->loi = 'Khoảng thời gian không hợp lệ. Đã dùng tháng hiện tại.';
            return false;
        }
        if ($tuNgay > $denNgay) {
            $this->loi = 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc. Đã dùng tháng hiện tại.';
            return false;
        }
        return true;
    }

    // Lấy toàn bộ số liệu thống kê trong khoảng ngày. Trả về mảng:
    // doanhThu, donMoi, donHuy, khachMoi, theoNgay (mảng ['ngay','tien']), sapHet (mảng Sach)
    public function layDuLieuThongKe($tuNgay, $denNgay)
    {
        return [
            'doanhThu' => $this->donHangModel->tinhDoanhThu($tuNgay, $denNgay),
            'donMoi'   => $this->donHangModel->demDonMoi($tuNgay, $denNgay),
            'donHuy'   => $this->donHangModel->demDonHuy($tuNgay, $denNgay),
            'khachMoi' => $this->khachHangModel->demKhachMoi($tuNgay, $denNgay),
            'theoNgay' => $this->donHangModel->doanhThuTheoNgay($tuNgay, $denNgay),   // [Thêm] cho biểu đồ
            'sapHet'   => $this->sachModel->laySachSapHet(),
        ];
    }

    private function laNgay($s)
    {
        if (!is_string($s)) {
            return false;
        }
        $d = DateTime::createFromFormat('Y-m-d', $s);
        return $d && $d->format('Y-m-d') === $s;
    }
}