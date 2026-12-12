<?php
/** Lớp thực thể MaGiamGia (theo biểu đồ lớp thực thể của quản trị viên trong báo cáo).
 *  Làm việc với bảng KhuyenMai trong CSDL, không có HTML. */
class MaGiamGia
{
    // Thuộc tính
    public $maGiamGia, $maCode, $loaiGiam, $giaTriGiam, $donToiThieu, $soLuong, $ngayBatDau, $ngayKetThuc, $trangThai;
    // Thuộc tính thêm để hiển thị
    public $maDanhMuc, $tenDanhMuc, $daDung = 0, $soDon = 0;

    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    private function tuDong($d)
    {
        $m = new MaGiamGia($this->conn);
        $m->maGiamGia  = (int) $d['MaKhuyenMai'];
        $m->maCode     = $d['MaCode'];
        $m->loaiGiam   = $d['LoaiGiam'];          // phan tram / so tien co dinh
        $m->giaTriGiam = $d['GiaTriGiam'];
        $m->donToiThieu = $d['DonToiThieu'];
        $m->soLuong    = (int) $d['SoLuong'];
        $m->ngayBatDau = $d['NgayBatDau'];
        $m->ngayKetThuc = $d['NgayKetThuc'];
        $m->trangThai  = $d['TrangThai'];         // con hieu luc / het han / ngung
        $m->maDanhMuc  = $d['MaDanhMuc'] === null ? null : (int) $d['MaDanhMuc'];
        $m->tenDanhMuc = $d['TenDanhMuc'];
        $m->daDung     = (int) $d['DaDung'];
        $m->soDon      = (int) $d['SoDon'];
        return $m;
    }

    private function truyVan($dieuKien, $kieu = '', ...$giaTri)
    {
        $sql = "SELECT k.MaKhuyenMai, k.MaCode, k.LoaiGiam, k.GiaTriGiam, k.DonToiThieu, k.SoLuong,
                       k.NgayBatDau, k.NgayKetThuc, k.TrangThai, k.MaDanhMuc, d.TenDanhMuc,
                       (SELECT COUNT(*) FROM DonHang h WHERE h.MaKhuyenMai = k.MaKhuyenMai AND h.TrangThai <> 'da huy') AS DaDung,
                       (SELECT COUNT(*) FROM DonHang h2 WHERE h2.MaKhuyenMai = k.MaKhuyenMai) AS SoDon
                  FROM KhuyenMai k LEFT JOIN DanhMuc d ON d.MaDanhMuc = k.MaDanhMuc
                 WHERE $dieuKien ORDER BY k.NgayBatDau DESC, k.MaKhuyenMai DESC";
        $stmt = $this->conn->prepare($sql);
        if ($kieu !== '') { $stmt->bind_param($kieu, ...$giaTri); }
        $stmt->execute();
        return array_map([$this, 'tuDong'], $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    // [Thêm] Tất cả mã giảm giá, mới nhất trước
    public function layDanhSach()
    {
        return $this->truyVan("1 = 1");
    }

    // [Thêm] Một mã giảm giá theo mã số (null nếu không có)
    public function getThongTin($maGiamGia)
    {
        $r = $this->truyVan("k.MaKhuyenMai = ?", "i", $maGiamGia);
        return $r ? $r[0] : null;
    }

    // Mã code này đã có chưa? (tham số là chuỗi mã code, ví dụ "GIAM10")
    public function kiemTraTonTai($maCode)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM KhuyenMai WHERE MaCode = ? LIMIT 1");
        $stmt->bind_param("s", $maCode);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    // Lưu mã giảm giá: chưa có maGiamGia thì thêm mới, có rồi thì cập nhật (cập nhật là phần [Thêm]).
    // $maGiam->maDanhMuc = null nghĩa là áp dụng toàn sàn. Trả về true nếu lưu được.
    public function luuMaGiamGia($maGiam)
    {
        try {
            if (empty($maGiam->maGiamGia)) {
                $stmt = $this->conn->prepare("INSERT INTO KhuyenMai (MaCode, LoaiGiam, GiaTriGiam, DonToiThieu, SoLuong, NgayBatDau, NgayKetThuc, MaDanhMuc)
                                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssddissi", $maGiam->maCode, $maGiam->loaiGiam, $maGiam->giaTriGiam, $maGiam->donToiThieu,
                                  $maGiam->soLuong, $maGiam->ngayBatDau, $maGiam->ngayKetThuc, $maGiam->maDanhMuc);
                $stmt->execute();
                $maGiam->maGiamGia = $this->conn->insert_id;
            } else {
                $stmt = $this->conn->prepare("UPDATE KhuyenMai SET LoaiGiam = ?, GiaTriGiam = ?, DonToiThieu = ?, SoLuong = ?,
                                              NgayBatDau = ?, NgayKetThuc = ?, MaDanhMuc = ? WHERE MaKhuyenMai = ?");
                $stmt->bind_param("sddissii", $maGiam->loaiGiam, $maGiam->giaTriGiam, $maGiam->donToiThieu, $maGiam->soLuong,
                                  $maGiam->ngayBatDau, $maGiam->ngayKetThuc, $maGiam->maDanhMuc, $maGiam->maGiamGia);
                $stmt->execute();
            }
            return true;
        } catch (mysqli_sql_exception $ex) {
            return false;   // thường do trùng mã code
        }
    }

    // Trạng thái đang lưu của mã: con hieu luc / het han / ngung ('' nếu không có mã)
    public function getTrangThai($maGiamGia)
    {
        $stmt = $this->conn->prepare("SELECT TrangThai FROM KhuyenMai WHERE MaKhuyenMai = ?");
        $stmt->bind_param("i", $maGiamGia);
        $stmt->execute();
        $d = $stmt->get_result()->fetch_assoc();
        return $d ? $d['TrangThai'] : '';
    }

    // Đổi trạng thái lưu của mã. Trả về true nếu có đổi.
    public function setTrangThai($maGiamGia, $trangThai)
    {
        $stmt = $this->conn->prepare("UPDATE KhuyenMai SET TrangThai = ? WHERE MaKhuyenMai = ? AND TrangThai <> ?");
        $stmt->bind_param("sis", $trangThai, $maGiamGia, $trangThai);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    // [Thêm] Xóa mã, chỉ khi chưa có đơn hàng nào dùng (xóa mã đã dùng sẽ mất lịch sử đơn)
    public function xoaMaGiamGia($maGiamGia)
    {
        $stmt = $this->conn->prepare("DELETE FROM KhuyenMai WHERE MaKhuyenMai = ?
                                      AND NOT EXISTS (SELECT 1 FROM DonHang WHERE MaKhuyenMai = ?)");
        $stmt->bind_param("ii", $maGiamGia, $maGiamGia);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }
}