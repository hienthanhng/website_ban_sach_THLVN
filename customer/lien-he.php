<?php
// Trang liên hệ: ai cũng xem được. Chỉ khách hàng đã đăng nhập mới gửi được yêu cầu hỗ trợ.
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../functions.php";

$cuaHang = thongTinCuaHang();   // sửa thông tin ở functions.php

$laKhachHang = !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === ROLE_CUSTOMER;

/* XỬ LÝ GỬI YÊU CẦU HỖ TRỢ -> bảng YeuCauHoTro */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tieuDe  = trim($_POST['tieu_de'] ?? '');
    $noiDung = trim($_POST['noi_dung'] ?? '');

    if (!$laKhachHang) {
        datThongBao('loi', 'Bạn cần đăng nhập bằng tài khoản khách hàng để gửi yêu cầu.');
    } elseif (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
    } elseif ($tieuDe === '' || $noiDung === '') {
        datThongBao('loi', 'Vui lòng nhập đầy đủ tiêu đề và nội dung.');
    } elseif (mb_strlen($tieuDe) > 200) {
        datThongBao('loi', 'Tiêu đề tối đa 200 ký tự.');
    } else {
        try {
            $maKH = (int)$_SESSION['user_id'];   // MaKhachHang trùng MaTaiKhoan
            $stmt = $conn->prepare("INSERT INTO YeuCauHoTro (TieuDe, NoiDung, MaKhachHang) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $tieuDe, $noiDung, $maKH);
            $stmt->execute();
            datThongBao('ok', 'Đã gửi yêu cầu. Nhân viên sẽ phản hồi sớm nhất có thể.');
        } catch (Throwable $ex) {
            datThongBao('loi', 'Không gửi được yêu cầu, vui lòng thử lại.');
        }
    }
    quayLai();
}

$tb = layThongBao();
$breadcrumb = [['Trang chủ', 'trangchu.php'], ['Liên hệ', null]];
include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/lien-he.css">

<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <?php include("../layout/breadcrumb.php"); ?>

        <div class="lh-page">
            <div class="lh-banner">
                <span>NHÀ SÁCH TRỰC TUYẾN</span>
                <h1>Liên hệ</h1>
                <p>Chúng tôi luôn sẵn sàng hỗ trợ và tư vấn sách cho bạn.</p>
            </div>

            <?php if ($tb): ?>
                <div class="lh-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div>
            <?php endif; ?>

            <div class="lh-grid">
                <section class="lh-box">
                    <h2>Thông tin cửa hàng</h2>
                    <ul class="lh-list">
                        <li><b>🏪 Tên</b><span><?= e($cuaHang['ten']) ?></span></li>
                        <li><b>📍 Địa chỉ</b><span><?= e($cuaHang['diaChi']) ?></span></li>
                        <li><b>📞 Điện thoại</b><span><?= e($cuaHang['sdt']) ?></span></li>
                        <li><b>✉️ Email</b><span><?= e($cuaHang['email']) ?></span></li>
                        <li><b>🕒 Giờ làm việc</b><span><?= e($cuaHang['gioLam']) ?></span></li>
                    </ul>
                </section>

                <section class="lh-box">
                    <h2>Gửi yêu cầu hỗ trợ</h2>
                    <?php if ($laKhachHang): ?>
                        <form method="post" class="lh-form">
                            <?= csrfField() ?>
                            <label for="tieu_de">Tiêu đề</label>
                            <input type="text" id="tieu_de" name="tieu_de" maxlength="200" required>
                            <label for="noi_dung">Nội dung cần hỗ trợ</label>
                            <textarea id="noi_dung" name="noi_dung" rows="5" required></textarea>
                            <button type="submit">Gửi yêu cầu</button>
                        </form>
                    <?php else: ?>
                        <p class="lh-note">Bạn cần <a href="<?= BASE_URL ?>both/login.php">đăng nhập</a> bằng tài khoản khách hàng để gửi yêu cầu hỗ trợ.
                        Chưa có tài khoản? <a href="<?= BASE_URL ?>both/signup.php">Đăng ký</a>.</p>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </main>
</div>

<?php include("../layout/footer.php"); ?>
