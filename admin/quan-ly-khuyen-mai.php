<?php
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);  // chỉ quản trị viên mới vào được
require_once("../controllers/CtrlQuanLyKhuyenMai.php");

/** Lớp biên UICapNhatTrangThaiMaGiamGia (theo báo cáo): hộp xác nhận ngừng / kích hoạt lại mã giảm giá. */
class UICapNhatTrangThaiMaGiamGia
{
    public $controller;
    private $ma = null;   // mã giảm giá đang chờ xác nhận

    public function __construct($controller)
    {
        $this->controller = $controller;
    }

    // Quản trị viên bấm "Ngừng" / "Kích hoạt" ở một mã: lấy mã đó. false nếu không có.
    public function capNhatTrangThai($maGiamGia)
    {
        $this->ma = $this->controller->layMaGiamGia((int) $maGiamGia);
        return $this->ma !== null;
    }

    // Hiển thị hộp xác nhận
    public function hienThiXacNhanCapNhat()
    {
        $m = $this->ma;
        if (!$m) { return; }
        $dangNgung = $m->trangThai === 'ngung';
        ?>
        <section class="km-panel km-xacnhan" id="xac-nhan-km">
            <h2 class="km-h2"><?= $dangNgung ? 'Kích hoạt lại' : 'Ngừng' ?> mã <?= e($m->maCode) ?>?</h2>
            <p><?= $dangNgung
                ? 'Mã sẽ dùng được trở lại (nếu còn trong thời gian áp dụng và còn lượt).'
                : 'Khách hàng sẽ không dùng được mã này nữa. Bạn có thể kích hoạt lại sau.' ?></p>
            <form method="post" class="km-inline">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_km']) ?>">
                <input type="hidden" name="hanh_dong" value="cap_nhat">
                <input type="hidden" name="ma" value="<?= (int) $m->maGiamGia ?>">
                <button type="submit" class="km-btn<?= $dangNgung ? '' : ' km-btn-do' ?>">Xác nhận <?= $dangNgung ? 'kích hoạt' : 'ngừng' ?></button>
                <a class="km-btn km-xam" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Hủy</a>
            </form>
        </section>
        <?php
    }

    // Quản trị viên bấm "Xác nhận"
    public function xacNhan()
    {
        $ma = (int) ($_POST['ma'] ?? 0);
        $truoc = $this->controller->maGiamGiaModel->getTrangThai($ma);
        if ($this->controller->doiTrangThaiMa($ma)) {
            return ['ok', $truoc === 'ngung'
                ? 'Đã kích hoạt lại khuyến mãi.'
                : 'Đã ngừng khuyến mãi. Khách không dùng được mã này nữa.'];
        }
        return ['loi', implode(' ', $this->controller->loi) ?: 'Không thể cập nhật trạng thái.'];
    }

    // Quản trị viên bấm "Hủy": quay về danh sách, không đổi gì
    public function huy()
    {
        header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
        exit();
    }
}

/** Lớp biên UITaoMaGiamGia (theo báo cáo): trang quản lý khuyến mãi, danh sách và form tạo mã. */
class UITaoMaGiamGia
{
    public $controller;

    private $conn;
    private $trangThai;                  // UICapNhatTrangThaiMaGiamGia
    private $thongBao = null;            // [loại, nội dung] của lần thao tác trước
    private $form;                       // nội dung đang nhập trong form
    private $loi = [];                   // lỗi hiển thị trong form
    private $tab = 'tat_ca', $q = '';    // bộ lọc danh sách
    private $dangDoi = false;            // đang hiện hộp xác nhận ngừng / kích hoạt?
    private $dangSua = null;             // mã đang sửa (MaGiamGia) hoặc null
    private $trang;                      // địa chỉ trang, bỏ phần ?sua=... phía sau

    // [nhóm tab, chữ hiện, kiểu màu] ứng với trạng thái thật do controller trả về
    private $nhan = [
        'chay'     => ['chay', 'Đang chạy', 'chay'],
        'sap'      => ['sap', 'Sắp diễn ra', 'sap'],
        'het_han'  => ['ketthuc', 'Hết hạn', 'het'],
        'het_luot' => ['ketthuc', 'Hết lượt', 'het'],
        'ngung'    => ['ngung', 'Đã ngừng', 'ngung'],
    ];
    private $cacTab = ['tat_ca' => 'Tất cả', 'chay' => 'Đang chạy', 'sap' => 'Sắp diễn ra', 'ketthuc' => 'Đã kết thúc', 'ngung' => 'Đã ngừng'];

