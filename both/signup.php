<?php
require_once("../db.php");
require_once("../functions.php");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // lỗi SQL ném ngoại lệ để bắt bằng try/catch

//Đã đăng nhập thì không cần đăng ký
if (!empty($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "trangchu.php");
    exit();
}

$loi   = [];    // danh sách lỗi hiển thị
$xong  = false; // đăng ký thành công?
$hoTen = $tenDN = $email = $sdt = '';   // giữ lại dữ liệu đã nhập khi có lỗi

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoTen   = trim($_POST['ho_ten'] ?? '');
    $tenDN   = trim($_POST['ten_dang_nhap'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $sdt     = trim($_POST['so_dien_thoai'] ?? '');
    $matKhau = $_POST['mat_khau'] ?? '';
    $nhapLai = $_POST['nhap_lai'] ?? '';

    //1. Kiểm tra dữ liệu
    if (mb_strlen($hoTen) < 2 || mb_strlen($hoTen) > 50) {
        $loi[] = 'Họ tên từ 2 đến 50 ký tự.';
    }
    if (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $tenDN)) {
        $loi[] = 'Tên đăng nhập 4-50 ký tự, chỉ gồm chữ không dấu, số và dấu gạch dưới.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 50) {
        $loi[] = 'Email không hợp lệ.';
    }
    if (!preg_match('/^0[0-9]{9,10}$/', $sdt)) {
        $loi[] = 'Vui lòng nhập số điện thoại (bắt đầu số 0, 10-11 con số).';
    }
    if (strlen($matKhau) < 8) {
        $loi[] = 'Mật khẩu ít nhất 8 ký tự.';
    }
    if ($matKhau !== $nhapLai) {
        $loi[] = 'Mật khẩu nhập lại không khớp.';
    }

    //2. Kiểm tra trùng tên đăng nhập / email
    if (!$loi) {
        $stmt = $conn->prepare("SELECT TenDangNhap, Email FROM TaiKhoan WHERE TenDangNhap = ? OR Email = ?");
        $stmt->bind_param("ss", $tenDN, $email);
        $stmt->execute();
        $kq = $stmt->get_result();
        while ($d = $kq->fetch_assoc()) {
            if (strcasecmp($d['TenDangNhap'], $tenDN) === 0) { $loi['tendn'] = 'Tên đăng nhập đã được sử dụng.'; }
            if (strcasecmp($d['Email'], $email) === 0)       { $loi['email'] = 'Email đã được sử dụng.'; }
        }
    }

    // 3. Lưu vào CSDL (2 bảng cùng lúc: nếu lỗi thì hoàn tác cả hai)
    if (!$loi) {
        try {
            $conn->begin_transaction();

            $bam  = password_hash($matKhau, PASSWORD_DEFAULT);   // mã hóa mật khẩu, KHÔNG lưu mật khẩu gốc
            $stmt = $conn->prepare("INSERT INTO TaiKhoan (TenDangNhap, MatKhau, Email, VaiTro) VALUES (?, ?, ?, 'khach hang')");
            $stmt->bind_param("sss", $tenDN, $bam, $email);
            $stmt->execute();
            $ma = $conn->insert_id;  // mã tài khoản vừa tạo

            $stmt = $conn->prepare("INSERT INTO KhachHang (MaKhachHang, HoTen, SoDienThoai) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $ma, $hoTen, $sdt);
            $stmt->execute();

            $conn->commit();
            $xong = true;
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $loi[] = ($ex->getCode() === 1062)
                ? 'Tên đăng nhập hoặc email đã được sử dụng.'
                : 'Có lỗi hệ thống, vui lòng thử lại sau.';
        }
    }
}
include("../layout/header.php");
?>

<link rel="stylesheet" href="<?= BASE_URL ?>css/signup.css">
<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <div class="dk-box">
            <h1 class="dk-title">Đăng ký tài khoản</h1>

            <?php if ($xong): ?>
                <div class="dk-ok" role="status">
                    Đăng ký thành công! <a href="<?= BASE_URL ?>both/login.php">Đăng nhập ngay</a>
                </div>
            <?php else: ?>
                <?php if ($loi): ?>
                    <ul class="dk-loi" role="alert">
                        <?php foreach ($loi as $m): ?><li><?= e($m) ?></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form class="dk-form" method="post" novalidate>
                    <label for="ho_ten">Họ và tên</label>
                    <input type="text" id="ho_ten" name="ho_ten" value="<?= e($hoTen) ?>" maxlength="100" required>

                    <label for="ten_dang_nhap">Tên đăng nhập</label>
                    <input type="text" id="ten_dang_nhap" name="ten_dang_nhap" value="<?= e($tenDN) ?>" maxlength="50" required>

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="100" required>

                    <label for="so_dien_thoai">Số điện thoại</label>
                    <input type="tel" id="so_dien_thoai" name="so_dien_thoai" value="<?= e($sdt) ?>" maxlength="11" required>

                    <label for="mat_khau">Mật khẩu (ít nhất 8 ký tự)</label>
                    <input type="password" id="mat_khau" name="mat_khau" required>

                    <label for="nhap_lai">Nhập lại mật khẩu</label>
                    <input type="password" id="nhap_lai" name="nhap_lai" required>

                    <button type="submit" class="dk-btn">Đăng ký</button>
                    <p class="dk-chuyen">Đã có tài khoản? <a href="<?= BASE_URL ?>both/login.php">Đăng nhập</a></p>
                </form>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php include("../layout/footer.php"); ?>