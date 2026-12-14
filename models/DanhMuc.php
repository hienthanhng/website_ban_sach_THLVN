<?php
/** Lớp thực thể DanhMuc (theo biểu đồ lớp thực thể của quản trị viên trong báo cáo).
 *  Chỉ làm việc với CSDL, không có HTML. */
class DanhMuc
{
    // Thuộc tính
    public $maDanhMuc, $tenTheLoai, $trangThai;
    // Thuộc tính thêm để hiển thị
    public $moTa, $soSach = 0, $soKhuyenMai = 0;

    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Đổ một dòng CSDL vào một đối tượng DanhMuc mới
    private function tuDong($d)
    {
        $x = new DanhMuc($this->conn);
        $x->maDanhMuc  = (int) $d['MaDanhMuc'];
        $x->tenTheLoai = $d['TenDanhMuc'];
        $x->trangThai  = $d['TrangThai'];   // hien thi / an
        $x->moTa       = $d['MoTa'];
        $x->soSach     = (int) $d['SoSach'];
        $x->soKhuyenMai = (int) $d['SoKM'];
        return $x;
    }

    private function truyVan($dieuKien, $kieu, ...$giaTri)
    {
        $stmt = $this->conn->prepare(
            "SELECT d.MaDanhMuc, d.TenDanhMuc, d.MoTa, d.TrangThai,
                    (SELECT COUNT(*) FROM Sach s WHERE s.MaDanhMuc = d.MaDanhMuc) AS SoSach,
                    (SELECT COUNT(*) FROM KhuyenMai k WHERE k.MaDanhMuc = d.MaDanhMuc) AS SoKM
               FROM DanhMuc d WHERE $dieuKien ORDER BY d.TrangThai ASC, d.TenDanhMuc ASC");
        $stmt->bind_param($kieu, ...$giaTri);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // [Thêm] Danh sách danh mục (lọc theo từ khóa và trạng thái)
    public function layDanhSach($tuKhoa = '', $trangThai = '')
    {
        $like = '%' . addcslashes($tuKhoa, '%_\\') . '%';
        $ds = [];
        foreach ($this->truyVan("(? = '' OR d.TenDanhMuc LIKE ?) AND (? = '' OR d.TrangThai = ?)", "ssss", $tuKhoa, $like, $trangThai, $trangThai) as $d) {
            $ds[] = $this->tuDong($d);
        }
        return $ds;
    }

    // [Thêm] Thông tin một danh mục (null nếu không có)
    public function getThongTin($maDanhMuc)
    {
        $r = $this->truyVan("d.MaDanhMuc = ?", "i", $maDanhMuc);
        return $r ? $this->tuDong($r[0]) : null;
    }

    // Tên thể loại đã có chưa? ($loaiTru: mã danh mục bỏ qua khi đang sửa chính nó)
    public function kiemTraTrung($tenTheLoai, $loaiTru = 0)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM DanhMuc WHERE TenDanhMuc = ? AND MaDanhMuc <> ? LIMIT 1");
        $stmt->bind_param("si", $tenTheLoai, $loaiTru);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    // Tên thể loại theo mã (chuỗi rỗng nếu không có)
    public function getTenTheLoai($maDanhMuc)
    {
        $stmt = $this->conn->prepare("SELECT TenDanhMuc FROM DanhMuc WHERE MaDanhMuc = ?");
        $stmt->bind_param("i", $maDanhMuc);
        $stmt->execute();
        $d = $stmt->get_result()->fetch_assoc();
        return $d ? $d['TenDanhMuc'] : '';
    }

    // Lưu danh mục: chưa có maDanhMuc thì thêm mới, có rồi thì cập nhật. Trả về true nếu lưu được.
    public function luuDanhMuc($danhMuc)
    {
        $moTa = ($danhMuc->moTa === null || $danhMuc->moTa === '') ? null : $danhMuc->moTa;
        try {
            if (empty($danhMuc->maDanhMuc)) {
                $stmt = $this->conn->prepare("INSERT INTO DanhMuc (TenDanhMuc, MoTa) VALUES (?, ?)");
                $stmt->bind_param("ss", $danhMuc->tenTheLoai, $moTa);
                $stmt->execute();
                $danhMuc->maDanhMuc = $this->conn->insert_id;
            } else {
                $stmt = $this->conn->prepare("UPDATE DanhMuc SET TenDanhMuc = ?, MoTa = ? WHERE MaDanhMuc = ?");
                $stmt->bind_param("ssi", $danhMuc->tenTheLoai, $moTa, $danhMuc->maDanhMuc);
                $stmt->execute();   // không đổi gì thì affected_rows = 0 nhưng vẫn là thành công
            }
            return true;
        } catch (mysqli_sql_exception $ex) {
            return false;   // thường do trùng tên
        }
    }

    // Ẩn danh mục. Trả về true nếu có đổi.
    public function anDanhMuc($maDanhMuc)
    {
        return $this->doiTrangThai($maDanhMuc, 'an');
    }

    // [Thêm] Hiện lại danh mục đã ẩn
    public function hienDanhMuc($maDanhMuc)
    {
        return $this->doiTrangThai($maDanhMuc, 'hien thi');
    }

    private function doiTrangThai($maDanhMuc, $trangThai)
    {
        $stmt = $this->conn->prepare("UPDATE DanhMuc SET TrangThai = ? WHERE MaDanhMuc = ? AND TrangThai <> ?");
        $stmt->bind_param("sis", $trangThai, $maDanhMuc, $trangThai);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    // [Thêm] Xóa danh mục, chỉ khi không còn sách và không có khuyến mãi nào dùng nó
    public function xoaDanhMuc($maDanhMuc)
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM DanhMuc WHERE MaDanhMuc = ?
                AND NOT EXISTS (SELECT 1 FROM Sach WHERE MaDanhMuc = ?)
                AND NOT EXISTS (SELECT 1 FROM KhuyenMai WHERE MaDanhMuc = ?)");
        $stmt->bind_param("iii", $maDanhMuc, $maDanhMuc, $maDanhMuc);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }
}