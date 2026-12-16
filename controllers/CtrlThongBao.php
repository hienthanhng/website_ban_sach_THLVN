<?php
/** Lớp điều khiển CtrlThongBao: tổng hợp thông báo cho khách hàng (mã giảm giá đang hiệu lực và trạng thái đơn hàng)
 *  và quản lý trạng thái đã đọc trong session (không thay đổi cấu trúc CSDL). */
class CtrlThongBao
{
    public const TRANG_THAI_DON = [
        'cho xac nhan' => [
            'tab'    => 'cho',
            'nhan'   => 'Chờ xác nhận',
            'tieuDe' => 'Đơn hàng đã đặt (chưa xác nhận)',
            'moTa'   => 'Đơn hàng #%d đã được ghi nhận và đang chờ cửa hàng xác nhận.',
            'lop'    => 'cho',
            'icon'   => '🕒',
        ],
        'da xac nhan' => [
            'tab'    => 'xac_nhan',
            'nhan'   => 'Đã xác nhận',
            'tieuDe' => 'Đơn hàng đã được xác nhận',
            'moTa'   => 'Đơn hàng #%d đã được xác nhận và đang chuẩn bị giao hàng.',
            'lop'    => 'xacnhan',
            'icon'   => '✅',
        ],
        'dang giao' => [
            'tab'    => 'dang_giao',
            'nhan'   => 'Đang giao',
            'tieuDe' => 'Đơn hàng đang giao',
            'moTa'   => 'Đơn hàng #%d đã được bàn giao cho đơn vị vận chuyển.',
            'lop'    => 'danggiao',
            'icon'   => '🚚',
        ],
        'hoan thanh' => [
            'tab'    => 'thanh_cong',
            'nhan'   => 'Giao thành công',
            'tieuDe' => 'Đơn hàng giao thành công',
            'moTa'   => 'Đơn hàng #%d đã được giao thành công. Cảm ơn bạn đã mua sách!',
            'lop'    => 'thanhcong',
            'icon'   => '🎉',
        ],
        'da huy' => [
            'tab'    => 'that_bai',
            'nhan'   => 'Giao thất bại / Đã hủy',
            'tieuDe' => 'Đơn hàng giao thất bại hoặc đã hủy',
            'moTa'   => 'Đơn hàng #%d giao không thành công hoặc đã bị hủy.',
            'lop'    => 'thatbai',
            'icon'   => '❌',
        ],
    ];

    public const PHUONG_THUC_TT = [
        'thanh toan khi nhan hang' => 'Thanh toán khi nhận hàng (COD)',
        'chuyen khoan'             => 'Chuyển khoản ngân hàng',
        'vi dien tu'               => 'Ví điện tử',
    ];

    public const TRANG_THAI_TT = [
        'chua thanh toan' => 'Chưa thanh toán',
        'da thanh toan'   => 'Đã thanh toán',
        'da hoan tien'    => 'Đã hoàn tiền',
    ];

    public const TRANG_THAI_DOI_TRA = [
        'cho duyet' => ['nhan' => 'Đang chờ duyệt đổi/trả', 'lop' => 'cho'],
        'chap nhan' => ['nhan' => 'Đã chấp nhận đổi/trả',  'lop' => 'thanhcong'],
        'tu choi'   => ['nhan' => 'Đã từ chối đổi/trả',    'lop' => 'thatbai'],
        'hoan tat'  => ['nhan' => 'Đã hoàn tất đổi/trả',   'lop' => 'thanhcong'],
    ];

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Lấy danh sách mã giảm giá do admin đăng và đang còn hiệu lực. */
    public function layKhuyenMaiHieuLuc(): array
    {
        $sql = "SELECT k.MaKhuyenMai, k.MaCode, k.LoaiGiam, k.GiaTriGiam, k.DonToiThieu,
                       k.SoLuong, k.NgayBatDau, k.NgayKetThuc, k.MaDanhMuc, d.TenDanhMuc,
                       (SELECT COUNT(*) FROM DonHang h
                         WHERE h.MaKhuyenMai = k.MaKhuyenMai AND h.TrangThai <> 'da huy') AS DaDung
                  FROM KhuyenMai k
                  LEFT JOIN DanhMuc d ON d.MaDanhMuc = k.MaDanhMuc
                 WHERE k.TrangThai = 'con hieu luc'
                   AND k.NgayBatDau <= NOW()
                   AND k.NgayKetThuc >= NOW()
                   AND k.SoLuong > (SELECT COUNT(*) FROM DonHang h2
                                     WHERE h2.MaKhuyenMai = k.MaKhuyenMai AND h2.TrangThai <> 'da huy')
                 ORDER BY k.NgayBatDau DESC, k.MaKhuyenMai DESC";
        $rs = $this->conn->query($sql);
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }

