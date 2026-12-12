<?php
// Giỏ hàng của khách hàng. Giỏ lưu trong $_SESSION['cart'] = [MaSach => SoLuong]
// (cùng cách lưu với biểu tượng giỏ hàng ở header và nút "Thêm vào giỏ" ở trang chi tiết).
require_once __DIR__ . "/../both/auth_check.php";
require_once __DIR__ . "/../functions.php";
requireRole(ROLE_CUSTOMER);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* 1. XỬ LÝ FORM: tăng / giảm / xóa (POST -> Redirect -> GET) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = $_POST['hanh_dong'] ?? '';
    $ma = (int)($_POST['ma_sach'] ?? 0);

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
    } elseif (!isset($_SESSION['cart'][$ma])) {
        datThongBao('loi', 'Sách này không có trong giỏ hàng.');
    } elseif ($hanhDong === 'xoa') {
        unset($_SESSION['cart'][$ma]);
        datThongBao('ok', 'Đã xóa sách khỏi giỏ hàng.');
    } else {
        // Tồn kho hiện tại của sách
        $stmt = $conn->prepare("SELECT SoLuongTon FROM Sach
                                WHERE MaSach = ? AND TrangThai = 'dang ban' AND TrangThaiDuyet = 'da duyet'");
        $stmt->bind_param("i", $ma);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $ton = $row ? (int)$row['SoLuongTon'] : 0;
        $hienTai = (int)$_SESSION['cart'][$ma];

        if ($hanhDong === 'tang') {
            if ($hienTai >= $ton) {
                datThongBao('loi', 'Không thể tăng thêm: đã đạt số lượng tối đa còn trong kho.');
            } else {
                $_SESSION['cart'][$ma] = $hienTai + 1;
            }
        } elseif ($hanhDong === 'giam') {
            if ($hienTai <= 1) {
                datThongBao('loi', 'Số lượng tối thiểu là 1. Bấm "Xóa" nếu không muốn mua nữa.');
            } else {
                $_SESSION['cart'][$ma] = $hienTai - 1;
            }
        }
    }
    quayLai();
}

/* 2. LẤY SÁCH TRONG GIỎ (loại bỏ sách không còn bán / hết hàng, giới hạn theo tồn kho) */
$items = [];
$daLoaiBo = false;
if ($_SESSION['cart']) {
    $in = implode(',', array_map('intval', array_keys($_SESSION['cart'])));   // toàn số nguyên -> an toàn
    $kq = $conn->query(
        "SELECT MaSach, TenSach, GiaBan, AnhBia, SoLuongTon
         FROM Sach
         WHERE MaSach IN ($in) AND TrangThai = 'dang ban' AND TrangThaiDuyet = 'da duyet'"
    );
    $sachMap = [];
    while ($r = $kq->fetch_assoc()) {
        $sachMap[(int)$r['MaSach']] = $r;
    }
    foreach ($_SESSION['cart'] as $ma => $sl) {
        $ma = (int)$ma;
        if (!isset($sachMap[$ma]) || (int)$sachMap[$ma]['SoLuongTon'] <= 0) {
            unset($_SESSION['cart'][$ma]);
            $daLoaiBo = true;
            continue;
        }
        $sl = max(1, min((int)$sl, (int)$sachMap[$ma]['SoLuongTon']));
        $_SESSION['cart'][$ma] = $sl;
        $sachMap[$ma]['SL'] = $sl;
        $items[] = $sachMap[$ma];
    }
}

$tongSoLuong = 0;
$tongTien = 0;
foreach ($items as $it) {
    $tongSoLuong += $it['SL'];
    $tongTien += (float)$it['GiaBan'] * $it['SL'];
}

$tb = layThongBao();
$breadcrumb = [['Trang chủ', 'trangchu.php'], ['Giỏ hàng', null]];
include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/gio-hang.css">

