<?php
// Quản trị viên quản lý tài khoản: xem, tìm kiếm, khóa (bắt buộc ghi lý do) / mở khóa, [Thêm] tạo tài khoản nhân viên.
require_once("../both/auth_check.php");
require_once("../functions.php");
require_once("../controllers/CtrlQuanLyNhanVien.php");
requireRole(ROLE_ADMIN);

/** Lớp biên UITaoTaiKhoanNhanVien (theo báo cáo) - phần form tạo nhân viên đặt ngay trong trang Quản lý tài khoản.
 *  Các phương thức: hienThiFormTaoNhanVien(), nhapThongTin(thongTin), themNhanVien(). Lưu qua CtrlQuanLyNhanVien::luuTaiKhoanNhanVien()
 *  (ghi cả bảng TaiKhoan và bảng NhanVien trong một transaction). */
class UITaoTaiKhoanNhanVien
{
    public $controller;
    public $loi = [];          // lỗi hiển thị trong form
    public $moForm = false;    // form đang mở?
    private $thongTin = [];    // thông tin đang nhập

    public function __construct($conn)
    {
        $this->controller = new CtrlQuanLyNhanVien($conn);
        $this->moForm = isset($_GET['them']);
    }

    // Nhận thông tin vừa nhập trong form (từ $_POST)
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

    // Quản trị viên bấm "Tạo tài khoản": gửi thông tin cho controller lưu. Trả về true nếu lưu được.
    public function themNhanVien()
    {
        $this->nhapThongTin($_POST);
        if ($this->controller->luuTaiKhoanNhanVien($this->thongTin)) {
            return true;
        }
        $this->loi = $this->controller->loi;
        $this->thongTin['matKhau'] = $this->thongTin['nhapLai'] = '';   // không in lại mật khẩu
        $this->moForm = true;
        return false;
    }

    public function tenDangNhapVuaTao() { return $this->thongTin['tenDangNhap'] ?? ''; }

    // Hiển thị form tạo tài khoản nhân viên (giữ lại những gì đã nhập, trừ mật khẩu)
    public function hienThiFormTaoNhanVien()
    {
        $gt = function ($k) { return e($this->thongTin[$k] ?? ''); };
        ?>
        <section class="ad-panel" id="form-nv">
            <h2>Tạo tài khoản nhân viên</h2>
            <p class="ad-note">Tài khoản được lưu vào cả bảng tài khoản và bảng nhân viên. Nhân viên đăng nhập bằng tên đăng nhập và mật khẩu này.</p>
            <?php if ($this->loi): ?>
                <ul class="ad-loi" role="alert">
                    <?php foreach ($this->loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <form method="post" class="ad-form-tao" autocomplete="off">
                <?= csrfField() ?>
                <input type="hidden" name="hanh_dong" value="tao_nhan_vien">
                <label>Họ tên *<input type="text" name="ho_ten" value="<?= $gt('hoTen') ?>" maxlength="50" required></label>
                <label>Tên đăng nhập *<input type="text" name="ten_dn" value="<?= $gt('tenDangNhap') ?>" maxlength="50" pattern="[A-Za-z0-9_]{4,50}" title="4-50 ký tự: chữ không dấu, số, dấu gạch dưới" required>
                    <small>4-50 ký tự, chữ không dấu, số và dấu gạch dưới</small></label>
                <label>Email *<input type="email" name="email" value="<?= $gt('email') ?>" maxlength="50" required></label>
                <label>Số điện thoại *<input type="text" name="sdt" value="<?= $gt('soDienThoai') ?>" maxlength="11" pattern="0[0-9]{9,10}" title="Bắt đầu số 0, gồm 10-11 chữ số" required></label>
                <label>Mật khẩu *<input type="password" name="mat_khau" minlength="8" autocomplete="new-password" required>
                    <small>Ít nhất 8 ký tự</small></label>
                <label>Nhập lại mật khẩu *<input type="password" name="nhap_lai" minlength="8" autocomplete="new-password" required></label>
                <div class="ad-form-nut">
                    <button type="submit" class="ad-btn">Tạo tài khoản</button>
                    <a class="ad-btn xam" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Hủy</a>
                </div>
            </form>
        </section>
        <?php
    }
}
$uiTaoNV = new UITaoTaiKhoanNhanVien($conn);

/* 1a. TẠO TÀI KHOẢN NHÂN VIÊN (UITaoTaiKhoanNhanVien::themNhanVien -> CtrlQuanLyNhanVien::luuTaiKhoanNhanVien) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['hanh_dong'] ?? '') === 'tao_nhan_vien') {
    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
        quayLai();
    }
    if ($uiTaoNV->themNhanVien()) {
        datThongBao('ok', 'Đã tạo tài khoản nhân viên "' . $uiTaoNV->tenDangNhapVuaTao() . '".');
        quayLai('vai_tro=' . rawurlencode(ROLE_STAFF) . '&q=' . rawurlencode($uiTaoNV->tenDangNhapVuaTao()));
    }
    // lỗi nhập liệu: không chuyển trang, hiện lại form kèm lỗi
}

/* 1b. KHÓA / MỞ KHÓA */
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ma = (int)($_POST['ma_tai_khoan'] ?? 0);
    $hanhDong = $_POST['hanh_dong'] ?? '';
    $lyDo = trim($_POST['ly_do'] ?? '');

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
    } elseif ($ma <= 0 || $ma === (int)$_SESSION['user_id']) {
        datThongBao('loi', 'Không thể thao tác trên tài khoản này.');
    } elseif ($hanhDong === 'khoa') {
        if ($lyDo === '') {
            datThongBao('loi', 'Phải nhập lý do khi khóa tài khoản.');
        } else {
            // Không cho khóa tài khoản quản trị viên
            $stmt = $conn->prepare("UPDATE TaiKhoan SET TrangThai = 'bi khoa', LyDoKhoa = ?
                                    WHERE MaTaiKhoan = ? AND VaiTro <> ?");
            $vaiTroAdmin = ROLE_ADMIN;
            $stmt->bind_param("sis", $lyDo, $ma, $vaiTroAdmin);
            $stmt->execute();
            $stmt->affected_rows > 0
                ? datThongBao('ok', 'Đã khóa tài khoản.')
                : datThongBao('loi', 'Không khóa được tài khoản này.');
        }
    } elseif ($hanhDong === 'mo') {
        $stmt = $conn->prepare("UPDATE TaiKhoan SET TrangThai = 'hoat dong', LyDoKhoa = NULL WHERE MaTaiKhoan = ?");
        $stmt->bind_param("i", $ma);
        $stmt->execute();
        datThongBao('ok', 'Đã mở khóa tài khoản.');
    }
    quayLai($_POST['quay_lai'] ?? '');
}