    /** Lấy danh sách đơn hàng kèm chi tiết sách của một khách hàng. */
    public function layDonHangCuaKhach(int $maKhachHang): array
    {
        if ($maKhachHang <= 0) {
            return [];
        }

        $stmt = $this->conn->prepare(
            "SELECT d.MaDonHang, d.NgayDat, d.TrangThai, d.TrangThaiThanhToan,
                    d.TenNguoiNhan, d.SoDienThoaiNhan, d.DiaChiGiao,
                    d.PhuongThucThanhToan, d.TongTienHang, d.TienGiam,
                    d.PhiVanChuyen, d.TongThanhToan, d.GhiChu,
                    k.MaCode AS MaCodeGiamGia
               FROM DonHang d
               LEFT JOIN KhuyenMai k ON k.MaKhuyenMai = d.MaKhuyenMai
              WHERE d.MaKhachHang = ?
              ORDER BY d.NgayDat DESC, d.MaDonHang DESC"
        );
        $stmt->bind_param("i", $maKhachHang);
        $stmt->execute();
        $donHangs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (!$donHangs) {
            return [];
        }

        $mapChiTiet = [];
        $sachIds = [];
        $ids = array_map(fn($d) => (int)$d['MaDonHang'], $donHangs);
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $stCT = $this->conn->prepare(
            "SELECT c.MaDonHang, c.MaSach, c.SoLuong, c.DonGia, c.ThanhTien, s.TenSach
               FROM ChiTietDonHang c
               JOIN Sach s ON s.MaSach = c.MaSach
              WHERE c.MaDonHang IN ($in)
              ORDER BY c.MaSach ASC"
        );
        $stCT->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stCT->execute();
        foreach ($stCT->get_result() as $ct) {
            $mapChiTiet[(int)$ct['MaDonHang']][] = $ct;
            $sachIds[(int)$ct['MaSach']] = (int)$ct['MaSach'];
        }
        $stCT->close();

        // Lấy yêu cầu đổi/trả gần nhất của từng đơn
        $mapDoiTra = [];
        $stDT = $this->conn->prepare(
            "SELECT y.MaYeuCauDoiTra, y.MaDonHang, y.LoaiYeuCau, y.LyDo, y.NgayTao,
                    y.TrangThai, y.NgayXuLy, y.GhiChuXuLy
               FROM YeuCauDoiTra y
              WHERE y.MaDonHang IN ($in)
              ORDER BY y.NgayTao DESC, y.MaYeuCauDoiTra DESC"
        );
        $stDT->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stDT->execute();
        foreach ($stDT->get_result() as $dt) {
            $maDH = (int)$dt['MaDonHang'];
            if (!isset($mapDoiTra[$maDH])) {
                $mapDoiTra[$maDH] = $dt;
            }
        }
        $stDT->close();

        // Lấy đánh giá hiện có của khách cho các sách trong đơn
        $mapDanhGia = [];
        if ($sachIds) {
            $sIds = array_values($sachIds);
            $inS  = implode(',', array_fill(0, count($sIds), '?'));
            $stDG = $this->conn->prepare(
                "SELECT MaSach, SoSao, NoiDung, NgayDanhGia
                   FROM DanhGia
                  WHERE MaKhachHang = ? AND MaSach IN ($inS)"
            );
            $stDG->bind_param('i' . str_repeat('i', count($sIds)), $maKhachHang, ...$sIds);
            $stDG->execute();
            foreach ($stDG->get_result() as $dg) {
                $mapDanhGia[(int)$dg['MaSach']] = $dg;
            }
            $stDG->close();
        }

        foreach ($donHangs as &$don) {
            $maDH = (int)$don['MaDonHang'];
            $items = $mapChiTiet[$maDH] ?? [];
            foreach ($items as &$sp) {
                $sp['danhGia'] = $mapDanhGia[(int)$sp['MaSach']] ?? null;
            }
            unset($sp);
            $don['sanPham'] = $items;
            $don['doiTra']  = $mapDoiTra[$maDH] ?? null;
        }
        unset($don);

        return $donHangs;
    }

