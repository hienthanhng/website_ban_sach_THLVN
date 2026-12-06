<?php
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);  // chỉ quản trị viên mới vào được
require_once("../controllers/CtrlDuyetSachVaQuanLyDanhMuc.php");

/** Lớp biên UISuaDanhMuc (theo báo cáo): form sửa danh mục. */
class UISuaDanhMuc
{
    public $controller;
    public $danhMuc = null;      // danh mục đang sửa
    public $loi = '';            // lỗi hiển thị trong form
    private $tenMoi = null, $moTa = null;   // nội dung đang nhập (null = chưa nhập, dùng giá trị cũ)

    public function __construct($controller)
    {
        $this->controller = $controller;
    }

    // Quản trị viên bấm "Sửa": lấy danh mục cần sửa. false nếu không tìm thấy.
    public function suaDanhMuc($maDanhMuc)
    {
        $this->danhMuc = $this->controller->layDanhMuc((int) $maDanhMuc);
        return $this->danhMuc !== null;
    }

    // Hiển thị form sửa (có sẵn tên cũ, hoặc nội dung vừa nhập nếu lưu bị lỗi)
    public function hienThiFormSuaDanhMuc()
    {
        $d = $this->danhMuc;
        if (!$d) { return; }
        ?>
        <section class="qd-panel" id="form-sua">
            <h2 class="qd-h2">Sửa danh mục</h2>
            <?php if ($this->loi): ?><div class="qd-tb qd-tb-loi" role="alert"><?= e($this->loi) ?></div><?php endif; ?>
            <form method="post" class="qd-them">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qd']) ?>">
                <input type="hidden" name="hanh_dong" value="sua">
                <input type="hidden" name="ma" value="<?= (int) $d->maDanhMuc ?>">
                <label>Tên danh mục *
                    <input type="text" name="ten" value="<?= e($this->tenMoi ?? $d->tenTheLoai) ?>" minlength="2" maxlength="100" required autofocus>
                </label>
                <label>Mô tả
                    <input type="text" name="mo_ta" value="<?= e($this->moTa ?? $d->moTa) ?>" maxlength="500">
                </label>
                <button type="submit" class="qd-btn">Lưu</button>
                <a class="qd-btn qd-xam" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Hủy</a>
            </form>
        </section>
        <?php
    }

    // Nhận tên mới (và mô tả [Thêm]) quản trị viên vừa nhập
    public function nhapTenMoi($tenMoi, $moTa = '')
    {
        $this->tenMoi = trim((string) $tenMoi);
        $this->moTa   = trim((string) $moTa);
    }

    // [Thêm] Bấm "Lưu": gửi tên mới cho controller. Trả về true nếu lưu được, ngược lại xem $loi.
    public function luu()
    {
        if ($this->controller->luuDanhMuc($this->tenMoi, $this->moTa, $this->danhMuc->maDanhMuc)) {
            return true;
        }
        $this->loi = $this->controller->loi;
        return false;
    }

    // Quản trị viên bấm "Hủy": quay về danh sách, không đổi gì
    public function huy()
    {
        header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
        exit();
    }
}

/** Lớp biên UIAnDanhMuc (theo báo cáo): hộp xác nhận ẩn danh mục. */
class UIAnDanhMuc
{
    public $controller;
    private $danhMuc = null;   // danh mục đang chờ xác nhận ẩn

    public function __construct($controller)
    {
        $this->controller = $controller;
    }

    // Quản trị viên bấm "Ẩn": lấy danh mục đó. false nếu không có hoặc đã ẩn.
    public function chonAnDanhMuc($maDanhMuc)
    {
        $d = $this->controller->layDanhMuc((int) $maDanhMuc);
        $this->danhMuc = ($d && $d->trangThai === 'hien thi') ? $d : null;
        return $this->danhMuc !== null;
    }

