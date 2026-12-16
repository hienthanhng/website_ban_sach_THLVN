<?php
// Trang hồ sơ cá nhân & đổi mật khẩu dùng chung cho cả 3 vai trò (Khách hàng, Nhân viên, Quản trị viên).
require_once __DIR__ . "/../both/auth_check.php";
require_once __DIR__ . "/../functions.php";
checkSession();

$maTK = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

/* 1. XỬ LÝ FORM (POST -> Redirect -> GET) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = $_POST['hanh_dong'] ?? '';

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
    } elseif ($hanhDong === 'cap_nhat_ho_so') {
        $email  = trim((string)($_POST['email'] ?? ''));
        $hoTen  = trim((string)($_POST['ho_ten'] ?? ''));
        $sdt    = trim((string)($_POST['sdt'] ?? ''));
        $diaChi = trim((string)($_POST['dia_chi'] ?? ''));

        $loi = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $loi[] = 'Email không hợp lệ hoặc vượt quá 100 ký tự.';
        }
        if ($role !== ROLE_ADMIN) {
            if ($hoTen === '' || mb_strlen($hoTen) > 100) {
                $loi[] = 'Họ tên không được để trống và tối đa 100 ký tự.';
            }
            if ($sdt !== '' && !preg_match('/^0[0-9]{9,10}$/', $sdt)) {
                $loi[] = 'Số điện thoại phải bắt đầu bằng số 0 và gồm 10–11 chữ số.';
            }
            if ($role === ROLE_CUSTOMER && mb_strlen($diaChi) > 255) {
                $loi[] = 'Địa chỉ tối đa 255 ký tự.';
            }
        }

        if (!$loi) {
            try {
                $conn->begin_transaction();

                $stEmail = $conn->prepare("UPDATE TaiKhoan SET Email = ? WHERE MaTaiKhoan = ?");
                $stEmail->bind_param("si", $email, $maTK);
                $stEmail->execute();
                $stEmail->close();

                $sdtDb = $sdt !== '' ? $sdt : null;
                if ($role === ROLE_CUSTOMER) {
                    $dcDb = $diaChi !== '' ? $diaChi : null;
                    $stKH = $conn->prepare("UPDATE KhachHang SET HoTen = ?, SoDienThoai = ?, DiaChi = ? WHERE MaKhachHang = ?");
                    $stKH->bind_param("sssi", $hoTen, $sdtDb, $dcDb, $maTK);
                    $stKH->execute();
                    $stKH->close();
                    $_SESSION['fullname'] = $hoTen;
                } elseif ($role === ROLE_STAFF) {
                    $stNV = $conn->prepare("UPDATE NhanVien SET HoTen = ?, SoDienThoai = ? WHERE MaNhanVien = ?");
                    $stNV->bind_param("ssi", $hoTen, $sdtDb, $maTK);
                    $stNV->execute();
                    $stNV->close();
                    $_SESSION['fullname'] = $hoTen;
                }

                $conn->commit();
                datThongBao('ok', 'Đã cập nhật thông tin hồ sơ thành công.');
            } catch (Throwable $ex) {
                $conn->rollback();
                datThongBao('loi', ($conn->errno === 1062 || $ex->getCode() === 1062)
                    ? 'Email này đã được tài khoản khác sử dụng.'
                    : 'Không lưu được thông tin hồ sơ, vui lòng thử lại.');
            }
        } else {
            datThongBao('loi', implode(' ', $loi));
        }
    } elseif ($hanhDong === 'doi_mat_khau') {
        $mkCu     = (string)($_POST['mk_cu'] ?? '');
        $mkMoi    = (string)($_POST['mk_moi'] ?? '');
        $nhapLai  = (string)($_POST['nhap_lai'] ?? '');

        $st = $conn->prepare("SELECT MatKhau FROM TaiKhoan WHERE MaTaiKhoan = ?");
        $st->bind_param("i", $maTK);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();

        if (!$row || !password_verify($mkCu, $row['MatKhau'])) {
            datThongBao('loi', 'Mật khẩu hiện tại không đúng.');
        } elseif (strlen($mkMoi) < 6 || strlen($mkMoi) > 72) {
            datThongBao('loi', 'Mật khẩu mới phải từ 6 đến 72 ký tự.');
        } elseif ($mkMoi !== $nhapLai) {
            datThongBao('loi', 'Mật khẩu nhập lại không khớp.');
        } else {
            $hash = password_hash($mkMoi, PASSWORD_DEFAULT);
            $stUp = $conn->prepare("UPDATE TaiKhoan SET MatKhau = ? WHERE MaTaiKhoan = ?");
            $stUp->bind_param("si", $hash, $maTK);
            $stUp->execute();
            $stUp->close();
            datThongBao('ok', 'Đổi mật khẩu thành công.');
        }
    }
    quayLai();
}

/* 2. LẤY THÔNG TIN TÀI KHOẢN */
$st = $conn->prepare(
    "SELECT t.MaTaiKhoan, t.TenDangNhap, t.Email, t.VaiTro, t.NgayTao,
            k.HoTen AS KHHoTen, k.SoDienThoai AS KHSDT, k.DiaChi AS KHDiaChi,
            n.HoTen AS NVHoTen, n.SoDienThoai AS NVSDT, n.NgayVaoLam
       FROM TaiKhoan t
       LEFT JOIN KhachHang k ON k.MaKhachHang = t.MaTaiKhoan
       LEFT JOIN NhanVien  n ON n.MaNhanVien  = t.MaTaiKhoan
      WHERE t.MaTaiKhoan = ?"
);
$st->bind_param("i", $maTK);
$st->execute();
$hs = $st->get_result()->fetch_assoc();
$st->close();

