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
                    <h2>Tư vấn &amp; Hỗ trợ trực tuyến</h2>
                    <?php if ($laKhachHang): ?>
                        <p class="lh-note" style="margin-bottom:12px">
                            Bạn có thể trò chuyện trực tiếp qua <strong>khung chat nhỏ</strong> ở góc phải để nhận phản hồi nhanh từ nhân viên.
                        </p>
                        <button type="button" class="lh-chat-open"
                                style="padding:10px 18px;border:0;border-radius:8px;background:#1e6fd9;color:#fff;font-weight:700;margin-bottom:14px"
                                onclick="if(window.moChatHoTro) window.moChatHoTro();">
                            💬 Mở khung chat
                        </button>

                        <?php
                        $stLS = $conn->prepare(
                            "SELECT y.TieuDe, y.NoiDung, y.NgayTao, y.TrangThai, y.PhanHoi, y.NgayPhanHoi, n.HoTen AS TenNV
                               FROM YeuCauHoTro y
                               LEFT JOIN NhanVien n ON n.MaNhanVien = y.MaNhanVien
                              WHERE y.MaKhachHang = ?
                              ORDER BY y.NgayTao DESC, y.MaYeuCauHoTro DESC
                              LIMIT 5"
                        );
                        $maKHLH = (int)$_SESSION['user_id'];
                        $stLS->bind_param("i", $maKHLH);
                        $stLS->execute();
                        $lsHoTro = $stLS->get_result()->fetch_all(MYSQLI_ASSOC);
                        $stLS->close();
                        ?>
                        <?php if ($lsHoTro): ?>
                            <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px">
                                <strong style="font-size:14px;color:#174f91">Tin nhắn gần đây</strong>
                                <?php foreach ($lsHoTro as $ht): ?>
                                    <div style="padding:10px 12px;border-radius:10px;background:#f7faff;border:1px solid #dce8f8;font-size:13px">
                                        <?php if (trim((string)$ht['NoiDung']) !== ''): ?>
                                            <div><strong>Bạn:</strong> <?= e($ht['NoiDung']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($ht['PhanHoi'])): ?>
                                            <div style="<?= trim((string)$ht['NoiDung']) !== '' ? 'margin-top:6px;padding-top:6px;border-top:1px dashed #cfe0f7;' : '' ?>color:#0e6b5a">
                                                <strong><?= e($ht['TenNV'] ?: 'Nhân viên') ?>:</strong> <?= nl2br(e($ht['PhanHoi'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <div style="margin-top:4px;color:#3b5578;font-size:12px">⏳ <?= $ht['TrangThai'] === 'dang xu ly' ? 'Đang xử lý...' : 'Đã nhận' ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <details>
                            <summary style="cursor:pointer;font-size:13px;font-weight:600;color:#1764b5">Hoặc gửi yêu cầu qua biểu mẫu</summary>
                            <form method="post" class="lh-form" style="margin-top:10px">
                                <?= csrfField() ?>
                                <label for="tieu_de">Tiêu đề</label>
                                <input type="text" id="tieu_de" name="tieu_de" maxlength="200" required>
                                <label for="noi_dung">Nội dung cần hỗ trợ</label>
                                <textarea id="noi_dung" name="noi_dung" rows="4" required></textarea>
                                <button type="submit">Gửi yêu cầu</button>
                            </form>
                        </details>
                    <?php else: ?>
                        <p class="lh-note">Bạn cần <a href="<?= BASE_URL ?>both/login.php">đăng nhập</a> bằng tài khoản khách hàng để trò chuyện tư vấn và gửi yêu cầu hỗ trợ.
                        Chưa có tài khoản? <a href="<?= BASE_URL ?>both/signup.php">Đăng ký</a>.</p>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </main>
</div>

<?php include("../layout/footer.php"); ?>