/* 2. LẤY DỮ LIỆU (tìm theo tên đăng nhập / email / họ tên, lọc theo vai trò) */
$q = trim($_GET['q'] ?? '');
$vaiTro = $_GET['vai_tro'] ?? '';
$cacVaiTro = [ROLE_CUSTOMER => 'Khách hàng', ROLE_STAFF => 'Nhân viên', ROLE_ADMIN => 'Quản trị viên'];

$sql = "SELECT t.MaTaiKhoan, t.TenDangNhap, t.Email, t.VaiTro, t.TrangThai, t.LyDoKhoa, t.NgayTao,
               COALESCE(k.HoTen, n.HoTen, '') AS HoTen
        FROM TaiKhoan t
        LEFT JOIN KhachHang k ON k.MaKhachHang = t.MaTaiKhoan
        LEFT JOIN NhanVien  n ON n.MaNhanVien  = t.MaTaiKhoan
        WHERE 1 = 1";
$kieu = "";
$giaTri = [];
if ($q !== '') {
    $sql .= " AND (t.TenDangNhap LIKE ? OR t.Email LIKE ? OR k.HoTen LIKE ? OR n.HoTen LIKE ?)";
    $like = '%' . $q . '%';
    $kieu .= "ssss";
    array_push($giaTri, $like, $like, $like, $like);
}
if (isset($cacVaiTro[$vaiTro])) {
    $sql .= " AND t.VaiTro = ?";
    $kieu .= "s";
    $giaTri[] = $vaiTro;
}
$sql .= " ORDER BY t.NgayTao DESC";

$stmt = $conn->prepare($sql);
if ($giaTri) {
    $stmt->bind_param($kieu, ...$giaTri);
}
$stmt->execute();
$dsTK = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$tb = layThongBao();
parse_str($_SERVER['QUERY_STRING'] ?? '', $qs);
unset($qs['them']);   // quay lại danh sách thì không cần mở lại form tạo nhân viên
$quayLai = http_build_query($qs);