<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <?php include("../layout/breadcrumb.php"); ?>

        <?php if ($tb): ?>
            <div class="gh-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div>
        <?php endif; ?>
        <?php if ($daLoaiBo): ?>
            <div class="gh-flash loi" role="alert">Một số sách đã hết hàng hoặc ngừng bán nên được bỏ khỏi giỏ hàng.</div>
        <?php endif; ?>

        <div class="gh-grid">
            <!-- ===== CỘT TRÁI: GIỎ HÀNG ===== -->
            <section class="gh-card">
                <h1 class="gh-head">Giỏ hàng của bạn</h1>

                <div class="gh-body">
                    <?php if (!$items): ?>
                        <div class="gh-empty">
                            <p>Giỏ hàng của bạn đang trống.</p>
                            <a class="gh-link-btn" href="<?= BASE_URL ?>customer/danh-muc.php">Xem danh mục sách</a>
                        </div>
                    <?php else: ?>
                        <p class="gh-count">Bạn đang có <strong><?= $tongSoLuong ?> sản phẩm</strong> trong giỏ hàng</p>

                        <h2 class="gh-group">Sản phẩm thường</h2>

                        <?php foreach ($items as $it): ?>
                            <?php
                            $ma = (int)$it['MaSach'];
                            $linkCT = BASE_URL . 'customer/chi-tiet-sach.php?id=' . $ma;
                            $thanhTien = (float)$it['GiaBan'] * $it['SL'];
                            ?>
                            <div class="gh-item">
                                <div class="gh-thumb">
                                    <a href="<?= $linkCT ?>">
                                        <?php if (!empty($it['AnhBia'])): ?>
                                            <img src="<?= BASE_URL . e($it['AnhBia']) ?>" alt="<?= e($it['TenSach']) ?>"
                                                 onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'gh-noimg',textContent:'📖'}))">
                                        <?php else: ?>
                                            <div class="gh-noimg">📖</div>
                                        <?php endif; ?>
                                    </a>
                                    <form method="post" onsubmit="return confirm('Xóa sách này khỏi giỏ hàng?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="hanh_dong" value="xoa">
                                        <input type="hidden" name="ma_sach" value="<?= $ma ?>">
                                        <button type="submit" class="gh-del" title="Xóa khỏi giỏ hàng">Xóa</button>
                                    </form>
                                </div>

                                <div class="gh-info">
                                    <a class="gh-name" href="<?= $linkCT ?>" title="<?= e($it['TenSach']) ?>"><?= e($it['TenSach']) ?></a>
                                    <div class="gh-unit"><?= dinhDangTien($it['GiaBan']) ?></div>
                                </div>

                                <div class="gh-right">
                                    <div class="gh-line"><?= dinhDangTien($thanhTien) ?></div>

                                    <form method="post" class="gh-qty">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="hanh_dong" value="giam">
                                        <input type="hidden" name="ma_sach" value="<?= $ma ?>">
                                        <button type="submit" aria-label="Giảm số lượng"
                                            <?php if ($it['SL'] <= 1): ?>
                                            onclick="if(!confirm('Bạn có muốn xóa sách này khỏi giỏ hàng?')) return false; this.form.hanh_dong.value='xoa';"
                                            <?php endif; ?>>−</button>
                                        <span class="gh-qty-num"><?= (int)$it['SL'] ?></span>
                                        <button type="submit" aria-label="Tăng số lượng"
                                                onclick="this.form.hanh_dong.value='tang';">+</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="gh-note">
                            <label for="ghi_chu">Ghi chú đơn hàng</label>
                            <textarea id="ghi_chu" name="ghi_chu" form="formThanhToan" rows="4" maxlength="500"
                                      placeholder="Ví dụ: giao giờ hành chính..."></textarea>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- ===== CỘT PHẢI: THÔNG TIN ĐƠN HÀNG ===== -->
            <aside class="gh-card gh-summary">
                <h2 class="gh-sum-title">Thông tin đơn hàng</h2>
                <div class="gh-total">
                    <span>Tổng tiền:</span>
                    <b><?= dinhDangTien($tongTien) ?></b>
                </div>
                <form method="post" id="formThanhToan" action="<?= BASE_URL ?>customer/thanhtoan.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="tu_gio" value="1">
                    <button type="submit" class="gh-pay" <?= $items ? '' : 'disabled' ?>>THANH TOÁN</button>
                </form>
            </aside>
        </div>
    </main>
</div>

<?php include("../layout/footer.php"); ?>
