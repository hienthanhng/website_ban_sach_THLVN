<?php
require_once(__DIR__ . "/../models/MaGiamGia.php");
require_once(__DIR__ . "/../models/DanhMuc.php");

/** Lớp điều khiển CtrlQuanLyKhuyenMai (theo báo cáo): kiểm tra dữ liệu rồi gọi lớp thực thể MaGiamGia. */
class CtrlQuanLyKhuyenMai
{
    public $maGiamGiaModel;
    public $danhMucModel;    // để lấy danh sách danh mục cho ô "Áp dụng cho"
    public $loi = [];        // các lỗi của lần xử lý gần nhất, để lớp biên hiển thị

    public function __construct($conn)
    {
        $this->maGiamGiaModel = new MaGiamGia($conn);
        $this->danhMucModel = new DanhMuc($conn);
    }

    // [Thêm] Danh sách mã giảm giá để hiển thị
    public function layDanhSachMa()
    {
        return $this->maGiamGiaModel->layDanhSach();
    }

    // [Thêm] Một mã giảm giá (null nếu không có)
    public function layMaGiamGia($maGiamGia)
    {
        return $this->maGiamGiaModel->getThongTin((int) $maGiamGia);
    }

    // [Thêm] Danh sách danh mục cho ô chọn
    public function layDanhMucChoChon()
    {
        return $this->danhMucModel->layDanhSach();
    }

    // Kiểm tra thông tin rồi lưu mã giảm giá. Thêm mới (không có $thongTin['ma']) hoặc sửa ([Thêm], có 'ma').
    // $thongTin: ma, code, loai, giaTri, donToiThieu, soLuong, batDau, ketThuc, maDanhMuc (đều là chuỗi nhập từ form).
    public function luuMaGiamGia($thongTin)
    {
        $loi = [];
        $ma  = (int) ($thongTin['ma'] ?? 0);
        $code = strtoupper(trim($thongTin['code']));
        $cu = null;
        $daDung = 0;

        if ($ma > 0) {   // đang sửa: giữ nguyên mã code cũ, lấy số lượt đã dùng
            $cu = $this->maGiamGiaModel->getThongTin($ma);
            if (!$cu) {
                $this->loi = ['Khuyến mãi này không còn tồn tại.'];
                return false;
            }
            $code   = $cu->maCode;
            $daDung = $cu->daDung;
        } elseif (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) {
            $loi[] = 'Mã code 3-30 ký tự, chỉ gồm chữ không dấu, số, dấu gạch ngang hoặc gạch dưới.';
        }

        if (!in_array($thongTin['loai'], ['phan tram', 'so tien co dinh'], true)) {
            $loi[] = 'Vui lòng chọn loại giảm giá.';
        }
        $giaTri = filter_var($thongTin['giaTri'], FILTER_VALIDATE_FLOAT);
        if ($giaTri === false || $giaTri <= 0) {
            $loi[] = 'Giá trị giảm phải lớn hơn 0.';
        } elseif ($thongTin['loai'] === 'phan tram' && $giaTri > 100) {
            $loi[] = 'Giảm theo phần trăm thì tối đa 100%.';
        } elseif ($giaTri > 1000000000) {
            $loi[] = 'Giá trị giảm quá lớn.';
        }
        $donToiThieu = filter_var($thongTin['donToiThieu'], FILTER_VALIDATE_FLOAT);
        if ($donToiThieu === false || $donToiThieu < 0 || $donToiThieu > 1000000000) {
            $loi[] = 'Đơn tối thiểu phải từ 0 trở lên.';
        }
        $soLuong = filter_var($thongTin['soLuong'], FILTER_VALIDATE_INT);
        if ($soLuong === false || $soLuong < 1 || $soLuong > 1000000) {
            $loi[] = 'Số lượt dùng phải từ 1 đến 1.000.000.';
        } elseif ($soLuong < $daDung) {
            $loi[] = "Mã này đã được dùng $daDung lần, số lượt không thể ít hơn.";
        }
        if (!$this->laGio($thongTin['batDau']) || !$this->laGio($thongTin['ketThuc'])) {
            $loi[] = 'Vui lòng chọn đủ ngày giờ bắt đầu và kết thúc.';
        } elseif ($thongTin['ketThuc'] <= $thongTin['batDau']) {
            $loi[] = 'Thời điểm kết thúc phải sau thời điểm bắt đầu.';
        }
        $maDanhMuc = (int) $thongTin['maDanhMuc'];
        if ($maDanhMuc > 0 && !$this->danhMucModel->getThongTin($maDanhMuc)) {
            $loi[] = 'Danh mục đã chọn không tồn tại.';
        }
        // Báo trùng mã ngay cả khi ô khác còn lỗi
        if ($ma === 0 && preg_match('/^[A-Z0-9_-]{3,30}$/', $code) && $this->maGiamGiaModel->kiemTraTonTai($code)) {
            $loi[] = 'Mã code này đã tồn tại.';
        }
        if ($loi) {
            $this->loi = $loi;
            return false;
        }

        $m = new MaGiamGia(null);
        $m->maGiamGia   = $ma > 0 ? $ma : null;
        $m->maCode      = $code;
        $m->loaiGiam    = $thongTin['loai'];
        $m->giaTriGiam  = $giaTri;
        $m->donToiThieu = $donToiThieu;
        $m->soLuong     = $soLuong;
        $m->ngayBatDau  = str_replace('T', ' ', $thongTin['batDau']) . ':00';
        $m->ngayKetThuc = str_replace('T', ' ', $thongTin['ketThuc']) . ':00';
        $m->maDanhMuc   = $maDanhMuc > 0 ? $maDanhMuc : null;   // null = toàn sàn
        if (!$this->maGiamGiaModel->luuMaGiamGia($m)) {
            $this->loi = ['Có lỗi hệ thống hoặc mã code bị trùng, vui lòng thử lại.'];
            return false;
        }
        $this->loi = [];
        return true;
    }