    /** Tổng hợp tất cả thông báo (khuyến mãi + đơn hàng) theo thứ tự mới nhất trước. */
    public function layTatCaThongBao(?int $maKhachHang): array
    {
        $daDocMap = $this->layDanhSachDaDoc($maKhachHang);
        $ds = [];

        foreach ($this->layKhuyenMaiHieuLuc() as $km) {
            $id = 'km_' . (int)$km['MaKhuyenMai'];
            $ds[] = [
                'id'        => $id,
                'loai'      => 'khuyen_mai',
                'nhom'      => 'khuyen_mai',
                'thoiGian'  => $km['NgayBatDau'],
                'sapXepTs'  => (int)strtotime((string)$km['NgayBatDau']),
                'daDoc'     => !empty($daDocMap[$id]),
                'duLieu'    => $km,
            ];
        }

        if ($maKhachHang !== null && $maKhachHang > 0) {
            foreach ($this->layDonHangCuaKhach($maKhachHang) as $don) {
                $tt = $don['TrangThai'];
                $meta = self::TRANG_THAI_DON[$tt] ?? null;
                if (!$meta) {
                    continue;
                }
                // Đưa trạng thái vào mã thông báo để khi đơn đổi trạng thái sẽ tự thành thông báo chưa đọc mới
                $id = 'dh_' . (int)$don['MaDonHang'] . '_' . str_replace(' ', '_', $tt);
                $ds[] = [
                    'id'       => $id,
                    'loai'     => 'don_hang',
                    'nhom'     => $meta['tab'],
                    'thoiGian' => $don['NgayDat'],
                    'sapXepTs' => (int)strtotime((string)$don['NgayDat']),
                    'daDoc'    => !empty($daDocMap[$id]),
                    'duLieu'   => $don,
                    'meta'     => $meta,
                ];
            }
        }

        usort($ds, fn($a, $b) => $b['sapXepTs'] <=> $a['sapXepTs']);
        return $ds;
    }

    /** Đếm số lượng thông báo theo từng nhóm/tab lọc. */
    public function demTheoNhom(array $dsThongBao): array
    {
        $dem = [
            'tat_ca'     => count($dsThongBao),
            'chua_doc'   => 0,
            'khuyen_mai' => 0,
            'don_hang'   => 0,
            'cho'        => 0,
            'xac_nhan'   => 0,
            'dang_giao'  => 0,
            'thanh_cong' => 0,
            'that_bai'   => 0,
        ];
        foreach ($dsThongBao as $tb) {
            if (!$tb['daDoc']) {
                $dem['chua_doc']++;
            }
            if ($tb['loai'] === 'khuyen_mai') {
                $dem['khuyen_mai']++;
            } elseif ($tb['loai'] === 'don_hang') {
                $dem['don_hang']++;
                if (isset($dem[$tb['nhom']])) {
                    $dem[$tb['nhom']]++;
                }
            }
        }
        return $dem;
    }

    /** Số thông báo chưa đọc (hiển thị badge trên chuông header). */
    public function demChuaDoc(?int $maKhachHang): int
    {
        $ds = $this->layTatCaThongBao($maKhachHang);
        $so = 0;
        foreach ($ds as $tb) {
            if (!$tb['daDoc']) {
                $so++;
            }
        }
        return $so;
    }