    // Hiển thị hộp xác nhận ẩn
    public function hienThiXacNhanAn()
    {
        $d = $this->danhMuc;
        if (!$d) { return; }
        ?>
        <section class="qd-panel qd-xacnhan" id="xac-nhan-an">
            <h2 class="qd-h2">Ẩn danh mục "<?= e($d->tenTheLoai) ?>"?</h2>
            <p>Danh mục này (<?= (int) $d->soSach ?> sách) sẽ không còn hiện cho khách hàng chọn. Bạn có thể hiện lại bất cứ lúc nào.</p>
            <form method="post" class="qd-inline">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qd']) ?>">
                <input type="hidden" name="hanh_dong" value="an">
                <input type="hidden" name="ma" value="<?= (int) $d->maDanhMuc ?>">
                <button type="submit" class="qd-btn qd-do-nen">Xác nhận ẩn</button>
                <a class="qd-btn qd-xam" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Hủy</a>
            </form>
        </section>
        <?php
    }

    // Quản trị viên bấm "Xác nhận ẩn"
    public function xacNhan()
    {
        if ($this->controller->anDanhMuc((int) ($_POST['ma'] ?? 0))) {
            return ['ok', 'Đã ẩn danh mục.'];
        }
        return ['loi', $this->controller->loi];
    }

    // Quản trị viên bấm "Hủy": quay về danh sách, không ẩn
    public function huy()
    {
        header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
        exit();
    }
}

/** Lớp biên UIThemDanhMuc (theo báo cáo): trang quản lý danh mục, danh sách và form thêm. */
class UIThemDanhMuc
{
    public $controller;

    private $conn;
    private $sua, $an;                  // UISuaDanhMuc, UIAnDanhMuc
    private $thongBao = null;           // [loại, nội dung] của lần thao tác trước
    private $tenTheLoai = '', $moTa = '', $loiThem = '';   // nội dung và lỗi của form thêm
    private $q = '', $tt = '';          // bộ lọc danh sách
    private $dangAn = false;            // đang hiện hộp xác nhận ẩn?

    public function __construct($conn)
    {
        $this->conn = $conn;
        $this->controller = new CtrlDuyetSachVaQuanLyDanhMuc($conn);
        $this->sua = new UISuaDanhMuc($this->controller);
        $this->an  = new UIAnDanhMuc($this->controller);
        if (empty($_SESSION['csrf_qd'])) {
            $_SESSION['csrf_qd'] = bin2hex(random_bytes(32));
        }
    }