include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/admin.css">
<style>
/* Kiểu riêng của form tạo tài khoản nhân viên - để trong trang này nên không phụ thuộc bản css/admin.css đang có trên máy */
.ad-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    flex-wrap: wrap;
}
.ad-btn.lon {
    padding: 9px 18px;
    font-size: 14px;
    font-weight: 600;
}
.ad-form-tao {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 14px 18px;
    margin-top: 12px;
}
.ad-form-tao label {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 14px;
    font-weight: 600;
    color: var(--text);
}
.ad-form-tao label small {
    font-weight: 400;
    font-size: 12px;
    color: var(--text-2);
}
.ad-form-tao input {
    padding: 9px 12px;
    border: 1px solid #9db8dd;
    border-radius: var(--radius);
    font: inherit;
    font-weight: 400;
    background: var(--white);
}
.ad-form-tao input:focus {
    outline: 0;
    border-color: var(--blue-600);
    box-shadow: 0 0 0 3px rgba(30, 111, 217, .15);
}
.ad-form-nut {
    grid-column: 1 / -1;
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 4px;
}
.ad-loi {
    margin: 12px 0 0;
    padding: 10px 12px 10px 28px;
    background: #fde8e8;
    color: #9b1c1c;
    border-radius: var(--radius);
    font-size: 14px;
}
@media (max-width: 720px) {
    .ad-form-tao {
        grid-template-columns: 1fr;
    }
}
/* Ô tìm kiếm / lọc vai trò */
.tk-filter input[type="text"], .tk-filter select { padding: 9px 12px; border: 1px solid #9db8dd; border-radius: var(--radius); font: inherit; background: var(--white); min-width: 220px; }
.tk-filter input[type="text"]:focus, .tk-filter select:focus { outline: 0; border-color: var(--blue-600); box-shadow: 0 0 0 3px rgba(30,111,217,.15); }
</style>

<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <div class="ad-head">
            <div>
                <h1 class="tk-title">Quản lý tài khoản</h1>
                <p class="tk-sub">Tạo tài khoản nhân viên, khóa hoặc mở khóa tài khoản người dùng</p>
            </div>
            <?php if (!$uiTaoNV->moForm): ?>
                <a class="ad-btn lon" href="?them=1#form-nv">Tạo tài khoản nhân viên</a>
            <?php endif; ?>
        </div>

        <?php if ($tb): ?><div class="ad-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div><?php endif; ?>

        <?php if ($uiTaoNV->moForm) { $uiTaoNV->hienThiFormTaoNhanVien(); } ?>

        <form method="get" class="tk-filter">
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Tên đăng nhập, email, họ tên...">
            <select name="vai_tro">
                <option value="">Tất cả vai trò</option>
                <?php foreach ($cacVaiTro as $ma => $ten): ?>
                    <option value="<?= e($ma) ?>" <?= $ma === $vaiTro ? 'selected' : '' ?>><?= e($ten) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="tk-btn">Tìm</button>
        </form>

        <section class="ad-panel">
            <?php if (!$dsTK): ?>
                <p class="ad-empty">Không tìm thấy tài khoản nào.</p>
            <?php else: ?>
                <div class="ad-table-wrap">
                <table class="ad-table">
                    <tr><th>Tên đăng nhập</th><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Ngày tạo</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    <?php foreach ($dsTK as $t):
                        $laMinh = (int)$t['MaTaiKhoan'] === (int)$_SESSION['user_id'];
                        $biKhoa = $t['TrangThai'] === 'bi khoa'; ?>
                        <tr>
                            <td><?= e($t['TenDangNhap']) ?></td>
                            <td><?= e($t['HoTen']) ?></td>
                            <td><?= e($t['Email']) ?></td>
                            <td><?= e($cacVaiTro[$t['VaiTro']] ?? $t['VaiTro']) ?></td>
                            <td><?= e(date('d/m/Y', strtotime($t['NgayTao']))) ?></td>
                            <td>
                                <span class="ad-tag <?= $biKhoa ? 'xau' : 'ok' ?>"><?= $biKhoa ? 'Bị khóa' : 'Hoạt động' ?></span>
                                <?php if ($biKhoa && $t['LyDoKhoa']): ?><div class="ad-note">Lý do: <?= e($t['LyDoKhoa']) ?></div><?php endif; ?>
                            </td>
                            <td>
                            <?php if ($laMinh || $t['VaiTro'] === ROLE_ADMIN): ?>
                                <span class="ad-note">—</span>
                            <?php elseif ($biKhoa): ?>
                                <form method="post" class="ad-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="ma_tai_khoan" value="<?= (int)$t['MaTaiKhoan'] ?>">
                                    <input type="hidden" name="quay_lai" value="<?= e($quayLai) ?>">
                                    <button class="ad-btn xam" name="hanh_dong" value="mo">Mở khóa</button>
                                </form>
                            <?php else: ?>
                                <form method="post" class="ad-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="ma_tai_khoan" value="<?= (int)$t['MaTaiKhoan'] ?>">
                                    <input type="hidden" name="quay_lai" value="<?= e($quayLai) ?>">
                                    <input type="text" name="ly_do" placeholder="Lý do khóa" required>
                                    <button class="ad-btn do" name="hanh_dong" value="khoa">Khóa</button>
                                </form>
                            <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>
<?php include("../layout/footer.php"); ?>