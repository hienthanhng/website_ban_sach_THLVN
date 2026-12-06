<?php
/** Lớp điều khiển CtrlDuyetSachVaQuanLyDanhMuc (theo biểu đồ lớp điều khiển trong báo cáo).
 *  Nhận yêu cầu từ giao diện, kiểm tra rồi gọi lớp thực thể. Không có HTML. */
require_once __DIR__ . "/../models/Sach.php";
require_once __DIR__ . "/../models/DanhMuc.php";

class CtrlDuyetSachVaQuanLyDanhMuc
{
    public $sachModel;
    public $danhMucModel;
    public $loi = '';   // câu báo lỗi của lần xử lý gần nhất (giao diện đọc để hiển thị)

    public function __construct($conn)
    {
        $this->sachModel = new Sach($conn);
        $this->danhMucModel = new DanhMuc($conn);
    }

    // Danh sách sách đang chờ duyệt
    public function layDanhSachChoDuyet()
    {
        return $this->sachModel->truyVanSach('cho duyet');
    }

    // [Thêm] Danh sách theo trạng thái bất kỳ, dùng cho các tab "Đã duyệt", "Bị từ chối"
    public function layDanhSachTheoTrangThai($trangThai)
    {
        return $this->sachModel->truyVanSach($trangThai);
    }

    // Chi tiết một cuốn sách (null nếu không có)
    public function layChiTietSach($maSach)
    {
        return $this->sachModel->getThongTin($maSach);
    }

    // Phê duyệt: đổi sang "da duyet". Trả về true nếu thành công.
    public function pheDuyetSach($maSach)
    {
        $this->loi = '';
        if (!$this->sachModel->capNhatTrangThaiSach($maSach, 'da duyet', null)) {
            $this->loi = 'Không thể duyệt: sách không tồn tại hoặc đã được xử lý.';
            return false;
        }
        return true;
    }

    // Từ chối: bắt buộc có lý do (5-500 ký tự), đổi sang "bi tu choi". Trả về true nếu thành công.
    public function tuChoiSach($maSach, $lyDo)
    {
        $this->loi = '';
        $lyDo = trim((string) $lyDo);
        if (mb_strlen($lyDo) < 5 || mb_strlen($lyDo) > 500) {
            $this->loi = 'Vui lòng nhập lý do từ chối (5-500 ký tự).';
            return false;
        }
        if (!$this->sachModel->capNhatTrangThaiSach($maSach, 'bi tu choi', $lyDo)) {
            $this->loi = 'Không thể từ chối: sách không tồn tại hoặc đã được xử lý.';
            return false;
        }
        return true;
    }

    // ====== Phần quản lý danh mục ======

    // [Thêm] Danh sách danh mục để hiển thị (lọc theo từ khóa / trạng thái)
    public function layDanhSachDanhMuc($tuKhoa = '', $trangThai = '')
    {
        return $this->danhMucModel->layDanhSach($tuKhoa, $trangThai);
    }

    // Lưu danh mục. Thêm mới: luuDanhMuc($ten). Sửa: luuDanhMuc($ten, $moTa, $maDanhMuc) ($moTa, $maDanhMuc là phần [Thêm]).
    public function luuDanhMuc($tenTheLoai, $moTa = '', $maDanhMuc = 0)
    {
        $this->loi = '';
        $ten  = trim((string) $tenTheLoai);
        $moTa = trim((string) $moTa);
        if (mb_strlen($ten) < 2 || mb_strlen($ten) > 100) {
            $this->loi = 'Tên danh mục từ 2 đến 100 ký tự.';
            return false;
        }
        if (mb_strlen($moTa) > 500) {
            $this->loi = 'Mô tả tối đa 500 ký tự.';
            return false;
        }
        if ($maDanhMuc && !$this->layDanhMuc($maDanhMuc)) {
            $this->loi = 'Không tìm thấy danh mục.';
            return false;
        }
        if ($this->danhMucModel->kiemTraTrung($ten, (int) $maDanhMuc)) {
            $this->loi = 'Tên danh mục này đã tồn tại.';
            return false;
        }
        $dm = new DanhMuc(null);
        $dm->maDanhMuc  = $maDanhMuc ? (int) $maDanhMuc : null;
        $dm->tenTheLoai = $ten;
        $dm->moTa       = $moTa;
        if (!$this->danhMucModel->luuDanhMuc($dm)) {
            $this->loi = 'Có lỗi hệ thống hoặc tên bị trùng, vui lòng thử lại.';
            return false;
        }
        return true;
    }

    // Lấy một danh mục (null nếu không có)
    public function layDanhMuc($maDanhMuc)
    {
        return $this->danhMucModel->getThongTin($maDanhMuc);
    }

    // Ẩn danh mục (sách thuộc danh mục vẫn giữ nguyên)
    public function anDanhMuc($maDanhMuc)
    {
        $this->loi = '';
        if (!$this->danhMucModel->anDanhMuc($maDanhMuc)) {
            $this->loi = 'Không thể ẩn: danh mục không tồn tại hoặc đã ẩn.';
            return false;
        }
        return true;
    }

    // [Thêm] Hiện lại danh mục đã ẩn
    public function hienDanhMuc($maDanhMuc)
    {
        $this->loi = '';
        if (!$this->danhMucModel->hienDanhMuc($maDanhMuc)) {
            $this->loi = 'Không thể hiện: danh mục không tồn tại hoặc đang hiển thị.';
            return false;
        }
        return true;
    }

    // [Thêm] Xóa danh mục trống
    public function xoaDanhMuc($maDanhMuc)
    {
        $this->loi = '';
        if (!$this->danhMucModel->xoaDanhMuc($maDanhMuc)) {
            $this->loi = 'Không thể xóa: danh mục còn sách hoặc còn khuyến mãi. Hãy dùng nút Ẩn.';
            return false;
        }
        return true;
    }
}