    /** Đánh dấu 1 thông báo là đã đọc. Trả về true nếu id hợp lệ. */
    public function danhDauDaDoc(?int $maKhachHang, string $id): bool
    {
        $hopLe = false;
        foreach ($this->layTatCaThongBao($maKhachHang) as $tb) {
            if ($tb['id'] === $id) {
                $hopLe = true;
                break;
            }
        }
        if (!$hopLe) {
            return false;
        }
        $khoa = $this->khoaSession($maKhachHang);
        $_SESSION['tb_da_doc'][$khoa][$id] = true;
        return true;
    }

    /** Đánh dấu tất cả thông báo hiện có là đã đọc. Trả về số thông báo vừa được đánh dấu. */
    public function danhDauTatCaDaDoc(?int $maKhachHang): int
    {
        $khoa = $this->khoaSession($maKhachHang);
        $dem = 0;
        foreach ($this->layTatCaThongBao($maKhachHang) as $tb) {
            if (!$tb['daDoc']) {
                $_SESSION['tb_da_doc'][$khoa][$tb['id']] = true;
                $dem++;
            }
        }
        return $dem;
    }

    private function khoaSession(?int $maKhachHang): string
    {
        return ($maKhachHang !== null && $maKhachHang > 0) ? 'kh_' . $maKhachHang : 'khach';
    }

    private function layDanhSachDaDoc(?int $maKhachHang): array
    {
        $khoa = $this->khoaSession($maKhachHang);
        $ds = $_SESSION['tb_da_doc'][$khoa] ?? [];
        return is_array($ds) ? $ds : [];
    }

    /** Khách hàng xác nhận đã nhận được đơn đang giao -> chuyển sang 'hoan thanh' (và 'da thanh toan' nếu COD). */
    public function xacNhanDaNhanHang(int $maKhachHang, int $maDonHang): array
    {
        if ($maKhachHang <= 0 || $maDonHang <= 0) {
            return [false, 'Thông tin đơn hàng không hợp lệ.'];
        }

        try {
            $this->conn->begin_transaction();

            $st = $this->conn->prepare(
                "SELECT TrangThai, PhuongThucThanhToan, TrangThaiThanhToan
                   FROM DonHang
                  WHERE MaDonHang = ? AND MaKhachHang = ?
                  FOR UPDATE"
            );
            $st->bind_param("ii", $maDonHang, $maKhachHang);
            $st->execute();
            $don = $st->get_result()->fetch_assoc();
            $st->close();

            if (!$don) {
                $this->conn->rollback();
                return [false, 'Không tìm thấy đơn hàng của bạn.'];
            }
            if ($don['TrangThai'] !== 'dang giao') {
                $this->conn->rollback();
                return [false, 'Chỉ đơn hàng ở trạng thái "Đang giao" mới có thể xác nhận đã nhận hàng.'];
            }

            $stDT = $this->conn->prepare(
                "SELECT 1 FROM YeuCauDoiTra
                  WHERE MaDonHang = ? AND TrangThai IN ('cho duyet', 'chap nhan', 'hoan tat')
                  LIMIT 1"
            );
            $stDT->bind_param("i", $maDonHang);
            $stDT->execute();
            $coDoiTra = $stDT->get_result()->num_rows > 0;
            $stDT->close();

            if ($coDoiTra) {
                $this->conn->rollback();
                return [false, 'Đơn hàng đang có yêu cầu đổi/trả nên không thể xác nhận đã nhận hàng.'];
            }

            $thanhToanMoi = $don['TrangThaiThanhToan'];
            if ($don['PhuongThucThanhToan'] === 'thanh toan khi nhan hang' && $thanhToanMoi === 'chua thanh toan') {
                $thanhToanMoi = 'da thanh toan';
            }

            $stUp = $this->conn->prepare(
                "UPDATE DonHang
                    SET TrangThai = 'hoan thanh', TrangThaiThanhToan = ?
                  WHERE MaDonHang = ? AND MaKhachHang = ?"
            );
            $stUp->bind_param("sii", $thanhToanMoi, $maDonHang, $maKhachHang);
            $stUp->execute();
            $stUp->close();

            $this->conn->commit();
            return [true, "Đã xác nhận nhận hàng thành công cho đơn #$maDonHang. Bạn có thể đánh giá sản phẩm ngay bên dưới!"];
        } catch (Throwable $ex) {
            $this->conn->rollback();
            return [false, 'Không thể xác nhận đơn hàng lúc này, vui lòng thử lại.'];
        }
    }

