<?php
require_once("../both/auth_check.php");
$_SESSION['user_id'] = 1; $_SESSION['fullname'] = 'Đặng Công T'; $_SESSION['role'] = ROLE_ADMIN; // Xem tạm
requireRole(ROLE_ADMIN);  // chỉ quản trị viên mới vào được

// Mã chống giả mạo yêu cầu (CSRF) cho các nút Khóa / Mở khóa
if (empty($_SESSION['csrf_qlnv'])) {
    $_SESSION['csrf_qlnv'] = bin2hex(random_bytes(32));
}

/* 1. XỬ LÝ NÚT KHÓA / MỞ KHÓA (gửi bằng POST) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = is_string($_POST['hanh_dong'] ?? null) ? $_POST['hanh_dong'] : '';
    $ma       = (int) ($_POST['ma'] ?? 0);
    $lyDo     = is_string($_POST['ly_do'] ?? null) ? trim($_POST['ly_do']) : '';
    $csrf     = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';

    if (!hash_equals($_SESSION['csrf_qlnv'], $csrf)) {
        $_SESSION['qlnv_tb'] = ['loi', 'Phiên làm việc đã hết hạn, vui lòng thử lại.'];
    } elseif ($hanhDong === 'khoa') {
        if (mb_strlen($lyDo) < 5 || mb_strlen($lyDo) > 500) {
            $_SESSION['qlnv_tb'] = ['loi', 'Vui lòng nhập lý do khóa (5-500 ký tự).'];
        } else {
            $stmt = $conn->prepare("UPDATE TaiKhoan SET TrangThai = 'bi khoa', LyDoKhoa = ?
                                    WHERE MaTaiKhoan = ? AND VaiTro = 'nhan vien' AND TrangThai = 'hoat dong'");
            $stmt->bind_param("si", $lyDo, $ma);
            $stmt->execute();
            $_SESSION['qlnv_tb'] = $stmt->affected_rows === 1
                ? ['ok', 'Đã khóa tài khoản nhân viên.']
                : ['loi', 'Không thể khóa: nhân viên không tồn tại hoặc đã bị khóa.'];
        }
    } elseif ($hanhDong === 'mo') {
        $stmt = $conn->prepare("UPDATE TaiKhoan SET TrangThai = 'hoat dong', LyDoKhoa = NULL
                                WHERE MaTaiKhoan = ? AND VaiTro = 'nhan vien' AND TrangThai = 'bi khoa'");
        $stmt->bind_param("i", $ma);
        $stmt->execute();
        $_SESSION['qlnv_tb'] = $stmt->affected_rows === 1
            ? ['ok', 'Đã mở khóa tài khoản nhân viên.']
            : ['loi', 'Không thể mở khóa: nhân viên không tồn tại hoặc không bị khóa.'];
    }
    header("Location: " . $_SERVER['REQUEST_URI']);  // quay lại đúng trang (giữ cả ô tìm kiếm, bộ lọc)
    exit();
}
// Thông báo kết quả của lần thao tác trước (chỉ hiện một lần).
$tb = $_SESSION['qlnv_tb'] ?? null;
unset($_SESSION['qlnv_tb']);

/* 2. Bộ lọc: tìm kiếm + trạng thái */
$q  = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$tt = in_array($_GET['tt'] ?? '', ['hoat dong', 'bi khoa'], true) ? $_GET['tt'] : '';