$hoTenHienTai = $role === ROLE_CUSTOMER ? ($hs['KHHoTen'] ?? '') : ($role === ROLE_STAFF ? ($hs['NVHoTen'] ?? '') : $hs['TenDangNhap']);
$sdtHienTai   = $role === ROLE_CUSTOMER ? ($hs['KHSDT'] ?? '')   : ($role === ROLE_STAFF ? ($hs['NVSDT'] ?? '')   : '');
$diaChiHienTai = $role === ROLE_CUSTOMER ? ($hs['KHDiaChi'] ?? '') : '';

$tb         = layThongBao();
$tieuDe     = 'Hồ sơ cá nhân';
$breadcrumb = [['Trang chủ', 'index.php'], ['Hồ sơ cá nhân', null]];
include __DIR__ . "/../layout/header.php";
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/lien-he.css">

<div class="layout<?= $role === ROLE_ADMIN ? ' admin-page' : ($role === ROLE_STAFF ? ' staff-page' : '') ?>">
    <?php include __DIR__ . "/../layout/sidebar.php"; ?>

    <main class="main">
        <?php include __DIR__ . "/../layout/breadcrumb.php"; ?>

        <div class="lh-page">
            <div class="lh-banner">
                <span>TÀI KHOẢN CỦA BẠN</span>
                <h1>Hồ sơ &amp; Bảo mật</h1>
                <p>Tên đăng nhập: <strong><?= e($hs['TenDangNhap']) ?></strong> · Tham gia từ <?= e(date('d/m/Y', strtotime($hs['NgayTao']))) ?></p>
            </div>

            <?php if ($tb): ?>
                <div class="lh-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div>
            <?php endif; ?>

            <div class="lh-grid">
                <section class="lh-box">
                    <h2>Thông tin cá nhân</h2>
                    <form method="post" class="lh-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="hanh_dong" value="cap_nhat_ho_so">

                        <label>Tên đăng nhập</label>
                        <input type="text" value="<?= e($hs['TenDangNhap']) ?>" disabled>

                        <?php if ($role !== ROLE_ADMIN): ?>
                            <label for="ho_ten">Họ và tên</label>
                            <input type="text" id="ho_ten" name="ho_ten" maxlength="100" value="<?= e($hoTenHienTai) ?>" required>
                        <?php endif; ?>

                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" maxlength="100" value="<?= e($hs['Email']) ?>" required>

                        <?php if ($role !== ROLE_ADMIN): ?>
                            <label for="sdt">Số điện thoại</label>
                            <input type="text" id="sdt" name="sdt" maxlength="11" value="<?= e($sdtHienTai) ?>" placeholder="0...">
                        <?php endif; ?>

                        <?php if ($role === ROLE_CUSTOMER): ?>
                            <label for="dia_chi">Địa chỉ mặc định</label>
                            <input type="text" id="dia_chi" name="dia_chi" maxlength="255" value="<?= e($diaChiHienTai) ?>">
                        <?php elseif ($role === ROLE_STAFF && !empty($hs['NgayVaoLam'])): ?>
                            <label>Ngày vào làm</label>
                            <input type="text" value="<?= e(date('d/m/Y', strtotime($hs['NgayVaoLam']))) ?>" disabled>
                        <?php endif; ?>

                        <button type="submit">Lưu thông tin</button>
                    </form>
                </section>

                <section class="lh-box">
                    <h2>Đổi mật khẩu</h2>
                    <form method="post" class="lh-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="hanh_dong" value="doi_mat_khau">

                        <label for="mk_cu">Mật khẩu hiện tại</label>
                        <input type="password" id="mk_cu" name="mk_cu" autocomplete="current-password" required>

                        <label for="mk_moi">Mật khẩu mới (tối thiểu 6 ký tự)</label>
                        <input type="password" id="mk_moi" name="mk_moi" minlength="6" maxlength="72" autocomplete="new-password" required>

                        <label for="nhap_lai">Nhập lại mật khẩu mới</label>
                        <input type="password" id="nhap_lai" name="nhap_lai" minlength="6" maxlength="72" autocomplete="new-password" required>

                        <button type="submit">Cập nhật mật khẩu</button>
                    </form>
                </section>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . "/../layout/footer.php"; ?>
