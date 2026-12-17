<?php
// Giao diện đăng nhập. Phần xử lý nằm ở both/xu-ly-login.php
require_once __DIR__ . "/../db.php";

// Đã đăng nhập thì để file xử lý chuyển về đúng trang theo vai trò
if (!empty($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "both/xu-ly-login.php");
    exit();
}

// Mã chống giả mạo yêu cầu (CSRF)
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Lấy thông báo lỗi do file xử lý gửi về (chỉ hiện một lần)
$loi         = $_SESSION['loi_dang_nhap'] ?? '';
$tenDangNhap = $_SESSION['ten_dang_nhap'] ?? '';
unset($_SESSION['loi_dang_nhap'], $_SESSION['ten_dang_nhap']);

include __DIR__ . "/../layout/header.php";
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/login.css">

<main class="login-page">
    <div class="login-box">
        <h1>Đăng nhập</h1>
        <p class="login-sub">Chào mừng bạn quay lại nhà sách</p>

        <?php if ($loi): ?>
            <div class="login-error" role="alert"><?= e($loi) ?></div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>both/xu-ly-login.php" method="post">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

            <label for="username">Tên đăng nhập</label>
            <input type="text" id="username" name="username" maxlength="50"
                   value="<?= e($tenDangNhap) ?>" autocomplete="username" required autofocus>

            <label for="password">Mật khẩu</label>
            <input type="password" id="password" name="password"
                   autocomplete="current-password" required>

            <button type="submit">Đăng nhập</button>
        </form>

        <p class="login-foot">
            Chưa có tài khoản? <a href="<?= BASE_URL ?>both/signup.php">Đăng ký</a>
        </p>
    </div>
</main>

<?php include __DIR__ . "/../layout/footer.php"; ?>s