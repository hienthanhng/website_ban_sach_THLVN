<?php
// Trang thanh toán - BẢN DEMO GIAO DIỆN (chưa xử lý logic thanh toán, chưa lưu đơn hàng).
// Nhận từ trang chi tiết sách: id (mã sách) và so_luong.
require_once __DIR__ . "/../both/auth_check.php";
require_once __DIR__ . "/../functions.php";
requireRole(ROLE_CUSTOMER);   // chưa đăng nhập -> chuyển sang trang đăng nhập

$tuGio   = !empty($_REQUEST['tu_gio']);            // true: thanh toán cả giỏ hàng; false: mua ngay 1 cuốn
$maSach  = (int)($_REQUEST['id'] ?? 0);
$soLuongYeuCau = max(1, (int)($_REQUEST['so_luong'] ?? 1));

/* LẤY DANH SÁCH SÁCH CẦN THANH TOÁN -> $items (mỗi phần tử có thêm khóa SL = số lượng mua) */
$items = [];
$sqlSach = "SELECT MaSach, TenSach, TacGia, GiaBan, AnhBia, SoLuongTon
            FROM Sach
            WHERE MaSach IN (%s) AND TrangThai = 'dang ban' AND TrangThaiDuyet = 'da duyet'";

if ($tuGio) {
    // Ghi chú đơn hàng gửi từ trang giỏ hàng -> nhớ trong session
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ghi_chu']) && !isset($_POST['xac_nhan'])) {
        $_SESSION['ghi_chu_don'] = mb_substr(trim($_POST['ghi_chu']), 0, 500);
    }
    $gio = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];
    if ($gio) {
        $in = implode(',', array_map('intval', array_keys($gio)));
        $kq = $conn->query(sprintf($sqlSach, $in));
        $map = [];
        while ($r = $kq->fetch_assoc()) { $map[(int)$r['MaSach']] = $r; }
        foreach ($gio as $ma => $sl) {
            $ma = (int)$ma;
            if (isset($map[$ma]) && (int)$map[$ma]['SoLuongTon'] > 0) {
                $map[$ma]['SL'] = max(1, min((int)$sl, (int)$map[$ma]['SoLuongTon']));
                $items[] = $map[$ma];
            }
        }
    }
} elseif ($maSach > 0) {
    $kq = $conn->query(sprintf($sqlSach, $maSach));
    $r = $kq->fetch_assoc();
    if ($r && (int)$r['SoLuongTon'] <= 0) {
        datThongBao('loi', 'Sách đã hết hàng, không thể mua.');
        header("Location: " . BASE_URL . "customer/chi-tiet-sach.php?id=" . $maSach);
        exit();
    }
    if ($r) {
        $r['SL'] = min($soLuongYeuCau, (int)$r['SoLuongTon']);
        $items[] = $r;
    }
}

$tong = 0;
foreach ($items as $it) { $tong += (float)$it['GiaBan'] * $it['SL']; }
$ghiChuDon = $tuGio ? ($_SESSION['ghi_chu_don'] ?? '') : '';
$queryQuayLai = $tuGio ? 'tu_gio=1' : 'id=' . $maSach . '&so_luong=' . ($items[0]['SL'] ?? 1);

/* THÔNG TIN NHẬN HÀNG MẶC ĐỊNH (từ hồ sơ khách hàng) */
$kh = ['HoTen' => '', 'SoDienThoai' => '', 'DiaChi' => ''];
$stmt = $conn->prepare("SELECT HoTen, SoDienThoai, DiaChi FROM KhachHang WHERE MaKhachHang = ?");
$maKH = (int)$_SESSION['user_id'];
$stmt->bind_param("i", $maKH);
$stmt->execute();
$kh = $stmt->get_result()->fetch_assoc() ?: $kh;
$stmt->close();

/* XÁC NHẬN ĐẶT HÀNG (DEMO: chỉ kiểm tra dữ liệu và báo thông báo) */
if ($items && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['xac_nhan'])) {
    $ten  = trim($_POST['ten'] ?? '');
    $sdt  = trim($_POST['sdt'] ?? '');
    $dc   = trim($_POST['dia_chi'] ?? '');
    $pt   = $_POST['phuong_thuc'] ?? 'cod';
    $loai = $_POST['pt_khac'] ?? 'chuyen_khoan';

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
    } elseif ($ten === '' || $sdt === '' || $dc === '') {
        datThongBao('loi', 'Vui lòng nhập đầy đủ thông tin nhận hàng.');
    } else {
        if ($pt === 'cod') {
            $tenPt = 'Thanh toán khi nhận hàng';
        } else {
            $tenPt = $loai === 'vi_dien_tu' ? 'Ví điện tử' : 'Chuyển khoản ngân hàng';
        }
        datThongBao('ok', 'DEMO: đã chọn "' . $tenPt . '". Chức năng thanh toán chưa được xử lý, chưa tạo đơn hàng.');
    }
    quayLai($queryQuayLai);
}

$tb = layThongBao();