    public function __construct($conn)
    {
        $this->conn = $conn;
        $this->controller = new CtrlQuanLyKhuyenMai($conn);
        $this->trangThai = new UICapNhatTrangThaiMaGiamGia($this->controller);
        $this->trang = strtok($_SERVER['REQUEST_URI'], '?');
        $this->form = ['ma' => 0, 'code' => '', 'loai' => 'phan tram', 'giaTri' => '', 'donToiThieu' => '0',
                       'soLuong' => '', 'batDau' => '', 'ketThuc' => '', 'maDanhMuc' => '0'];
        if (empty($_SESSION['csrf_km'])) {
            $_SESSION['csrf_km'] = bin2hex(random_bytes(32));
        }
    }

    // Quản trị viên chọn "Quản lý khuyến mãi" trên menu: xử lý thao tác (nếu có) rồi hiển thị trang
    public function chonQuanLyKhuyenMai()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->xuLyThaoTac();   // thành công thì chuyển trang; lỗi nhập form thì chạy tiếp để hiện lỗi
        }
        $this->thongBao = $_SESSION['km_tb'] ?? $this->thongBao;
        unset($_SESSION['km_tb']);

        $tab = $_GET['tab'] ?? '';
        $this->tab = isset($this->cacTab[$tab]) ? $tab : 'tat_ca';
        $this->q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

        // Chế độ sửa: ?sua=mã (hoặc đang sửa mà nhập lỗi)
        $maSua = $_SERVER['REQUEST_METHOD'] === 'POST' ? (int) $this->form['ma'] : (int) ($_GET['sua'] ?? 0);
        if ($maSua > 0) {
            $this->dangSua = $this->controller->layMaGiamGia($maSua);
            if ($this->dangSua && $_SERVER['REQUEST_METHOD'] !== 'POST') {
                $m = $this->dangSua;
                $this->form = [
                    'ma' => $m->maGiamGia, 'code' => $m->maCode, 'loai' => $m->loaiGiam,
                    'giaTri' => $this->so($m->giaTriGiam), 'donToiThieu' => $this->so($m->donToiThieu),
                    'soLuong' => (string) $m->soLuong,
                    'batDau' => date('Y-m-d\TH:i', strtotime($m->ngayBatDau)),
                    'ketThuc' => date('Y-m-d\TH:i', strtotime($m->ngayKetThuc)),
                    'maDanhMuc' => (string) (int) $m->maDanhMuc,
                ];
            } elseif (!$this->dangSua) {
                $this->thongBao = ['loi', 'Khuyến mãi này không còn tồn tại.'];
            }
        }
        // Hộp xác nhận ngừng / kích hoạt: ?cn=mã
        if (isset($_GET['cn'])) {
            $this->dangDoi = $this->trangThai->capNhatTrangThai((int) $_GET['cn']);
            if (!$this->dangDoi) { $this->thongBao = ['loi', 'Không tìm thấy khuyến mãi.']; }
        }

        $conn = $this->conn;   // header.php và sidebar.php dùng biến $conn này
        include("../layout/header.php");
        ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>css/quan-ly-khuyen-mai.css">
        <div class="layout admin-page">
            <?php include("../layout/sidebar.php"); ?>
            <main class="main">
                <div>
                    <h1 class="km-title">Quản lý khuyến mãi</h1>
                    <p class="km-sub">Tạo và quản lý các mã giảm giá cho khách hàng</p>
                </div>
                <?php if ($this->thongBao): ?>
                    <div class="km-tb km-tb-<?= e($this->thongBao[0]) ?>" role="status"><?= e($this->thongBao[1]) ?></div>
                <?php endif; ?>
                <?php
                if ($this->dangDoi) { $this->trangThai->hienThiXacNhanCapNhat(); }
                $this->hienThiFormTaoMa();
                $this->hienThiDanhSachMa();
                ?>
            </main>
        </div>
        <?php
        include("../layout/footer.php");
    }

    // Hiển thị form tạo mã giảm giá (hoặc sửa, nếu đang sửa một mã)
    public function hienThiFormTaoMa()
    {
        $f = $this->form;
        $s = $this->dangSua;
        $dsDanhMuc = $this->controller->layDanhMucChoChon();
        ?>
        <section class="km-panel" id="form-km">
            <h2 class="km-h2"><?= $s ? 'Sửa khuyến mãi ' . e($s->maCode) : 'Thêm khuyến mãi mới' ?></h2>
            <?php if ($this->loi): ?>
                <ul class="km-loi" role="alert">
                    <?php foreach ($this->loi as $m): ?><li><?= e($m) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <form method="post" action="<?= e($this->trang . ($s ? '?sua=' . (int) $s->maGiamGia : '')) ?>" class="km-form">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_km']) ?>">
                <input type="hidden" name="hanh_dong" value="luu">
                <input type="hidden" name="ma" value="<?= $s ? (int) $s->maGiamGia : 0 ?>">

                <label>Mã code *
                    <input type="text" name="code" value="<?= e($f['code']) ?>" maxlength="30" required
                           placeholder="Ví dụ: GIAM10" <?= $s ? 'readonly' : '' ?>>
                </label>
                <label>Loại giảm *
                    <select name="loai">
                        <option value="phan tram"<?= $f['loai'] === 'phan tram' ? ' selected' : '' ?>>Giảm theo %</option>
                        <option value="so tien co dinh"<?= $f['loai'] === 'so tien co dinh' ? ' selected' : '' ?>>Giảm số tiền cố định (đ)</option>
                    </select>
                </label>
                <label>Giá trị giảm *
                    <input type="number" name="gia_tri" value="<?= e($f['giaTri']) ?>" min="0" step="any" required placeholder="10 (%) hoặc 20000 (đ)">
                </label>
                <label>Đơn tối thiểu (đ)
                    <input type="number" name="don_toi_thieu" value="<?= e($f['donToiThieu']) ?>" min="0" step="any" required>
                </label>
                <label>Số lượt dùng *
                    <input type="number" name="so_luong" value="<?= e($f['soLuong']) ?>" min="1" max="1000000" step="1" required>
                </label>
                <label>Áp dụng cho
                    <select name="danh_muc">
                        <option value="0">Tất cả danh mục (toàn sàn)</option>
                        <?php foreach ($dsDanhMuc as $dm): ?>
                            <option value="<?= (int) $dm->maDanhMuc ?>"<?= (string) $dm->maDanhMuc === $f['maDanhMuc'] ? ' selected' : '' ?>><?= e($dm->tenTheLoai) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Bắt đầu *
                    <input type="datetime-local" name="bat_dau" value="<?= e($f['batDau']) ?>" required>
                </label>
                <label>Kết thúc *
                    <input type="datetime-local" name="ket_thuc" value="<?= e($f['ketThuc']) ?>" required>
                </label>
                <div class="km-nut">
                    <button type="submit" class="km-btn"><?= $s ? 'Lưu thay đổi' : '+ Thêm khuyến mãi' ?></button>
                    <?php if ($s): ?><a class="km-huy" href="<?= e($this->trang) ?>">Hủy</a><?php endif; ?>
                </div>
            </form>
        </section>
        <?php
    }

    // Hiển thị danh sách mã giảm giá: tab, ô tìm kiếm và bảng
    public function hienThiDanhSachMa()
    {
        // Gắn trạng thái thật cho từng mã rồi đếm theo tab
        $tatCa = [];
        $dem = array_fill_keys(array_keys($this->cacTab), 0);
        foreach ($this->controller->layDanhSachMa() as $m) {
            $khoa = $this->controller->kiemTraTrangThaiMa($m);
            $nhan = $this->nhan[$khoa];
            $tatCa[] = [$m, $nhan];
            $dem['tat_ca']++;
            $dem[$nhan[0]]++;
        }
        $q = $this->q;
        $ds = array_values(array_filter($tatCa, function ($x) use ($q) {
            return ($this->tab === 'tat_ca' || $x[1][0] === $this->tab)
                && ($q === '' || mb_stripos($x[0]->maCode, $q) !== false);
        }));
        ?>
        <nav class="km-tabs" aria-label="Lọc theo trạng thái">
            <?php foreach ($this->cacTab as $khoa => $ten): ?>
                <a class="km-tab<?= $khoa === $this->tab ? ' active' : '' ?>"
                   href="?tab=<?= urlencode($khoa) ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">
                    <?= e($ten) ?> <span class="km-so"><?= $dem[$khoa] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <form class="km-loc" method="get">
            <input type="hidden" name="tab" value="<?= e($this->tab) ?>">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo mã code..." aria-label="Tìm khuyến mãi">
            <button type="submit" class="km-btn">Tìm</button>
            <?php if ($q !== ''): ?>
                <a class="km-xoa-loc" href="?tab=<?= urlencode($this->tab) ?>">Xóa tìm kiếm</a>
            <?php endif; ?>
        </form>

        <section class="km-panel">
            <p class="km-dem">Có <b><?= count($ds) ?></b> khuyến mãi trong mục "<?= e($this->cacTab[$this->tab]) ?>"</p>
            <?php if (!$ds): ?>
                <p class="km-empty">Không có khuyến mãi nào.</p>
            <?php else: ?>
                <div class="km-cuon">
                    <table class="km-table">
                        <thead>
                            <tr>
                                <th scope="col">Mã code</th>
                                <th scope="col">Mức giảm</th>
                                <th scope="col" class="r">Đơn tối thiểu</th>
                                <th scope="col">Áp dụng cho</th>
                                <th scope="col">Thời gian</th>
                                <th scope="col" class="r">Đã dùng</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col" class="r">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ds as [$k, $nhan]): $ngung = $k->trangThai === 'ngung'; ?>
                                <tr>
                                    <td><b class="km-code"><?= e($k->maCode) ?></b></td>
                                    <td>
                                        <?= $k->loaiGiam === 'phan tram'
                                            ? 'Giảm ' . e($this->so($k->giaTriGiam)) . '%'
                                            : 'Giảm ' . e(dinhDangTien($k->giaTriGiam)) ?>
                                    </td>
                                    <td class="r"><?= (float) $k->donToiThieu > 0 ? e(dinhDangTien($k->donToiThieu)) : '—' ?></td>
                                    <td><?= e($k->tenDanhMuc ?: 'Toàn sàn') ?></td>
                                    <td class="km-gio">
                                        <?= e(date('d/m/Y H:i', strtotime($k->ngayBatDau))) ?><br>
                                        → <?= e(date('d/m/Y H:i', strtotime($k->ngayKetThuc))) ?>
                                    </td>
                                    <td class="r"><?= (int) $k->daDung ?> / <?= (int) $k->soLuong ?></td>
                                    <td><span class="km-nhan <?= e($nhan[2]) ?>"><?= e($nhan[1]) ?></span></td>
                                    <td class="r">
                                        <div class="km-hanhdong">
                                            <a class="km-btn-nho" href="?sua=<?= (int) $k->maGiamGia ?>#form-km">Sửa</a>
                                            <a class="km-btn-nho" href="?cn=<?= (int) $k->maGiamGia ?>#xac-nhan-km"><?= $ngung ? 'Kích hoạt' : 'Ngừng' ?></a>
                                            <?php if ($k->soDon === 0): ?>
                                                <form method="post" class="km-inline" onsubmit="return confirm('Xóa vĩnh viễn khuyến mãi này?');">
                                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_km']) ?>">
                                                    <input type="hidden" name="hanh_dong" value="xoa">
                                                    <input type="hidden" name="ma" value="<?= (int) $k->maGiamGia ?>">
                                                    <button type="submit" class="km-btn-nho km-do">Xóa</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }

    // Nhận thông tin quản trị viên vừa nhập trong form (từ $_POST)
    public function nhapThongTin($thongTin)
    {
        $c = function ($k) use ($thongTin) { return is_string($thongTin[$k] ?? null) ? trim($thongTin[$k]) : ''; };
        $this->form = [
            'ma'          => (int) $c('ma'),
            'code'        => strtoupper($c('code')),
            'loai'        => $c('loai'),
            'giaTri'      => $c('gia_tri'),
            'donToiThieu' => $c('don_toi_thieu'),
            'soLuong'     => $c('so_luong'),
            'batDau'      => $c('bat_dau'),
            'ketThuc'     => $c('ket_thuc'),
            'maDanhMuc'   => (string) (int) $c('danh_muc'),
        ];
    }

    // Quản trị viên bấm "+ Thêm khuyến mãi" (hoặc "Lưu thay đổi"): gửi cho controller lưu
    public function taoMa()
    {
        $sua = $this->form['ma'] > 0;
        if ($this->controller->luuMaGiamGia($this->form)) {
            return ['ok', ($sua ? 'Đã lưu khuyến mãi ' : 'Đã thêm khuyến mãi ') . $this->form['code'] . '.'];
        }
        $this->loi = $this->controller->loi;
        return null;   // lỗi: ở lại trang để sửa
    }

    // "10.00" -> "10", "20000.00" -> "20000" (cho gọn)
    private function so($v)
    {
        return strpos((string) $v, '.') !== false ? rtrim(rtrim((string) $v, '0'), '.') : (string) $v;
    }

    // Nhận thao tác POST, kiểm tra mã CSRF rồi giao cho đúng lớp xử lý
    private function xuLyThaoTac()
    {
        $csrf = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
        $hanhDong = is_string($_POST['hanh_dong'] ?? null) ? $_POST['hanh_dong'] : '';
        $kq = null;
        if (!hash_equals($_SESSION['csrf_km'], $csrf)) {
            $kq = ['loi', 'Phiên làm việc đã hết hạn, vui lòng thử lại.'];
        } elseif ($hanhDong === 'luu') {
            $this->nhapThongTin($_POST);
            $kq = $this->taoMa();
            if ($kq === null) { return; }
        } elseif ($hanhDong === 'cap_nhat') {
            $kq = $this->trangThai->xacNhan();
        } elseif ($hanhDong === 'xoa') {
            $ok = $this->controller->xoaMaGiamGia((int) ($_POST['ma'] ?? 0));
            $kq = $ok ? ['ok', 'Đã xóa khuyến mãi.'] : ['loi', implode(' ', $this->controller->loi)];
        }
        if ($kq) { $_SESSION['km_tb'] = $kq; }
        header("Location: " . $this->trang);
        exit();
    }
}

$ui = new UITaoMaGiamGia($conn);
$ui->chonQuanLyKhuyenMai();