/* 3. Lấy danh sách nhân viên */
$like = '%' . addcslashes($q, '%_\\') . '%';
$stmt = $conn->prepare(
    "SELECT t.MaTaiKhoan, t.TenDangNhap, t.Email, t.TrangThai, t.LyDoKhoa,
            n.HoTen, n.SoDienThoai, n.NgayVaoLam
       FROM TaiKhoan t
       JOIN NhanVien n ON n.MaNhanVien = t.MaTaiKhoan
      WHERE t.VaiTro = 'nhan vien'
        AND (? = '' OR n.HoTen LIKE ? OR t.TenDangNhap LIKE ? OR t.Email LIKE ? OR n.SoDienThoai LIKE ?)
        AND (? = '' OR t.TrangThai = ?)
      ORDER BY t.TrangThai ASC, n.HoTen ASC");
$stmt->bind_param("sssssss", $q, $like, $like, $like, $like, $tt, $tt);
$stmt->execute();
$dsNhanVien = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include("../layout/header.php");
?>

<link rel="stylesheet" href="<?= BASE_URL ?>css/quan-ly-nhan-vien.css">

<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <div class="nv-dau">
            <div>
                <h1 class="nv-title">Quản lý nhân viên</h1>
                <p class="nv-sub">Xem danh sách, khóa hoặc mở khóa tài khoản nhân viên</p>
            </div>
            <a class="nv-btn" href="<?= BASE_URL ?>both/signup.php">+ Tạo tài khoản nhân viên</a>
        </div>

        <?php if ($tb): ?>
            <div class="nv-tb nv-tb-<?= e($tb[0]) ?>" role="status"><?= e($tb[1]) ?></div>
        <?php endif; ?>

        <!-- Tìm kiếm + lọc trạng thái -->
        <form class="nv-loc" method="get">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên, tên đăng nhập, email, số điện thoại..." aria-label="Tìm nhân viên">
            <select name="tt" aria-label="Trạng thái">
                <option value="">Tất cả trạng thái</option>
                <option value="hoat dong"<?= $tt === 'hoat dong' ? ' selected' : '' ?>>Đang hoạt động</option>
                <option value="bi khoa"<?= $tt === 'bi khoa' ? ' selected' : '' ?>>Đã bị khóa</option>
            </select>
            <button type="submit" class="nv-btn">Tìm</button>
            <?php if ($q !== '' || $tt !== ''): ?>
                <a class="nv-xoa-loc" href="<?= BASE_URL ?>admin/quan-ly-nhan-vien.php">Xóa bộ lọc</a>
            <?php endif; ?>
        </form>

        <!-- Bảng nhân viên -->
        <section class="nv-panel">
            <p class="nv-dem">Tìm thấy <b><?= count($dsNhanVien) ?></b> nhân viên</p>

            <?php if (!$dsNhanVien): ?>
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
                            <?php foreach ($dsNhanVien as $n): $biKhoa = $n['TrangThai'] === 'bi khoa'; ?>
                                <tr>
                                    <td><b><?= e($n['HoTen']) ?></b></td>
                                    <td><?= e($n['TenDangNhap']) ?></td>
                                    <td><?= e($n['Email']) ?></td>
                                    <td><?= e($n['SoDienThoai'] ?: '—') ?></td>
                                    <td><?= $n['NgayVaoLam'] ? e(date('d/m/Y', strtotime($n['NgayVaoLam']))) : '—' ?></td>
                                    <td>
                                        <span class="nv-nhan <?= $biKhoa ? 'khoa' : 'ok' ?>"><?= $biKhoa ? 'Đã khóa' : 'Hoạt động' ?></span>
                                        <?php if ($biKhoa && $n['LyDoKhoa']): ?>
                                            <small class="nv-lydo">Lý do: <?= e($n['LyDoKhoa']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="r">
                                        <?php if ($biKhoa): ?>
                                            <form method="post" class="nv-inline">
                                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qlnv']) ?>">
                                                <input type="hidden" name="hanh_dong" value="mo">
                                                <input type="hidden" name="ma" value="<?= (int) $n['MaTaiKhoan'] ?>">
                                                <button type="submit" class="nv-btn-nho">Mở khóa</button>
                                            </form>
                                        <?php else: ?>
                                            <details class="nv-khoa">
                                                <summary class="nv-btn-nho nv-do">Khóa</summary>
                                                <form method="post" class="nv-form-khoa">
                                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qlnv']) ?>">
                                                    <input type="hidden" name="hanh_dong" value="khoa">
                                                    <input type="hidden" name="ma" value="<?= (int) $n['MaTaiKhoan'] ?>">
                                                    <label>Lý do khóa *
                                                        <input type="text" name="ly_do" minlength="5" maxlength="500" required>
                                                    </label>
                                                    <button type="submit" class="nv-btn-nho nv-do">Xác nhận khóa</button>
                                                </form>
                                            </details>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>

<?php include("../layout/footer.php"); ?>    