if ($tuGio) {
    $breadcrumb = [['Trang chủ', 'trangchu.php'], ['Giỏ hàng', 'customer/gio-hang.php'], ['Thanh toán', null]];
} elseif ($items) {
    $breadcrumb = [
        ['Trang chủ', 'trangchu.php'],
        ['Danh mục', 'customer/danh-muc.php'],
        [$items[0]['TenSach'], 'customer/chi-tiet-sach.php?id=' . $maSach],
        ['Thanh toán', null],
    ];
} else {
    http_response_code(404);
    $breadcrumb = [['Trang chủ', 'trangchu.php'], ['Thanh toán', null]];
}

include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thanh-toan.css">

<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <?php include("../layout/breadcrumb.php"); ?>

        <?php if ($tb): ?>
            <div class="tt-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div>
        <?php endif; ?>

        <?php if (!$items): ?>
            <div class="tt-box tt-empty">
                <p><?= $tuGio ? 'Giỏ hàng của bạn đang trống.' : 'Không tìm thấy sách cần mua.' ?></p>
                <a class="tt-btn" href="<?= BASE_URL ?>customer/danh-muc.php">← Về danh mục</a>
            </div>
        <?php else: ?>
            <h1 class="tt-title">Thanh toán</h1>
            <p class="tt-demo">Bản demo giao diện: chưa xử lý thanh toán thật.</p>

            <form method="post" class="tt-grid">
                <?= csrfField() ?>
                <?php if ($tuGio): ?>
                    <input type="hidden" name="tu_gio" value="1">
                <?php else: ?>
                    <input type="hidden" name="id" value="<?= $maSach ?>">
                    <input type="hidden" name="so_luong" value="<?= (int)$items[0]['SL'] ?>">
                <?php endif; ?>

                <div class="tt-left">
                    <section class="tt-box">
                        <h2>Thông tin nhận hàng</h2>
                        <label for="ten">Họ tên người nhận</label>
                        <input type="text" id="ten" name="ten" value="<?= e($_POST['ten'] ?? $kh['HoTen']) ?>" required>
                        <label for="sdt">Số điện thoại</label>
                        <input type="text" id="sdt" name="sdt" value="<?= e($_POST['sdt'] ?? $kh['SoDienThoai']) ?>" required>
                        <label for="dia_chi">Địa chỉ giao hàng</label>
                        <input type="text" id="dia_chi" name="dia_chi" value="<?= e($_POST['dia_chi'] ?? $kh['DiaChi']) ?>" required>
                    </section>

                    <section class="tt-box">
                        <h2>Phương thức thanh toán</h2>

                        <label class="tt-radio">
                            <input type="radio" name="phuong_thuc" value="cod" checked>
                            <span>Thanh toán khi nhận hàng (COD)</span>
                        </label>

                        <label class="tt-radio">
                            <input type="radio" name="phuong_thuc" value="khac">
                            <span>Phương thức thanh toán khác</span>
                        </label>

                        <div class="tt-khac" id="ttKhac" hidden>
                            <select name="pt_khac" aria-label="Phương thức khác">
                                <option value="chuyen_khoan">Chuyển khoản ngân hàng</option>
                                <option value="vi_dien_tu">Ví điện tử</option>
                            </select>
                        </div>
                    </section>
                </div>

                <aside class="tt-box tt-summary">
                    <h2>Đơn hàng</h2>
                    <?php foreach ($items as $sach): ?>
                    <div class="tt-item">
                        <?php if (!empty($sach['AnhBia'])): ?>
                            <img src="<?= BASE_URL . e($sach['AnhBia']) ?>" alt=""
                                 onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'tt-noimg',textContent:'📖'}))">
                        <?php else: ?>
                            <div class="tt-noimg">📖</div>
                        <?php endif; ?>
                        <div>
                            <strong><?= e($sach['TenSach']) ?></strong>
                            <small><?= e($sach['TacGia']) ?></small>
                            <small><?= dinhDangTien($sach['GiaBan']) ?> × <?= (int)$sach['SL'] ?></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($ghiChuDon !== ''): ?>
                        <p class="tt-note">Ghi chú: <?= e($ghiChuDon) ?></p>
                    <?php endif; ?>
                    <div class="tt-total">
                        <span>Tổng thanh toán</span>
                        <b><?= dinhDangTien($tong) ?></b>
                    </div>
                    <button type="submit" name="xac_nhan" value="1" class="tt-btn">Xác nhận đặt hàng</button>
                    <?php if ($tuGio): ?>
                        <a class="tt-back" href="<?= BASE_URL ?>customer/gio-hang.php">← Quay lại giỏ hàng</a>
                    <?php else: ?>
                        <a class="tt-back" href="<?= BASE_URL ?>customer/chi-tiet-sach.php?id=<?= $maSach ?>">← Quay lại sách</a>
                    <?php endif; ?>
                </aside>
            </form>

            <script>
            // Chỉ hiện ô chọn phương thức khác khi chọn "Phương thức thanh toán khác"
            document.querySelectorAll('input[name="phuong_thuc"]').forEach(function (r) {
                r.addEventListener('change', function () {
                    document.getElementById('ttKhac').hidden =
                        document.querySelector('input[name="phuong_thuc"]:checked').value !== 'khac';
                });
            });
            </script>
        <?php endif; ?>
    </main>
</div>

<?php include("../layout/footer.php"); ?>