    // Quản trị viên chọn "Quản lý danh mục" trên menu: xử lý thao tác (nếu có) rồi hiển thị trang
    public function chonQuanLyDanhMuc()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->xuLyThaoTac();   // thành công thì chuyển trang; lỗi nhập liệu thì chạy tiếp để hiện lỗi
        }
        $this->thongBao = $_SESSION['qd_tb'] ?? $this->thongBao;
        unset($_SESSION['qd_tb']);

        $this->q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $tt = $_GET['tt'] ?? '';
        $this->tt = in_array($tt, ['hien thi', 'an'], true) ? $tt : '';

        // Mở form sửa / hộp xác nhận ẩn theo đường dẫn (?sua=ID, ?an=ID)
        if (isset($_GET['sua']) && !$this->sua->danhMuc && !$this->sua->suaDanhMuc((int) $_GET['sua'])) {
            $this->thongBao = ['loi', 'Không tìm thấy danh mục.'];
        }
        if (isset($_GET['an'])) {
            $this->dangAn = $this->an->chonAnDanhMuc((int) $_GET['an']);
            if (!$this->dangAn) { $this->thongBao = ['loi', 'Không thể ẩn: danh mục không tồn tại hoặc đã ẩn.']; }
        }

        $conn = $this->conn;   // header.php và sidebar.php dùng biến $conn này
        include("../layout/header.php");
        ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>css/quan-ly-danh-muc.css">
        <div class="layout admin-page">
            <?php include("../layout/sidebar.php"); ?>
            <main class="main">
                <div>
                    <h1 class="qd-title">Quản lý danh mục</h1>
                    <p class="qd-sub">Thêm, sửa, ẩn hoặc hiện các thể loại sách của cửa hàng</p>
                </div>
                <?php if ($this->thongBao): ?>
                    <div class="qd-tb qd-tb-<?= e($this->thongBao[0]) ?>" role="status"><?= e($this->thongBao[1]) ?></div>
                <?php endif; ?>
                <?php
                if ($this->sua->danhMuc) { $this->sua->hienThiFormSuaDanhMuc(); }
                if ($this->dangAn)       { $this->an->hienThiXacNhanAn(); }
                $this->hienThiFormThemDanhMuc();
                $this->hienThiDanhSachDanhMuc();
                ?>
            </main>
        </div>
        <?php
        include("../layout/footer.php");
    }

    // Hiển thị form thêm danh mục mới
    public function hienThiFormThemDanhMuc()
    {
        ?>
        <section class="qd-panel" id="form-them">
            <h2 class="qd-h2">Thêm danh mục mới</h2>
            <?php if ($this->loiThem): ?><div class="qd-tb qd-tb-loi" role="alert"><?= e($this->loiThem) ?></div><?php endif; ?>
            <form method="post" class="qd-them">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qd']) ?>">
                <input type="hidden" name="hanh_dong" value="them">
                <label>Tên danh mục *
                    <input type="text" name="ten" value="<?= e($this->tenTheLoai) ?>" minlength="2" maxlength="100" required>
                </label>
                <label>Mô tả
                    <input type="text" name="mo_ta" value="<?= e($this->moTa) ?>" maxlength="500">
                </label>
                <button type="submit" class="qd-btn">+ Thêm</button>
            </form>
        </section>
        <?php
    }

    // Hiển thị danh sách danh mục (kèm tìm kiếm, lọc, nút Sửa / Ẩn / Hiện / Xóa)
    public function hienThiDanhSachDanhMuc()
    {
        $ds = $this->controller->layDanhSachDanhMuc($this->q, $this->tt);
        ?>
        <form class="qd-loc" method="get">
            <input type="search" name="q" value="<?= e($this->q) ?>" placeholder="Tìm theo tên danh mục..." aria-label="Tìm danh mục">
            <select name="tt" aria-label="Trạng thái">
                <option value="">Tất cả trạng thái</option>
                <option value="hien thi"<?= $this->tt === 'hien thi' ? ' selected' : '' ?>>Đang hiển thị</option>
                <option value="an"<?= $this->tt === 'an' ? ' selected' : '' ?>>Đang ẩn</option>
            </select>
            <button type="submit" class="qd-btn">Tìm</button>
            <?php if ($this->q !== '' || $this->tt !== ''): ?>
                <a class="qd-xoa-loc" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Xóa bộ lọc</a>
            <?php endif; ?>
        </form>

        <section class="qd-panel">
            <p class="qd-dem">Có <b><?= count($ds) ?></b> danh mục</p>
            <?php if (!$ds): ?>
                <p class="qd-empty">Không có danh mục nào phù hợp.</p>
            <?php else: ?>
                <div class="qd-cuon">
                    <table class="qd-table">
                        <thead>
                            <tr>
                                <th scope="col">Tên danh mục</th>
                                <th scope="col">Mô tả</th>
                                <th scope="col" class="r">Số sách</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col" class="r">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ds as $d): $an = $d->trangThai === 'an'; ?>
                                <tr>
                                    <td><b><?= e($d->tenTheLoai) ?></b></td>
                                    <td class="qd-mota"><?= e($d->moTa ?: '—') ?></td>
                                    <td class="r"><?= (int) $d->soSach ?></td>
                                    <td><span class="qd-nhan <?= $an ? 'an' : 'ok' ?>"><?= $an ? 'Đang ẩn' : 'Hiển thị' ?></span></td>
                                    <td class="r">
                                        <div class="qd-hanhdong">
                                            <a class="qd-btn-nho" href="?sua=<?= (int) $d->maDanhMuc ?>#form-sua">Sửa</a>
                                            <?php if ($an): ?>
                                                <form method="post" class="qd-inline">
                                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qd']) ?>">
                                                    <input type="hidden" name="hanh_dong" value="hien">
                                                    <input type="hidden" name="ma" value="<?= (int) $d->maDanhMuc ?>">
                                                    <button type="submit" class="qd-btn-nho">Hiện</button>
                                                </form>
                                            <?php else: ?>
                                                <a class="qd-btn-nho" href="?an=<?= (int) $d->maDanhMuc ?>#xac-nhan-an">Ẩn</a>
                                            <?php endif; ?>
                                            <?php if ($d->soSach === 0 && $d->soKhuyenMai === 0): ?>
                                                <form method="post" class="qd-inline" onsubmit="return confirm('Xóa vĩnh viễn danh mục này?');">
                                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qd']) ?>">
                                                    <input type="hidden" name="hanh_dong" value="xoa">
                                                    <input type="hidden" name="ma" value="<?= (int) $d->maDanhMuc ?>">
                                                    <button type="submit" class="qd-btn-nho qd-do">Xóa</button>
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

    // Nhận tên thể loại (và mô tả [Thêm]) quản trị viên vừa nhập ở form thêm
    public function nhapTenTheLoai($tenTheLoai, $moTa = '')
    {
        $this->tenTheLoai = trim((string) $tenTheLoai);
        $this->moTa       = trim((string) $moTa);
    }

    // Quản trị viên bấm "+ Thêm": gửi cho controller lưu
    public function themDanhMuc()
    {
        if ($this->controller->luuDanhMuc($this->tenTheLoai, $this->moTa)) {
            return ['ok', 'Đã thêm danh mục "' . $this->tenTheLoai . '".'];
        }
        $this->loiThem = $this->controller->loi;
        return null;   // lỗi: ở lại trang để sửa
    }

    // Nhận thao tác POST, kiểm tra mã CSRF rồi giao cho đúng lớp xử lý
    private function xuLyThaoTac()
    {
        $csrf = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
        $hanhDong = is_string($_POST['hanh_dong'] ?? null) ? $_POST['hanh_dong'] : '';
        $ma  = (int) ($_POST['ma'] ?? 0);
        $ten = is_string($_POST['ten'] ?? null) ? $_POST['ten'] : '';
        $moTa = is_string($_POST['mo_ta'] ?? null) ? $_POST['mo_ta'] : '';
        $kq = null;

        if (!hash_equals($_SESSION['csrf_qd'], $csrf)) {
            $kq = ['loi', 'Phiên làm việc đã hết hạn, vui lòng thử lại.'];
        } elseif ($hanhDong === 'them') {
            $this->nhapTenTheLoai($ten, $moTa);
            $kq = $this->themDanhMuc();
            if ($kq === null) { return; }
        } elseif ($hanhDong === 'sua') {
            if (!$this->sua->suaDanhMuc($ma)) {
                $kq = ['loi', 'Không tìm thấy danh mục.'];
            } else {
                $this->sua->nhapTenMoi($ten, $moTa);
                if (!$this->sua->luu()) { return; }   // lỗi: hiện lại form sửa kèm lỗi
                $kq = ['ok', 'Đã lưu danh mục "' . trim($ten) . '".'];
            }
        } elseif ($hanhDong === 'an') {
            $kq = $this->an->xacNhan();
        } elseif ($hanhDong === 'hien') {
            $kq = $this->controller->hienDanhMuc($ma) ? ['ok', 'Đã hiện lại danh mục.'] : ['loi', $this->controller->loi];
        } elseif ($hanhDong === 'xoa') {
            $kq = $this->controller->xoaDanhMuc($ma) ? ['ok', 'Đã xóa danh mục.'] : ['loi', $this->controller->loi];
        }
        if ($kq) { $_SESSION['qd_tb'] = $kq; }
        header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
        exit();
    }
}

$ui = new UIThemDanhMuc($conn);
$ui->chonQuanLyDanhMuc();