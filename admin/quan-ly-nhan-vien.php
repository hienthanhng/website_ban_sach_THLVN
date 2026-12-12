<?php
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);  // chỉ quản trị viên mới vào được
require_once("../controllers/CtrlQuanLyNhanVien.php");

/** Lớp biên UIKhoaTaiKhoanNhanVien (theo báo cáo): màn hình xác nhận khóa tài khoản nhân viên. */
class UIKhoaTaiKhoanNhanVien
{
    public $controller;
    private $nhanVien = null;   // nhân viên đang được chọn để khóa

    public function __construct($controller)
    {
        $this->controller = $controller;
    }

    // Quản trị viên bấm "Khóa" ở một nhân viên: tìm nhân viên đó rồi hiện màn hình xác nhận
    public function khoaTaiKhoan($maNhanVien)
    {
        foreach ($this->controller->layDanhSachNhanVien() as $n) {
            if ($n->maNhanVien === (int) $maNhanVien) {
                $this->nhanVien = $n;
            }
        }
        if (!$this->nhanVien || $this->controller->kiemTraTrangThai($maNhanVien) !== 'hoat dong') {
            $this->nhanVien = null;
            $_SESSION['qlnv_tb'] = ['loi', 'Không thể khóa: nhân viên không tồn tại hoặc đã bị khóa.'];
            return false;
        }
        return true;
    }

    // Hiển thị hộp xác nhận khóa (có ô nhập lý do, nút Xác nhận / Hủy)
    public function hienThiXacNhanKhoa()
    {
        $n = $this->nhanVien;
        if (!$n) { return; }
        ?>
        <section class="nv-panel nv-xacnhan" id="xac-nhan-khoa">
            <h2 class="nv-h2">Khóa tài khoản nhân viên?</h2>
            <p>Nhân viên <b><?= e($n->hoTen) ?></b> (<?= e($n->tenDangNhap) ?>) sẽ không thể đăng nhập cho tới khi được mở khóa.</p>
            <form method="post" class="nv-form-khoa">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qlnv']) ?>">
                <input type="hidden" name="hanh_dong" value="khoa">
                <input type="hidden" name="ma" value="<?= (int) $n->maNhanVien ?>">
                <label>Lý do khóa *
                    <input type="text" name="ly_do" minlength="5" maxlength="500" required autofocus>
                </label>
                <button type="submit" class="nv-btn-nho nv-do">Xác nhận khóa</button>
                <a class="nv-btn-nho nv-xam" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Hủy</a>
            </form>
        </section>
        <?php
    }

    // Quản trị viên bấm "Xác nhận khóa"
    public function xacNhan()
    {
        $ma   = (int) ($_POST['ma'] ?? 0);
        $lyDo = is_string($_POST['ly_do'] ?? null) ? $_POST['ly_do'] : '';
        if ($this->controller->chanDangNhap($ma, $lyDo)) {
            return ['ok', 'Đã khóa tài khoản nhân viên.'];
        }
        return ['loi', implode(' ', $this->controller->loi)];
    }

    // Quản trị viên bấm "Hủy": quay về danh sách, không khóa
    public function huy()
    {
        header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
        exit();
    }
}

/** Lớp biên UITaoTaiKhoanNhanVien (theo báo cáo): danh sách nhân viên và form tạo tài khoản. */
class UITaoTaiKhoanNhanVien
{
    public $controller;

    private $conn;
    private $khoa;                       // UIKhoaTaiKhoanNhanVien
    private $thongBao = null;            // [loại, nội dung] của lần thao tác trước
    private $thongTin = [];              // thông tin đang nhập trong form tạo
    private $loi = [];                   // lỗi hiển thị trong form tạo
    private $q = '', $tt = '';           // bộ lọc danh sách
    private $moForm = false;             // form tạo đang mở?
    private $maKhoa = 0;                 // nhân viên đang chờ xác nhận khóa

    public function __construct($conn)
    {
        $this->conn = $conn;
        $this->controller = new CtrlQuanLyNhanVien($conn);
        $this->khoa = new UIKhoaTaiKhoanNhanVien($this->controller);
        if (empty($_SESSION['csrf_qlnv'])) {
            $_SESSION['csrf_qlnv'] = bin2hex(random_bytes(32));
        }
    }

