<?php
// Giao diện đăng ký. Khách tự đăng ký; quản trị viên tạo được mọi vai trò.
// Phần xử lý nằm ở both/xu-ly-signup.php
require_once __DIR__ . "/../db.php";

$laAdmin = ($_SESSION['role'] ?? '') === ROLE_ADMIN;

if (!empty($_SESSION['user_id']) && !$laAdmin) {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Lỗi và dữ liệu đã nhập do file xử lý gửi về (chỉ hiện một lần)
$loi = $_SESSION['loi_dang_ky'] ?? [];
$cu  = $_SESSION['du_lieu_dang_ky'] ?? [];
$thanhCong = $_SESSION['thanh_cong_dang_ky'] ?? '';
unset($_SESSION['loi_dang_ky'], $_SESSION['du_lieu_dang_ky'], $_SESSION['thanh_cong_dang_ky']);

include __DIR__ . "/../layout/header.php";
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/signup.css">

<main class="signup-page">
    <div class="signup-box">
        <h1><?= $laAdmin ? 'Tạo tài khoản' : 'Đăng ký' ?></h1>
        <p class="signup-sub"><?= $laAdmin ? 'Dành cho quản trị viên' : 'Tạo tài khoản khách hàng' ?></p>

        <?php if ($thanhCong): ?>
            <div class="signup-success" role="status"><?= e($thanhCong) ?></div>
        <?php endif; ?>

        <?php if ($loi): ?>
            <ul class="signup-error" role="alert">
                <?php foreach ($loi as $dong): ?>
                    <li><?= e($dong) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>both/xu-ly-signup.php" method="post">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

            <?php if ($laAdmin): ?>
            <label>Vai trò *
                <select name="role">
                    <?php foreach ([ROLE_CUSTOMER => 'Khách hàng', ROLE_STAFF => 'Nhân viên', ROLE_ADMIN => 'Quản trị viên'] as $ma => $ten): ?>
                        <option value="<?= e($ma) ?>"<?= ($cu['role'] ?? '') === $ma ? ' selected' : '' ?>><?= e($ten) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php endif; ?>

            <label>Họ và tên *
                <input type="text" name="fullname" maxlength="100" autocomplete="name"
                       value="<?= e($cu['fullname'] ?? '') ?>" required>
            </label>

            <label>Tên đăng nhập *
                <input type="text" name="username" minlength="4" maxlength="50"
                       pattern="[A-Za-z0-9_]+" title="Chỉ gồm chữ không dấu, số và dấu _"
                       autocomplete="username" value="<?= e($cu['username'] ?? '') ?>" required>
            </label>

            <label>Email *
                <input type="email" name="email" maxlength="100" autocomplete="email"
                       value="<?= e($cu['email'] ?? '') ?>" required>
            </label>

            <label>Số điện thoại
                <input type="tel" name="phone" maxlength="10" pattern="0[0-9]{9}"
                       title="10 chữ số, bắt đầu bằng 0" autocomplete="tel"
                       value="<?= e($cu['phone'] ?? '') ?>">
            </label>

            <label>Địa chỉ<?= $laAdmin ? ' (chỉ lưu cho khách hàng)' : '' ?>
                <input type="text" name="address" maxlength="255" autocomplete="street-address"
                       value="<?= e($cu['address'] ?? '') ?>">
            </label>

            <?php if ($laAdmin): ?>
            <label>Ngày vào làm (chỉ cho nhân viên, bỏ trống = hôm nay)
                <input type="date" name="start_date" value="<?= e($cu['start_date'] ?? '') ?>">
            </label>
            <?php endif; ?>

            <div class="signup-row">
                <label>Mật khẩu *
                    <input type="password" name="password" minlength="6" maxlength="72"
                           autocomplete="new-password" required>
                </label>
                <label>Nhập lại mật khẩu *
                    <input type="password" name="confirm" minlength="6" maxlength="72"
                           autocomplete="new-password" required>
                </label>
            </div>

            <button type="submit"><?= $laAdmin ? 'Tạo tài khoản' : 'Đăng ký' ?></button>
        </form>

        <?php if (!$laAdmin): ?>
        <p class="signup-foot">
            Đã có tài khoản? <a href="<?= BASE_URL ?>both/login.php">Đăng nhập</a>
        </p>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . "/../layout/footer.php"; ?>