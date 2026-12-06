<?php
require_once(__DIR__ . "/../models/NhanVien.php");

/** Lớp điều khiển CtrlQuanLyNhanVien (theo báo cáo): kiểm tra dữ liệu rồi gọi lớp thực thể NhanVien. */
class CtrlQuanLyNhanVien
{
    public $nhanVienModel;   // đối tượng NhanVien
    public $loi = [];        // các lỗi của lần xử lý gần nhất, để lớp biên hiển thị

    private $thongTin = [];  // thông tin đang kiểm tra (hoTen, tenDangNhap, email, soDienThoai, matKhau, nhapLai)

    public function __construct($conn)
    {
        $this->nhanVienModel = new NhanVien($conn);
    }

    // [Thêm] Danh sách nhân viên để hiển thị (lọc theo từ khóa / trạng thái)
    public function layDanhSachNhanVien($tuKhoa = '', $trangThai = '')
    {
        return $this->nhanVienModel->layDanhSach($tuKhoa, $trangThai);
    }

    // Kiểm tra thông tin rồi lưu tài khoản nhân viên mới. Trả về true nếu lưu được, ngược lại xem $loi.
    public function luuTaiKhoanNhanVien($thongTin)
    {
        $this->thongTin = $thongTin;
        $this->loi = [];
        if (!$this->kiemTraHopLe()) {
            return false;
        }
        $nv = $this->nhanVienModel;
        if ($nv->kiemTraTonTai($thongTin['email'], $thongTin['tenDangNhap'])) {
            $this->loi[] = 'Tên đăng nhập hoặc email đã được sử dụng.';
            return false;
        }
        $moi = new NhanVien(null);
        $moi->hoTen       = $thongTin['hoTen'];
        $moi->tenDangNhap = $thongTin['tenDangNhap'];
        $moi->email       = $thongTin['email'];
        $moi->soDienThoai = $thongTin['soDienThoai'];
        $moi->matKhau     = $thongTin['matKhau'];
        if (!$nv->luuTaiKhoanNhanVien($moi)) {
            $this->loi[] = 'Không lưu được tài khoản (có thể bị trùng tên đăng nhập hoặc email).';
            return false;
        }
        return true;
    }

    // Kiểm tra thông tin vừa nhận có hợp lệ không (cùng quy tắc với trang đăng ký)
    public function kiemTraHopLe()
    {
        $t = $this->thongTin;
        $loi = [];
        if (mb_strlen($t['hoTen']) < 2 || mb_strlen($t['hoTen']) > 50) {
            $loi[] = 'Họ tên từ 2 đến 50 ký tự.';
        }
        if (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $t['tenDangNhap'])) {
            $loi[] = 'Tên đăng nhập 4-50 ký tự, chỉ gồm chữ không dấu, số và dấu gạch dưới.';
        }
        if (!filter_var($t['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($t['email']) > 50) {
            $loi[] = 'Email không hợp lệ.';
        }
        if (!preg_match('/^0[0-9]{9,10}$/', $t['soDienThoai'])) {
            $loi[] = 'Số điện thoại bắt đầu số 0, gồm 10-11 chữ số.';
        }
        if (strlen($t['matKhau']) < 8) {
            $loi[] = 'Mật khẩu ít nhất 8 ký tự.';
        }
        if ($t['matKhau'] !== $t['nhapLai']) {
            $loi[] = 'Mật khẩu nhập lại không khớp.';
        }
        $this->loi = $loi;
        return !$loi;
    }

    // Trạng thái hiện tại của nhân viên ('hoat dong' / 'bi khoa' / '' nếu không tồn tại)
    public function kiemTraTrangThai($maNhanVien)
    {
        return $this->nhanVienModel->getTrangThai($maNhanVien);
    }

    // Chặn nhân viên đăng nhập (khóa tài khoản). $lyDo là phần [Thêm]: nghiệp vụ bắt buộc ghi lý do (5-500 ký tự).
    public function chanDangNhap($maNhanVien, $lyDo = '')
    {
        $this->loi = [];
        $lyDo = trim($lyDo);
        if (mb_strlen($lyDo) < 5 || mb_strlen($lyDo) > 500) {
            $this->loi[] = 'Vui lòng nhập lý do khóa (5-500 ký tự).';
            return false;
        }
        if ($this->kiemTraTrangThai($maNhanVien) !== 'hoat dong') {
            $this->loi[] = 'Không thể khóa: nhân viên không tồn tại hoặc đã bị khóa.';
            return false;
        }
        return $this->nhanVienModel->capNhatTrangThai($maNhanVien, 'bi khoa', $lyDo);
    }

    // [Thêm] Mở khóa tài khoản nhân viên
    public function moKhoaTaiKhoan($maNhanVien)
    {
        $this->loi = [];
        if ($this->kiemTraTrangThai($maNhanVien) !== 'bi khoa') {
            $this->loi[] = 'Không thể mở khóa: nhân viên không tồn tại hoặc không bị khóa.';
            return false;
        }
        return $this->nhanVienModel->capNhatTrangThai($maNhanVien, 'hoat dong');
    }
}