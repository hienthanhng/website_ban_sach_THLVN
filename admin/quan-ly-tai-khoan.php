<?php
// Quản trị viên quản lý tài khoản: xem, tìm kiếm, khóa (bắt buộc ghi lý do) / mở khóa.
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);

/* 1. XỬ LÝ FORM */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
$quayLai = $_SERVER['QUERY_STRING'] ?? '';

include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/admin.css">
<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <h1 class="tk-title">Quản lý tài khoản</h1>
        <p class="tk-sub">Khóa hoặc mở khóa tài khoản người dùng</p>
        <p><a class="ad-btn" href="<?= BASE_URL ?>both/signup.php">+ Tạo tài khoản mới (nhân viên, quản trị viên, khách hàng)</a></p>

        <?php if ($tb): ?><div class="ad-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div><?php endif; ?>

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