    // Quản trị viên chọn "Quản lý nhân viên" trên menu: xử lý thao tác (nếu có) rồi hiển thị trang
    public function chonQuanLyNhanVien()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->xuLyThaoTac();   // thành công thì chuyển trang; lỗi ở form tạo thì chạy tiếp để hiện lỗi
        }
        if (!$this->thongBao) {
            $this->thongBao = $_SESSION['qlnv_tb'] ?? null;
        }
        unset($_SESSION['qlnv_tb']);

        $this->q  = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $tt = $_GET['tt'] ?? '';
        $this->tt = in_array($tt, ['hoat dong', 'bi khoa'], true) ? $tt : '';
        if (isset($_GET['them'])) { $this->moForm = true; }
        if (isset($_GET['khoa']) && $this->khoa->khoaTaiKhoan((int) $_GET['khoa'])) {
            $this->maKhoa = (int) $_GET['khoa'];
        } elseif (isset($_GET['khoa'])) {
            $this->thongBao = $_SESSION['qlnv_tb'] ?? $this->thongBao;
            unset($_SESSION['qlnv_tb']);
        }

        $conn = $this->conn;   // header.php và sidebar.php dùng biến $conn này
        include("../layout/header.php");
        ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>css/quan-ly-nhan-vien.css">
        <div class="layout admin-page">
            <?php include("../layout/sidebar.php"); ?>
            <main class="main">
                <div class="nv-dau">
                    <div>
                        <h1 class="nv-title">Quản lý nhân viên</h1>
                        <p class="nv-sub">Xem danh sách, tạo mới, khóa hoặc mở khóa tài khoản nhân viên</p>
                    </div>
                    <a class="nv-btn" href="?them=1#form-nv">+ Tạo tài khoản nhân viên</a>
                </div>
                <?php if ($this->thongBao): ?>
                    <div class="nv-tb nv-tb-<?= e($this->thongBao[0]) ?>" role="status"><?= e($this->thongBao[1]) ?></div>
                <?php endif; ?>
                <?php if ($this->moForm) { $this->hienThiFormTaoNhanVien(); } ?>
                <?php if ($this->maKhoa) { $this->khoa->hienThiXacNhanKhoa(); } ?>
                <?php $this->hienThiDanhSachNhanVien(); ?>
            </main>
        </div>
        <?php
        include("../layout/footer.php");
    }

    // Hiển thị danh sách nhân viên (kèm ô tìm kiếm, lọc trạng thái, nút Khóa / Mở khóa)
    public function hienThiDanhSachNhanVien()
    {
        $ds = $this->controller->layDanhSachNhanVien($this->q, $this->tt);
        ?>
        <form class="nv-loc" method="get">
            <input type="search" name="q" value="<?= e($this->q) ?>" placeholder="Tìm theo tên, tên đăng nhập, email, số điện thoại..." aria-label="Tìm nhân viên">
            <select name="tt" aria-label="Trạng thái">
                <option value="">Tất cả trạng thái</option>
                <option value="hoat dong"<?= $this->tt === 'hoat dong' ? ' selected' : '' ?>>Đang hoạt động</option>
                <option value="bi khoa"<?= $this->tt === 'bi khoa' ? ' selected' : '' ?>>Đã bị khóa</option>
            </select>
            <button type="submit" class="nv-btn">Tìm</button>
            <?php if ($this->q !== '' || $this->tt !== ''): ?>
                <a class="nv-xoa-loc" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Xóa bộ lọc</a>
            <?php endif; ?>
        </form>

        <section class="nv-panel">
            <p class="nv-dem">Tìm thấy <b><?= count($ds) ?></b> nhân viên</p>
            <?php if (!$ds): ?>
                <p class="nv-empty">Không có nhân viên nào phù hợp.</p>
            <?php else: ?>
                <div class="nv-cuon">
                    <table class="nv-table">
                        <thead>
                            <tr>
                                <th scope="col">Họ tên</th>
                                <th scope="col">Tên đăng nhập</th>
                                <th scope="col">Email</th>
                                <th scope="col">Số điện thoại</th>
                                <th scope="col">Ngày vào làm</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col" class="r">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ds as $n): $biKhoa = $n->trangThai === 'bi khoa'; ?>
                                <tr>
                                    <td><b><?= e($n->hoTen) ?></b></td>
                                    <td><?= e($n->tenDangNhap) ?></td>
                                    <td><?= e($n->email) ?></td>
                                    <td><?= e($n->soDienThoai ?: '—') ?></td>
                                    <td><?= $n->ngayVaoLam ? e(date('d/m/Y', strtotime($n->ngayVaoLam))) : '—' ?></td>
                                    <td>
                                        <span class="nv-nhan <?= $biKhoa ? 'khoa' : 'ok' ?>"><?= $biKhoa ? 'Đã khóa' : 'Hoạt động' ?></span>
                                        <?php if ($biKhoa && $n->lyDoKhoa): ?>
                                            <small class="nv-lydo">Lý do: <?= e($n->lyDoKhoa) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="r">
                                        <?php if ($biKhoa): ?>
                                            <form method="post" class="nv-inline">
                                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qlnv']) ?>">
                                                <input type="hidden" name="hanh_dong" value="mo">
                                                <input type="hidden" name="ma" value="<?= (int) $n->maNhanVien ?>">
                                                <button type="submit" class="nv-btn-nho">Mở khóa</button>
                                            </form>
                                        <?php else: ?>
                                            <a class="nv-btn-nho nv-do" href="?khoa=<?= (int) $n->maNhanVien ?>#xac-nhan-khoa">Khóa</a>
                                        <?php endif; ?>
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

    // Hiển thị form tạo tài khoản nhân viên (giữ lại những gì đã nhập, trừ mật khẩu)
    public function hienThiFormTaoNhanVien()
    {
        $t = $this->thongTin;
        $gt = function ($k) use ($t) { return e($t[$k] ?? ''); };
        ?>
        <section class="nv-panel" id="form-nv">
            <h2 class="nv-h2">Tạo tài khoản nhân viên</h2>
            <?php if ($this->loi): ?>
                <ul class="nv-loi" role="alert">
                    <?php foreach ($this->loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <form method="post" class="nv-form-tao" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qlnv']) ?>">
                <input type="hidden" name="hanh_dong" value="them">
                <label>Họ tên *<input type="text" name="ho_ten" value="<?= $gt('hoTen') ?>" maxlength="50" required></label>
                <label>Tên đăng nhập *<input type="text" name="ten_dn" value="<?= $gt('tenDangNhap') ?>" maxlength="50" required></label>
                <label>Email *<input type="email" name="email" value="<?= $gt('email') ?>" maxlength="50" required></label>
                <label>Số điện thoại *<input type="text" name="sdt" value="<?= $gt('soDienThoai') ?>" maxlength="11" required></label>
                <label>Mật khẩu *<input type="password" name="mat_khau" minlength="8" required></label>
                <label>Nhập lại mật khẩu *<input type="password" name="nhap_lai" minlength="8" required></label>
                <div class="nv-form-nut">
                    <button type="submit" class="nv-btn">Tạo tài khoản</button>
                    <a class="nv-xoa-loc" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Hủy</a>
                </div>
            </form>
        </section>
        <?php
    }

    // Nhận thông tin quản trị viên vừa nhập trong form tạo (từ $_POST)
    public function nhapThongTin($thongTin)
    {
        $c = function ($k) use ($thongTin) { return is_string($thongTin[$k] ?? null) ? $thongTin[$k] : ''; };
        $this->thongTin = [
            'hoTen'       => trim($c('ho_ten')),
            'tenDangNhap' => trim($c('ten_dn')),
            'email'       => trim($c('email')),
            'soDienThoai' => trim($c('sdt')),
            'matKhau'     => $c('mat_khau'),
            'nhapLai'     => $c('nhap_lai'),
        ];
    }

    // Quản trị viên bấm "Tạo tài khoản": gửi thông tin cho controller lưu
    public function themNhanVien()
    {
        $this->nhapThongTin($_POST);
        if ($this->controller->luuTaiKhoanNhanVien($this->thongTin)) {
            return ['ok', 'Đã tạo tài khoản nhân viên "' . $this->thongTin['tenDangNhap'] . '".'];
        }
        $this->loi = $this->controller->loi;
        $this->thongTin['matKhau'] = $this->thongTin['nhapLai'] = '';   // không in lại mật khẩu
        $this->moForm = true;
        return null;   // có lỗi: hiện lại form, không chuyển trang
    }

    // Nhận thao tác POST, kiểm tra mã CSRF rồi giao cho đúng lớp xử lý
    private function xuLyThaoTac()
    {
        $csrf = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
        $hanhDong = is_string($_POST['hanh_dong'] ?? null) ? $_POST['hanh_dong'] : '';
        $kq = null;
        if (!hash_equals($_SESSION['csrf_qlnv'], $csrf)) {
            $kq = ['loi', 'Phiên làm việc đã hết hạn, vui lòng thử lại.'];
        } elseif ($hanhDong === 'them') {
            $kq = $this->themNhanVien();
            if ($kq === null) { return; }   // lỗi nhập liệu: ở lại trang để sửa
        } elseif ($hanhDong === 'khoa') {
            $kq = $this->khoa->xacNhan();
        } elseif ($hanhDong === 'mo') {
            $ok = $this->controller->moKhoaTaiKhoan((int) ($_POST['ma'] ?? 0));
            $kq = $ok ? ['ok', 'Đã mở khóa tài khoản nhân viên.'] : ['loi', implode(' ', $this->controller->loi)];
        }
        if ($kq) { $_SESSION['qlnv_tb'] = $kq; }
        header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
        exit();
    }
}

$ui = new UITaoTaiKhoanNhanVien($conn);
$ui->chonQuanLyNhanVien();  