    // Trạng thái THẬT của mã (tính theo giờ hiện tại, không chỉ nhìn cột TrangThai). Trả về một trong:
    // 'ngung', 'het_han', 'sap', 'het_luot', 'chay'; chuỗi rỗng nếu không có mã.
    public function kiemTraTrangThaiMa($maGiamGia)
    {
        $m = $maGiamGia instanceof MaGiamGia ? $maGiamGia : $this->maGiamGiaModel->getThongTin((int) $maGiamGia);
        if (!$m) {
            return '';
        }
        $bayGio = time();
        if ($m->trangThai === 'ngung') {
            return 'ngung';
        }
        if ($m->trangThai === 'het han' || $bayGio > strtotime($m->ngayKetThuc)) {
            return 'het_han';
        }
        if ($bayGio < strtotime($m->ngayBatDau)) {
            return 'sap';
        }
        if ($m->daDung >= $m->soLuong) {
            return 'het_luot';
        }
        return 'chay';
    }

    // Đổi trạng thái mã: đang ngừng thì kích hoạt lại, ngược lại thì ngừng. Trả về true nếu đổi được.
    public function doiTrangThaiMa($maGiamGia)
    {
        $this->loi = [];
        $hienTai = $this->maGiamGiaModel->getTrangThai((int) $maGiamGia);
        if ($hienTai === '') {
            $this->loi[] = 'Không tìm thấy khuyến mãi.';
            return false;
        }
        $moi = $hienTai === 'ngung' ? 'con hieu luc' : 'ngung';
        return $this->maGiamGiaModel->setTrangThai((int) $maGiamGia, $moi);
    }

    // [Thêm] Xóa mã chưa có đơn hàng nào dùng
    public function xoaMaGiamGia($maGiamGia)
    {
        $this->loi = [];
        if (!$this->maGiamGiaModel->xoaMaGiamGia((int) $maGiamGia)) {
            $this->loi[] = 'Không thể xóa: mã đã được dùng trong đơn hàng. Hãy dùng nút Ngừng.';
            return false;
        }
        return true;
    }

    // Chuỗi có đúng dạng của ô datetime-local ("2026-10-01T08:00") không?
    private function laGio($s)
    {
        $d = DateTime::createFromFormat('Y-m-d\TH:i', (string) $s);
        return $d && $d->format('Y-m-d\TH:i') === $s;
    }
}