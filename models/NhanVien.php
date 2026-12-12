<?php
/** Lớp thực thể NhanVien (theo biểu đồ lớp thực thể của quản trị viên trong báo cáo).
 *  Chỉ làm việc với CSDL (bảng TaiKhoan + NhanVien), không có HTML. */
class NhanVien
{
    // Thuộc tính
    public $maNhanVien, $hoTen, $tenDangNhap, $matKhau, $email, $soDienThoai, $ngayVaoLam, $trangThai;
    public $lyDoKhoa;   // [Thêm] lý do khóa (nghiệp vụ: khóa phải ghi lý do)

    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // [Thêm] Danh sách nhân viên (có lọc theo từ khóa và trạng thái), trả về mảng đối tượng NhanVien
    public function layDanhSach($tuKhoa = '', $trangThai = '')
    {
        $like = '%' . addcslashes($tuKhoa, '%_\\') . '%';
        $stmt = $this->conn->prepare(
            "SELECT t.MaTaiKhoan, t.TenDangNhap, t.Email, t.TrangThai, t.LyDoKhoa,
                    n.HoTen, n.SoDienThoai, n.NgayVaoLam
               FROM TaiKhoan t
               JOIN NhanVien n ON n.MaNhanVien = t.MaTaiKhoan
              WHERE t.VaiTro = 'nhan vien'
                AND (? = '' OR n.HoTen LIKE ? OR t.TenDangNhap LIKE ? OR t.Email LIKE ? OR n.SoDienThoai LIKE ?)
                AND (? = '' OR t.TrangThai = ?)
              ORDER BY t.TrangThai ASC, n.HoTen ASC");
        $stmt->bind_param("sssssss", $tuKhoa, $like, $like, $like, $like, $trangThai, $trangThai);
        $stmt->execute();
        $ds = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $d) {
            $n = new NhanVien($this->conn);
            $n->maNhanVien  = (int) $d['MaTaiKhoan'];
            $n->hoTen       = $d['HoTen'];
            $n->tenDangNhap = $d['TenDangNhap'];
            $n->email       = $d['Email'];
            $n->soDienThoai = $d['SoDienThoai'];
            $n->ngayVaoLam  = $d['NgayVaoLam'];
            $n->trangThai   = $d['TrangThai'];
            $n->lyDoKhoa    = $d['LyDoKhoa'];
            $ds[] = $n;
        }
        return $ds;
    }

    // Đã có tài khoản nào dùng email hoặc tên đăng nhập này chưa?
    public function kiemTraTonTai($email, $tenDangNhap)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM TaiKhoan WHERE Email = ? OR TenDangNhap = ? LIMIT 1");
        $stmt->bind_param("ss", $email, $tenDangNhap);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    // Lưu tài khoản nhân viên mới (ghi 2 bảng cùng lúc, lỗi thì hoàn tác cả hai). Trả về true nếu lưu được.
    public function luuTaiKhoanNhanVien($nhanVien)
    {
        try {
            $this->conn->begin_transaction();
            $bam = password_hash($nhanVien->matKhau, PASSWORD_DEFAULT);   // chỉ lưu mật khẩu đã mã hóa
            $stmt = $this->conn->prepare(
                "INSERT INTO TaiKhoan (TenDangNhap, MatKhau, Email, VaiTro) VALUES (?, ?, ?, 'nhan vien')");
            $stmt->bind_param("sss", $nhanVien->tenDangNhap, $bam, $nhanVien->email);
            $stmt->execute();
            $ma = $this->conn->insert_id;

            $stmt = $this->conn->prepare(
                "INSERT INTO NhanVien (MaNhanVien, HoTen, SoDienThoai, NgayVaoLam) VALUES (?, ?, ?, CURDATE())");
            $stmt->bind_param("iss", $ma, $nhanVien->hoTen, $nhanVien->soDienThoai);
            $stmt->execute();
            $this->conn->commit();
            $nhanVien->maNhanVien = $ma;
            return true;
        } catch (mysqli_sql_exception $ex) {
            $this->conn->rollback();
            return false;
        }
    }

    // Trạng thái hiện tại của nhân viên: 'hoat dong' / 'bi khoa' (chuỗi rỗng nếu không có nhân viên này)
    public function getTrangThai($maNhanVien)
    {
        $stmt = $this->conn->prepare("SELECT TrangThai FROM TaiKhoan WHERE MaTaiKhoan = ? AND VaiTro = 'nhan vien'");
        $stmt->bind_param("i", $maNhanVien);
        $stmt->execute();
        $d = $stmt->get_result()->fetch_assoc();
        return $d ? $d['TrangThai'] : '';
    }

    // Đổi trạng thái tài khoản; $lyDo chỉ dùng khi khóa. Trả về true nếu có đổi.
    public function capNhatTrangThai($maNhanVien, $trangThai, $lyDo = null)
    {
        $lyDo = $trangThai === 'bi khoa' ? $lyDo : null;
        $stmt = $this->conn->prepare(
            "UPDATE TaiKhoan SET TrangThai = ?, LyDoKhoa = ?
              WHERE MaTaiKhoan = ? AND VaiTro = 'nhan vien' AND TrangThai <> ?");
        $stmt->bind_param("ssis", $trangThai, $lyDo, $maNhanVien, $trangThai);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }
}