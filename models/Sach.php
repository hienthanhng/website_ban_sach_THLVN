<?php
/** Lớp thực thể Sach (theo biểu đồ lớp thực thể của quản trị viên trong báo cáo).
 *  Chỉ làm việc với CSDL, không có HTML. */
class Sach
{
    // Thuộc tính theo biểu đồ lớp
    public $maSach, $tenSach, $tacGia, $maDanhMuc, $nhaXuatBan, $gia, $moTa, $anhBia, $trangThai, $lyDoTuChoi;
    // Thuộc tính thêm để hiển thị trên giao diện
    public $isbn, $namXuatBan, $ngayTao, $tenDanhMuc, $soLuongTon;

    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Đổ một dòng CSDL vào một đối tượng Sach mới
    private function tuDong($d)
    {
        $s = new Sach($this->conn);
        $s->maSach     = (int) $d['MaSach'];
        $s->tenSach    = $d['TenSach'];
        $s->tacGia     = $d['TacGia'];
        $s->maDanhMuc  = (int) $d['MaDanhMuc'];
        $s->nhaXuatBan = $d['NhaXuatBan'];
        $s->gia        = $d['GiaBan'];
        $s->moTa       = $d['MoTa'];
        $s->anhBia     = $d['AnhBia'];
        $s->trangThai  = $d['TrangThaiDuyet'];   // cho duyet / da duyet / bi tu choi
        $s->lyDoTuChoi = $d['LyDoTuChoi'];
        $s->isbn       = $d['ISBN'];
        $s->namXuatBan = $d['NamXuatBan'];
        $s->ngayTao    = $d['NgayTao'];
        $s->tenDanhMuc = $d['TenDanhMuc'];
        $s->soLuongTon = (int) $d['SoLuongTon'];
        return $s;
    }

    // Danh sách sách theo trạng thái duyệt (cho duyet / da duyet / bi tu choi), mới nhất trước
    public function truyVanSach($trangThai)
    {
        $stmt = $this->conn->prepare(
            "SELECT s.*, d.TenDanhMuc
               FROM Sach s JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
              WHERE s.TrangThaiDuyet = ?
              ORDER BY s.NgayTao DESC, s.MaSach DESC");
        $stmt->bind_param("s", $trangThai);
        $stmt->execute();
        $ds = [];
        foreach ($stmt->get_result() as $d) {
            $ds[] = $this->tuDong($d);
        }
        return $ds;
    }

    // Thông tin đầy đủ của một cuốn sách (null nếu không có)
    public function getThongTin($maSach)
    {
        $stmt = $this->conn->prepare(
            "SELECT s.*, d.TenDanhMuc
               FROM Sach s JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
              WHERE s.MaSach = ?");
        $stmt->bind_param("i", $maSach);
        $stmt->execute();
        $d = $stmt->get_result()->fetch_assoc();
        return $d ? $this->tuDong($d) : null;
    }

    // Đổi trạng thái duyệt: chỉ đổi được khi sách đang "cho duyet". Trả về true nếu đã đổi.
    public function capNhatTrangThaiSach($maSach, $trangThai, $lyDo = null)
    {
        $stmt = $this->conn->prepare(
            "UPDATE Sach SET TrangThaiDuyet = ?, LyDoTuChoi = ?
              WHERE MaSach = ? AND TrangThaiDuyet = 'cho duyet'");
        $stmt->bind_param("ssi", $trangThai, $lyDo, $maSach);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    // Sách sắp hết hàng (dùng cho trang thống kê): chỉ tính sách đã duyệt và chưa ẩn
    public function laySachSapHet($nguong = 20, $soDong = 5)
    {
        $stmt = $this->conn->prepare(
            "SELECT s.*, d.TenDanhMuc
               FROM Sach s JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
              WHERE s.TrangThai <> 'an' AND s.TrangThaiDuyet = 'da duyet' AND s.SoLuongTon <= ?
              ORDER BY s.SoLuongTon ASC, s.TenSach ASC LIMIT ?");
        $stmt->bind_param("ii", $nguong, $soDong);
        $stmt->execute();
        $ds = [];
        foreach ($stmt->get_result() as $d) {
            $ds[] = $this->tuDong($d);
        }
        return $ds;
    }
}