    /** Khách hàng gửi yêu cầu đổi/trả hàng cho đơn đang giao -> tạo YeuCauDoiTra ('cho duyet') để nhân viên duyệt. */
    public function guiYeuCauDoiTra(int $maKhachHang, int $maDonHang, string $loaiYeuCau, string $lyDo, array $soLuongTheoSach): array
    {
        $lyDo = trim($lyDo);
        if ($maKhachHang <= 0 || $maDonHang <= 0) {
            return [false, 'Thông tin đơn hàng không hợp lệ.'];
        }
        if (!in_array($loaiYeuCau, ['tra hang', 'doi hang'], true)) {
            return [false, 'Loại yêu cầu đổi/trả không hợp lệ.'];
        }
        if ($lyDo === '') {
            return [false, 'Vui lòng nhập lý do trả / đổi hàng.'];
        }
        if (mb_strlen($lyDo) > 1000) {
            return [false, 'Lý do tối đa 1000 ký tự.'];
        }

        try {
            $this->conn->begin_transaction();

            $st = $this->conn->prepare(
                "SELECT TrangThai FROM DonHang WHERE MaDonHang = ? AND MaKhachHang = ? FOR UPDATE"
            );
            $st->bind_param("ii", $maDonHang, $maKhachHang);
            $st->execute();
            $don = $st->get_result()->fetch_assoc();
            $st->close();

            if (!$don) {
                $this->conn->rollback();
                return [false, 'Không tìm thấy đơn hàng của bạn.'];
            }
            if (!in_array($don['TrangThai'], ['dang giao', 'hoan thanh'], true)) {
                $this->conn->rollback();
                return [false, 'Chỉ đơn hàng đang giao hoặc đã nhận hàng mới có thể gửi yêu cầu đổi/trả.'];
            }

            $stDT = $this->conn->prepare(
                "SELECT 1 FROM YeuCauDoiTra
                  WHERE MaDonHang = ? AND TrangThai IN ('cho duyet', 'chap nhan', 'hoan tat')
                  LIMIT 1"
            );
            $stDT->bind_param("i", $maDonHang);
            $stDT->execute();
            $daCo = $stDT->get_result()->num_rows > 0;
            $stDT->close();

            if ($daCo) {
                $this->conn->rollback();
                return [false, 'Đơn hàng này đã có yêu cầu đổi/trả đang chờ xử lý hoặc đã được duyệt.'];
            }

            // Kiểm tra danh sách sách trong đơn
            $stCT = $this->conn->prepare("SELECT MaSach, SoLuong FROM ChiTietDonHang WHERE MaDonHang = ?");
            $stCT->bind_param("i", $maDonHang);
            $stCT->execute();
            $sachTrongDon = [];
            foreach ($stCT->get_result() as $r) {
                $sachTrongDon[(int)$r['MaSach']] = (int)$r['SoLuong'];
            }
            $stCT->close();

            $chonSach = [];
            foreach ($soLuongTheoSach as $maSach => $sl) {
                $maSach = (int)$maSach;
                $sl     = (int)$sl;
                if (isset($sachTrongDon[$maSach]) && $sl >= 1 && $sl <= $sachTrongDon[$maSach]) {
                    $chonSach[$maSach] = $sl;
                }
            }
            if (!$chonSach) {
                $this->conn->rollback();
                return [false, 'Vui lòng chọn ít nhất 1 cuốn sách với số lượng hợp lệ để đổi/trả.'];
            }

            $stIns = $this->conn->prepare(
                "INSERT INTO YeuCauDoiTra (LoaiYeuCau, LyDo, TrangThai, MaDonHang)
                 VALUES (?, ?, 'cho duyet', ?)"
            );
            $stIns->bind_param("ssi", $loaiYeuCau, $lyDo, $maDonHang);
            $stIns->execute();
            $maYC = (int)$this->conn->insert_id;
            $stIns->close();

            $stInsCT = $this->conn->prepare(
                "INSERT INTO ChiTietYeuCauDoiTra (MaYeuCauDoiTra, MaSach, SoLuong) VALUES (?, ?, ?)"
            );
            foreach ($chonSach as $maSach => $sl) {
                $stInsCT->bind_param("iii", $maYC, $maSach, $sl);
                $stInsCT->execute();
            }
            $stInsCT->close();

            $this->conn->commit();
            $nhanLoai = $loaiYeuCau === 'doi hang' ? 'đổi hàng' : 'trả hàng';
            return [true, "Đã gửi yêu cầu $nhanLoai (#$maYC) cho đơn #$maDonHang. Nhân viên sẽ sớm kiểm tra và xử lý."];
        } catch (Throwable $ex) {
            $this->conn->rollback();
            return [false, 'Không gửi được yêu cầu đổi/trả, vui lòng thử lại.'];
        }
    }

    /** Lưu hoặc cập nhật đánh giá sao & bình luận cho các sách thuộc đơn hàng đã hoàn thành. */
    public function luuDanhGiaDonHang(int $maKhachHang, int $maDonHang, array $danhGiaInput): array
    {
        if ($maKhachHang <= 0 || $maDonHang <= 0) {
            return [false, 'Thông tin đơn hàng không hợp lệ.'];
        }

        $st = $this->conn->prepare("SELECT TrangThai FROM DonHang WHERE MaDonHang = ? AND MaKhachHang = ?");
        $st->bind_param("ii", $maDonHang, $maKhachHang);
        $st->execute();
        $don = $st->get_result()->fetch_assoc();
        $st->close();

        if (!$don || $don['TrangThai'] !== 'hoan thanh') {
            return [false, 'Chỉ đơn hàng đã giao thành công mới có thể đánh giá sản phẩm.'];
        }

        $stCT = $this->conn->prepare("SELECT MaSach FROM ChiTietDonHang WHERE MaDonHang = ?");
        $stCT->bind_param("i", $maDonHang);
        $stCT->execute();
        $sachHopLe = [];
        foreach ($stCT->get_result() as $r) {
            $sachHopLe[(int)$r['MaSach']] = true;
        }
        $stCT->close();

        $canLuu = [];
        foreach ($danhGiaInput as $maSach => $dl) {
            $maSach = (int)$maSach;
            if (!isset($sachHopLe[$maSach]) || !is_array($dl)) {
                continue;
            }
            $soSao = (int)($dl['so_sao'] ?? 0);
            if ($soSao < 1 || $soSao > 5) {
                continue;
            }
            $noiDung = trim((string)($dl['noi_dung'] ?? ''));
            if (mb_strlen($noiDung) > 1000) {
                return [false, 'Nội dung bình luận tối đa 1000 ký tự.'];
            }
            $canLuu[$maSach] = ['so_sao' => $soSao, 'noi_dung' => $noiDung === '' ? null : $noiDung];
        }

        if (!$canLuu) {
            return [false, 'Vui lòng chọn số sao (1–5 sao) cho ít nhất 1 cuốn sách trước khi gửi.'];
        }

        try {
            $this->conn->begin_transaction();
            $stDG = $this->conn->prepare(
                "INSERT INTO DanhGia (SoSao, NoiDung, MaSach, MaKhachHang)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE SoSao = VALUES(SoSao), NoiDung = VALUES(NoiDung), NgayDanhGia = CURRENT_TIMESTAMP"
            );
            foreach ($canLuu as $maSach => $dl) {
                $stDG->bind_param("isii", $dl['so_sao'], $dl['noi_dung'], $maSach, $maKhachHang);
                $stDG->execute();
            }
            $stDG->close();
            $this->conn->commit();

            $soCuon = count($canLuu);
            return [true, "Đã lưu đánh giá cho $soCuon cuốn sách trong đơn #$maDonHang. Cảm ơn bạn!"];
        } catch (Throwable $ex) {
            $this->conn->rollback();
            return [false, 'Không lưu được đánh giá, vui lòng thử lại.'];
        }
    }
}
